@extends('layouts.app')

@section('title', 'Add Cane Purchasing Price')
@section('description', 'Add an effective cane purchasing price for a procurement season.')

@section('content')
    <section aria-labelledby="create-cane-price-heading">
        <x-crud.page-heading
            title="Add Cane Purchasing Price"
            description="Set the price per ton and its effective date."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'prices',
            ])"
            back-label="Back to cane prices"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement-cane-prices.store', [
                'roleSlug' => request()->route('roleSlug'),
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @include('FactoryCanePrice._form')
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'prices',
                    ])"
                    submit-label="Add cane price"
                    loading-label="Adding cane price"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
