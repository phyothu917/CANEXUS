@extends('layouts.app')

@section('title', 'Add Cost Setting')
@section('description', 'Add an effective-dated factory cost rate.')

@section('content')
    <section aria-labelledby="create-cost-setting-heading">
        <x-crud.page-heading
            title="Add Cost Setting"
            description="Configure a cane price, transport rate, or labor rate."
            :back-url="route('role.cost-management.index', ['roleSlug' => request()->route('roleSlug')])"
            back-label="Back to cost management"
        />

        @if ($townshipChoices === [])
            <div class="surface-card p-6 text-sm text-slate-600">
                Add an active Procurement Area to the factory before creating a cost setting.
            </div>
        @else
            <x-crud.panel>
                <form action="{{ route('role.cost-management.store', [
                    'roleSlug' => request()->route('roleSlug'),
                ]) }}" method="POST" class="space-y-6">
                    @csrf
                    @include('FactoryCostSetting._form')
                    <x-crud.form-actions
                        :cancel-url="route('role.cost-management.index', ['roleSlug' => request()->route('roleSlug')])"
                        submit-label="Add setting"
                        loading-label="Adding setting"
                    />
                </form>
            </x-crud.panel>
        @endif
    </section>
@endsection
