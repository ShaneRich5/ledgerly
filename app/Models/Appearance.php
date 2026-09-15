<?php

namespace App\Models;

use Database\Factories\AppearanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A one-off, dated appearance — the county fair this weekend, a different
 * street festival next weekend. This is distinct from `Place`'s recurring
 * weekly `OpeningHour`s, which fit a fixed address or a standing weekly stall
 * but not a business that trades from a different place every time.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $place_id
 * @property string|null $location_name
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'place_id', 'location_name', 'starts_at', 'ends_at', 'notes'])]
class Appearance extends Model
{
    /** @use HasFactory<AppearanceFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * Where this appearance shows up, falling back to the linked place's name
     * when the appearance doesn't describe its own location.
     */
    public function locationLabel(): ?string
    {
        return $this->location_name ?? $this->place?->name;
    }

    /**
     * @param  Builder<Appearance>  $query
     * @return Builder<Appearance>
     */
    #[Scope]
    protected function upcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now())->orderBy('starts_at');
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<Place, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
