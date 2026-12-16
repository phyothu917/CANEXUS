@extends('layouts.app')

@section('title', 'Edit Knowledge Article')
@section('description', 'Update this Knowledge Sharing article.')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-crud.page-heading
            title="Edit knowledge article"
            description="Update the article, its status, or its tags."
            :back-url="route('role.knowledge-posts.index')"
            back-label="Back to articles"
        />
        <x-crud.panel>
            <form action="{{ route('role.knowledge-posts.update', $data->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')
                @include('role.knowledge-posts._form', ['data' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.knowledge-posts.index')"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </div>
@endsection
