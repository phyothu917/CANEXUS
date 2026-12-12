@extends('layouts.app')

@section('title', 'Edit Vehicle')
@section('description', 'Update a factory vehicle.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Edit Vehicle"
            description="Update vehicle details or status."
            :back-url="route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to vehicles"
        />

        <x-crud.panel>
            <form action="{{ route('role.vehicles.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('Vehicle._form', ['vehicle' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
