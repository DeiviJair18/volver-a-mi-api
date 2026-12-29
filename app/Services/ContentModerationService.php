<?php

namespace App\Services;

class ContentModerationService
{
    public const BLOCKED_MESSAGE = 'Este espacio es de apoyo. Por favor evita insultos o mensajes hirientes.';

    /**
     * Términos normalizados (sin tildes, minúsculas, letras repetidas colapsadas).
     * Se evalúan con límites de palabra para evitar falsos positivos (ej. "computadora", "reputación").
     *
     * @var array<int, string>
     */
    private const BLOCKED_WORDS = [
        'pndjo',
        'pndja',
        'pndj',
        'pendejo',
        'pendeja',
        'pendejos',
        'pendejas',
        'imbecil',
        'imbeciles',
        'idiota',
        'idiotas',
        'estupido',
        'estupida',
        'estupidos',
        'estupidas',
        'hdp',
        'hdpta',
        'ctm',
        'ptm',
        'mrd',
        'mrda',
        'mierda',
        'mierdas',
        'puta',
        'putas',
        'puto',
        'putos',
        'putazo',
        'maricon',
        'maricones',
        'marica',
        'maricas',
        'webon',
        'webona',
        'webones',
        'huevon',
        'huevona',
        'huevones',
        'cojudo',
        'cojuda',
        'cojudos',
        'cojudas',
        'conchatumadre',
        'conchetumadre',
        'conchesumadre',
        'matate',
        'suicidate',
        'culero',
        'culera',
        'culeros',
        'malparido',
        'malparida',
        'malparidos',
        'cabron',
        'cabrona',
        'cabrones',
        'verga',
        'vergas',
        'zorra',
        'zorras',
        'perra',
        'perras',
        'tarado',
        'tarada',
        'retrasado',
        'retrasada',
        'baboso',
        'babosa',
        'gilipollas',
        'pelotudo',
        'pelotuda',
        'boludo',
        'boluda',
        'chinga',
        'chingada',
        'chingado',
        'jodete',
        'escoria',
        'bastardo',
        'bastarda',
    ];

    /**
     * Frases ofensivas o dañinas de varias palabras (normalizadas).
     *
     * @var array<int, string>
     */
    private const BLOCKED_PHRASES = [
        'hijo de puta',
        'hija de puta',
        'hijos de puta',
        'concha tu madre',
        'concha de tu madre',
        'vete a la mierda',
        'andate a la mierda',
        'ojala te mueras',
        'deberias morirte',
        'basura humana',
        'vales verga',
        'me das asco',
    ];

    public function isInappropriate(?string ...$texts): bool
    {
        foreach ($texts as $text) {
            if ($text === null || trim($text) === '') {
                continue;
            }

            if ($this->containsToxicContent($text)) {
                return true;
            }
        }

        return false;
    }

    public function normalize(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');

        $deaccented = strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);

        // Replace common leetspeak substitutions
        $leetDecoded = strtr($deaccented, [
            '0' => 'o',
            '1' => 'i',
            '3' => 'e',
            '4' => 'a',
            '5' => 's',
            '7' => 't',
            '@' => 'a',
            '$' => 's',
            '!' => 'i',
            '|' => 'i',
            '+' => 't',
        ]);

        // Replace punctuation/symbols with spaces and normalize whitespace
        $cleaned = preg_replace('/[^a-z\s]+/', ' ', $leetDecoded) ?? $leetDecoded;
        $cleaned = preg_replace('/\s+/', ' ', trim($cleaned)) ?? trim($cleaned);

        // Collapse repeated consecutive letters (e.g. "pndjoooo" -> "pndjo", "idiiiota" -> "idiota")
        return preg_replace('/([a-z])\1+/', '$1', $cleaned) ?? $cleaned;
    }

    private function containsToxicContent(string $rawText): bool
    {
        $normalized = $this->normalize($rawText);
        if ($normalized === '') {
            return false;
        }

        foreach (self::BLOCKED_PHRASES as $phrase) {
            $normalizedPhrase = $this->normalize($phrase);
            if ($normalizedPhrase !== '' && str_contains($normalized, $normalizedPhrase)) {
                return true;
            }
        }

        $tokens = explode(' ', $normalized);
        $blockedLookup = array_flip(array_map(
            fn (string $word): string => $this->normalize($word),
            self::BLOCKED_WORDS,
        ));

        foreach ($tokens as $token) {
            if ($token !== '' && isset($blockedLookup[$token])) {
                return true;
            }
        }

        // Also catch single-letter obfuscated words like "p e n d e j o" or "p.n.d.j.o"
        $collapsedSpaces = preg_replace('/(?<=\b[a-z])\s+(?=[a-z]\b)/', '', $normalized) ?? $normalized;
        if ($collapsedSpaces !== $normalized) {
            foreach (explode(' ', $collapsedSpaces) as $token) {
                if ($token !== '' && isset($blockedLookup[$token])) {
                    return true;
                }
            }
        }

        return false;
    }
}
