<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $symptoms = $this->input('symptoms');

        // "Tidak ada" diabaikan bila keluhan lain juga dicentang.
        if (is_array($symptoms) && count($symptoms) > 1) {
            $this->merge(['symptoms' => array_values(array_diff($symptoms, ['tidak_ada']))]);
        }
    }

    public function rules(): array
    {
        return [
            'checkin_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sleep_hours' => ['required', 'numeric', 'between:0,24'],
            'sleep_quality' => ['required', 'integer', 'between:1,5'],
            'stress_level' => ['required', 'integer', 'between:1,5'],
            'caffeine_cups' => ['required', 'integer', 'between:0,20'],
            'water_glasses' => ['required', 'integer', 'between:0,30'],
            'symptoms' => ['required', 'array', 'min:1'],
            'symptoms.*' => ['string', 'distinct', Rule::in(array_keys(config('vitalpulse.symptoms')))],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'symptoms.required' => 'Pilih minimal satu keluhan, atau "Tidak ada".',
            'checkin_date.before_or_equal' => 'Tanggal check-in tidak boleh di masa depan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'checkin_date' => 'tanggal check-in',
            'sleep_hours' => 'durasi tidur',
            'sleep_quality' => 'kualitas tidur',
            'stress_level' => 'tingkat stres',
            'caffeine_cups' => 'konsumsi kafein',
            'water_glasses' => 'konsumsi air',
            'notes' => 'catatan',
        ];
    }
}
