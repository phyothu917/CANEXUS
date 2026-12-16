@extends('layouts.app')

@section('title', 'Create Knowledge Tag')
@section('description', 'Create a topic for organizing knowledge articles.')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-crud.page-heading
            title="Create article tag"
            description="Add a reusable topic for Knowledge Sharing articles."
            :back-url="route('role.knowledge-tags.index')"
            back-label="Back to tags"
        />
        <x-crud.panel>
            <form action="{{ route('role.knowledge-tags.store') }}" method="POST" class="space-y-5">
                @csrf
                @include('role.knowledge-tags._form')
                <x-crud.form-actions
                    :cancel-url="route('role.knowledge-tags.index')"
                    submit-label="Create tag"
                    loading-label="Creating tag"
                />
            </form>
        </x-crud.panel>
    </div>
@endsection
