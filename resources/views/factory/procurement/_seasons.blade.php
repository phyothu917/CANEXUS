<section class="surface-card overflow-hidden" aria-labelledby="procurement-seasons-heading"
    x-data="{
        seasonSearch: '',
        searchQuery: '',
        applySeasonSearch() {
            this.seasonSearch = this.searchQuery.trim();
        },
        hasMatchingSeason(element) {
            const query = this.seasonSearch.trim().toLowerCase();
            return Array.from(element.querySelectorAll('[data-season-row]'))
                .some(row => row.dataset.search.includes(query));
        },
    }">
    <style>
        @keyframes procurement-season-row-enter {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .procurement-season-row-enter {
            animation: procurement-season-row-enter 280ms ease-out both;
        }

        @media (prefers-reduced-motion: reduce) {
            .procurement-season-row-enter {
                animation: none;
            }
        }
    </style>

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
        <div>
            <h3 id="procurement-seasons-heading" class="text-sm font-bold text-[#1E293B]">Procurement Seasons</h3>
            <p class="mt-1 text-sm text-slate-500">Opening and closing dates for cane procurement.</p>
        </div>
        @can('create', \App\Models\ProcurementSeason::class)
            <a class="btn-primary"
                href="{{ route('role.procurement.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                <x-icon name="plus" class="h-4 w-4" />
                Create season
            </a>
        @endcan
    </div>

    @if ($seasons->isNotEmpty())
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <label for="procurement-season-search" class="sr-only">
                Search seasons by season number, dates, or capacity
            </label>
            <form x-on:submit.prevent="applySeasonSearch()"
                class="flex flex-nowrap items-center gap-2.5 overflow-x-auto">
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4" />
                    </svg>
                    <input id="procurement-season-search" type="search" x-model="searchQuery"
                        placeholder="Search seasons by number, date, or capacity..."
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
                <button type="button" x-cloak x-show="searchQuery || seasonSearch"
                    x-on:click="searchQuery = ''; seasonSearch = ''"
                    class="shrink-0 rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                    Clear
                </button>
            </form>
        </div>
    @endif

    @if ($seasons->isNotEmpty())
        <div class="w-full min-w-0 overflow-x-auto border-t border-slate-100">
            <table class="w-full min-w-[50rem] border-collapse text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th scope="col" class="px-5 py-3 font-medium sm:px-6">Season</th>
                        <th scope="col" class="px-5 py-3 font-medium">Starting Date</th>
                        <th scope="col" class="px-5 py-3 font-medium">Ending Date</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Capacity</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($seasons as $season)
                        <tr class="procurement-season-row-enter group transition-colors duration-200 hover:bg-slate-50/70 motion-reduce:transition-none"
                            data-season-row
                            data-search="{{ strtolower('season ' . $season->season_number . ' ' . ($season->starting_date?->format('M d, Y') ?? '') . ' ' . ($season->ending_date?->format('M d, Y') ?? '') . ' ' . number_format((float) $season->total_capacity_tons, 2)) }}"
                            x-show="!seasonSearch || $el.dataset.search.includes(seasonSearch.trim().toLowerCase())"
                            style="animation-delay: {{ min($loop->index * 35, 280) }}ms">
                            <td class="px-5 py-4 sm:px-6">
                                <p class="text-sm font-semibold text-slate-800">Season #{{ $season->season_number }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-700">{{ $season->starting_date?->format('M d, Y') }}</td>
                            <td class="px-5 py-4 text-sm text-slate-700">{{ $season->ending_date?->format('M d, Y') }}</td>
                            <td class="px-5 py-4 text-right text-sm font-medium text-slate-800 sm:px-6">
                                {{ number_format((float) $season->total_capacity_tons, 2) }} tons
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1.5">
                                    @can('update', $season)
                                        <a class="icon-button"
                                            href="{{ route('role.procurement.edit', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $season->id,
                                            ]) }}"
                                            aria-label="Edit season">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $season)
                                        <x-crud.delete-button
                                            :action="route('role.procurement.destroy', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $season->id,
                                            ])"
                                            title="Delete procurement season?"
                                            :message="'Are you sure you want to delete season #' . $season->season_number . '?'"
                                            :aria-label="'Delete season #' . $season->season_number"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr x-cloak x-show="seasonSearch.trim() !== '' && !hasMatchingSeason($root)">
                        <td colspan="5" class="px-5 py-10 text-center sm:px-6">
                            <p class="text-sm font-medium text-slate-700">No seasons match your search</p>
                            <p class="mt-1 text-xs text-slate-500">Try another season number, date, or capacity.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="border-t border-[#E9E3D5] px-5 py-10 text-center sm:px-6">
            <x-icon name="calendar-days" class="mx-auto h-7 w-7 text-slate-400" />
            <p class="mt-3 text-sm font-medium text-slate-700">No procurement seasons configured</p>
            <p class="mt-1 text-xs text-slate-500">Create a season to set purchasing dates and capacity.</p>
        </div>
    @endif
</section>
