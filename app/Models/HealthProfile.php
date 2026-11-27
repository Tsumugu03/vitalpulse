<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthProfile extends Model
{
    protected $fillable = [
        'age', 'faculty', 'study_program',
        'target_sleep_hours', 'target_steps', 'medical_notes',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'target_sleep_hours' => 'float',
            'target_steps' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
