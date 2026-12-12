@extends('layouts.app')

@section('title', 'Add Transport Area')
@section('description', 'Add a service township to a transport team.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Add Transport Area"
            description="Choose a team and a township covered by its factory."
            :back-url="route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to service areas"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-team-areas.store', ['roleSlug' => request()->route('roleSlug')]) }}" method="POST" class="space-y-6">
                @csrf
                @include('TransportTeamArea._form')
                <x-crud.form-actions
                    :cancel-url="route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Add service area"
                    loading-label="Adding service area"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
