@extends('layouts.app')

@section('title', 'Edit Platform Setting')
@section('description', 'Update a database-backed platform setting.')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5" aria-labelledby="platform-setting-edit-heading">
        <div>
            <h1 id="platform-setting-edit-heading" class="text-2xl font-semibold tracking-tight text-slate-900">
                Edit Platform Setting
            </h1>
            <p class="mt-1 text-sm text-slate-500">Update the stored value or metadata for this setting.</p>
        </div>

        @include('PlatformSettings._form', ['data' => $data])
    </section>
@endsection
