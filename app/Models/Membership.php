<?php

namespace App\Models;

use App\Enums\MembershipRole;
use App\Enums\Permission;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Links a user to an organization they can manage.
 *
 * @property string $id
 * @property string $user_id
 * @property string $organization_id
 * @property MembershipRole $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'organization_id', 'role'])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MembershipRole::class,
        ];
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->role->hasPermission($permission);
    }

    /**
     * Whether this is the only owner left, who must stay so the business is never orphaned.
     */
    public function isLastOwner(): bool
    {
        return $this->role === MembershipRole::Owner
            && $this->organization->memberships()->owners()->count() === 1;
    }

    /**
     * @param  Builder<Membership>  $query
     * @return Builder<Membership>
     */
    #[Scope]
    protected function owners(Builder $query): Builder
    {
        return $query->where('role', MembershipRole::Owner);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
