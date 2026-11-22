<?php

namespace App\Http\Requests;

use App\Concerns\MembershipRoleValidationRules;
use App\Enums\MembershipRole;
use App\Models\Membership;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMembershipRequest extends FormRequest
{
    use MembershipRoleValidationRules;

    /**
     * Checked here rather than in the controller so that someone without
     * access is refused before the role rules, which depend on their access, run.
     */
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('membership'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => [
                ...$this->assignableRoleRules(),
                function (string $attribute, mixed $value, Closure $fail): void {
                    /** @var Membership $membership */
                    $membership = $this->route('membership');

                    if ($value !== MembershipRole::Owner->value && $membership->isLastOwner()) {
                        $fail(__('An organization must always have at least one owner.'));
                    }
                },
            ],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->assignableRoleMessages();
    }
}
