@php
    $historyItems = collect();

    foreach ($acceptedRequests as $request) {
        $historyItems->push([
            'type' => 'supply',
            'season' => $request->procurementSeason?->season_number ?? '—',
            'title' => 'Accepted Supply',
            'actor' => $request->farmer?->name ?? 'Unknown farmer',
            'meta' => $request->request_number,
            'timestamp' => $request->reviewed_at?->timestamp ?? $request->created_at?->timestamp ?? 0,
            'date_label' => $request->reviewed_at?->format('M d, Y H:i') ?? 'Recently accepted',
            'amount_label' => number_format((float) $request->accepted_quantity, 2) . ' tons',
            'amount_tone' => 'amber',
            'reason' => null,
        ]);
    }

    foreach ($capacityChanges as $change) {
        $prev = (float) $change->previous_capacity_tons;
        $next = (float) $change->new_capacity_tons;
        $diff = $next - $prev;
        $sign = $diff > 0 ? '+' : '';

        $historyItems->push([
            'type' => 'capacity',
            'season' => $change->procurementSeason?->season_number ?? '—',
            'title' => 'Capacity Adjustment',
            'actor' => $change->changer?->name ?? 'System',
            'meta' => number_format($prev, 2) . ' → ' . number_format($next, 2) . ' tons',
            'timestamp' => $change->created_at?->timestamp ?? 0,
            'date_label' => $change->created_at?->format('M d, Y H:i') ?? '—',
            'amount_label' => $sign . number_format($diff, 2) . ' tons',
            'amount_tone' => $diff >= 0 ? 'emerald' : 'rose',
            'reason' => $change->reason,
        ]);
    }

    $historyItems = $historyItems->sortByDesc('timestamp')->values();
@endphp

<section class="grid gap-6 lg:grid-cols-12" aria-label="Seasonal capacity">
    {{-- Left Column: Current Seasonal Capacity --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 lg:col-span-5">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Current Seasonal Capacity</h3>
                <p class="mt-0.5 text-xs text-slate-500">Configured capacity and live intake per season.</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-[#344054]/10 px-2.5 py-0.5 text-xs font-semibold text-[#344054] tabular-nums">
                {{ $seasons->count() }}
            </span>
        </div>

        <div class="mt-5 space-y-4">
            @forelse ($seasons as $season)
                @php
                    $accepted = (float) ($acceptedCaneTons[$season->id] ?? 0);
                    $totalCapacity = (float) ($season->total_capacity_tons ?? 0);
                    $consumedCapacity = $season->consumedCapacityTons();
                    $remainingCapacity = $season->remainingCapacityTons() ?? 0;
                    $utilization = $totalCapacity > 0 ? min(100, ($consumedCapacity / $totalCapacity) * 100) : 0;
                    $barColor = $utilization >= 90 ? 'bg-rose-500' : ($utilization >= 70 ? 'bg-amber-500' : 'bg-[#344054]');
                @endphp

                <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-4 transition-colors hover:border-slate-300 hover:bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center rounded-md bg-[#344054] px-2 py-0.5 text-xs font-semibold text-white">
                                Season #{{ $season->season_number }}
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $season->starting_date?->format('M d, Y') }} – {{ $season->ending_date?->format('M d, Y') }}
                            </span>
                        </div>

                        @can('update', $season)
                            <a
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-[#344054] hover:text-[#344054]"
                                href="{{ route('role.procurement.edit', [
                                    'roleSlug' => request()->route('roleSlug'),
                                    'id' => $season->id,
                                ]) }}"
                                aria-label="Manage seasonal capacity"
                            >
                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                <span>Edit</span>
                            </a>
                        @endcan
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-lg border border-slate-200/70 bg-white p-3">
                            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Total capacity</p>
                            <p class="mt-1 text-base font-semibold text-slate-900 tabular-nums">
                                {{ number_format($totalCapacity, 2) }} <span class="text-xs font-normal text-slate-500">t</span>
                            </p>
                        </div>
                        <div class="rounded-lg border border-slate-200/70 bg-white p-3">
                            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Accepted capacity</p>
                            <p class="mt-1 text-base font-semibold text-amber-700 tabular-nums">
                                {{ number_format($accepted, 2) }} <span class="text-xs font-normal text-amber-600/80">t</span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-3.5 rounded-lg border border-slate-200/70 bg-white p-3">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-medium text-slate-500">Remaining capacity</span>
                            <span class="text-xs font-semibold text-slate-700 tabular-nums">
                                {{ number_format($utilization, 1) }}% used
                            </span>
                        </div>
                        <p class="mt-1 text-xl font-bold text-emerald-700 tabular-nums">
                            {{ number_format($remainingCapacity, 2) }} <span class="text-xs font-medium text-emerald-600">tons</span>
                        </p>

                        @if ($totalCapacity > 0)
                            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-300 {{ $barColor }}"
                                    style="width: {{ $utilization }}%"
                                ></div>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center">
                    <p class="text-sm font-medium text-slate-600">No capacity configured</p>
                    <p class="mt-1 text-xs text-slate-400">Add a procurement season to track capacity.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right Column: Accepted Supply & Capacity History (with Filter & Pagination) --}}
    <div
        class="flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-7"
        x-data="{
            historySearch: '',
            searchQuery: '',
            seasonFilter: 'all',
            page: 1,
            perPage: 8,
            items: @js($historyItems),
            get filteredItems() {
                const query = this.historySearch.trim().toLowerCase();
                return this.items.filter(item => {
                    if (this.seasonFilter !== 'all' && String(item.season) !== this.seasonFilter) {
                        return false;
                    }

                    const searchableText = [
                        item.type,
                        item.season,
                        item.title,
                        item.actor,
                        item.meta,
                        item.date_label,
                        item.amount_label,
                        item.reason,
                    ].filter(Boolean).join(' ').toLowerCase();

                    return !query || searchableText.includes(query);
                });
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage));
            },
            get paginatedItems() {
                const start = (this.page - 1) * this.perPage;
                return this.filteredItems.slice(start, start + this.perPage);
            },
            applyHistorySearch() {
                this.historySearch = this.searchQuery.trim();
                this.page = 1;
            },
            get rangeStart() {
                return this.filteredItems.length === 0 ? 0 : (this.page - 1) * this.perPage + 1;
            },
            get rangeEnd() {
                return Math.min(this.page * this.perPage, this.filteredItems.length);
            }
        }"
    >
        {{-- Header & Search Controls --}}
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Accepted Supply & Capacity History</h3>
                <p class="mt-0.5 text-xs text-slate-500">Accepted supply quantities and manual season adjustments.</p>
            </div>

            <label for="capacity-history-search" class="sr-only">
                Search supply and capacity history
            </label>
            <form x-on:submit.prevent="applyHistorySearch()"
                class="flex flex-nowrap items-center gap-2.5 overflow-x-auto">
                <label for="capacity-history-season" class="sr-only">Filter history by season</label>
                <select id="capacity-history-season" x-model="seasonFilter"
                    @change="page = 1"
                    class="w-[165px] shrink-0 rounded-xl border border-[#E5DEC9] bg-white px-3 py-2 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                    <option value="all">All seasons</option>
                    @foreach ($historyItems->pluck('season')->unique()->sort() as $historySeason)
                        <option value="{{ $historySeason }}">
                            {{ $historySeason === '—' ? 'Unspecified season' : 'Season #' . $historySeason }}
                        </option>
                    @endforeach
                </select>
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4" />
                    </svg>
                    <input id="capacity-history-search" type="search" x-model="searchQuery"
                        placeholder="Search supply, season, actor, date, or adjustment..."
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
                <button type="button" x-cloak x-show="searchQuery || historySearch || seasonFilter !== 'all'"
                    x-on:click="searchQuery = ''; historySearch = ''; seasonFilter = 'all'; page = 1"
                    class="shrink-0 rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                    Clear
                </button>
            </form>
        </div>

        {{-- History Rows --}}
        <template x-if="paginatedItems.length > 0">
            <div class="flex flex-1 flex-col justify-between">
                <div class="divide-y divide-slate-100">
                    <template x-for="(entry, idx) in paginatedItems" :key="entry.type + '-' + entry.timestamp + '-' + idx">
                        <article class="px-5 py-4 transition-colors hover:bg-slate-50/70 sm:px-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            :class="entry.type === 'supply'
                                                ? 'bg-amber-50 text-amber-700 ring-amber-600/20'
                                                : 'bg-slate-100 text-[#344054] ring-slate-500/20'"
                                            class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset"
                                            x-text="entry.title"
                                        ></span>
                                        <span class="text-sm font-medium text-slate-800" x-text="'Season #' + entry.season"></span>
                                    </div>
                                    <p class="mt-1.5 text-xs text-slate-500">
                                        <span x-text="entry.actor"></span>
                                        <span class="mx-1">·</span>
                                        <span x-text="entry.meta"></span>
                                        <span class="mx-1">·</span>
                                        <span x-text="entry.date_label"></span>
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p
                                        :class="{
                                            'text-amber-700': entry.amount_tone === 'amber',
                                            'text-emerald-700': entry.amount_tone === 'emerald',
                                            'text-rose-700': entry.amount_tone === 'rose'
                                        }"
                                        class="text-sm font-semibold tabular-nums"
                                        x-text="entry.amount_label"
                                    ></p>
                                </div>
                            </div>

                            <template x-if="entry.reason">
                                <p class="mt-2.5 rounded-lg border border-slate-200/70 bg-slate-50 px-3 py-2 text-xs text-slate-600" x-text="entry.reason"></p>
                            </template>
                        </article>
                    </template>
                </div>

                {{-- Pagination Footer --}}
                <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span class="tabular-nums">
                            Showing <strong class="font-semibold text-slate-700" x-text="rangeStart"></strong>–<strong class="font-semibold text-slate-700" x-text="rangeEnd"></strong>
                            of <strong class="font-semibold text-slate-700" x-text="filteredItems.length"></strong>
                        </span>

                        <label class="inline-flex items-center gap-1.5">
                            <span class="sr-only">Items per page</span>
                            <select
                                x-model.number="perPage"
                                @change="page = 1"
                                class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700 focus:border-[#344054] focus:outline-none"
                            >
                                <option value="5">5 / page</option>
                                <option value="8">8 / page</option>
                                <option value="15">15 / page</option>
                            </select>
                        </label>
                    </div>

                    <nav class="flex items-center gap-1" aria-label="History pagination">
                        <button
                            type="button"
                            @click="page = Math.max(1, page - 1)"
                            :disabled="page === 1"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                        </button>

                        <template x-for="p in totalPages" :key="p">
                            <button
                                type="button"
                                @click="page = p"
                                :class="p === page
                                    ? 'bg-[#344054] text-white border-[#344054]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                class="h-8 min-w-8 rounded-lg border px-2 text-xs font-semibold tabular-nums transition"
                                x-text="p"
                            ></button>
                        </template>

                        <button
                            type="button"
                            @click="page = Math.min(totalPages, page + 1)"
                            :disabled="page === totalPages"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                        </button>
                    </nav>
                </div>
            </div>
        </template>

        <template x-if="filteredItems.length === 0">
            <div class="flex flex-1 flex-col items-center justify-center px-6 py-14 text-center">
                <x-icon name="gauge" class="h-8 w-8 text-slate-300" />
                <p class="mt-3 text-sm font-medium text-slate-700">No matching history records</p>
                <p class="mt-1 text-xs text-slate-400">Try another search or check back after new history is recorded.</p>
            </div>
        </template>
    </div>
</section>
