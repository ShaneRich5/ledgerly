<?php

namespace App\Http\Requests;

use App\Models\Organization;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AppearanceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        return [
            'place_id' => [
                'nullable',
                Rule::exists('places', 'id')->where('organization_id', $organization->id),
            ],
            'location_name' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * `nullable` stops a closure rule from running once the value is null, so
     * this cross-field check runs after validation instead: an appearance
     * needs somewhere to say it's happening, whether that's a named location
     * or one of the business's own places.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (blank($this->input('location_name')) && blank($this->input('place_id'))) {
                $validator->errors()->add(
                    'location_name',
                    __('Describe where you\'ll be, or choose one of your locations.'),
                );
            }
        });
    }
}
