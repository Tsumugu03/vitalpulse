<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['message' => 'pesan'];
    }
}
