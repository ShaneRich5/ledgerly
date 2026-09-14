<?php

namespace App\Http\Requests;

use App\Enums\MembershipRole;
use App\Models\Organization;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                Rule::exists('users', 'email'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    /** @var Organization $organization */
                    $organization = $this->route('organization');

                    $alreadyAMember = $organization->memberships()
                        ->whereRelation('user', 'email', $value)
                        ->exists();

                    if ($alreadyAMember) {
                        $fail(__('That person is already a member.'));
                    }
                },
            ],
            'role' => ['required', Rule::enum(MembershipRole::class)],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.exists' => __('No account exists with that email address.'),
        ];
    }
}
