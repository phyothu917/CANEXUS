@extends('layouts.app')

@section('title', 'Edit Transport Team')
@section('description', 'Update a transport team.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Edit Transport Team"
            description="Update team details, leader, or status."
            :back-url="route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to teams"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-teams.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('TransportTeam._form', ['team' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.transport-teams.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
