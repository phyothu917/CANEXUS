<section class="surface-card overflow-hidden" aria-labelledby="procurement-areas-heading">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h3 id="procurement-areas-heading" class="text-sm font-semibold text-slate-900">Procurement Areas</h3>
            <p class="mt-1 text-xs text-slate-500">Regions from which the factory accepts sugarcane.</p>
        </div>
        @can('create', \App\Models\FactoryProcurementArea::class)
            <a class="btn-primary"
                href="{{ route('role.procurement-areas.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                <x-icon name="plus" class="h-4 w-4" />
                Add procurement area
            </a>
        @endcan
    </div>

    @if ($procurementAreas->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3 font-medium sm:px-6">Region</th>
                        <th class="px-5 py-3 font-medium">Notes</th>
                        <th class="px-5 py-3 font-medium text-right">Status</th>
                        <th class="px-5 py-3 font-medium text-right sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($procurementAreas as $area)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 sm:px-6">
                                <p class="text-sm font-semibold text-slate-800">{{ $area->region?->name ?? 'Unknown region' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">
                                {{ $area->notes ?: 'No notes provided' }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($area->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1.5">
                                    @can('update', $area)
                                        <a class="icon-button"
                                            href="{{ route('role.procurement-areas.edit', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $area->id,
                                            ]) }}"
                                            aria-label="Edit procurement area">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('delete', $area)
                                        <x-crud.delete-button
                                            :action="route('role.procurement-areas.destroy', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'id' => $area->id,
                                            ])"
                                            title="Delete procurement area?"
                                            :message="'Are you sure you want to delete ' . ($area->region?->name ?? 'this region') . '?'"
                                            :aria-label="'Delete procurement area'"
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
            <x-icon name="map-pin" class="mx-auto h-7 w-7 text-slate-400" />
            <p class="mt-3 text-sm font-medium text-slate-700">No procurement areas configured</p>
        </div>
    @endif
</section>
