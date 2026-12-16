@extends('layouts.app')

@section('title', 'Knowledge Tag')
@section('description', 'Knowledge article topic details.')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div>
            <a href="{{ route('role.knowledge-tags.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                ← Back to tags
            </a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ data_get($data, 'name') }}</h2>
        </div>
        <div class="surface-card space-y-4 p-6">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ data_get($data, 'description') ?: 'No description provided.' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created</dt>
                <dd class="mt-1 text-sm text-slate-700">
                    {{ data_get($data, 'created_at') ? \Illuminate\Support\Carbon::parse(data_get($data, 'created_at'))->format('M j, Y H:i') : '—' }}
                </dd>
            </div>
            <div class="flex justify-end">
                <a class="btn-primary" href="{{ route('role.knowledge-tags.edit', data_get($data, 'id')) }}">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit tag
                </a>
            </div>
        </div>
    </section>
@endsection
