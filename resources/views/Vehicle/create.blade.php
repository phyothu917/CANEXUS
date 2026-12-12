@extends('layouts.app')

@section('title', 'Add Vehicle')
@section('description', 'Register a factory vehicle.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Add Vehicle"
            description="Register a vehicle for use by a transport team."
            :back-url="route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to vehicles"
        />

        <x-crud.panel>
            <form action="{{ route('role.vehicles.store', ['roleSlug' => request()->route('roleSlug')]) }}" method="POST" class="space-y-6">
                @csrf
                @include('Vehicle._form')
                <x-crud.form-actions
                    :cancel-url="route('role.vehicles.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Add vehicle"
                    loading-label="Adding vehicle"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
