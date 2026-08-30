<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Listing;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PolarWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! $this->verifySignature($request)) {
            Log::warning('Polar webhook: invalid signature');
            return response('Invalid signature', 403);
        }

        $payload = $request->json()->all();

        if (($payload['type'] ?? null) !== 'order.paid') {
            return response('ignored', 200);
        }

        $metadata = $payload['data']['metadata'] ?? [];
        $orderId = $payload['data']['id'] ?? null;
        $customerEmail = $payload['data']['customer']['email'] ?? null;
        $customerName = $payload['data']['customer']['name'] ?? null;

        if (! $orderId || ! $customerEmail) {
            Log::warning('Polar webhook: missing order id or customer email', $metadata);
            return response('missing data', 200);
        }

        // Every paying person gets a Customer row, regardless of which
        // flow they came through (bidding or submitting a new listing).

        return DB::transaction(function () use ($customerEmail, $customerName, $metadata, $orderId) {
            $customer = Customer::findOrCreateByEmail($customerEmail, $customerName);

            return match ($metadata['action'] ?? 'bid') {
                'new_listing' => $this->handleNewListing($metadata, $orderId, $customer),
                default => $this->handleBid($metadata, $orderId, $customer),
            };
        });
    }

    protected function handleNewListing(array $metadata, string $orderId, Customer $customer)
    {
        $subcategoryId = $metadata['subcategory_id'] ?? null;
        $name = $metadata['name'] ?? null;
        $url = $metadata['url'] ?? null;
        $amount = (float) ($metadata['amount'] ?? 0);
        $desc = $metadata['desc'] ?? null;

        if (! $subcategoryId || ! $name || ! $url || ! $amount) {
            Log::warning('Polar webhook: missing new_listing metadata', $metadata);
            return response('missing metadata', 200);
        }

        if (Transaction::where('stripe_payment_id', $orderId)->exists()) {
            return response('already processed', 200);
        }

        $listing = Listing::create([
            'subcategory_id' => $subcategoryId,
            'name' => $name,
            'url' => $url,
            'description' => $desc,
            'owner_email' => $customer->email,
            'current_bid' => $amount,
            'total_melted' => 0,
            'click_count' => 0,
        ]);

        Transaction::create([
            'listing_id' => $listing->id,
            'type' => 'climb',
            'amount' => $amount,
            'payer_email' => $customer->email,
            'payer_name' => $customer->name,
            'stripe_payment_id' => $orderId,
            'status' => 'completed',
        ]);

        return response('ok', 200);
    }

    protected function handleBid(array $metadata, string $orderId, Customer $customer)
    {
        $listingId = $metadata['listing_id'] ?? null;
        $type = $metadata['type'] ?? null;
        $amount = (float) ($metadata['amount'] ?? 0);

        if (! $listingId || ! $type || ! $amount) {
            Log::warning('Polar webhook: missing bid metadata', $metadata);
            return response('missing metadata', 200);
        }

        if (Transaction::where('stripe_payment_id', $orderId)->exists()) {
            return response('already processed', 200);
        }

        $listing = Listing::find($listingId);
        if (! $listing) {
            return response('listing not found', 200);
        }

        if ($type === 'climb') {
            $listing->increment('current_bid', $amount);
        } elseif ($type === 'melt') {
            $listing->update([
                'current_bid' => max(0, $listing->current_bid - $amount),
                'total_melted' => $listing->total_melted + $amount,
            ]);
        }

        Transaction::create([
            'listing_id' => $listing->id,
            'type' => $type,
            'amount' => $amount,
            'payer_email' => $customer->email,
            'payer_name' => $customer->name,
            'stripe_payment_id' => $orderId,
            'status' => 'completed',
        ]);

        return response('ok', 200);
    }

    protected function verifySignature(Request $request): bool
    {
        $secret = config('services.polar.webhook_secret');
        $webhookId = $request->header('webhook-id');
        $timestamp = $request->header('webhook-timestamp');
        $signatureHeader = $request->header('webhook-signature');

        if (! $secret || ! $webhookId || ! $timestamp || ! $signatureHeader) {
            return false;
        }

        $rawPayload = $request->getContent();
        $signedContent = "{$webhookId}.{$timestamp}.{$rawPayload}";

        $passedSignature = null;
        if (str_starts_with($signatureHeader, 'v1,')) {
            $passedSignature = substr($signatureHeader, 3);
        } else {
            foreach (explode(' ', $signatureHeader) as $part) {
                if (str_starts_with($part, 'v1,')) {
                    $passedSignature = substr($part, 3);
                    break;
                }
            }
        }

        if (! $passedSignature) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $signedContent, $secret, true));

        return hash_equals($expected, $passedSignature);
    }
}
