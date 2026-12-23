<section class="grid gap-6 lg:grid-cols-3" aria-label="Seasonal capacity">
    <div class="surface-card p-5 sm:p-6 lg:col-span-1">
        <h3 class="text-sm font-semibold text-slate-900">Current Seasonal Capacity</h3>
        <p class="mt-1 text-xs text-slate-500">Configured capacity for each procurement season.</p>

        <div class="mt-5 space-y-3">
            @forelse ($seasons as $season)
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Season #{{ $season->season_number }}</p>
                    @php
                        $accepted = (float) ($acceptedCaneTons[$season->id] ?? 0);
                        $totalCapacity = (float) ($season->total_capacity_tons ?? 0);
                        $remainingCapacity = max(0, $totalCapacity - $accepted);
                    @endphp
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-[11px] font-medium text-slate-500">Total capacity</p>
                            <p class="mt-1 text-lg font-semibold text-slate-900">
                                {{ number_format($totalCapacity, 2) }} tons
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] font-medium text-slate-500">Accepted cane</p>
                            <p class="mt-1 text-lg font-semibold text-amber-700">
                                {{ number_format($accepted, 2) }} tons
                            </p>
                        </div>
                    </div>
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <p class="text-xs font-medium text-slate-500">Remaining capacity</p>
                        <p class="mt-1 text-xl font-semibold text-emerald-700">
                            {{ number_format($remainingCapacity, 2) }} tons
                        </p>
                        @if ($totalCapacity > 0)
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-amber-500"
                                    style="width: {{ min(100, ($accepted / $totalCapacity) * 100) }}%"></div>
                            </div>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $season->starting_date?->format('M d, Y') }} – {{ $season->ending_date?->format('M d, Y') }}
                    </p>
                    @can('update', $season)
                        <a class="icon-button mt-3"
                            href="{{ route('role.procurement.edit', [
                                'roleSlug' => request()->route('roleSlug'),
                                'id' => $season->id,
                            ]) }}"
                            aria-label="Manage seasonal capacity">
                            <x-icon name="pencil" class="h-4 w-4" />
                        </a>
                    @endcan
                </div>
            @empty
                <p class="text-sm text-slate-500">No capacity has been configured.</p>
            @endforelse
        </div>
    </div>

    <div class="surface-card overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 class="text-sm font-semibold text-slate-900">Accepted Supply & Capacity History</h3>
            <p class="mt-1 text-xs text-slate-500">Accepted supply quantities and manual season adjustments.</p>
        </div>

        @if ($capacityChanges->isNotEmpty() || $acceptedRequests->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($acceptedRequests as $request)
                    <article class="px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">
                                    Accepted Supply · Season #{{ $request->procurementSeason?->season_number ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $request->farmer?->name ?? 'Unknown farmer' }} ·
                                    {{ $request->request_number }}
                                    · {{ $request->reviewed_at?->format('M d, Y H:i') ?? 'Recently accepted' }}
                                </p>
                            </div>
                            <p class="text-sm font-semibold text-amber-700">
                                {{ number_format((float) $request->accepted_quantity, 2) }} tons accepted
                            </p>
                        </div>
                    </article>
                @endforeach

                @foreach ($capacityChanges as $change)
                    <article class="px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">
                                    Season #{{ $change->procurementSeason?->season_number ?? '—' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $change->changer?->name ?? 'System' }} ·
                                    {{ $change->created_at?->format('M d, Y H:i') }}
                                </p>
                            </div>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ number_format((float) $change->previous_capacity_tons, 2) }}
                                → {{ number_format((float) $change->new_capacity_tons, 2) }} tons
                            </p>
                        </div>
                        @if ($change->reason)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                {{ $change->reason }}
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <x-icon name="gauge" class="mx-auto h-7 w-7 text-slate-400" />
                <p class="mt-3 text-sm font-medium text-slate-700">No capacity changes recorded</p>
            </div>
        @endif
    </div>
</section>
