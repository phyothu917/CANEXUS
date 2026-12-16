@extends('layouts.app')

@section('title', data_get($data, 'title', 'Knowledge Article'))
@section('description', 'Knowledge article details.')

@section('content')
    @php($post = $data)
    <section class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('role.knowledge-posts.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    ← Back to articles
                </a>
                <h2 class="mt-3 text-2xl font-semibold text-slate-900">{{ data_get($post, 'title') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ data_get($post, 'slug') }}</p>
            </div>
            <a class="btn-secondary" href="{{ route('role.knowledge-posts.edit', data_get($post, 'id')) }}">
                <x-icon name="pencil" class="h-4 w-4" /> Edit article
            </a>
        </div>

        <article class="surface-card space-y-5 p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                    {{ ucfirst(data_get($post, 'status')) }}
                </span>
                @foreach (data_get($post, 'tags', []) as $tag)
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">
                        {{ data_get($tag, 'name') }}
                    </span>
                @endforeach
                @if (data_get($post, 'published_at'))
                    <span class="text-xs text-slate-500">
                        Published {{ \Illuminate\Support\Carbon::parse(data_get($post, 'published_at'))->format('M j, Y H:i') }}
                    </span>
                @endif
            </div>
            @if (data_get($post, 'excerpt'))
                <p class="border-l-2 border-indigo-200 pl-4 text-sm text-slate-600">{{ data_get($post, 'excerpt') }}</p>
            @endif
            <div class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ data_get($post, 'content') }}</div>
        </article>
    </section>
@endsection
