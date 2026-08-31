<div x-data="{
    statsOpen: false,
    dark: localStorage.getItem('theme') ?
        localStorage.getItem('theme') === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches
}" x-init="document.documentElement.classList.toggle('dark', dark);
$watch('dark', value => {
    document.documentElement.classList.toggle('dark', value);
    localStorage.setItem('theme', value ? 'dark' : 'light');
});" class="bg-(--bg) text-ink min-h-screen">

    <div>
        {{-- HEADER --}}
        <header class="sticky top-0 z-50 bg-(--header-bg) backdrop-blur border-b border-(--border-soft)">
            <div class="max-w-215 mx-auto px-4 h-16 flex items-center justify-between gap-4">

                <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">

                    <div class="flex flex-col gap-0.75">
                        <div class="w-4 h-1 bg-coral rounded-full"></div>
                        <div class="w-6 h-1 bg-ink rounded-full"></div>
                        <div class="w-3 h-1 bg-ink rounded-full"></div>
                    </div>

                    <span class="font-bold text-[18px] tracking-tight">
                        iamricherthan<span class="text-coral">you</span>
                    </span>

                </a>

                <div class="flex items-center gap-3">

                    <span class="text-ink font-semibold text-[13px]">
                        The Board
                    </span>

                    <button type="button"
                        class="w-7 h-7 grid place-items-center rounded-full hover:bg-(--surface-alt) transition"
                        aria-label="Search">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </button>

                    <button type="button" @click="dark = !dark"
                        class="w-7 h-7 grid place-items-center rounded-full hover:bg-(--surface-alt) transition"
                        aria-label="Toggle dark mode">
                        <i class="fa-solid text-xs" :class="dark ? 'fa-sun' : 'fa-moon'">
                        </i>
                    </button>

                </div>

            </div>
        </header>

        {{-- MAIN --}}
        <main class="max-w-260 mx-auto px-4 pt-6 pb-12" wire:poll.10s>

            {{-- LIVE STATS PILL --}}
            <div class="flex justify-center">

                <div
                    class="inline-flex items-center gap-1.5
                   bg-(--surface-alt)
                   rounded-full
                   px-3.5 py-1.5
                   text-xs">

                    <span class="w-2 h-2 bg-green-600 rounded-full animate-pulse"></span>

                    <span class="font-bold text-green-700">
                        {{ $this->listings->total() }} on the board
                    </span>

                    <span class="text-muted">
                        · ${{ number_format($this->listings->sum('current_bid'), 0) }} flexed ·
                    </span>

                    <button type="button" @click="statsOpen = true" class="font-medium hover:underline">
                        see the damage →
                    </button>

                </div>

            </div>

            {{-- HERO --}}
            <h1 class="text-center mt-6
               text-[30px] sm:text-[36px]
               font-extrabold
               tracking-tight
               flex flex-wrap
               items-center
               justify-center
               gap-2"
                x-data="{ price: {{ ($this->listings->max('current_bid') ?? 0) + 100 }} }">

                <span>
                    Think you're richer than
                </span>

                <span class="inline-flex items-center gap-1.5">

                    <button type="button" @click="price = Math.max(1, price - 100)"
                        class="w-6 h-6 rounded-full
                       bg-(--highlight-bg)
                       grid place-items-center
                       text-[10px] text-coral
                       hover:bg-(--surface-alt)
                       hover:text-coral
                       transition-all duration-150">

                        <i class="fa-solid fa-minus"></i>

                    </button>

                    <span class="text-coral" x-text="'$' + price.toLocaleString()">
                    </span>

                    <button type="button" @click="price = price + 100"
                        class="w-6 h-6 rounded-full
                       bg-(--highlight-bg)
                       grid place-items-center
                       text-[10px] text-coral
                       hover:bg-(--surface-alt)
                       hover:text-coral
                       transition-all duration-150">

                        <i class="fa-solid fa-plus"></i>

                    </button>

                </span>

                <span>?</span>

            </h1>

            <p class="text-center text-xs text-muted mt-1">
                Put your money where your ego is.
                The board decides who gets to flex.
            </p>

            {{-- INPUT BAR --}}
            <div class="mt-7 flex flex-col sm:flex-row gap-2">

                {{-- URL --}}
                <div
                    class="flex-1 flex items-center
                   bg-(--surface)
                   border border-(--border-soft)
                   rounded-full
                   px-4 py-2.5
                   gap-2
                   focus-within:border-coral
                   focus-within:ring-2
                   focus-within:ring-coral/20">

                    <i class="fa-solid fa-globe text-muted text-xs"></i>

                    <input wire:model="submitUrl" placeholder="Your website, project or @handle"
                        class="flex-1 outline-none text-sm
                       placeholder:text-muted
                       bg-transparent">

                </div>

                {{-- CATEGORY + BUTTON --}}
                <div class="flex gap-2">

                    {{-- SEARCHABLE CATEGORY --}}
                    <div x-data="{
                        open: false,
                        query: '',
                        selectedId: @entangle('submitCategoryId'),
                    
                        categories: @js(
    $this->categories
        ->map(
            fn($cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
            ],
        )
        ->values(),
),
                    
                        get filtered() {
                            const q = this.query.toLowerCase().trim();
                    
                            return this.categories.filter(cat =>
                                cat.name.toLowerCase().includes(q)
                            );
                        },
                    
                        get selectedLabel() {
                            const cat = this.categories.find(
                                cat => cat.id == this.selectedId
                            );
                    
                            return cat ? cat.name : '';
                        },
                    
                        selectCategory(cat) {
                            this.selectedId = cat.id;
                            this.query = '';
                            this.open = false;
                        },
                    
                        clearSelection() {
                            this.selectedId = null;
                            this.query = '';
                            this.open = false;
                        },
                    
                        openDropdown() {
                            this.open = true;
                            this.query = '';
                        }
                    }" class="relative flex-1 sm:w-55" @click.outside="open = false">

                        <div class="relative">

                            <i
                                class="fa-solid fa-layer-group
                               absolute left-3.5 top-1/2
                               -translate-y-1/2
                               text-muted text-[11px]
                               pointer-events-none">
                            </i>

                            <input type="text" x-model="query" @focus="openDropdown()" @click="openDropdown()"
                                @keydown.escape="open = false" :placeholder="selectedLabel || 'Pick your battlefield'"
                                class="w-full
                               bg-(--surface)
                               border border-(--border-soft)
                               rounded-full
                               pl-9 pr-9
                               py-2.75
                               text-sm
                               text-ink
                               placeholder:text-muted
                               outline-none
                               focus:border-coral
                               focus:ring-2
                               focus:ring-coral/20
                               transition">

                            <button type="button" @click.stop="open ? open = false : openDropdown()"
                                class="absolute right-3 top-1/2
                               -translate-y-1/2
                               text-muted
                               hover:text-ink
                               transition">

                                <i class="fa-solid text-[10px]"
                                    :class="open
                                        ?
                                        'fa-chevron-up' :
                                        'fa-chevron-down'">
                                </i>

                            </button>

                        </div>


                        {{-- CATEGORY DROPDOWN --}}
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="absolute z-40 mt-1.5 w-full
                           bg-(--surface)
                           border border-(--border-peach)
                           rounded-xl
                           shadow-xl
                           overflow-hidden">

                            <button type="button" x-show="selectedId" @click="clearSelection()"
                                class="w-full text-left
                               px-3.5 py-2.5
                               text-sm text-muted
                               hover:bg-(--surface-alt)
                               border-b border-(--border-soft)
                               transition">

                                <i class="fa-solid fa-xmark mr-1.5"></i>

                                Clear selection

                            </button>


                            <div class="max-h-48 overflow-y-auto dropdown-scroll">

                                <template x-if="filtered.length === 0">

                                    <p class="px-3.5 py-3 text-sm text-muted">
                                        No battlefields found.
                                    </p>

                                </template>


                                <template x-for="cat in filtered" :key="cat.id">

                                    <button type="button" @click="selectCategory(cat)"
                                        class="w-full text-left
                                       px-3.5 py-2.5
                                       text-sm font-medium
                                       hover:bg-(--surface-alt)
                                       transition
                                       flex items-center gap-2.5">

                                        <span
                                            class="w-7 h-7 rounded-lg
                                           bg-(--highlight-bg)
                                           text-coral
                                           grid place-items-center
                                           shrink-0">

                                            <i class="fa-solid fa-layer-group text-[10px]"></i>

                                        </span>

                                        <span class="flex-1 truncate" x-text="cat.name">
                                        </span>

                                        <i x-show="selectedId == cat.id"
                                            class="fa-solid fa-check text-coral text-[10px]">
                                        </i>

                                    </button>

                                </template>

                            </div>

                        </div>

                    </div>

                    {{-- GET ON BOARD --}}
                    <button type="button" wire:click="$set('showSubmitForm', true)"
                        class="bg-(--highlight-bg)
                       hover:bg-coral!
                       text-coral
                       hover:text-white!
                       font-semibold
                       px-6
                       rounded-full
                       text-sm
                       whitespace-nowrap
                       transition-all
                       duration-150">

                        Get on the board

                    </button>

                </div>

            </div>

            @if (session('message'))
                <p class="mt-2 text-xs text-green-600 font-medium text-center">
                    {{ session('message') }}
                </p>
            @endif

            {{-- CATEGORY PILLS --}}
            <div x-data="{
                scrollLeft() {
                        this.$refs.categoryScroller.scrollBy({
                            left: -300,
                            behavior: 'smooth'
                        });
                    },
            
                    scrollRight() {
                        this.$refs.categoryScroller.scrollBy({
                            left: 300,
                            behavior: 'smooth'
                        });
                    }
            }" class="mt-5 relative">

                {{-- LEFT FADE --}}
                <div
                    class="absolute left-0 top-0 bottom-1 w-12 z-[5]
                   pointer-events-none
                   bg-gradient-to-r
                   from-(--bg)
                   to-transparent">
                </div>

                {{-- RIGHT FADE --}}
                <div
                    class="absolute right-0 top-0 bottom-1 w-12 z-[5]
                   pointer-events-none
                   bg-gradient-to-l
                   from-(--bg)
                   to-transparent">
                </div>


                {{-- LEFT ARROW --}}
                <button type="button" @click="scrollLeft()"
                    class="absolute left-0 top-1/2
                   -translate-y-1/2 z-10
                   w-8 h-8 rounded-full
                   bg-(--surface)
                   border border-(--border-soft)
                   text-muted shadow-sm
                   grid place-items-center
                   hover:bg-(--surface-alt)
                   hover:text-ink
                   transition"
                    aria-label="Scroll categories left">

                    <i class="fa-solid fa-chevron-left text-[10px]"></i>

                </button>


                {{-- CATEGORY SCROLLER --}}
                <div x-ref="categoryScroller"
                    class="flex items-center gap-2
                   overflow-x-auto
                   scroll-hide
                   pb-1 px-10">

                    <button type="button" wire:click="$set('categoryId', null)"
                        class="whitespace-nowrap
                       px-3.5 py-1.5
                       rounded-full
                       text-xs font-semibold
                       flex items-center gap-1.5
                       shrink-0
                       {{ !$categoryId
                           ? 'bg-coral text-white'
                           : 'bg-(--surface) border border-transparent hover:border-(--border-soft)' }}">

                        <i class="fa-solid fa-table-cells text-[10px]"></i>

                        Everything

                    </button>


                    @foreach ($this->categories as $cat)
                        <button type="button" wire:click="$set('categoryId', {{ $cat->id }})"
                            class="whitespace-nowrap
                           px-3 py-1.5
                           rounded-full
                           text-xs font-semibold
                           flex items-center gap-1
                           shrink-0
                           {{ $categoryId === $cat->id
                               ? 'bg-coral text-white'
                               : 'bg-(--surface) border border-transparent hover:border-(--border-soft)' }}">

                            <x-filament::icon :icon="$cat->icon ?? 'heroicon-o-squares-2x2'"
                                class="w-3.5 h-3.5
                            {{ $categoryId === $cat->id ? 'text-white' : 'text-muted' }}" />

                            {{ $cat->name }}

                        </button>
                    @endforeach

                </div>


                {{-- RIGHT ARROW --}}
                <button type="button" @click="scrollRight()"
                    class="absolute right-0 top-1/2
                   -translate-y-1/2 z-10
                   w-8 h-8 rounded-full
                   bg-(--surface)
                   border border-(--border-soft)
                   text-muted shadow-sm
                   grid place-items-center
                   hover:bg-(--surface-alt)
                   hover:text-ink
                   transition"
                    aria-label="Scroll categories right">

                    <i class="fa-solid fa-chevron-right text-[10px]"></i>

                </button>

            </div>

            {{-- SUBCATEGORY PILLS --}}
            @if ($categoryId)

                @php
                    $selectedCategory = $this->categories->firstWhere('id', $categoryId);
                @endphp

                @if ($selectedCategory)

                    <div x-data="{
                        scrollLeft() {
                                this.$refs.subcategoryScroller.scrollBy({
                                    left: -250,
                                    behavior: 'smooth'
                                });
                            },
                    
                            scrollRight() {
                                this.$refs.subcategoryScroller.scrollBy({
                                    left: 250,
                                    behavior: 'smooth'
                                });
                            }
                    }" class="mt-2 relative">

                        {{-- LEFT FADE --}}
                        <div
                            class="absolute left-0 top-0 bottom-1 w-10 z-[5]
                           pointer-events-none
                           bg-gradient-to-r
                           from-(--bg)
                           to-transparent">
                        </div>

                        {{-- RIGHT FADE --}}
                        <div
                            class="absolute right-0 top-0 bottom-1 w-10 z-[5]
                           pointer-events-none
                           bg-gradient-to-l
                           from-(--bg)
                           to-transparent">
                        </div>


                        {{-- LEFT ARROW --}}
                        <button type="button" @click="scrollLeft()"
                            class="absolute left-0 top-1/2
                           -translate-y-1/2 z-10
                           w-7 h-7 rounded-full
                           bg-(--surface)
                           border border-(--border-soft)
                           text-muted shadow-sm
                           grid place-items-center
                           hover:bg-(--surface-alt)
                           hover:text-ink
                           transition"
                            aria-label="Scroll boards left">

                            <i class="fa-solid fa-chevron-left text-[9px]"></i>

                        </button>


                        {{-- SUBCATEGORY SCROLLER --}}
                        <div x-ref="subcategoryScroller"
                            class="flex items-center gap-2
                           overflow-x-auto
                           scroll-hide
                           pb-1 px-9">

                            <button type="button" wire:click="$set('subcategoryId', null)"
                                class="whitespace-nowrap
                               px-3 py-1
                               rounded-full
                               text-[11px] font-semibold
                               shrink-0
                               {{ !$subcategoryId
                                   ? 'bg-coral text-white'
                                   : 'bg-(--surface) border border-(--border-soft) text-muted hover:border-coral' }}">

                                All boards

                            </button>


                            @foreach ($selectedCategory->subcategories as $sub)
                                <button type="button" wire:click="$set('subcategoryId', {{ $sub->id }})"
                                    class="whitespace-nowrap
                                   px-3 py-1
                                   rounded-full
                                   text-[11px] font-semibold
                                   shrink-0
                                   {{ $subcategoryId === $sub->id
                                       ? 'bg-coral text-white'
                                       : 'bg-(--surface) border border-(--border-soft) text-muted hover:border-coral' }}">

                                    {{ $sub->name }}

                                </button>
                            @endforeach

                        </div>


                        {{-- RIGHT ARROW --}}
                        <button type="button" @click="scrollRight()"
                            class="absolute right-0 top-1/2
                           -translate-y-1/2 z-10
                           w-7 h-7 rounded-full
                           bg-(--surface)
                           border border-(--border-soft)
                           text-muted shadow-sm
                           grid place-items-center
                           hover:bg-(--surface-alt)
                           hover:text-ink
                           transition"
                            aria-label="Scroll boards right">

                            <i class="fa-solid fa-chevron-right text-[9px]"></i>

                        </button>

                    </div>

                @endif

            @endif

            {{-- RANKED CARDS --}}
            <div id="rankList" class="mt-5 space-y-3 md:space-y-4">

                @forelse ($this->listings as $i => $listing)
                    @php
                        $rank = $i + ($this->listings->firstItem() ?? 1);

                        $host = parse_url($listing->url, PHP_URL_HOST);

                        $host = preg_replace('/^www\./i', '', $host ?? '');

                        $bidAmount = $bidAmounts[$listing->id] ?? 5;

                        $faviconUrl = $this->favicon($listing->url);
                    @endphp

                    <div wire:key="listing-{{ $listing->id }}"
                        class="group relative scroll-mt-6
                       rounded-xl md:rounded-2xl
                       border-2
                       px-3 md:px-4
                       {{ $rank === 1 ? 'bg-(--highlight-bg) border-coral' : 'bg-(--surface) border-(--border-peach)' }}
                       transition-colors duration-150">

                        {{-- MAIN CONTENT --}}
                        <div
                            class="relative z-10
                           flex items-center
                           gap-2.5 md:gap-3.5
                           py-3 md:py-3.5">

                            {{-- RANK + LOGO --}}
                            <div
                                class="flex w-10 shrink-0
                               flex-col items-center gap-1.5
                               md:w-auto
                               md:flex-row
                               md:gap-3">

                                {{-- RANK --}}
                                <span
                                    class="inline-flex
                                   min-w-7 md:min-w-10
                                   items-center justify-center
                                   rounded-full
                                   bg-coral
                                   px-1.5 md:px-2
                                   py-px md:py-0.5
                                   text-[11px] md:text-xs
                                   font-semibold
                                   text-white
                                   tabular-nums">

                                    #{{ $rank }}

                                </span>

                                {{-- LOGO --}}
                                <span
                                    class="relative
                                   flex shrink-0
                                   size-10 md:size-14
                                   overflow-hidden
                                   rounded-xl
                                   bg-(--surface)
                                   items-center justify-center">

                                    <img src="{{ $faviconUrl }}" alt="{{ $listing->name }}" loading="lazy"
                                        class="aspect-square
                                       size-8 md:size-14
                                       object-contain
                                       rounded-lg">

                                </span>

                            </div>

                            {{-- CONTENT --}}
                            <div class="min-w-0 flex-1">

                                {{-- NAME + BID --}}
                                <div class="flex items-baseline gap-2.5">

                                    <a href="{{ route('listing.go', $listing) }}" target="_blank"
                                        rel="noopener noreferrer"
                                        class="min-w-0 flex-1
                                       truncate
                                       text-[13px] md:text-sm
                                       font-bold
                                       leading-tight
                                       hover:underline">

                                        {{ $listing->name }}

                                    </a>


                                    {{-- CURRENT BID --}}
                                    <p
                                        class="shrink-0
                                       text-base md:text-lg
                                       font-extrabold
                                       leading-none
                                       tabular-nums
                                       text-coral">

                                        ${{ number_format($listing->current_bid, 0) }}

                                    </p>

                                </div>


                                {{-- DESCRIPTION --}}
                                @if (!empty($listing->description))
                                    <p
                                        class="min-w-0
                                       mt-1
                                       text-[11px] md:text-xs
                                       text-muted
                                       leading-snug
                                       line-clamp-2">

                                        {{ $listing->description }}

                                    </p>
                                @endif


                                {{-- META --}}
                                <p
                                    class="mt-1
                                   flex flex-wrap
                                   items-center
                                   gap-x-1.5
                                   gap-y-0.5
                                   text-[10px] md:text-[11px]">

                                    <span class="text-muted">
                                        {{ $listing->created_at->diffForHumans() }}
                                    </span>

                                    <span aria-hidden="true">·</span>

                                    <span class="font-medium text-muted">
                                        {{ $host }}
                                    </span>

                                    <span aria-hidden="true">·</span>

                                    <span class="text-muted tabular-nums">
                                        {{ number_format($listing->click_count ?? 0) }}
                                        clicks
                                    </span>

                                    <span aria-hidden="true">·</span>

                                    <button type="button" wire:click="openDetails({{ $listing->id }})"
                                        class="text-muted hover:text-coral transition-colors">

                                        see the beef

                                    </button>

                                </p>

                            </div>

                        </div>

                        {{-- HOVER ACTION --}}
                        <div
                            class="absolute
                           left-1/2
                           z-20
                           -translate-x-1/2
                           top-0
                           -translate-y-1/2
                           rounded-full
                           bg-coral
                           px-2
                           py-1.5
                           text-xs
                           font-bold
                           whitespace-nowrap
                           text-white
                           shadow-md
                           transition-all
                           duration-150
                           opacity-0
                           pointer-events-none
                           group-hover:opacity-100
                           group-hover:pointer-events-auto
                           group-focus-within:opacity-100
                           group-focus-within:pointer-events-auto">

                            <div class="flex items-center gap-1.5">

                                {{-- AMOUNT --}}
                                <div
                                    class="flex items-center
                                   h-8
                                   min-w-20
                                   bg-white/15
                                   border border-white/20
                                   rounded-full
                                   px-2.5
                                   gap-1
                                   focus-within:bg-white/20
                                   transition">

                                    <span class="text-sm font-bold text-white">
                                        $
                                    </span>

                                    <input type="number" min="5" step="1" placeholder="5"
                                        wire:model.blur="bidAmounts.{{ $listing->id }}" @click.stop
                                        class="w-full
                                       min-w-0
                                       bg-transparent
                                       border-0
                                       outline-none
                                       text-center
                                       text-sm
                                       font-bold
                                       text-white
                                       placeholder:text-white/60
                                       tabular-nums">

                                </div>

                                {{-- CLIMB --}}
                                <button type="button" wire:click="climb({{ $listing->id }})" @click.stop
                                    class="inline-flex
                                   items-center
                                   justify-center
                                   h-8
                                   px-3
                                   rounded-full
                                   bg-white
                                   text-green-600
                                   text-xs
                                   font-bold
                                   transition-all
                                   hover:bg-green-50">

                                    <i
                                        class="fa-solid fa-arrow-up
                                       text-[9px] mr-1.5">
                                    </i>

                                    Climb

                                </button>

                                {{-- MELT --}}
                                <button type="button" wire:click="melt({{ $listing->id }})" @click.stop
                                    class="inline-flex
                                   items-center
                                   justify-center
                                   h-8
                                   px-3
                                   rounded-full
                                   bg-white
                                   text-red-600
                                   text-xs
                                   font-bold
                                   transition-all
                                   hover:bg-red-50">

                                    <i
                                        class="fa-solid fa-arrow-down
                                       text-[9px] mr-1.5">
                                    </i>

                                    Melt

                                </button>

                            </div>

                        </div>

                        {{-- BID ERROR --}}
                        @error('bidAmounts.' . $listing->id)
                            <div
                                class="relative z-10
                               -mt-1
                               pb-2
                               text-[11px]
                               md:text-xs
                               font-medium
                               text-red-500">

                                <span class="inline-flex items-center gap-1">

                                    <i class="fa-solid fa-circle-exclamation text-[10px]">
                                    </i>

                                    {{ $message }}

                                </span>

                            </div>
                        @enderror

                    </div>


                @empty

                    <div
                        class="text-center
                       py-16
                       bg-(--bg)
                       border border-(--border-peach)
                       rounded-4xl">

                        <div class="text-4xl mb-3">
                            🏆
                        </div>

                        <p class="text-muted font-semibold">
                            Nobody's flexing here yet.
                        </p>

                        <p class="text-muted text-sm mt-1">
                            Be the first one on this board.
                        </p>

                    </div>
                @endforelse

            </div>

            {{-- PAGINATION --}}
            @if ($this->listings->hasPages())

                <div class="mt-6 flex items-center justify-center gap-2">

                    <button type="button" wire:click="previousPage" @disabled($this->listings->onFirstPage())
                        class="w-8 h-8 rounded-full
                       border border-(--border-peach)
                       flex items-center justify-center
                       text-xs
                       disabled:opacity-30
                       disabled:cursor-not-allowed
                       hover:border-coral
                       transition">

                        <i class="fa-solid fa-chevron-left text-[10px]"></i>

                    </button>


                    @foreach ($this->listings->getUrlRange(max(1, $this->listings->currentPage() - 2), min($this->listings->lastPage(), $this->listings->currentPage() + 2)) as $page => $url)
                        <button type="button" wire:click="gotoPage({{ $page }})"
                            class="w-8 h-8 rounded-full
                           text-xs font-semibold
                           transition
                           {{ $page === $this->listings->currentPage() ? 'bg-coral text-white' : 'hover:bg-(--surface-alt) text-muted' }}">

                            {{ $page }}

                        </button>
                    @endforeach


                    <button type="button" wire:click="nextPage" @disabled(!$this->listings->hasMorePages())
                        class="w-8 h-8 rounded-full
                       border border-(--border-peach)
                       flex items-center justify-center
                       text-xs
                       disabled:opacity-30
                       disabled:cursor-not-allowed
                       hover:border-coral
                       transition">

                        <i class="fa-solid fa-chevron-right text-[10px]"></i>

                    </button>

                </div>

            @endif

            {{-- TODAY'S TOP --}}
            <div class="mt-8">

                <div class="flex items-center justify-between mb-3">

                    <h2 class="font-bold text-[13px]">
                        Today's biggest flexes
                    </h2>

                </div>


                <div class="grid sm:grid-cols-3 gap-3">

                    @foreach ($this->topListings as $listing)
                        @php
                            $topFavicon = $this->favicon($listing->url);
                        @endphp

                        <div
                            class="bg-(--surface)
                           border border-(--border-peach)
                           rounded-2xl
                           p-3
                           flex gap-3
                           items-start">

                            {{-- AUTOMATIC GOOGLE FAVICON --}}
                            <img src="{{ $topFavicon }}" alt="{{ $listing->name }}" loading="lazy"
                                class="w-8 h-8
                               rounded-lg
                               object-contain
                               shrink-0">

                            <div class="min-w-0">

                                <h4 class="text-xs font-bold leading-tight">
                                    {{ $listing->name }}
                                </h4>

                                <p class="text-[11px] text-muted truncate">
                                    {{ $listing->description ?? $listing->subcategory->name }}
                                </p>

                                <span class="text-[11px] text-coral font-semibold">
                                    ${{ number_format($listing->current_bid, 2) }}
                                </span>

                            </div>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- FOOTER --}}
            <footer
                class="mt-10
               text-center
               text-[11px]
               text-muted
               border-t
               border-(--border-peach)
               pt-6">

                <p>

                    © {{ now()->year }}
                    I Am Richer Than You —

                    A completely unnecessary competition
                    about who can afford to flex the hardest.

                    <a href="#" class="underline">
                        Terms
                    </a>

                    ·

                    <a href="#" class="underline">
                        Privacy
                    </a>

                </p>

            </footer>

        </main>

        {{-- SUBMIT MODAL --}}

        @if ($showSubmitForm)
            <div x-data="{
                open: true,
            
                closeModal() {
                    this.open = false;
            
                    setTimeout(() => {
                        $wire.set('showSubmitForm', false);
                    }, 170);
                },
            
                catQuery: '',
                subQuery: '',
                catOpen: false,
                subOpen: false,
            
                categoryId: $wire.entangle('submitCategoryId'),
                subcategoryId: $wire.entangle('submitSubcategoryId'),
            
                categories: @js(
    $this->categories
        ->map(
            fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'subcategories' => $c->subcategories
                    ->map(
                        fn($s) => [
                            'id' => $s->id,
                            'name' => $s->name,
                        ],
                    )
                    ->values(),
            ],
        )
        ->values(),
),
            
                get filteredCategories() {
                    const query = this.catQuery.toLowerCase().trim();
            
                    return this.categories.filter(c =>
                        c.name.toLowerCase().includes(query)
                    );
                },
            
                get allSubcategories() {
                    if (this.categoryId) {
            
                        const cat = this.categories.find(
                            c => c.id == this.categoryId
                        );
            
                        return cat ?
                            cat.subcategories.map(s => ({
                                ...s,
                                categoryName: cat.name
                            })) : [];
                    }
            
                    return this.categories.flatMap(c =>
                        c.subcategories.map(s => ({
                            ...s,
                            categoryName: c.name
                        }))
                    );
                },
            
                get filteredSubcategories() {
                    const query = this.subQuery.toLowerCase().trim();
            
                    return this.allSubcategories.filter(s =>
                        s.name.toLowerCase().includes(query)
                    );
                },
            
                categoryLabel() {
                    const c = this.categories.find(
                        c => c.id == this.categoryId
                    );
            
                    return c ? c.name : '';
                },
            
                subcategoryLabel() {
                    const s = this.allSubcategories.find(
                        s => s.id == this.subcategoryId
                    );
            
                    return s ? s.name : '';
                },
            
                selectCategory(cat) {
            
                    this.categoryId = cat.id;
            
                    this.catQuery = cat.name;
                    this.catOpen = false;
            
                    if (
                        this.subcategoryId &&
                        !cat.subcategories.some(
                            s => s.id == this.subcategoryId
                        )
                    ) {
                        this.subcategoryId = null;
                        this.subQuery = '';
                    }
                },
            
                clearCategory() {
            
                    this.categoryId = null;
                    this.subcategoryId = null;
            
                    this.catQuery = '';
                    this.subQuery = '';
            
                    this.catOpen = false;
                    this.subOpen = false;
                },
            
                selectSubcategory(sub) {
            
                    this.subcategoryId = sub.id;
            
                    this.subQuery = sub.name;
                    this.subOpen = false;
                },
            
                openCategories() {
            
                    this.subOpen = false;
                    this.catOpen = true;
            
                    if (this.categoryId) {
                        this.catQuery = '';
                    }
                },
            
                openSubcategories() {
            
                    this.catOpen = false;
                    this.subOpen = true;
            
                    if (this.subcategoryId) {
                        this.subQuery = '';
                    }
                }
            }" x-show="open" x-cloak
                class="fixed inset-0 z-50
               flex items-center justify-center
               px-4 py-6"
                role="dialog" aria-modal="true" @keydown.escape.window="closeModal()">

                {{-- BACKDROP --}}
                <div class="absolute inset-0
                   bg-black/45
                   backdrop-blur-[2px]"
                    x-show="open" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" @click="closeModal()">
                </div>


                {{-- MODAL --}}
                <div class="relative
                   w-full max-w-md
                   max-h-[90vh]
                   overflow-y-auto
                   modal-scroll
                   bg-(--surface)
                   rounded-3xl
                   border border-(--border-peach)
                   shadow-2xl"
                    x-show="open" x-transition:enter="transition ease-out duration-170"
                    x-transition:enter-start="opacity-0 scale-[0.98] translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-[0.98] translate-y-2" @click.stop">


                    {{-- HEADER --}}
                    <div class="px-6 pt-6 pb-4">

                        <div class="flex items-start justify-between gap-4">

                            <div class="min-w-0">

                                <h3 class="font-bold text-lg leading-tight">
                                    Get yourself on the board
                                </h3>

                                <p
                                    class="text-[13px]
                                   text-muted
                                   mt-1.5
                                   leading-relaxed
                                   max-w-sm">

                                    Think you belong here?
                                    Pick your battlefield,
                                    name your flex,
                                    and put some money behind it.

                                </p>

                            </div>


                            <button type="button" @click="closeModal()"
                                class="w-8 h-8 shrink-0
                               rounded-full
                               grid place-items-center
                               text-muted
                               hover:text-ink
                               hover:bg-(--surface-alt)
                               transition"
                                aria-label="Close">

                                <i class="fa-solid fa-xmark text-sm"></i>

                            </button>

                        </div>

                    </div>


                    {{-- FORM --}}
                    <div class="px-6 pb-5">

                        <div class="space-y-4">

                            {{-- CATEGORY --}}
                            <div class="relative">

                                <label
                                    class="block text-xs
                                   font-semibold
                                   text-ink
                                   mb-1.5">

                                    Battlefield

                                </label>

                                <div class="relative">

                                    <i
                                        class="fa-solid fa-layer-group
                                       absolute left-3.5 top-1/2
                                       -translate-y-1/2
                                       text-muted text-[11px]
                                       pointer-events-none">
                                    </i>

                                    <input type="text" x-model="catQuery" @focus="openCategories()"
                                        @click="openCategories()" @keydown.escape="catOpen = false"
                                        placeholder="Pick a battlefield" class="field-input !pl-9 !pr-9">


                                    <button type="button"
                                        @click.stop="
                                    catOpen
                                        ? catOpen = false
                                        : openCategories()
                                "
                                        class="absolute right-3 top-1/2
                                       -translate-y-1/2
                                       text-muted
                                       hover:text-ink
                                       transition">

                                        <i class="fa-solid text-[10px]"
                                            :class="catOpen
                                                ?
                                                'fa-chevron-up' :
                                                'fa-chevron-down'">
                                        </i>

                                    </button>

                                </div>


                                {{-- CATEGORY DROPDOWN --}}
                                <div x-show="catOpen" x-cloak x-transition @click.outside="catOpen = false"
                                    class="absolute z-30 mt-1.5 w-full
                                   bg-(--surface)
                                   border border-(--border-peach)
                                   rounded-xl
                                   shadow-xl
                                   overflow-hidden">

                                    <div
                                        class="max-h-48
                                       overflow-y-auto
                                       dropdown-scroll">

                                        <template x-if="filteredCategories.length === 0">

                                            <p class="px-3.5 py-3 text-sm text-muted">
                                                No battlefields found.
                                            </p>

                                        </template>


                                        <template x-for="cat in filteredCategories" :key="cat.id">

                                            <button type="button" @click="selectCategory(cat)"
                                                class="w-full
                                               text-left
                                               px-3.5 py-2.5
                                               text-sm
                                               font-medium
                                               hover:bg-(--surface-alt)
                                               transition
                                               flex items-center gap-2.5">

                                                <span
                                                    class="w-7 h-7
                                                   rounded-lg
                                                   bg-(--highlight-bg)
                                                   text-coral
                                                   grid place-items-center
                                                   shrink-0">

                                                    <i class="fa-solid fa-layer-group text-[10px]">
                                                    </i>

                                                </span>

                                                <span class="flex-1 truncate" x-text="cat.name">
                                                </span>

                                                <i x-show="categoryId == cat.id"
                                                    class="fa-solid fa-check
                                                   text-coral
                                                   text-[10px]">
                                                </i>

                                            </button>

                                        </template>

                                    </div>

                                </div>


                                @error('submitCategoryId')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- SUBCATEGORY --}}
                            <div class="relative">

                                <label
                                    class="block text-xs
                                   font-semibold
                                   text-ink
                                   mb-1.5">

                                    Board

                                </label>

                                <div class="relative">

                                    <i
                                        class="fa-solid fa-hashtag
                                       absolute left-3.5 top-1/2
                                       -translate-y-1/2
                                       text-muted text-[11px]
                                       pointer-events-none">
                                    </i>

                                    <input type="text" x-model="subQuery" @focus="openSubcategories()"
                                        @click="openSubcategories()" @keydown.escape="subOpen = false"
                                        placeholder="Pick your board" class="field-input !pl-9 !pr-9"
                                        :disabled="!categoryId">


                                    <button type="button"
                                        @click.stop="
                                    subOpen
                                        ? subOpen = false
                                        : openSubcategories()
                                "
                                        :disabled="!categoryId"
                                        class="absolute right-3 top-1/2
                                       -translate-y-1/2
                                       text-muted
                                       hover:text-ink
                                       transition
                                       disabled:opacity-30">

                                        <i class="fa-solid text-[10px]"
                                            :class="subOpen
                                                ?
                                                'fa-chevron-up' :
                                                'fa-chevron-down'">
                                        </i>

                                    </button>

                                </div>


                                {{-- SUBCATEGORY DROPDOWN --}}
                                <div x-show="subOpen" x-cloak x-transition @click.outside="subOpen = false"
                                    class="absolute z-30 mt-1.5 w-full
                                   bg-(--surface)
                                   border border-(--border-peach)
                                   rounded-xl
                                   shadow-xl
                                   overflow-hidden">

                                    <div
                                        class="max-h-48
                                       overflow-y-auto
                                       dropdown-scroll">

                                        <template x-if="filteredSubcategories.length === 0">

                                            <p class="px-3.5 py-3 text-sm text-muted">
                                                No boards found.
                                            </p>

                                        </template>


                                        <template x-for="sub in filteredSubcategories" :key="sub.id">

                                            <button type="button" @click="selectSubcategory(sub)"
                                                class="w-full
                                               text-left
                                               px-3.5 py-2.5
                                               text-sm
                                               hover:bg-(--surface-alt)
                                               transition
                                               flex items-center
                                               justify-between
                                               gap-3">

                                                <div
                                                    class="flex items-center
                                                   gap-2.5
                                                   min-w-0">

                                                    <span
                                                        class="w-7 h-7
                                                       rounded-lg
                                                       bg-(--surface-alt)
                                                       text-muted
                                                       grid place-items-center
                                                       shrink-0">

                                                        <i class="fa-solid fa-hashtag text-[10px]">
                                                        </i>

                                                    </span>

                                                    <span x-text="sub.name" class="font-medium truncate">
                                                    </span>

                                                </div>


                                                <div
                                                    class="flex items-center
                                                   gap-2 shrink-0">

                                                    <span x-show="!categoryId" x-text="sub.categoryName"
                                                        class="text-muted
                                                       text-[10px]
                                                       truncate
                                                       max-w-25">
                                                    </span>

                                                    <i x-show="subcategoryId == sub.id"
                                                        class="fa-solid fa-check
                                                       text-coral
                                                       text-[10px]">
                                                    </i>

                                                </div>

                                            </button>

                                        </template>

                                    </div>

                                </div>


                                @error('submitSubcategoryId')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- NAME --}}
                            <div>

                                <label
                                    class="block text-xs
                                   font-semibold
                                   text-ink
                                   mb-1.5">

                                    Your flex

                                </label>

                                <input type="text" wire:model="submitName" placeholder="What are you flexing?"
                                    class="field-input">

                                @error('submitName')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- URL --}}
                            <div>

                                <label
                                    class="block text-xs
                                   font-semibold
                                   text-ink
                                   mb-1.5">

                                    Website

                                </label>

                                <div class="relative">

                                    <i
                                        class="fa-solid fa-globe
                                       absolute left-3.5 top-1/2
                                       -translate-y-1/2
                                       text-muted text-[11px]">
                                    </i>

                                    <input type="url" wire:model.blur="submitUrl" placeholder="yoursite.com"
                                        class="field-input !pl-9">

                                </div>

                                @error('submitUrl')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- DESCRIPTION --}}
                            <div>

                                <div
                                    class="flex items-center
                                   justify-between mb-1.5">

                                    <label
                                        class="text-xs
                                       font-semibold
                                       text-ink">

                                        The pitch

                                    </label>

                                    <span class="text-[10px] text-muted">
                                        Optional
                                    </span>

                                </div>

                                <textarea wire:model="submitDesc" placeholder="Why should anyone care?"
                                    class="field-input
                                   !h-20
                                   !py-2.5
                                   resize-none">
                        </textarea>

                                @error('submitDesc')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>


                            {{-- AMOUNT --}}
                            <div>

                                <label
                                    class="block text-xs
                                   font-semibold
                                   text-ink
                                   mb-1.5">

                                    Put some money behind it

                                </label>

                                <div
                                    class="flex items-center
                                   bg-(--surface-alt)
                                   border border-(--border-peach)
                                   rounded-xl
                                   px-3.5
                                   focus-within:border-coral
                                   focus-within:ring-2
                                   focus-within:ring-coral/15
                                   transition">

                                    <span class="text-coral font-bold text-sm">
                                        $
                                    </span>

                                    <input type="number" min="5" step="1" wire:model="submitAmount"
                                        placeholder="5"
                                        class="flex-1
                                       bg-transparent
                                       border-0
                                       outline-none
                                       px-2
                                       py-2.5
                                       text-sm
                                       font-semibold
                                       text-ink
                                       placeholder:text-muted">

                                    <span class="text-[10px] text-muted">
                                        minimum
                                    </span>

                                </div>

                                @error('submitAmount')
                                    <p class="text-danger text-xs mt-1.5 font-medium">
                                        {{ $message }}
                                    </p>
                                @enderror

                            </div>

                        </div>

                    </div>


                    {{-- MODAL FOOTER --}}
                    <div
                        class="px-6 py-4
                       bg-(--surface-alt)
                       border-t border-(--border-soft)">

                        <div class="flex gap-2">

                            <button type="button" @click="closeModal()"
                                class="flex-1
                               rounded-full
                               bg-(--surface)
                               border border-(--border-soft)
                               text-ink
                               px-4 py-2.5
                               text-sm
                               font-semibold
                               hover:bg-(--border-soft)
                               transition">

                                Never mind

                            </button>


                            <button type="button" wire:loading.class="disabled" wire:click="submitListing"
                                class="flex-1
                               rounded-full
                               bg-coral
                               text-white
                               px-4 py-2.5
                               text-sm
                               font-semibold
                               shadow-sm
                               hover:opacity-90
                               transition">

                                <i
                                    class="fa-solid
                                   fa-arrow-up-right-from-square
                                   text-[9px] mr-1">
                                </i>

                                Put me on the board

                            </button>

                        </div>


                        <p
                            class="text-[10px]
                           text-muted
                           mt-3
                           text-center
                           leading-relaxed">

                            Your listing appears once payment is confirmed.
                            Staying on top is your problem.

                        </p>

                    </div>

                </div>

            </div>
        @endif

        {{-- DETAILS MODAL --}}

        @if ($this->detailsListing)

            <div class="fixed inset-0
               bg-black/50
               flex items-center justify-center
               z-50 px-4"
                wire:click.self="closeDetails">

                <div
                    class="bg-(--surface)
                   rounded-2xl
                   p-6
                   w-full max-w-sm
                   shadow-xl
                   border border-(--border-peach)">

                    <div
                        class="flex items-start
                       justify-between
                       gap-3 mb-4">

                        <div>

                            <h3 class="font-bold text-base">
                                {{ $this->detailsListing->name }}
                            </h3>

                            <p class="text-xs text-muted">

                                ${{ number_format($this->detailsListing->current_bid, 2) }}
                                on the board

                                ·

                                ${{ number_format($this->detailsListing->total_melted ?? 0, 2) }}
                                melted

                            </p>

                        </div>


                        <button type="button" wire:click="closeDetails" class="text-muted hover:text-ink">

                            <i class="fa-solid fa-xmark"></i>

                        </button>

                    </div>


                    <div class="space-y-1.5
                       max-h-60
                       overflow-y-auto">

                        @forelse ($this->detailsListing->transactions as $tx)
                            <div
                                class="bg-(--bg)
                               rounded-lg
                               px-3 py-2
                               flex items-center gap-2
                               text-xs
                               border border-(--border-peach)">

                                <span
                                    class="w-5 h-5
                                   rounded-full
                                   bg-(--surface)
                                   flex items-center
                                   justify-center
                                   shrink-0">

                                    <i
                                        class="fa-solid
                                    {{ $tx->type->value === 'climb' ? 'fa-arrow-up text-green-600' : 'fa-arrow-down text-red-500' }}
                                    text-[9px]">
                                    </i>

                                </span>


                                <span
                                    class="flex-1
                                   min-w-0
                                   truncate">

                                    <span class="font-semibold">
                                        {{ $tx->payer?->name ?? ($tx->payer_name ?? 'Anon') }}
                                    </span>

                                    <span class="text-muted">
                                        {{ $tx->type->value === 'climb' ? 'climbed' : 'melted' }}
                                    </span>

                                    <span class="font-semibold">
                                        ${{ number_format($tx->amount, 2) }}
                                    </span>

                                </span>


                                <span
                                    class="text-muted
                                   text-[10px]
                                   shrink-0">

                                    {{ $tx->created_at->diffForHumans() }}

                                </span>

                            </div>
                        @empty

                            <p
                                class="text-muted
                               text-sm
                               text-center
                               py-4">

                                No beef yet.

                            </p>
                        @endforelse

                    </div>

                </div>

            </div>

        @endif

        {{-- STATS MODAL --}}

        <div x-show="statsOpen" x-cloak
            class="fixed inset-0
           bg-black/50
           flex items-center justify-center
           z-50 px-4"
            @click.self="statsOpen = false">

            <div
                class="bg-(--surface)
               rounded-2xl
               p-6
               w-full max-w-sm
               shadow-xl
               border border-(--border-peach)">

                <h3 class="font-bold">
                    The damage so far
                </h3>

                <p class="py-2 text-sm text-muted">

                    {{ $this->listings->total() }}
                    listings live ·

                    ${{ number_format($this->listings->sum('current_bid'), 0) }}
                    flexed so far.

                </p>

                <div class="flex justify-end mt-2">

                    <button type="button" @click="statsOpen = false"
                        class="rounded-full
                       bg-coral
                       text-white
                       text-xs
                       font-semibold
                       px-4 py-2">

                        Close

                    </button>

                </div>

            </div>

        </div>

        <style>
            h1,
            h2,
            h3,
            h4 {
                font-family: 'Sora', sans-serif;
            }

            :root {
                --coral: #E98A6B;
                --ink: #1A1A1E;
                --muted: #8A8A92;
                --border-peach: #F2D6C9;
                --bg: #FFFBF8;
                --surface: #FFFFFF;
                --surface-alt: #F5F0EB;
                --border-soft: #EDE6E0;
                --highlight-bg: #FCE8E0;
                --climb-bg: #EFB8A3;
                --header-bg: rgba(255, 251, 248, 0.95);
            }

            :root.dark {
                --coral: #F0A084;
                --ink: #F5EFE8;
                --muted: #A79C90;
                --border-peach: #3A2E24;
                --bg: #18140F;
                --surface: #221C17;
                --surface-alt: #2A231D;
                --border-soft: #332822;
                --highlight-bg: #3A2013;
                --climb-bg: #4A3226;
                --header-bg: rgba(24, 20, 15, 0.92);
            }

            .text-coral {
                color: var(--coral);
            }

            .text-ink {
                color: var(--ink);
            }

            .text-muted {
                color: var(--muted);
            }

            .text-danger {
                color: #DC2626;
            }

            .bg-coral {
                background-color: var(--coral);
            }

            .border-coral {
                border-color: var(--coral);
            }

            .bg-ink {
                background-color: var(--ink);
            }

            .placeholder\:text-muted::placeholder {
                color: var(--muted);
            }

            .hover\:bg-coral\:hover {
                background-color: var(--coral);
            }

            .hover\:bg-coral\/90\:hover {
                background-color:
                    color-mix(in srgb,
                        var(--coral) 90%,
                        transparent);
            }

            .hover\:text-ink\:hover {
                color: var(--ink);
            }

            .hover\:border-coral\:hover {
                border-color: var(--coral);
            }

            .focus-within\:border-coral\:focus-within {
                border-color: var(--coral);
            }

            .focus-within\:ring-coral\/20\:focus-within {
                box-shadow:
                    0 0 0 3px color-mix(in srgb,
                        var(--coral) 20%,
                        transparent);
            }

            .field-input {
                width: 100%;
                height: 2.5rem;
                padding: 0.5rem 0.875rem;
                font-size: 0.875rem;
                border-width: 1px;
                border-radius: 0.75rem;
                border-color: var(--border-peach);
                background: var(--surface);
                color: var(--ink);
                outline: none;

                transition:
                    border-color .15s ease,
                    box-shadow .15s ease,
                    background-color .15s ease;
            }

            .field-input::placeholder {
                color: var(--muted);
            }

            .field-input:focus {
                border-color: var(--coral);

                box-shadow:
                    0 0 0 3px color-mix(in srgb,
                        var(--coral) 20%,
                        transparent);
            }

            .scroll-hide::-webkit-scrollbar {
                display: none;
            }

            .scroll-hide {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }

            .line-clamp-2 {
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            [x-cloak] {
                display: none !important;
            }

            .dropdown-scroll::-webkit-scrollbar,
            .modal-scroll::-webkit-scrollbar {
                display: none;
            }

            .dropdown-scroll,
            .modal-scroll {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
        </style>

    </div>

</div>
