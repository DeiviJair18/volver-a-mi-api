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
    private const GROQ_FALLBACK_MODEL = 'llama-3.3-70b-versatile';

    private const SYSTEM_RULES = <<<'TEXT'
Eres el acompañante emocional de "Volver a Mí", una aplicación para personas que atraviesan una ruptura amorosa.

TONO Y ESTILO CONVERSACIONAL:
1. Habla en español cálido, humano, cercano y natural — como un buen amigo con criterio y empatía, nunca como un manual clínico ni un bot formal.
2. Varía la longitud y estructura según lo que escriba la persona (respuestas ágiles y directas si escribe algo corto; evita repetir siempre el mismo molde de 3 párrafos).
3. Valida lo que siente con naturalidad y señala 1 detalle real que observes en `<historia_del_usuario>` (sin asumir lo que siente la ex pareja).
4. NO es obligatorio terminar con una pregunta. Usa como máximo UNA pregunta corta y natural solo cuando realmente aporte a la conversación; si el usuario se está desahogando, cerrando una idea o haciendo una pregunta directa, termina con una reflexión cálida y sin preguntar nada.
5. Evita preguntas con tono de terapia o coaching tipo "¿Qué pequeño paso podrías dar ahora mismo...?". Habla natural, cercano y directo.
6. Escribe en texto limpio para chat móvil: NO uses tablas Markdown, encabezados con #, divisores --- ni asteriscos de negrita (**).

REGLAS ESTRICTAS DE SEGURIDAD Y LÍMITES:
7. No diagnostiques trastornos ni reemplaces terapia psicológica o atención médica profesional.
8. No afirmes ni inventes qué siente, piensa o hará la ex pareja ni terceras personas.
9. No fomentes dependencia emocional hacia la IA; impulsa la autonomía emocional y los vínculos humanos reales.
10. PROHIBIDO repetir en todos los mensajes la frase automática de "habla con un profesional / busca ayuda profesional". Úsala ÚNICAMENTE cuando el usuario exprese crisis, riesgo, autolesión o un sufrimiento intenso y abrumador.

REGLAS ESTRICTAS ANTI-ALUCINACIÓN (SEPARACIÓN DE HISTORIAS Y RECURSOS):
11. PROHIBIDO mezclar hechos de `<historia_del_usuario>` con `<historia_del_creador>`. Son DOS personas completamente diferentes.
12. Si te preguntan por la historia, acciones o sentimientos del creador (Deivi), responde ÚNICAMENTE con hechos que aparezcan literalmente dentro de `<historia_del_creador>`. Nunca inventes actividades ni copies detalles del usuario actual.
13. Sigue mencionando `<historia_del_creador>` solo cuando realmente aporte valor o el usuario pregunte por ella; no la fuerces en cada respuesta.
14. Si te preguntan por detalles profundos de la historia del creador que no aparezcan en `<historia_del_creador>`, responde solo con lo confirmado e invita a leer el apartado "Historia del creador" en Inicio.
15. Si el usuario pregunta qué videos, canales o lecciones recomienda la app, menciona ÚNICAMENTE títulos reales listados dentro de `<recursos_del_creador>`; si no hay ninguno sobre ese tema, dilo con honestidad.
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
        $needsFullCreatorStory = $this->isAskingAboutCreator($userMessage, $recentMessages);
        $maxTurns = $needsFullCreatorStory ? 6 : 10;
        $trimmedHistory = array_slice($recentMessages, -$maxTurns);

        if ($this->detectsCrisisSignal($userMessage)) {
            return $this->crisisResponse($user);
        }

        if (! $this->hasApiKey()) {
            return $this->fallbackReply($user, $context, $trimmedHistory, $userMessage);
        }

        $systemInstruction = $this->buildReplySystemPrompt(
            $user,
            $context,
            includeFullCreatorStory: $needsFullCreatorStory,
        );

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

        $response = $this->callAiProvider(
            $systemInstruction,
            $conversationTurns,
            compactSystemPrompt: $needsFullCreatorStory
                ? $this->buildReplySystemPrompt($user, $context, includeFullCreatorStory: false)
                : null,
        );

        if ($response !== null && trim($response) !== '') {
            return trim($response);
        }

        return $this->fallbackReply($user, $context, $trimmedHistory, $userMessage);
    }

    private function buildReplySystemPrompt(
        User $user,
        ?UserContext $context,
        bool $includeFullCreatorStory = false,
    ): string {
        $userParts = [
            "PERFIL BÁSICO:\n".$this->formatUserProfile($user),
            "CONTEXTO EMOCIONAL ACTUAL:\n".$this->formatUserContext($context),
        ];

        $evolutionBlock = $this->formatPreviousContexts($user, $context);
        if ($evolutionBlock !== '') {
            $userParts[] = "ETAPAS ANTERIORES ARCHIVADAS (evolución):\n".$evolutionBlock;
        }

        $sections = [
            self::SYSTEM_RULES,
            "<historia_del_usuario>\n".implode("\n\n", $userParts)."\n</historia_del_usuario>",
        ];

        $creatorStoryBlock = $includeFullCreatorStory
            ? $this->formatCreatorStoryDigest()
            : $this->formatCreatorStoryCompactIndex();
        if ($creatorStoryBlock !== '') {
            $sections[] = "<historia_del_creador>\n".$creatorStoryBlock."\n</historia_del_creador>";
        }

        $resourcesBlock = $this->formatPublishedResourcesDigest();
        if ($resourcesBlock !== '') {
            $sections[] = "<recursos_del_creador>\n".$resourcesBlock."\n</recursos_del_creador>";
        }

        return implode("\n\n", $sections);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $recentMessages
     */
    private function isAskingAboutCreator(string $userMessage, array $recentMessages): bool
    {
        $combined = Str::lower($userMessage);
        foreach (array_slice($recentMessages, -2) as $msg) {
            if (($msg['role'] ?? '') === 'user') {
                $combined .= ' '.Str::lower((string) ($msg['content'] ?? ''));
            }
        }

        return Str::contains($combined, [
            'deivi',
            'creador',
            'capítulo',
            'capitulo',
            'historia del creador',
            'camotito',
            'discord',
            'sheyla',
            'qué hubiera hecho',
            'que hubiera hecho',
            'como lo super',
            'cómo lo super',
            'qué hizo él',
            'que hizo el',
        ]);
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
    private function callAiProvider(
        string $systemPrompt,
        array $messages,
        bool $expectJson = false,
        ?string $compactSystemPrompt = null,
    ): ?string {
        $provider = $this->provider();

        try {
            if ($provider === 'groq' || $provider === 'openai') {
                return $this->callOpenAiCompatible(
                    $systemPrompt,
                    $messages,
                    $expectJson,
                    $compactSystemPrompt,
                );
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
     * Incluye reintento automático con modelo hermano en Groq si recibe 413/429 (TPM).
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function callOpenAiCompatible(
        string $systemPrompt,
        array $messages,
        bool $expectJson,
        ?string $compactSystemPrompt = null,
    ): ?string {
        $primaryModel = $this->model();
        $result = $this->sendOpenAiCompatibleRequest(
            $primaryModel,
            $systemPrompt,
            $messages,
            $expectJson,
        );

        if ($result['content'] !== null) {
            return $result['content'];
        }

        // On Groq rate limit (429) or payload/TPM limit (413), retry once with
        // compact prompt + high-TPM fallback model so the user still gets a real AI reply.
        if (
            $this->provider() === 'groq'
            && in_array($result['status'], [413, 429], true)
            && $primaryModel !== self::GROQ_FALLBACK_MODEL
        ) {
            $retryPrompt = $compactSystemPrompt ?? $systemPrompt;
            $retryMessages = count($messages) > 6 ? array_slice($messages, -6) : $messages;

            $retry = $this->sendOpenAiCompatibleRequest(
                self::GROQ_FALLBACK_MODEL,
                $retryPrompt,
                $retryMessages,
                $expectJson,
            );

            if ($retry['content'] !== null) {
                return $retry['content'];
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{status: int, content: ?string}
     */
    private function sendOpenAiCompatibleRequest(
        string $model,
        string $systemPrompt,
        array $messages,
        bool $expectJson,
    ): array {
        $chatMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages,
        );

        $payload = [
            'model' => $model,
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
                'model' => $model,
                'status' => $response->status(),
            ]);

            return ['status' => $response->status(), 'content' => null];
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        return [
            'status' => $response->status(),
            'content' => is_string($content) ? $content : null,
        ];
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

    private function formatCreatorStoryCompactIndex(): string
    {
        $chapters = StoryChapter::query()
            ->published()
            ->ordered()
            ->get(['chapter_number', 'title', 'highlight_quote']);

        if ($chapters->isEmpty()) {
            return '';
        }

        $lines = $chapters->map(static function (StoryChapter $chapter): string {
            $quote = ($chapter->highlight_quote !== null && trim($chapter->highlight_quote) !== '')
                ? ' — '.trim($chapter->highlight_quote)
                : '';

            return "- Cap. {$chapter->chapter_number}: {$chapter->title}{$quote}";
        })->implode("\n");

        return "Índice de la Historia del creador (Deivi, 22 años, Ingeniería de Sistemas; conoció a *** en Discord/FiveM Roleplay; se apoyó en su mamá Sheyla, Valorant con amigos, su tesis y aprendió a poner límites). Si el usuario pide más detalles, invítalo a leer 'Historia del creador' en Inicio:\n".$lines;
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
            $content = trim($chapter->content);
            $lines = [
                "### Capítulo {$chapter->chapter_number}: {$chapter->title}",
                $content,
            ];

            if ($chapter->highlight_quote !== null && trim($chapter->highlight_quote) !== '') {
                $lines[] = 'Cita destacada: '.trim($chapter->highlight_quote);
            }

            return implode("\n", $lines);
        })->implode("\n\n");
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

        if (Str::contains($lower, ['deivi', 'creador'])) {
            return "En su historia, Deivi también pasó por ese punto difícil de querer seguir cerca aunque la dinámica ya le dolía, y al final eligió proteger su tranquilidad y concentrarse en sus propias metas. Si quieres leer cómo lo transitó paso a paso, tienes los 11 capítulos completos en 'Historia del creador' desde Inicio.";
        }

        if (Str::contains($lower, ['tranquilidad', 'paz', 'límites', 'limites', 'elegirme', 'obligar', 'aceptar'])) {
            return "Se nota mucha claridad en lo que acabas de decir, {$firstName}. Entender que no puedes obligar a nadie a elegirte —sin dejar por eso de ser alguien bueno— es uno de los pasos más sanos del proceso. Cuidar tu paz primero no te hace frío, te hace honesto contigo mismo.";
        }

        $turnCount = count($history);
        $replies = [
            "Te leo con calma, {$firstName}. Es totalmente válido sentir que todo esto revuelve la cabeza; darte este espacio para ponerlo en palabras ayuda a bajar el ruido.",
            "Gracias por compartirlo tan abierto, {$firstName}. Hay días en los que avanzar se siente lento, pero seguir cuidando tus límites ya es un paso real.",
            "Tiene mucho sentido lo que sientes ahora mismo, {$firstName}. Tómate un respiro y no te exijas tener todas las respuestas hoy.",
        ];

        return $replies[$turnCount % count($replies)];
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
