<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ChatMessage extends Model
{
    protected $fillable = ['role', 'content', 'source'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Markdown -> HTML yang aman: HTML mentah di-escape, dan hanya tag format
     * yang dipertahankan (tautan serta gambar dibuang).
     */
    public static function renderMarkdown(string $content): string
    {
        $html = Str::markdown($content, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);

        return trim(strip_tags($html, '<p><br><strong><em><ul><ol><li><h3><h4><code><pre><blockquote>'));
    }
}
