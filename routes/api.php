<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InquiryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('catalog', [CatalogController::class, 'index']);
    Route::get('catalog/{slug}', [CatalogController::class, 'show']);
    Route::get('listing-photos/{filename}', [CatalogController::class, 'listingPhoto'])
        ->where('filename', '[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)')
        ->name('listing.photo');
    Route::get('company', [CatalogController::class, 'company']);
    Route::get('company/logo', [CatalogController::class, 'logo'])->name('company.logo');
    Route::get('destinations', [CatalogController::class, 'destinations']);
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('bookings', [InquiryController::class, 'booking']);
        Route::post('contact', [InquiryController::class, 'contact']);
        Route::post('newsletter', [InquiryController::class, 'subscribe']);
    });
});
