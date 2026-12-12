@extends('layouts.app')

@section('title', 'Add Transport Team')
@section('description', 'Create a transport team.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Add Transport Team"
            description="Choose a factory, team leader, and status."
            :back-url="route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to teams"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-teams.store', ['roleSlug' => request()->route('roleSlug')]) }}" method="POST" class="space-y-6">
                @csrf
                @include('TransportTeam._form')
                <x-crud.form-actions
                    :cancel-url="route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Create team"
                    loading-label="Creating team"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
