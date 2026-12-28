<section class="surface-card overflow-hidden" aria-labelledby="cane-prices-heading"
    x-data="{
        priceSearch: '',
        searchQuery: '',
        applyPriceSearch() {
            this.priceSearch = this.searchQuery.trim();
        },
        hasMatchingPrice(element) {
            const query = this.priceSearch.trim().toLowerCase();
            return Array.from(element.querySelectorAll('[data-cane-price-row]'))
                .some(row => row.dataset.search.includes(query));
        },
    }">
    <style>
        @keyframes cane-price-row-enter {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .cane-price-row-enter {
            animation: cane-price-row-enter 280ms ease-out both;
        }

        @media (prefers-reduced-motion: reduce) {
            .cane-price-row-enter {
                animation: none;
            }
        }
    </style>

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
        <div>
            <h3 id="cane-prices-heading" class="text-sm font-bold text-[#1E293B]">Cane Purchasing Prices</h3>
            <p class="mt-1 text-sm text-slate-500">Season-specific cane price records.</p>
        </div>
        @can('create', \App\Models\FactoryCanePrice::class)
            <a class="btn-primary"
                href="{{ route('role.procurement-cane-prices.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                <x-icon name="plus" class="h-4 w-4" />
                Add cane price
            </a>
        @endcan
    </div>

    @if ($canePrices->isNotEmpty())
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <label for="cane-price-search" class="sr-only">
                Search prices by season, amount, dates, or creator
            </label>
            <form x-on:submit.prevent="applyPriceSearch()"
                class="flex flex-nowrap items-center gap-2.5 overflow-x-auto">
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4" />
                    </svg>
                    <input id="cane-price-search" type="search" x-model="searchQuery"
                        placeholder="Search season, price, dates, or creator..."
                        class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-9 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none"
                        autocomplete="off">
                </div>
                <button type="submit"
                    class="btn-primary min-h-0 shrink-0 rounded-xl px-4 py-2 text-xs font-semibold">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4" />
                    </svg>
                    Search
                </button>
                <button type="button" x-cloak x-show="searchQuery || priceSearch"
                    x-on:click="searchQuery = ''; priceSearch = ''"
                    class="shrink-0 rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                    Clear
                </button>
            </form>
        </div>

        <div class="w-full min-w-0 overflow-x-auto border-t border-slate-100">
            <table class="w-full min-w-[50rem] border-collapse text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th scope="col" class="px-5 py-3 font-medium sm:px-6">Season</th>
                        <th scope="col" class="px-5 py-3 font-medium">Price per Ton</th>
                        <th scope="col" class="px-5 py-3 font-medium">Effective From</th>
                        <th scope="col" class="px-5 py-3 font-medium">Effective Until</th>
                        <th scope="col" class="px-5 py-3 font-medium">Created By</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($canePrices as $price)
                        <tr class="cane-price-row-enter group transition-colors duration-200 hover:bg-slate-50/70 motion-reduce:transition-none"
                            data-cane-price-row
                            data-search="{{ strtolower('season ' . ($price->procurementSeason?->season_number ?? '') . ' ' . number_format((float) $price->price_per_ton, 2) . ' ' . ($price->effective_from?->format('M d, Y') ?? '') . ' ' . ($price->effective_until?->format('M d, Y') ?? 'open-ended') . ' ' . ($price->creator?->name ?? '')) }}"
                            x-show="!priceSearch || $el.dataset.search.includes(priceSearch.trim().toLowerCase())"
                            style="animation-delay: {{ min($loop->index * 35, 280) }}ms">
                            <td class="px-5 py-4 text-sm font-medium text-slate-800 sm:px-6">
                                Season #{{ $price->procurementSeason?->season_number ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-sm font-semibold text-slate-900">
                                {{ number_format((float) $price->price_per_ton, 2) }}
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-700">{{ $price->effective_from?->format('M d, Y') }}</td>
                            <td class="px-5 py-4 text-sm text-slate-700">
                                {{ $price->effective_until ? $price->effective_until->format('M d, Y') : 'Open-ended' }}
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">
                                {{ $price->creator?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1.5">
                                    @can('update', $price)
                                        <a class="icon-button"
                                            href="{{ route('role.procurement-cane-prices.edit', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $price->id,
                                            ]) }}"
                                            aria-label="Edit cane price">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $price)
                                        <x-crud.delete-button
                                            :action="route('role.procurement-cane-prices.destroy', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $price->id,
                                            ])"
                                            title="Delete cane purchasing price?"
                                            :message="'Are you sure you want to delete this cane price of ' . number_format((float) $price->price_per_ton, 2) . '?'"
                                            :aria-label="'Delete cane price'"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr x-cloak x-show="priceSearch.trim() !== '' && !hasMatchingPrice($root)">
                        <td colspan="6" class="px-5 py-10 text-center sm:px-6">
                            <p class="text-sm font-medium text-slate-700">No cane prices match your search</p>
                            <p class="mt-1 text-xs text-slate-500">Try another season, price, date, or creator.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-12 text-center">
            <x-icon name="badge-dollar-sign" class="mx-auto h-7 w-7 text-slate-400" />
            <p class="mt-3 text-sm font-medium text-slate-700">No cane purchasing prices configured</p>
        </div>
    @endif
</section>
