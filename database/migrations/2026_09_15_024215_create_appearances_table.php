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
        Schema::create('appearances', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            // Nullable and set-null-on-delete: a one-off appearance often has no
            // matching entry in `places` at all (a single street festival), and
            // removing a place later shouldn't erase the historical appearance.
            $table->foreignUlid('place_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location_name')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appearances');
    }
};
