@extends('layouts.public')

@section('title', 'My Farms')
@section('description', 'Manage your registered sugarcane farms.')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            @php
                $farms = $farmservice?->getCollection() ?? collect();
            @endphp

            <div class="space-y-5">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                            My farms
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Manage your farm information and registered locations.
                        </p>
                    </div>

                    @can('create', \App\Models\Farm::class)
                        <a class="btn-primary" href="{{ route('farms.create') }}">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add farm
                        </a>
                    @endcan
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="surface-card p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Total farms
                        </p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">
                            {{ $farmservice?->total() ?? 0 }}
                        </p>
                    </div>

                    <div class="surface-card p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Total registered farm area
                        </p>
                        <p class="mt-2 text-2xl font-semibold text-slate-900">
                            {{ number_format($farms->sum(fn($farm) => (float) $farm->farm_size), 2) }}
                            <span class="text-sm font-medium text-slate-500">on this page</span>
                        </p>
                    </div>
                </div>

                <div class="surface-card overflow-hidden">
                    @if ($farms->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[48rem] text-left">
                                <thead>
                                    <tr class="table-heading border-b border-slate-100">
                                        <th class="px-5 py-3.5 font-medium sm:px-6">Farm</th>
                                        <th class="px-5 py-3.5 font-medium">Farm size</th>
                                        <th class="px-5 py-3.5 font-medium">Location</th>
                                        <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($farms as $farm)
                                        @php
                                            $address = $farm->addresses->first();

                                            $township =
                                                $address?->street?->ward?->township ??
                                                ($address?->ward?->township ?? $address?->township);

                                            $region = $township?->district?->region;
                                        @endphp

                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 sm:px-6">
                                                <p class="text-sm font-semibold text-slate-800">
                                                    {{ $farm->farm_name }}
                                                </p>

                                                @if ($farm->description)
                                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-500">
                                                        {{ $farm->description }}
                                                    </p>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4 text-sm text-slate-700">
                                                @if ($farm->farm_size)
                                                    {{ number_format((float) $farm->farm_size, 2) }}
                                                    {{ ucfirst($farm->farm_size_unit ?? '') }}
                                                @else
                                                    <span class="text-slate-400">Not specified</span>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4">
                                                <p class="text-sm font-medium text-slate-700">
                                                    {{ $township?->name ?? 'Location not available' }}
                                                </p>

                                                @if ($region)
                                                    <p class="mt-1 text-xs text-slate-500">
                                                        {{ $region->name }}
                                                    </p>
                                                @endif

                                                @if ($address?->address_line)
                                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-400">
                                                        {{ $address->address_line }}
                                                    </p>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    @can('update', $farm)
                                                        <a class="icon-button" href="{{ route('farms.edit', $farm->id) }}"
                                                            aria-label="Edit farm">
                                                            <x-icon name="pencil" class="h-4 w-4" />
                                                        </a>
                                                    @endcan

                                                    @can('delete', $farm)
                                                        <x-crud.delete-button :action="route('farms.destroy', $farm->id)" title="Delete farm?"
                                                            :message="'Are you sure you want to delete ' .
                                                                $farm->farm_name .
                                                                '?'" :aria-label="'Delete ' . $farm->farm_name" />
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                            {{ $farmservice->links() }}
                        </div>
                    @else
                        <div class="px-6 py-16 text-center">
                            <span
                                class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                <x-icon name="sprout" class="h-6 w-6" />
                            </span>

                            <h3 class="mt-4 text-sm font-semibold text-slate-900">
                                No farms registered yet
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Register your first farm to get started.
                            </p>

                            @can('create', \App\Models\Farm::class)
                                <a class="btn-primary mt-5" href="{{ route('farms.create') }}">
                                    <x-icon name="plus" class="h-4 w-4" />
                                    Add your first farm
                                </a>
                            @endcan
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
