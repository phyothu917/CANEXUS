@extends('layouts.app')

@section('title', 'Edit Transport Driver')
@section('description', 'Update a driver assignment.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Edit Transport Driver"
            description="Update the team, driver, vehicle, or status."
            :back-url="route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to drivers"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-team-members.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('TransportTeamMember._form', ['member' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
