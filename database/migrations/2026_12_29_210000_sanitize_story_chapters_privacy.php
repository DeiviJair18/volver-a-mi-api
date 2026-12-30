<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('story_chapters')) {
            return;
        }

        $chapters = DB::table('story_chapters')->get(['id', 'title', 'content', 'highlight_quote']);

        foreach ($chapters as $chapter) {
            $title = is_string($chapter->title) ? $this->sanitizeText($chapter->title) : $chapter->title;
            $content = is_string($chapter->content) ? $this->sanitizeText($chapter->content) : $chapter->content;
            $quote = is_string($chapter->highlight_quote) ? $this->sanitizeText($chapter->highlight_quote) : $chapter->highlight_quote;

            if (
                $title !== $chapter->title
                || $content !== $chapter->content
                || $quote !== $chapter->highlight_quote
            ) {
                DB::table('story_chapters')
                    ->where('id', $chapter->id)
                    ->update([
                        'title' => $title,
                        'content' => $content,
                        'highlight_quote' => $quote,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Data privacy sanitization migration is intentionally irreversible.
    }

    private function sanitizeText(string $text): string
    {
        $updated = preg_replace(
            [
                // Remove specific Discord nickname sentence cleanly
                '/\s*Su nombre en Discord era\s+Camotito\.?\s*/iu',
                // Replace FiveM Roleplay / FiveM references with natural phrasing
                '/\bpor el entorno de FiveM Roleplay\b/iu',
                '/\ben FiveM Roleplay\b/iu',
                '/\bFiveM Roleplay\b/iu',
                '/\bFiveM\b/iu',
                // Remove any standalone mention of Camotito
                '/\bCamotito\b/iu',
                // Remove mother's proper name if still present in production DB
                '/\bhabl[eé] con mi mam[aá],\s*Sheyla\b/iu',
                '/\bSheyla\b/iu',
            ],
            [
                ' ',
                'en un juego',
                'en un juego',
                'un juego',
                'un juego',
                '***',
                'hablé con mi mamá',
                'mi mamá',
            ],
            $text,
        ) ?? $text;

        // Clean up duplicate spaces without altering paragraph newlines
        $updated = preg_replace('/[ \t]{2,}/', ' ', $updated) ?? $updated;
        $updated = preg_replace('/ ([.,;:!?])/', '$1', $updated) ?? $updated;

        return trim($updated);
    }
};
