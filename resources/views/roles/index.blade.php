@extends('layouts.app')

@section('title', 'Roles')
@section('description', 'Manage access roles and their permissions.')

@section('content')
    <section aria-labelledby="roles-heading">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="roles-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                    All roles
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Control what people can access across your workspace.
                </p>
            </div>

        </div>

        <div id="roles-results">
            @include('roles.partials.results')
        </div>
    </section>
@endsection
