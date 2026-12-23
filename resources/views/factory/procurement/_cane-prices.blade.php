<section class="surface-card overflow-hidden" aria-labelledby="cane-prices-heading">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h3 id="cane-prices-heading" class="text-sm font-semibold text-slate-900">Cane Purchasing Prices</h3>
            <p class="mt-1 text-xs text-slate-500">Season-specific cane price records.</p>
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
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3 font-medium sm:px-6">Season</th>
                        <th class="px-5 py-3 font-medium">Price per Ton</th>
                        <th class="px-5 py-3 font-medium">Effective From</th>
                        <th class="px-5 py-3 font-medium">Effective Until</th>
                        <th class="px-5 py-3 font-medium">Created By</th>
                        <th class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($canePrices as $price)
                        <tr class="hover:bg-slate-50/70">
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
