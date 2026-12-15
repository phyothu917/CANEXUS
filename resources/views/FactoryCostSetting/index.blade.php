@extends('layouts.app')

@section('title', 'Cost Management')
@section('description', 'Manage the rates used to estimate factory procurement amounts.')

@section('content')
    @php
        $settings = $factorycostsettingservice;
        $costTypeLabels = [
            \App\Models\FactoryCostSetting::TYPE_CANE_PRICE => 'Cane price',
            \App\Models\FactoryCostSetting::TYPE_TRANSPORT => 'Transport',
            \App\Models\FactoryCostSetting::TYPE_LABOR => 'Labor',
        ];
        $costTypeStyles = [
            \App\Models\FactoryCostSetting::TYPE_CANE_PRICE => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            \App\Models\FactoryCostSetting::TYPE_TRANSPORT => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            \App\Models\FactoryCostSetting::TYPE_LABOR => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        ];
        $methodLabels = [
            \App\Models\FactoryCostSetting::METHOD_PER_TON => 'Per ton',
            \App\Models\FactoryCostSetting::METHOD_PER_MILE => 'Per mile',
            \App\Models\FactoryCostSetting::METHOD_PER_TON_MILE => 'Per ton-mile',
            \App\Models\FactoryCostSetting::METHOD_PER_TRIP => 'Per trip',
        ];
    @endphp

    <section aria-labelledby="cost-management-heading">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Factory procurement</p>
                <h2 id="cost-management-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                    Cost Management
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Manage effective-dated cane, transport, and labor rates for townships in active Procurement Areas.
                </p>
            </div>
            @can('create', \App\Models\FactoryCostSetting::class)
                <a class="btn-primary" href="{{ route('role.cost-management.create', ['roleSlug' => request()->route('roleSlug')]) }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add cost setting
                </a>
            @endcan
        </div>

        <div class="surface-card mt-6 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Township cost rates</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Effective-dated settings used for procurement estimates.
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                    {{ $settings->total() }} {{ \Illuminate\Support\Str::plural('setting', $settings->total()) }}
                </span>
            </div>

            @if ($settings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[58rem] text-left">
                        <thead>
                            <tr>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium sm:px-6">Township</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Cost type</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Calculation</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium">Rate</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Effective period</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 font-medium">Status</th>
                                <th class="table-heading border-b border-slate-100 px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($settings as $setting)
                                @php
                                    $costTypeStyle = $costTypeStyles[$setting->cost_type]
                                        ?? 'bg-slate-100 text-slate-600 ring-slate-500/10';
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $setting->township?->name ?? 'All townships' }}
                                        </p>
                                        @unless ($setting->township_id)
                                            <p class="mt-1 text-xs text-slate-500">Existing factory-wide fallback</p>
                                        @endunless
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $costTypeStyle }}">
                                            {{ $costTypeLabels[$setting->cost_type] ?? $setting->cost_type }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $methodLabels[$setting->calculation_method] ?? $setting->calculation_method }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <span class="text-sm font-semibold tabular-nums text-slate-900">
                                            {{ number_format((float) $setting->rate, 2) }}
                                        </span>
                                        <span class="ml-1 text-xs font-medium text-slate-500">{{ $setting->currency }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-medium text-slate-700">
                                            {{ $setting->effective_from?->format('d M Y') ?? '—' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Through {{ $setting->effective_until?->format('d M Y') ?? 'open ended' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $setting->is_active,
                                            'bg-slate-100 text-slate-600' => ! $setting->is_active,
                                        ])>
                                            <span @class([
                                                'h-1.5 w-1.5 rounded-full',
                                                'bg-emerald-500' => $setting->is_active,
                                                'bg-slate-400' => ! $setting->is_active,
                                            ])></span>
                                            {{ $setting->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <div class="flex items-center justify-end gap-2">
                                            @can('update', $setting)
                                                <a class="icon-button"
                                                    href="{{ route('role.cost-management.edit', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $setting->id,
                                                    ]) }}"
                                                    aria-label="Edit cost setting">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endcan
                                            @can('delete', $setting)
                                                <x-crud.delete-button
                                                    :action="route('role.cost-management.destroy', [
                                                        'roleSlug' => request()->route('roleSlug'),
                                                        'id' => $setting->id,
                                                    ])"
                                                    title="Delete cost setting?"
                                                    :message="'Delete the ' . ($costTypeLabels[$setting->cost_type] ?? $setting->cost_type) . ' setting?'"
                                                    aria-label="Delete cost setting"
                                                />
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $settings->links() }}
                </div>
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="wallet" class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800">No cost settings yet</p>
                    <p class="mt-1 text-sm text-slate-500">Add effective-dated rates to enable amount estimates.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
