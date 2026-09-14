<?php

namespace App\Http\Requests;

use App\Enums\MembershipRole;
use App\Models\Membership;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembershipRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => [
                'required',
                Rule::enum(MembershipRole::class),
                function (string $attribute, mixed $value, Closure $fail): void {
                    /** @var Membership $membership */
                    $membership = $this->route('membership');

                    if ($value === MembershipRole::Owner->value) {
                        return;
                    }

                    if ($this->wouldRemoveTheLastOwner($membership)) {
                        $fail(__('An organization must always have at least one owner.'));
                    }
                },
            ],
        ];
    }

    private function wouldRemoveTheLastOwner(Membership $membership): bool
    {
        if ($membership->role !== MembershipRole::Owner) {
            return false;
        }

        return $membership->organization->memberships()->owners()->count() === 1;
    }
}
