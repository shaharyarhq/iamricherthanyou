<?php

namespace App\Http\Controllers;

use App\Models\Listing;

class ListingClickController extends Controller
{
    public function __invoke(Listing $listing)
    {
        $key = "click:{$listing->id}:" . request()->ip();

        if (! cache()->has($key)) {
            $listing->increment('click_count');
            cache()->put($key, true, now()->addMinutes(30));
        }

        return redirect()->away($listing->url);
    }
}
