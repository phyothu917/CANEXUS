@extends('layouts.app')

@section('title', 'Edit Procurement Area')
@section('description', 'Update a factory procurement area.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Edit Procurement Area"
            description="Update region activation and notes."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'areas',
            ])"
            back-label="Back to procurement"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement-areas.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('FactoryProcurementArea._form', ['area' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'areas',
                    ])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
