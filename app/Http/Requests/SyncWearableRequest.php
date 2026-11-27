<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncWearableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $metrics = ['steps', 'sleep_minutes', 'avg_heart_rate', 'spo2'];
        $needOne = fn (string $self) => 'required_without_all:'.implode(',', array_diff($metrics, [$self]));

        return [
            // "tomorrow": ponsel di WIT/WITA bisa sudah berganti hari lebih dulu dari server.
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:tomorrow'],
            'steps' => ['nullable', $needOne('steps'), 'integer', 'between:0,100000'],
            'sleep_minutes' => ['nullable', $needOne('sleep_minutes'), 'integer', 'between:0,1440'],
            'avg_heart_rate' => ['nullable', $needOne('avg_heart_rate'), 'integer', 'between:30,250'],
            'spo2' => ['nullable', $needOne('spo2'), 'numeric', 'between:50,100'],
        ];
    }
}
