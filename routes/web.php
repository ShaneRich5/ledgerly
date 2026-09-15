<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

require __DIR__.'/organizations.php';
require __DIR__.'/settings.php';

// A business's public page lives at the root so its URL is just the slug.
// Registered last so it can never shadow an application route.
Route::get('{organization}', [PublicPageController::class, 'show'])->name('public-page.show');
