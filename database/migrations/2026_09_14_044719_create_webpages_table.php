<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webpages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('title')->nullable();
            // Exactly one page per organization is home, served at the bare
            // organization URL; the rest are served at their own slug.
            // Enforced in the controller, not the schema (see keepOnlyOneHomePage,
            // matching the same pattern already used for Place::is_primary).
            $table->boolean('is_home')->default(false);
            $table->json('draft_content')->nullable();
            $table->json('published_content')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webpages');
    }
};
