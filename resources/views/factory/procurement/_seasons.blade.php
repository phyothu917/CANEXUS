<section class="surface-card overflow-hidden" aria-labelledby="procurement-seasons-heading">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h3 id="procurement-seasons-heading" class="text-sm font-semibold text-slate-900">Procurement Seasons</h3>
            <p class="mt-1 text-xs text-slate-500">Opening and closing dates for cane procurement.</p>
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
        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3 font-medium sm:px-6">Season</th>
                        <th class="px-5 py-3 font-medium">Starting Date</th>
                        <th class="px-5 py-3 font-medium">Ending Date</th>
                        <th class="px-5 py-3 font-medium text-right">Capacity</th>
                        <th class="px-5 py-3 font-medium text-right sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($seasons as $season)
                        <tr class="hover:bg-slate-50/70">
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
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-12 text-center">
            <x-icon name="calendar-days" class="mx-auto h-7 w-7 text-slate-400" />
            <p class="mt-3 text-sm font-medium text-slate-700">No procurement seasons configured</p>
        </div>
    @endif
</section>
