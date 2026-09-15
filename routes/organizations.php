<?php

use App\Http\Controllers\OrganizationAppearanceController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationMembershipController;
use App\Http\Controllers\OrganizationPlaceController;
use App\Http\Controllers\OrganizationPlaceHoursController;
use App\Http\Controllers\OrganizationWebpageController;
use App\Http\Controllers\PuckAiProxyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('organizations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::get('organizations/{organization}', [OrganizationController::class, 'edit'])->name('organizations.edit');
    Route::patch('organizations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');
    Route::delete('organizations/{organization}', [OrganizationController::class, 'destroy'])->name('organizations.destroy');

    Route::get('organizations/{organization}/page', [OrganizationWebpageController::class, 'edit'])->name('organizations.page.edit');
    Route::patch('organizations/{organization}/page', [OrganizationWebpageController::class, 'update'])->name('organizations.page.update');
    Route::post('organizations/{organization}/page/publish', [OrganizationWebpageController::class, 'publish'])->name('organizations.page.publish');
    Route::delete('organizations/{organization}/page/publish', [OrganizationWebpageController::class, 'unpublish'])->name('organizations.page.unpublish');

    // The Puck AI plugin calls these from the page builder. Authenticated only,
    // so an anonymous caller cannot spend the account's AI credits.
    Route::post('api/puck/{path}', PuckAiProxyController::class)
        ->where('path', '.*')
        ->name('puck-ai.proxy');

    Route::scopeBindings()->group(function () {
        Route::get('organizations/{organization}/members', [OrganizationMembershipController::class, 'index'])->name('organizations.members.index');
        Route::post('organizations/{organization}/members', [OrganizationMembershipController::class, 'store'])->name('organizations.members.store');
        Route::patch('organizations/{organization}/members/{membership}', [OrganizationMembershipController::class, 'update'])->name('organizations.members.update');
        Route::delete('organizations/{organization}/members/{membership}', [OrganizationMembershipController::class, 'destroy'])->name('organizations.members.destroy');

        Route::get('organizations/{organization}/places', [OrganizationPlaceController::class, 'index'])->name('organizations.places.index');
        Route::post('organizations/{organization}/places', [OrganizationPlaceController::class, 'store'])->name('organizations.places.store');
        Route::patch('organizations/{organization}/places/{place}', [OrganizationPlaceController::class, 'update'])->name('organizations.places.update');
        Route::delete('organizations/{organization}/places/{place}', [OrganizationPlaceController::class, 'destroy'])->name('organizations.places.destroy');

        Route::get('organizations/{organization}/places/{place}/hours', [OrganizationPlaceHoursController::class, 'edit'])->name('organizations.places.hours.edit');
        Route::put('organizations/{organization}/places/{place}/hours', [OrganizationPlaceHoursController::class, 'update'])->name('organizations.places.hours.update');

        Route::get('organizations/{organization}/appearances', [OrganizationAppearanceController::class, 'index'])->name('organizations.appearances.index');
        Route::post('organizations/{organization}/appearances', [OrganizationAppearanceController::class, 'store'])->name('organizations.appearances.store');
        Route::patch('organizations/{organization}/appearances/{appearance}', [OrganizationAppearanceController::class, 'update'])->name('organizations.appearances.update');
        Route::delete('organizations/{organization}/appearances/{appearance}', [OrganizationAppearanceController::class, 'destroy'])->name('organizations.appearances.destroy');
    });
});
