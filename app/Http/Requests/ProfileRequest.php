<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'age' => ['nullable', 'integer', 'between:15,80'],
            'faculty' => ['nullable', 'string', 'max:100'],
            'study_program' => ['nullable', 'string', 'max:100'],
            'target_sleep_hours' => ['required', 'numeric', 'between:4,12'],
            'target_steps' => ['required', 'integer', 'between:1000,50000'],
            'medical_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'age' => 'usia',
            'faculty' => 'fakultas',
            'study_program' => 'program studi',
            'target_sleep_hours' => 'target jam tidur',
            'target_steps' => 'target langkah',
            'medical_notes' => 'riwayat kondisi',
        ];
    }
}
