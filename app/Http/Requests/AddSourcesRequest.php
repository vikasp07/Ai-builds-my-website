<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddSourcesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:10000'],
            'links' => ['nullable', 'array', 'max:10'],
            'links.*' => ['nullable', 'url:http,https', 'max:500'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,webp,gif,txt,csv'],
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.max' => 'Each uploaded file must not exceed 15 MB.',
            'files.*.mimes' => 'Supported file types are PDF, JPG, PNG, WEBP, GIF, TXT, and CSV.',
            'links.*.url' => 'Each link must be a valid http or https URL.',
        ];
    }
}
