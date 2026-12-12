@extends('layouts.app')

@section('title', 'Add Transport Driver')
@section('description', 'Assign a driver to a transport team.')

@section('content')
    <section>
        <x-crud.page-heading
            title="Add Transport Driver"
            description="Assign an active factory driver to a team and optional vehicle."
            :back-url="route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to drivers"
        />

        <x-crud.panel>
            <form action="{{ route('role.transport-team-members.store', ['roleSlug' => request()->route('roleSlug')]) }}" method="POST" class="space-y-6">
                @csrf
                @include('TransportTeamMember._form')
                <x-crud.form-actions
                    :cancel-url="route('role.transport-team-members.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Add driver"
                    loading-label="Adding driver"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
