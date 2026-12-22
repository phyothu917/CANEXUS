@extends('layouts.app')

@section('title', 'Add Platform Setting')
@section('description', 'Add a database-backed platform setting.')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5" aria-labelledby="platform-setting-create-heading">
        <div>
            <h1 id="platform-setting-create-heading" class="text-2xl font-semibold tracking-tight text-slate-900">
                Add Platform Setting
            </h1>
            <p class="mt-1 text-sm text-slate-500">Store a setting and its metadata for platform administrators.</p>
        </div>

        @include('PlatformSettings._form')
    </section>
@endsection
