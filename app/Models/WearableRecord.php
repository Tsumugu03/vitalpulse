<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WearableRecord extends Model
{
    protected $fillable = [
        'record_date', 'steps', 'sleep_minutes', 'avg_heart_rate', 'spo2', 'source',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date:Y-m-d',
            'steps' => 'integer',
            'sleep_minutes' => 'integer',
            'avg_heart_rate' => 'integer',
            'spo2' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
