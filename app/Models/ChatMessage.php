<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['role', 'content', 'source'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
