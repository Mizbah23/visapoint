<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function (): void {
    Route::get('login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('login', [AdminController::class, 'login'])->middleware('throttle:5,1')->name('admin.login');
    Route::middleware(['auth', 'can:manage-travel'])->name('admin.')->group(function (): void {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('logout', [AdminController::class, 'logout'])->name('logout');
        Route::get('listings/create', [AdminController::class, 'listingForm'])->name('listings.create');
        Route::post('listings', [AdminController::class, 'saveListing'])->name('listings.store');
        Route::get('listings/{listing}/edit', [AdminController::class, 'listingForm'])->whereNumber('listing')->name('listings.edit');
        Route::put('listings/{listing}', [AdminController::class, 'saveListing'])->whereNumber('listing')->name('listings.update');
        Route::delete('listings/{listing}', [AdminController::class, 'deleteListing'])->whereNumber('listing')->name('listings.destroy');
        Route::get('destinations', [AdminController::class, 'destinations'])->name('destinations.index');
        Route::get('destinations/create', [AdminController::class, 'destinationForm'])->name('destinations.create');
        Route::post('destinations', [AdminController::class, 'saveDestination'])->name('destinations.store');
        Route::get('destinations/{destination}/edit', [AdminController::class, 'destinationForm'])->whereNumber('destination')->name('destinations.edit');
        Route::put('destinations/{destination}', [AdminController::class, 'saveDestination'])->whereNumber('destination')->name('destinations.update');
        Route::delete('destinations/{destination}', [AdminController::class, 'deleteDestination'])->whereNumber('destination')->name('destinations.destroy');
        Route::get('company', [AdminController::class, 'companyForm'])->name('company');
        Route::put('company', [AdminController::class, 'saveCompany'])->name('company.update');
    });
});

Route::view('/{path?}', 'travel')->where('path', '(?!(?:api|admin)(?:/|$)).*')->name('travel');
