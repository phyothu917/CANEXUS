@extends('layouts.app')

@section('title', 'Create Procurement Season')
@section('description', 'Create a procurement season for your factory.')

@section('content')
    <section aria-labelledby="create-procurement-season-heading">
        <x-crud.page-heading
            title="Create Procurement Season"
            description="Set the factory season opening and closing dates."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'seasons',
            ])"
            back-label="Back to procurement"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement.store', ['roleSlug' => request()->route('roleSlug')]) }}"
                method="POST" class="space-y-6">
                @csrf
                @include('ProcurementSeason._form')
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'seasons',
                    ])"
                    submit-label="Create season"
                    loading-label="Creating season"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
