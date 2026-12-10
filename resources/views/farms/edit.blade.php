@extends('layouts.public')

@section('title', 'Edit Farm')

@section('description', 'Update your farm information.')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            @php
                $farms = $farmservice?->getCollection() ?? collect();
            @endphp

            <div class="space-y-5">
                <x-crud.page-heading title="Edit farm" description="Update your farm details and location." :back-url="route('farms.index')"
                    back-label="Back to my farms" />

                <x-crud.panel>
                    <form action="{{ route('farms.update', $data->id) }}" method="POST" class="space-y-6">
                        @method('PUT')

                        @include('farms._form')

                        <x-crud.form-actions :cancel-url="route('farms.index')" submit-label="Save changes" loading-label="Saving changes" />
                    </form>
                </x-crud.panel>
            </div>
        </div>
    </section>
@endsection
