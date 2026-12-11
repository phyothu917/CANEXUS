@extends('layouts.app')

@section('title', 'Edit Procurement Season')
@section('description', 'Update a procurement season.')

@section('content')
    <section aria-labelledby="edit-procurement-season-heading">
        <x-crud.page-heading
            title="Edit Procurement Season"
            description="Update the factory season dates."
            :back-url="route('role.procurement.index', [
                'roleSlug' => request()->route('roleSlug'),
                'tab' => 'seasons',
            ])"
            back-label="Back to procurement"
        />

        <x-crud.panel>
            <form action="{{ route('role.procurement.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('ProcurementSeason._form', ['season' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.procurement.index', [
                        'roleSlug' => request()->route('roleSlug'),
                        'tab' => 'seasons',
                    ])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
