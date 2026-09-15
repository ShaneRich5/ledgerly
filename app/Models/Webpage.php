<?php

namespace App\Models;

use Database\Factories\WebpageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An organization's public listing page. `draft_content` is what the owner is
 * working on; `published_content` is the snapshot customers actually see.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $title
 * @property array<string, mixed>|null $draft_content
 * @property array<string, mixed>|null $published_content
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'draft_content', 'published_content', 'published_at'])]
class Webpage extends Model
{
    /** @use HasFactory<WebpageFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'draft_content' => 'array',
            'published_content' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft_content !== $this->published_content;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
