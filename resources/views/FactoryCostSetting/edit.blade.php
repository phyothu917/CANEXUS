@extends('layouts.app')

@section('title', 'Edit Cost Setting')
@section('description', 'Update an effective-dated factory cost rate.')

@section('content')
    <section aria-labelledby="edit-cost-setting-heading">
        <x-crud.page-heading
            title="Edit Cost Setting"
            description="Update the rate, calculation method, or effective period."
            :back-url="route('role.cost-management.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to cost management"
        />

        <x-crud.panel>
            <form action="{{ route('role.cost-management.update', [
                'roleSlug' => request()->route('roleSlug'),
                'id' => $data->id,
            ]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                @include('FactoryCostSetting._form', [
                    'setting' => $data,
                ])
                <x-crud.form-actions
                    :cancel-url="route('role.cost-management.index', ['roleSlug' => request()->route('roleSlug')])"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </section>
@endsection
