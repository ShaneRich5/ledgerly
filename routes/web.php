<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

require __DIR__.'/organizations.php';
require __DIR__.'/settings.php';

// A business's public pages live at the root so their URLs are just the
// slug. Registered last so they can never shadow an application route.
// Throttled per IP because anyone can request them without signing in.
Route::middleware('throttle:public-pages')->group(function (): void {
    Route::get('{organization}', [PublicPageController::class, 'show'])->name('public-page.show');
    Route::get('{organization}/{slug}', [PublicPageController::class, 'showPage'])->name('public-page.show-page');
});
