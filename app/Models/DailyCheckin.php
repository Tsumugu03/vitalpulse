<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCheckin extends Model
{
    protected $fillable = [
        'checkin_date', 'sleep_hours', 'sleep_quality', 'stress_level',
        'caffeine_cups', 'water_glasses', 'symptoms', 'notes', 'recovery_score',
    ];

    protected function casts(): array
    {
        return [
            'checkin_date' => 'date:Y-m-d',
            'sleep_hours' => 'float',
            'sleep_quality' => 'integer',
            'stress_level' => 'integer',
            'caffeine_cups' => 'integer',
            'water_glasses' => 'integer',
            'symptoms' => 'array',
            'recovery_score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Keluhan nyata (tanpa penanda "tidak_ada"). */
    public function realSymptoms(): array
    {
        return array_values(array_diff($this->symptoms ?? [], ['tidak_ada']));
    }

    /** Label keluhan untuk ditampilkan di view. */
    public function symptomLabels(): array
    {
        $labels = config('vitalpulse.symptoms');

        return array_map(fn (string $key) => $labels[$key] ?? $key, $this->realSymptoms());
    }
}
