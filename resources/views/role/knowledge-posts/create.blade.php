@extends('layouts.app')

@section('title', 'Create Knowledge Article')
@section('description', 'Write an article for Knowledge Sharing.')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-crud.page-heading
            title="Create knowledge article"
            description="Share a useful guide or update with the CANEXUS community."
            :back-url="route('role.knowledge-posts.index')"
            back-label="Back to articles"
        />
        <x-crud.panel>
            <form action="{{ route('role.knowledge-posts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @include('role.knowledge-posts._form')
                <x-crud.form-actions
                    :cancel-url="route('role.knowledge-posts.index')"
                    submit-label="Create article"
                    loading-label="Creating article"
                />
            </form>
        </x-crud.panel>
    </div>
@endsection
