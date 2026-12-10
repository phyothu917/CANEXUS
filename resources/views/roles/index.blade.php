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

            @can('create', \App\Models\Role::class)
                <a href="{{ route('role.roles.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Create role
                </a>
            @endcan
        </div>

        <div id="roles-results">
            @include('roles.partials.results')
        </div>
    </section>
@endsection
