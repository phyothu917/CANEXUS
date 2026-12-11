@extends('layouts.app')

@section('title', 'Add Procurement Area')
@section('description', 'Add a region covered by the factory.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Add Procurement Area"
            description="Select a region and activate it for procurement."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'areas',
            ])"
            back-label="Back to procurement"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement-areas.store', [
                'roleSlug' => request()->route('roleSlug'),
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @include('FactoryProcurementArea._form')
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'areas',
                    ])"
                    submit-label="Add procurement area"
                    loading-label="Adding procurement area"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
