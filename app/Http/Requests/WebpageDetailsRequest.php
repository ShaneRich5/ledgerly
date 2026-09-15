<?php

namespace App\Http\Requests;

use App\Models\Organization;
use App\Models\Webpage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebpageDetailsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Used for both creating a page and renaming an existing one: the slug
     * check ignores the current page's own row when one is being edited.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');
        $webpage = $this->route('webpage');

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('webpages', 'slug')
                    ->where('organization_id', $organization->id)
                    ->ignore($webpage instanceof Webpage ? $webpage->id : null),
            ],
        ];
    }
}
