@extends('layouts.app')

@section('title', 'Procurement Areas')
@section('description', 'Manage factory procurement regions.')

@section('content')
    @php
        $factoryId = auth()->user()->factory?->id
            ?? auth()->user()->factoryMemberships()
                ->where('status', \App\Models\FactoryMembership::STATUS_ACTIVE)
                ->latest()
                ->first()?->factory_id;

        $procurementAreas = \App\Models\FactoryProcurementArea::query()
            ->with(['factory', 'region'])
            ->where('factory_id', $factoryId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    @endphp

    <section aria-labelledby="procurement-areas-page-heading">
        <div class="mb-7">
            <p class="text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
            <h2 id="procurement-areas-page-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Procurement Areas
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Manage regions from which the factory accepts sugarcane.
            </p>
        </div>

        @include('factory.procurement._areas', [
            'procurementAreas' => $procurementAreas,
        ])
    </section>
@endsection
