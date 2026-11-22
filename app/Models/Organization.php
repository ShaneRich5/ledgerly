<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $phone
 * @property string|null $email
 * @property list<array{label: string, url: string}>|null $links
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'description', 'phone', 'email', 'links'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasUlids;

    /**
     * Organizations are addressed by slug so URLs stay readable and don't leak record counts.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'links' => 'array',
        ];
    }

    /**
     * The business data page blocks render, so owners never retype what they
     * already entered under details and locations.
     *
     * @return array<string, mixed>
     */
    public function toPageData(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'phone' => $this->phone,
            'email' => $this->email,
            'links' => $this->links ?? [],
            'places' => $this->places()
                ->with('openingHours')
                ->orderByDesc('is_primary')
                ->get(),
            'upcomingAppearances' => $this->appearances()->upcoming()->limit(5)->get(),
        ];
    }

    /**
     * @return HasMany<Webpage, $this>
     */
    public function webpages(): HasMany
    {
        return $this->hasMany(Webpage::class);
    }

    /**
     * The page served at the organization's bare URL, if one has been set as home yet.
     */
    public function homePage(): ?Webpage
    {
        return $this->webpages->firstWhere('is_home', true);
    }

    /**
     * @return HasMany<Place, $this>
     */
    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    /**
     * @return HasMany<Appearance, $this>
     */
    public function appearances(): HasMany
    {
        return $this->hasMany(Appearance::class);
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * The user's membership here, if they have one. Reads the loaded
     * memberships so repeated policy checks in one request share one query.
     */
    public function membershipFor(User $user): ?Membership
    {
        return $this->memberships->firstWhere('user_id', $user->id);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'memberships')
            ->withPivot('role')
            ->withTimestamps();
    }
}
