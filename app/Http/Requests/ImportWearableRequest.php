<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportWearableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // extensions + mimetypes: CSV sering terdeteksi sebagai text/plain.
            'csv_file' => [
                'required', 'file', 'max:5120', 'extensions:csv,txt',
                'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel',
            ],
        ];
    }

    public function attributes(): array
    {
        return ['csv_file' => 'file CSV'];
    }
}
