<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Support\Facades\Http;

class PolarService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.polar.server') === 'production'
            ? 'https://api.polar.sh/v1'
            : 'https://sandbox-api.polar.sh/v1';
    }

    public function createCheckout(Listing $listing, string $type, float $amount): string
    {
        $productId = config('services.polar.product_id');

        $response = Http::withToken(config('services.polar.access_token'))
            ->post("{$this->baseUrl}/checkouts/", [
                'products' => [$productId],
                // Ad-hoc fixed price for this specific checkout session —
                // locks the amount so no editable input shows on the checkout page.
                'prices' => [
                    $productId => [
                        [
                            'amount_type' => 'fixed',
                            'price_amount' => (int) round($amount * 100),
                            'price_currency' => 'usd',
                        ],
                    ],
                ],
                'success_url' => route('home'),
                'metadata' => [
                    'listing_id' => (string) $listing->id,
                    'type' => $type,
                    'amount' => (string) $amount,
                ],
            ])
            ->throw()
            ->json();

        return $response['url'];
    }

    public function createListingCheckout(int $subcategoryId, string $name, string $url, float $amount, string $submitDesc): string
    {
        $productId = config('services.polar.product_id');

        $response = Http::withToken(config('services.polar.access_token'))
            ->post("{$this->baseUrl}/checkouts/", [
                'products' => [$productId],
                'prices' => [$productId => [['amount_type' => 'fixed', 'price_amount' => (int) round($amount * 100), 'price_currency' => 'usd']]],
                'success_url' => route('home'),
                'metadata' => [
                    'action' => 'new_listing',
                    'subcategory_id' => (string) $subcategoryId,
                    'name' => $name,
                    'url' => $url,
                    'amount' => (string) $amount,
                    'desc' => (string) $submitDesc,
                ],
            ])
            ->throw()
            ->json();

        return $response['url'];
    }
}
