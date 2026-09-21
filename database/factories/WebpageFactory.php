<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Webpage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Webpage>
 */
class WebpageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'organization_id' => Organization::factory(),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'title' => $title,
            'is_home' => false,
            'draft_content' => $this->content('Welcome'),
            'published_content' => null,
            'published_at' => null,
        ];
    }

    /**
     * Indicate that this is the page served at the organization's bare URL.
     */
    public function home(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slug' => 'home',
            'is_home' => true,
        ]);
    }

    /**
     * Indicate that the page is live, with no unpublished edits.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'published_content' => $attributes['draft_content'],
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the page is live but has edits the owner has not published yet.
     */
    public function withUnpublishedChanges(): static
    {
        return $this->state(fn (array $attributes): array => [
            'draft_content' => $this->content('Now serving pastries'),
            'published_content' => $this->content('Welcome'),
            'published_at' => now(),
        ]);
    }

    /**
     * A minimal Puck document holding a single heading.
     *
     * @return array<string, mixed>
     */
    private function content(string $heading): array
    {
        return [
            'content' => [
                [
                    'type' => 'Heading',
                    'props' => ['id' => 'heading-1', 'text' => $heading],
                ],
            ],
            'root' => ['props' => []],
        ];
    }
}
