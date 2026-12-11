@extends('layouts.app')

@section('title', 'Edit Cane Purchasing Price')
@section('description', 'Update an effective cane purchasing price.')

@section('content')
    <section aria-labelledby="edit-cane-price-heading">
        <x-crud.page-heading
            title="Edit Cane Purchasing Price"
            description="Update the price per ton and effective dates."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'prices',
            ])"
            back-label="Back to cane prices"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement-cane-prices.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('FactoryCanePrice._form', ['price' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'prices',
                    ])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
