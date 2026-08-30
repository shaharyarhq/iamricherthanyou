<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Listing;
use App\Models\Subcategory;
use App\Models\Transaction;
use App\Services\PolarService;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public ?int $categoryId = null;
    public ?int $subcategoryId = null;
    public array $bidAmounts = [];

    // Submission form state
    public bool $showSubmitForm = false;
    public ?int $submitCategoryId = null;
    public ?int $submitSubcategoryId = null;
    public string $submitName = '';
    public string $submitDesc = '';
    public string $submitUrl = '';
    public float $submitAmount = 2;

    public ?int $detailsListingId = null;

    public function openDetails(int $listingId): void
    {
        $this->detailsListingId = $listingId;
    }

    public function closeDetails(): void
    {
        $this->detailsListingId = null;
    }

    public function updatedSubmitCategoryId(): void
    {
        $this->submitSubcategoryId = null;
    }

    #[Computed]
    public function submitSubcategories()
    {
        return Subcategory::query()
            ->when($this->submitCategoryId, fn($q) => $q->where('category_id', $this->submitCategoryId))
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function detailsListing()
    {
        if (! $this->detailsListingId) {
            return null;
        }

        return Listing::with(['subcategory.category', 'transactions' => fn($q) => $q->with('payer')->latest()])
            ->find($this->detailsListingId);
    }

    public function updatedCategoryId(): void
    {
        $this->subcategoryId = null;
        // $this->resetPage();
    }

    public function updatedSubcategoryId(): void
    {
        // $this->resetPage();
    }

    public function climb(int $listingId)
    {
        $amount = (float) ($this->bidAmounts[$listingId] ?? 5);

        // Guard clause: enforce $5 absolute minimum
        if ($amount < 5) {
            $this->addError("bidAmounts.{$listingId}", "Minimum amount is $5.");
            return;
        }

        $listing = Listing::findOrFail($listingId);
        $url = app(PolarService::class)->createCheckout($listing, 'climb', $amount);
        $this->redirect($url);
    }

    public function melt(int $listingId)
    {
        $amount = (float) ($this->bidAmounts[$listingId] ?? 5);

        // Guard clause: enforce $5 absolute minimum
        if ($amount < 5) {
            $this->addError("bidAmounts.{$listingId}", "Minimum amount is $5.");
            return;
        }

        $listing = Listing::findOrFail($listingId);
        $url = app(PolarService::class)->createCheckout($listing, 'melt', $amount);
        $this->redirect($url);
    }

    // // One-click revenge: pays exactly enough to retake #1 in that
    // // listing's subcategory. Used by the "Reclaim" button on melt
    // // events in the activity feed.
    // public function reclaim(int $listingId)
    // {
    //     $listing = Listing::findOrFail($listingId);

    //     $topBid = Listing::where('subcategory_id', $listing->subcategory_id)
    //         ->max('current_bid');

    //     $needed = max(1, ($topBid - $listing->current_bid) + 1);

    //     $url = app(PolarService::class)->createCheckout($listing, 'climb', $needed);
    //     $this->redirect($url);
    // }
    public function submitListing()
    {

        $isTwitterHandle = false;

        $this->submitUrl = trim($this->submitUrl);

        if (preg_match('/^@([A-Za-z0-9_]{1,15})$/', $this->submitUrl, $matches)) {

            $handle = $matches[1];

            $this->submitUrl = 'https://x.com/' . $handle;

            $isTwitterHandle = true;
        }

        if (
            $this->submitUrl &&
            ! preg_match('/^https?:\/\//i', $this->submitUrl)
        ) {
            $this->submitUrl = 'https://' . $this->submitUrl;
        }

        $this->validate([
            'submitSubcategoryId' => 'required|exists:subcategories,id',
            'submitName'          => 'required|string|max:100',
            'submitUrl'           => 'required|url',
            'submitAmount'        => 'required|numeric|min:5',
            'submitDesc'          => 'nullable|max:255',
        ]);

        $host = strtolower(
            parse_url($this->submitUrl, PHP_URL_HOST) ?? ''
        );

        $normalizedHost = preg_replace('/^www\./', '', $host);

        $path = rtrim(
            parse_url($this->submitUrl, PHP_URL_PATH) ?? '',
            '/'
        );

        $normalizedUrl = $normalizedHost . $path;

        $duplicate = Listing::whereRaw(
            "REPLACE(REPLACE(REPLACE(LOWER(url), 'https://', ''), 'http://', ''), 'www.', '') = ?",
            [$normalizedUrl]
        )->exists();

        if ($duplicate) {

            $this->addError(
                'submitUrl',
                'That URL is already listed on the board.'
            );

            return;
        }

        $urlResult = app(PolarService::class)->createListingCheckout(
            $this->submitSubcategoryId,
            $this->submitName,
            $this->submitUrl,
            $this->submitAmount,
            $this->submitDesc
        );

        $this->redirect($urlResult);
    }

    #[Computed]
    public function categories()
    {
        return Category::with('subcategories')->get();
    }

    #[Computed]
    public function listings()
    {
        return Listing::query()
            ->with('subcategory.category')
            ->when($this->subcategoryId, fn($q) => $q->where('subcategory_id', $this->subcategoryId))
            ->when(
                !$this->subcategoryId && $this->categoryId,
                fn($q) => $q->whereHas('subcategory', fn($sq) => $sq->where('category_id', $this->categoryId))
            )
            ->orderByDesc('current_bid')
            ->paginate(15);
    }

    #[Computed]
    public function topListings()
    {
        return Listing::query()
            ->with('subcategory.category')
            ->when($this->subcategoryId, fn($q) => $q->where('subcategory_id', $this->subcategoryId))
            ->when(
                !$this->subcategoryId && $this->categoryId,
                fn($q) => $q->whereHas('subcategory', fn($sq) => $sq->where('category_id', $this->categoryId))
            )
            ->orderByDesc('current_bid')
            ->limit(3)
            ->get();
    }


    // Live activity feed — last 15 climb/melt transactions across the
    // whole board, newest first.
    #[Computed]
    public function activity()
    {
        return Transaction::with('listing')
            ->latest()
            ->limit(15)
            ->get();
    }

    #[Computed]
    public function topMelters()
    {
        return Customer::withSum(
            ['transactions as total_melted' => fn($q) => $q->where('type', 'melt')],
            'amount'
        )->having('total_melted', '>', 0)
            ->orderByDesc('total_melted')
            ->limit(10)
            ->get();
    }

    public function isSocialHandle(string $value): bool
    {
        return str_starts_with(trim($value), '@');
    }

    public function listingUrl(string $value): string
    {
        $value = trim($value);

        if ($this->isSocialHandle($value)) {
            return 'https://x.com/' . ltrim($value, '@');
        }

        return $value;
    }

    public function favicon(string $url): string
    {
        $url = trim($url);

        // Case 1: Raw @handle
        // @elonmusk -> https://unavatar.io/x/elonmusk
        if ($this->isSocialHandle($url)) {
            $username = ltrim($url, '@');

            return "https://unavatar.io/x/{$username}";
        }

        // Case 2: X.com / Twitter.com profile URL
        // https://x.com/elonmusk -> https://unavatar.io/x/elonmusk
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        if (in_array($host, [
            'x.com',
            'www.x.com',
            'twitter.com',
            'www.twitter.com',
        ], true)) {

            $path = parse_url($url, PHP_URL_PATH) ?? '';
            $username = trim($path, '/');

            // Only accept a simple X username
            if (preg_match('/^[A-Za-z0-9_]{1,15}$/', $username)) {
                return "https://unavatar.io/x/{$username}";
            }
        }

        // Case 3: Normal website -> Google favicon
        if ($host) {
            return "https://www.google.com/s2/favicons?domain={$host}&sz=128";
        }

        return '';
    }
};
