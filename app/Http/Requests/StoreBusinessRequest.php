<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'google_listing_url' => ['nullable', 'url:http,https', 'max:500'],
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
            'google_listing_url.url' => 'The Google Business listing must be a valid http or https URL.',
        ];
    }
}
