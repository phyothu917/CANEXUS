@extends('layouts.app')

@section('title', 'Users')
@section('description', 'View registered workspace accounts.')

@section('content')
    <section aria-labelledby="users-heading">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="users-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                    All users
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    {{ number_format($users->total()) }}
                    {{ \Illuminate\Support\Str::plural('account', $users->total()) }}
                    in your workspace
                </p>
            </div>
        </div>

        @php
            $filters = [];
        @endphp

        <div id="users-results">
            @include('users.partials.results')
        </div>
    </section>
@endsection
