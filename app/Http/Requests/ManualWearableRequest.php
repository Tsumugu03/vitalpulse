<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ManualWearableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'record_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'steps' => ['nullable', 'required_without:avg_heart_rate', 'integer', 'between:0,100000'],
            'avg_heart_rate' => ['nullable', 'required_without:steps', 'integer', 'between:30,250'],
        ];
    }

    public function attributes(): array
    {
        return [
            'record_date' => 'tanggal',
            'steps' => 'jumlah langkah',
            'avg_heart_rate' => 'rata-rata detak jantung',
        ];
    }
}
