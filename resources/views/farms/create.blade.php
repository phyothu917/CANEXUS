@extends('layouts.public')

@section('title', 'Add Farm')

@section('description', 'Register your sugarcane farm.')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            @php
                $farms = $farmservice?->getCollection() ?? collect();
            @endphp

            <div class="space-y-5">
                <x-crud.page-heading title="Add a farm" description="Register your farm and its location." :back-url="route('farms.index')"
                    back-label="Back to my farms" />

                <x-crud.panel>
                    <form action="{{ route('farms.store') }}" method="POST" class="space-y-6">
                        @include('farms._form')

                        <x-crud.form-actions :cancel-url="route('farms.index')" submit-label="Register farm"
                            loading-label="Registering farm" />
                    </form>
                </x-crud.panel>
            </div>
        </div>
    </section>
@endsection
