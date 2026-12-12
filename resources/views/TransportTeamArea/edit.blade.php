@extends('layouts.app')

@section('title', 'Edit Transport Area')
@section('description', 'Update a transport service area.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Edit Transport Area"
            description="Update the township assignment, status, or notes."
            :back-url="route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to service areas"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-team-areas.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('TransportTeamArea._form', ['area' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.transport-team-areas.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
