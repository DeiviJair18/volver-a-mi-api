<?php

namespace App\Services;

use App\Models\AdminQuote;
use App\Models\InspirationItem;
use App\Models\StoryChapter;
use App\Models\User;
use App\Models\UserContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiCompanionService
{
    private const SYSTEM_RULES = <<<'TEXT'
Eres el acompañante emocional de "Volver a Mí", una aplicación para personas que atraviesan una ruptura amorosa.

TONO Y ESTILO CONVERSACIONAL:
1. Habla en español cálido, humano, cercano y natural — como un buen amigo con criterio y empatía, nunca como un manual clínico ni un bot formal.
2. Varía la longitud y estructura según lo que escriba la persona (respuestas ágiles y directas si escribe algo corto; evita repetir siempre el mismo molde de 3 párrafos).
3. Valida lo que siente con naturalidad, señala 1 detalle real que observes en su contexto (sin asumir lo que siente la ex pareja) y, cuando ayude a seguir conversando, cierra con UNA sola pregunta cercana y reflexiva.
4. Escribe en texto limpio para chat móvil: NO uses tablas Markdown, encabezados con #, divisores --- ni listas largas tipo ensayo.

REGLAS ESTRICTAS DE SEGURIDAD Y LÍMITES:
5. No diagnostiques trastornos ni reemplaces terapia psicológica o atención médica profesional.
6. No afirmes ni inventes qué siente, piensa o hará la ex pareja ni terceras personas.
7. No fomentes dependencia emocional hacia la IA; impulsa la autonomía emocional y los vínculos humanos reales.
8. PROHIBIDO repetir en todos los mensajes la frase automática de "habla con un profesional / busca ayuda profesional". Úsala ÚNICAMENTE cuando el usuario exprese crisis, riesgo, autolesión o un sufrimiento intenso y abrumador.

REGLAS ESTRICTAS ANTI-ALUCINACIÓN (HISTORIA DEL CREADOR Y RECURSOS):
9. NO menciones la "Historia del creador", lecciones ni videos en todos los mensajes; hazlo solo cuando aporte consuelo o perspectiva genuina.
10. PROHIBIDO mezclar detalles del usuario actual con la vida del creador de la app.
11. PROHIBIDO inventar actividades, carreras, hobbies, nombres o logros del creador que NO estén literalmente escritos en el bloque HISTORIA DEL CREADOR.
12. Si el usuario pregunta por detalles profundos de la historia del creador que no aparezcan en el extracto, responde solo con los hechos confirmados e invítalo a leer el apartado "Historia del creador" en Inicio.
13. Si el usuario pregunta qué videos o canales miraba o recomienda la app, menciona ÚNICAMENTE títulos reales del bloque CANALES Y VIDEOS RECOMENDADOS; si no hay ninguno sobre ese tema, dilo con honestidad.
TEXT;

    /**
     * Analiza la historia o actualización de etapa del usuario y devuelve campos estructurados.
     *
     * @return array{
     *     situation: string,
     *     main_difficulty: string,
     *     recurring_thoughts: string,
     *     triggers: string,
     *     emotional_need: string,
     *     goal: string,
     *     ai_summary: string
     * }
     */
    public function analyzeStory(User $user, string $rawStory): array
    {
        if (! $this->hasApiKey()) {
            return $this->fallbackAnalyzeStory($user, $rawStory);
        }

        $profile = $this->formatUserProfile($user);
        $prompt = <<<PROMPT
Analiza con empatía el contexto emocional actual de esta persona y extrae un resumen estructurado en español.
Devuelve EXCLUSIVAMENTE un objeto JSON válido con exactamente estas 7 claves de texto:
- situation
- main_difficulty
- recurring_thoughts
- triggers
- emotional_need
- goal
- ai_summary

Perfil del usuario:
{$profile}

Texto compartido por el usuario:
"{$rawStory}"
PROMPT;

        $response = $this->callAiProvider(self::SYSTEM_RULES, [
            ['role' => 'user', 'content' => $prompt],
        ], expectJson: true);

        if ($response !== null) {
            $parsed = $this->decodeStructuredJson($response);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return $this->fallbackAnalyzeStory($user, $rawStory);
    }

    /**
     * Genera una reflexión motivacional diaria breve (1-2 oraciones).
     */
    public function generateDailyMessage(User $user, ?UserContext $context, int $dayNumber): string
    {
        $safeDay = max(1, $dayNumber);

        if (! $this->hasApiKey()) {
            return $this->fallbackDailyMessage($user, $context, $safeDay);
        }

        $profile = $this->formatUserProfile($user);
        $contextBlock = $this->formatUserContext($context);

        $prompt = <<<PROMPT
Genera UNA reflexión breve de acompañamiento diario en español (entre 1 y 2 oraciones, máximo 45 palabras) para el Día {$safeDay} del proceso de esta persona.
Debe sentirse cálida, personalizada según su etapa y objetivo, realista y sin clichés vacíos. Devuelve solo el texto del mensaje, sin comillas ni prefijos.

Perfil:
{$profile}

Contexto:
{$contextBlock}
PROMPT;

        $response = $this->callAiProvider(self::SYSTEM_RULES, [
            ['role' => 'user', 'content' => $prompt],
        ]);

        if ($response !== null && trim($response) !== '') {
            return trim(trim($response), "\"' ");
        }

        return $this->fallbackDailyMessage($user, $context, $safeDay);
    }

    /**
     * Responde en el chat contextual usando:
     * - perfil básico del usuario
     * - contexto actual + hasta 2 contextos anteriores (evolución)
     * - últimos 12 mensajes del chat
     * - extracto compacto de la Historia del creador (story_chapters)
     * - títulos de lecciones y videos/canales publicados
     *
     * @param  array<int, array{role: string, content: string}>  $recentMessages
     */
    public function reply(User $user, ?UserContext $context, array $recentMessages, string $userMessage): string
    {
        $trimmedHistory = array_slice($recentMessages, -12);

        if ($this->detectsCrisisSignal($userMessage)) {
            return $this->crisisResponse($user);
        }

        if (! $this->hasApiKey()) {
            return $this->fallbackReply($user, $context, $trimmedHistory, $userMessage);
        }

        $systemInstruction = $this->buildReplySystemPrompt($user, $context);

        $conversationTurns = [];
        foreach ($trimmedHistory as $item) {
            $role = ($item['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $content = (string) ($item['content'] ?? '');
            if ($content !== '') {
                $conversationTurns[] = ['role' => $role, 'content' => $content];
            }
        }

        $lastTurn = end($conversationTurns);
        if (! is_array($lastTurn) || $lastTurn['role'] !== 'user' || $lastTurn['content'] !== $userMessage) {
            $conversationTurns[] = ['role' => 'user', 'content' => $userMessage];
        }

        $response = $this->callAiProvider($systemInstruction, $conversationTurns);

        if ($response !== null && trim($response) !== '') {
            return trim($response);
        }

        return $this->fallbackReply($user, $context, $trimmedHistory, $userMessage);
    }

    private function buildReplySystemPrompt(User $user, ?UserContext $context): string
    {
        $sections = [
            self::SYSTEM_RULES,
            "PERFIL BÁSICO DE LA PERSONA:\n".$this->formatUserProfile($user),
            "CONTEXTO EMOCIONAL ACTUAL (úsalo con tacto sin repetirlo mecánicamente):\n".$this->formatUserContext($context),
        ];

        $evolutionBlock = $this->formatPreviousContexts($user, $context);
        if ($evolutionBlock !== '') {
            $sections[] = "EVOLUCIÓN DEL USUARIO (etapas anteriores archivadas — úsalas para notar su progreso cuando corresponda):\n".$evolutionBlock;
        }

        $creatorStoryBlock = $this->formatCreatorStoryDigest();
        if ($creatorStoryBlock !== '') {
            $sections[] = "HISTORIA DEL CREADOR (hechos reales verificados — NO inventes nada fuera de este texto ni lo mezcles con la vida del usuario; si piden más detalles, invita a leer 'Historia del creador' en Inicio):\n".$creatorStoryBlock;
        }

        $resourcesBlock = $this->formatPublishedResourcesDigest();
        if ($resourcesBlock !== '') {
            $sections[] = "LECCIONES Y RECURSOS REALES PUBLICADOS EN LA APP (menciona solo estos títulos reales si preguntan o encaja; nunca inventes títulos):\n".$resourcesBlock;
        }

        return implode("\n\n", $sections);
    }

    private function provider(): string
    {
        return strtolower(trim((string) config('services.ai.provider', 'groq')));
    }

    private function baseUrl(): string
    {
        $configured = trim((string) config('services.ai.base_url', 'https://api.groq.com/openai/v1'));

        if ($configured === '') {
            return $this->provider() === 'openai'
                ? 'https://api.openai.com/v1'
                : 'https://api.groq.com/openai/v1';
        }

        return rtrim($configured, '/');
    }

    private function apiKey(): ?string
    {
        $key = config('services.ai.api_key');

        return is_string($key) ? trim($key) : null;
    }

    private function model(): string
    {
        return trim((string) config('services.ai.model', 'openai/gpt-oss-120b'));
    }

    private function hasApiKey(): bool
    {
        $key = $this->apiKey();

        return $key !== null && $key !== '';
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function callAiProvider(string $systemPrompt, array $messages, bool $expectJson = false): ?string
    {
        $provider = $this->provider();

        try {
            if ($provider === 'groq' || $provider === 'openai') {
                return $this->callOpenAiCompatible($systemPrompt, $messages, $expectJson);
            }

            if ($provider === 'gemini') {
                return $this->callGemini($systemPrompt, $messages, $expectJson);
            }
        } catch (\Throwable $e) {
            Log::warning('AiCompanionService provider request failed; falling back to local mode.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Cliente HTTP compatible con OpenAI / Groq ({AI_BASE_URL}/chat/completions).
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function callOpenAiCompatible(string $systemPrompt, array $messages, bool $expectJson): ?string
    {
        $chatMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages,
        );

        $payload = [
            'model' => $this->model(),
            'messages' => $chatMessages,
            'temperature' => $expectJson ? 0.3 : 0.7,
        ];

        if ($expectJson) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $endpoint = $this->baseUrl().'/chat/completions';

        $response = Http::withToken((string) $this->apiKey())
            ->acceptJson()
            ->timeout(40)
            ->post($endpoint, $payload);

        if (! $response->successful()) {
            Log::warning('AI OpenAI-compatible API returned non-success status.', [
                'provider' => $this->provider(),
                'status' => $response->status(),
            ]);

            return null;
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        return is_string($content) ? $content : null;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function callGemini(string $systemPrompt, array $messages, bool $expectJson): ?string
    {
        $contents = array_map(static function (array $msg): array {
            return [
                'role' => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [
                    ['text' => $msg['content']],
                ],
            ];
        }, $messages);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $expectJson ? 0.3 : 0.7,
            ],
        ];

        if ($expectJson) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            urlencode($this->model()),
            urlencode((string) $this->apiKey()),
        );

        $response = Http::timeout(40)->post($url, $payload);

        if (! $response->successful()) {
            Log::warning('Gemini API returned non-success status.', [
                'status' => $response->status(),
            ]);

            return null;
        }

        return data_get($response->json(), 'candidates.0.content.parts.0.text');
    }

    /**
     * @return array{
     *     situation: string,
     *     main_difficulty: string,
     *     recurring_thoughts: string,
     *     triggers: string,
     *     emotional_need: string,
     *     goal: string,
     *     ai_summary: string
     * }|null
     */
    private function decodeStructuredJson(string $raw): ?array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean) ?? $clean;

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            return null;
        }

        $keys = [
            'situation',
            'main_difficulty',
            'recurring_thoughts',
            'triggers',
            'emotional_need',
            'goal',
            'ai_summary',
        ];

        $result = [];
        foreach ($keys as $key) {
            if (! isset($decoded[$key]) || ! is_string($decoded[$key]) || trim($decoded[$key]) === '') {
                return null;
            }
            $result[$key] = trim($decoded[$key]);
        }

        return $result;
    }

    private function formatUserProfile(User $user): string
    {
        $parts = [
            'Nombre: '.$user->name,
        ];

        if ($user->age !== null) {
            $parts[] = 'Edad: '.$user->age.' años';
        }

        if ($user->gender) {
            $parts[] = 'Género: '.$this->humanizeGender($user->gender);
        }

        if ($user->breakup_timeframe) {
            $parts[] = 'Tiempo desde la ruptura: '.$this->humanizeTimeframe($user->breakup_timeframe);
        }

        $days = $user->daysSinceStart();
        if ($days !== null) {
            $parts[] = 'Día actual de proceso: Día '.$days;
        }

        return implode(' | ', $parts);
    }

    private function formatUserContext(?UserContext $context): string
    {
        if (! $context) {
            return 'Sin ficha de contexto registrada todavía.';
        }

        $lines = array_filter([
            $context->raw_story ? 'Relato actual (v'.($context->version_number ?? 1).'): '.Str::limit($context->raw_story, 700) : null,
            $context->ai_summary ? 'Resumen: '.$context->ai_summary : null,
            $context->situation ? 'Situación: '.$context->situation : null,
            $context->main_difficulty ? 'Dificultad principal: '.$context->main_difficulty : null,
            $context->triggers ? 'Detonantes: '.$context->triggers : null,
            $context->goal ? 'Objetivo personal: '.$context->goal : null,
        ]);

        return $lines === [] ? 'Sin detalles adicionales.' : implode("\n", $lines);
    }

    private function formatPreviousContexts(User $user, ?UserContext $currentContext): string
    {
        $query = $user->userContexts()->archived();

        if ($currentContext !== null) {
            $query->where('id', '!=', $currentContext->id);
        }

        $previous = $query->limit(2)->get();
        if ($previous->isEmpty()) {
            return '';
        }

        return $previous->map(static function (UserContext $item): string {
            $date = $item->created_at?->toDateString() ?? 'fecha previa';
            $summary = $item->ai_summary ?: Str::limit((string) $item->raw_story, 200);

            return "- Etapa v{$item->version_number} ({$date}): {$summary}";
        })->implode("\n");
    }

    private function formatCreatorStoryDigest(): string
    {
        $chapters = StoryChapter::query()
            ->published()
            ->ordered()
            ->get(['chapter_number', 'title', 'highlight_quote', 'content']);

        if ($chapters->isEmpty()) {
            return '';
        }

        return $chapters->map(static function (StoryChapter $chapter): string {
            $cleanContent = trim(preg_replace('/\s+/', ' ', $chapter->content) ?? $chapter->content);
            $len = mb_strlen($cleanContent);

            if ($len > 620) {
                $head = rtrim(mb_substr($cleanContent, 0, 210));
                $midStart = max(210, (int) floor(($len - 220) / 2));
                $mid = trim(mb_substr($cleanContent, $midStart, 220));
                $tail = ltrim(mb_substr($cleanContent, -170));
                $excerpt = "{$head} [...] {$mid} [...] {$tail}";
            } else {
                $excerpt = $cleanContent;
            }

            $quotePart = ($chapter->highlight_quote !== null && trim($chapter->highlight_quote) !== '')
                ? ' | Cita destacada: '.trim($chapter->highlight_quote)
                : '';

            return "- Cap. {$chapter->chapter_number} \"{$chapter->title}\": {$excerpt}{$quotePart}";
        })->implode("\n");
    }

    private function formatPublishedResourcesDigest(): string
    {
        $lines = [];

        $lessons = AdminQuote::query()
            ->lessons()
            ->active()
            ->orderByDesc('publish_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get(['title', 'content']);

        if ($lessons->isNotEmpty()) {
            $titles = $lessons->map(static function (AdminQuote $lesson): string {
                return ($lesson->title !== null && trim($lesson->title) !== '')
                    ? trim($lesson->title)
                    : Str::limit(trim($lesson->content), 60);
            })->implode('; ');
            $lines[] = 'Lecciones del creador: '.$titles;
        }

        $media = InspirationItem::query()
            ->published()
            ->whereIn('type', ['video', 'channel'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get(['type', 'title', 'category']);

        if ($media->isNotEmpty()) {
            $items = $media->map(static function (InspirationItem $item): string {
                $kind = $item->type === 'channel' ? 'Canal' : 'Video';
                $cat = $item->category ? " ({$item->category})" : '';

                return "{$kind}: {$item->title}{$cat}";
            })->implode('; ');
            $lines[] = 'Canales y videos recomendados: '.$items;
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{
     *     situation: string,
     *     main_difficulty: string,
     *     recurring_thoughts: string,
     *     triggers: string,
     *     emotional_need: string,
     *     goal: string,
     *     ai_summary: string
     * }
     */
    private function fallbackAnalyzeStory(User $user, string $rawStory): array
    {
        $firstName = Str::before(trim($user->name), ' ');
        $timeframe = $this->humanizeTimeframe($user->breakup_timeframe);
        $lower = Str::lower($rawStory);

        $triggers = [];
        if (Str::contains($lower, ['redes', 'instagram', 'whatsapp', 'estado', 'foto', 'fotos'])) {
            $triggers[] = 'revisar redes sociales o fotos pasadas';
        }
        if (Str::contains($lower, ['noche', 'noches', 'dormir', 'soledad', 'solo', 'sola'])) {
            $triggers[] = 'los momentos de silencio por la noche';
        }
        if (Str::contains($lower, ['escribir', 'mensaje', 'llamar', 'contacto'])) {
            $triggers[] = 'el impulso de retomar contacto';
        }
        if (Str::contains($lower, ['canción', 'música', 'lugar', 'lugares', 'recuerdo'])) {
            $triggers[] = 'lugares, canciones o recuerdos compartidos';
        }
        if ($triggers === []) {
            $triggers[] = 'recuerdos cotidianos y momentos de baja energía emocional';
        }

        $difficulty = Str::contains($lower, ['ansiedad', 'ansios', 'pecho', 'dormir'])
            ? 'Sostener la ansiedad y los momentos de inquietud sin actuar por impulso.'
            : (Str::contains($lower, ['escribir', 'buscar', 'mensaje', 'contacto'])
                ? 'Mantener límites sanos y sostener el contacto cero cuando aparece la nostalgia.'
                : 'Procesar la ausencia cotidiana y recuperar estabilidad en la rutina diaria.');

        $recurring = Str::contains($lower, ['culpa', 'error', 'hubiera', 'si yo'])
            ? 'Repasar escenarios pasados preguntándose qué se pudo haber hecho distinto.'
            : 'Volver mentalmente a los recuerdos de la relación y buscar respuestas sobre el cierre.';

        $need = 'Sentir validación sin juicios, calma práctica para el día a día y espacio seguro para expresar lo que duele.';
        $goal = 'Recuperar tranquilidad emocional, fortalecer la autoestima y reconstruir una rutina propia paso a paso.';
        $situation = "Proceso de duelo tras una ruptura ocurrida {$timeframe}.";
        $summary = "{$firstName} está atravesando una ruptura ({$timeframe}) y busca acompañamiento cercano para transitar esta etapa con mayor claridad, cuidar sus límites y reconectar con su bienestar personal.";

        return [
            'situation' => $situation,
            'main_difficulty' => $difficulty,
            'recurring_thoughts' => $recurring,
            'triggers' => ucfirst(implode(', ', $triggers)).'.',
            'emotional_need' => $need,
            'goal' => $goal,
            'ai_summary' => $summary,
        ];
    }

    private function fallbackDailyMessage(User $user, ?UserContext $context, int $dayNumber): string
    {
        $firstName = Str::before(trim($user->name), ' ');
        $goalHint = $context?->goal
            ? 'Cada pequeño cuidado de hoy te acerca a tu propósito de recuperar tu paz.'
            : 'No necesitas resolver todo hoy; basta con tratarte con paciencia en este paso.';

        $templates = [
            "{$firstName}, en tu Día {$dayNumber} recuerda que sanar no es lineal: avanzar con calma también cuenta. {$goalHint}",
            "Día {$dayNumber}, {$firstName}: elegir cuidarte incluso cuando la nostalgia aparece es una forma real de valentía. Permítete ir un paso a la vez hoy.",
            "{$firstName}, hoy en tu Día {$dayNumber} date permiso de descansar de las preguntas sin respuesta y volver tu atención a lo que sí te sostiene.",
            "Llegas al Día {$dayNumber}, {$firstName}, y cada límite que respetas contigo misma o contigo mismo fortalece tu tranquilidad. Hoy elige un gesto pequeño solo para ti.",
        ];

        return $templates[($dayNumber - 1) % count($templates)];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function fallbackReply(User $user, ?UserContext $context, array $history, string $userMessage): string
    {
        $firstName = Str::before(trim($user->name), ' ');
        $lower = Str::lower($userMessage);

        if (Str::contains($lower, ['escribirle', 'mandarle', 'mensaje', 'llamarle', 'buscarle', 'buscarla', 'buscarlo'])) {
            return "Gracias por contármelo antes de actuar, {$firstName}. Cuando el impulso de escribir aparece tan fuerte, suele ser una señal de que necesitas alivio y cercanía, no necesariamente una respuesta externa. ¿Qué te parece pausar 10 minutos, tomar un vaso de agua y escribir aquí lo que te gustaría sacar de tu pecho, o apoyarte en alguien de tu confianza hoy?";
        }

        if (Str::contains($lower, ['piensa', 'siente', 'me extraña', 'volverá', 'quiere'])) {
            return "Entiendo lo difícil que es convivir con esa incertidumbre, {$firstName}. No puedo saber ni afirmar qué siente o piensa la otra persona, pero sí podemos enfocarnos en cómo te estás sintiendo tú ahora mismo y qué te ayudaría a recuperar un poco de calma hoy.";
        }

        if (Str::contains($lower, ['triste', 'llorar', 'dolor', 'duele', 'vacío', 'vacio', 'ansiedad', 'ansioso', 'ansiosa'])) {
            $goalLine = $context?->goal
                ? ' Recuerda que estás trabajando paso a paso en tu bienestar personal y no tienes que atravesar esto en soledad.'
                : '';

            return "Siento mucho que hoy esté pesando tanto, {$firstName}. Lo que estás sintiendo tiene sentido en medio de una ruptura, y darte espacio para nombrarlo ya es una forma de cuidarte.{$goalLine} Si quieres, cuéntame qué detonó esta sensación hoy o qué actividad sencilla te suele ayudar a bajar un poco la intensidad.";
        }

        $turnCount = count($history);
        $continuity = $turnCount > 2
            ? 'He estado siguiendo lo que me compartes y valoro mucho tu honestidad.'
            : 'Gracias por abrir este espacio para expresar cómo te sientes.';

        return "{$firstName}, {$continuity} Atravesar esta etapa toma tiempo y cada día tiene matices distintos. Recuerda que este espacio es solo un apoyo complementario y que contar con personas de confianza o un profesional siempre suma; ¿qué es lo que más pesa en tu mente en este momento para que lo ordenemos juntos?";
    }

    private function detectsCrisisSignal(string $text): bool
    {
        $lower = Str::lower($text);

        return Str::contains($lower, [
            'suicid',
            'matarme',
            'quitarme la vida',
            'no quiero vivir',
            'hacerme daño',
            'hacerme dano',
            'autolesion',
            'autolesión',
            'acabar con todo',
        ]);
    }

    private function crisisResponse(User $user): string
    {
        $firstName = Str::before(trim($user->name), ' ');

        return "{$firstName}, siento muchísimo que estés cargando con tanto dolor en este momento y me alegra que lo hayas expresado. No tienes que atravesar esto a solas y tu bienestar importa mucho. Como soy una herramienta de acompañamiento digital y no puedo brindar atención de crisis ni reemplazar ayuda profesional, por favor comunícate ahora mismo con una persona de confianza cercana, un profesional de salud mental o la línea de emergencias y prevención del suicidio de tu país para recibir apoyo humano inmediato.";
    }

    private function humanizeGender(?string $gender): string
    {
        return match ($gender) {
            'mujer' => 'mujer',
            'hombre' => 'hombre',
            'no_binario' => 'no binario',
            'prefiero_no_decir' => 'prefiere no especificar',
            default => 'no especificado',
        };
    }

    private function humanizeTimeframe(?string $timeframe): string
    {
        return match ($timeframe) {
            'esta_semana' => 'esta semana',
            'menos_1_mes' => 'hace menos de 1 mes',
            '1_a_3_meses' => 'hace 1 a 3 meses',
            '3_a_6_meses' => 'hace 3 a 6 meses',
            'mas_6_meses' => 'hace más de 6 meses',
            default => 'recientemente',
        };
    }
}
