<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WebpageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The editor's document is stored as-is, so only its envelope is validated
     * here. Rendering treats unknown block types as skippable.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'draft_content' => ['required', 'array'],
            'draft_content.content' => ['required', 'array'],
            'draft_content.content.*.type' => ['required', 'string', 'max:64'],
            'draft_content.root' => ['nullable', 'array'],
        ];
    }
}
