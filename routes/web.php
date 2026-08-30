<?php

declare(strict_types=1);

use App\Http\Controllers\ListingClickController;
use App\Http\Controllers\PolarWebhookController;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::post('/webhooks/polar', PolarWebhookController::class);

Route::get('/p/{slug}', function (string $slug) {
    $customer = Customer::where('slug', $slug)->firstOrFail();
    // return view('profile', [
    //     'customer' => $customer,
    //     'listings' => $customer->listings,
    //     'climbed' => $customer->transactions()->where('type', 'climb')->sum('amount'),
    //     'melted' => $customer->transactions()->where('type', 'melt')->sum('amount'),
    // ]);
})->name('profile');

Route::get('/l/{listing}', ListingClickController::class)->name('listing.go');
