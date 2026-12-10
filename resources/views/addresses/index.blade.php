@extends('layouts.app')

@section('title', 'My addresses')
@section('description', 'Manage your saved delivery and contact addresses.')

@section('content')
    <div class="mx-auto max-w-5xl space-y-5">

        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex justify-end">
            <a href="{{ route('addresses.create') }}" class="btn-primary">
                Add address
            </a>
        </div>

        @forelse ($addresses as $address)
            @php
                $location = $address->street?->ward?->township ?? ($address->ward?->township ?? $address->township);

                $region = $location?->district?->region;

                $locationParts = collect([
                    $address->street?->name,
                    $address->ward?->name,
                    $location?->name,
                    $region?->name,
                    $region?->country?->name,
                ])->filter();
            @endphp

            <section class="surface-card flex flex-wrap items-start justify-between gap-4 p-5">

                <div>
                    <h2 class="font-semibold text-slate-900">
                        {{ $address->address_line }}
                    </h2>

                    @if ($locationParts->isNotEmpty())
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $locationParts->join(', ') }}
                        </p>
                    @endif

                    @if ($address->postal_code)
                        <p class="mt-1 text-sm text-slate-500">
                            Postal code: {{ $address->postal_code }}
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <a class="text-sm font-medium text-indigo-600" href="{{ route('addresses.edit', $address) }}">
                        Edit
                    </a>

                    <x-crud.delete-button :action="route('addresses.destroy', $address)" title="Delete saved address?"
                        message="Are you sure you want to permanently delete this saved address?" button-label="Delete"
                        button-class="text-sm font-medium text-rose-600 hover:text-rose-700"
                        aria-label="Delete saved address" icon="" />
                </div>

            </section>

        @empty
            <div class="surface-card p-8 text-center text-sm text-slate-500">
                You have not saved an address yet.
            </div>
        @endforelse

        {{ $addresses->links() }}

    </div>
@endsection
