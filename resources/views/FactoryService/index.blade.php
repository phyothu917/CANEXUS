@extends('layouts.app')

@section('title', 'Factory Management')
@section('description', 'View registered factories across the CANEXUS platform.')

@section('content')
    <section aria-labelledby="factories-heading">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="factories-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                    All factories
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    {{ number_format($factoryservice->total()) }}
                    {{ \Illuminate\Support\Str::plural('factory', $factoryservice->total()) }}
                    registered on the platform
                </p>
            </div>
        </div>

        <div id="factories-results">
            @include('FactoryService.partials.results')
        </div>
    </section>
@endsection
