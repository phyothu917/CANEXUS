@extends('layouts.app')

@section('title', 'Edit Knowledge Tag')
@section('description', 'Update this Knowledge Sharing topic.')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-crud.page-heading
            title="Edit article tag"
            description="Update the topic used to organize knowledge articles."
            :back-url="route('role.knowledge-tags.index')"
            back-label="Back to tags"
        />
        <x-crud.panel>
            <form action="{{ route('role.knowledge-tags.update', $data->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')
                @include('role.knowledge-tags._form', ['data' => $data])
                <x-crud.form-actions
                    :cancel-url="route('role.knowledge-tags.index')"
                    submit-label="Save changes"
                    loading-label="Saving changes"
                />
            </form>
        </x-crud.panel>
    </div>
@endsection
