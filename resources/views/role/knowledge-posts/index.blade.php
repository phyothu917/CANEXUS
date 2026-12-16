@extends('layouts.app')

@section('title', 'Knowledge Sharing')
@section('description', 'Create and manage knowledge articles for CANEXUS.')

@section('content')
    @php($posts = $knowledgeposts?->getCollection() ?? collect())

    <section class="space-y-5">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900">Knowledge articles</h2>
                <p class="mt-1 text-sm text-slate-500">Write and organize guidance shared across CANEXUS.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a class="btn-secondary" href="{{ route('role.knowledge-tags.index') }}">
                    <x-icon name="tags" class="h-4 w-4" /> Manage tags
                </a>
                <a class="btn-primary" href="{{ route('role.knowledge-posts.create') }}">
                    <x-icon name="plus" class="h-4 w-4" /> New article
                </a>
            </div>
        </div>

        <div class="surface-card overflow-hidden">
            @if ($posts->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3.5 font-medium sm:px-6">Article</th>
                                <th class="px-5 py-3.5 font-medium">Tags</th>
                                <th class="px-5 py-3.5 font-medium">Status</th>
                                <th class="px-5 py-3.5 font-medium">Published</th>
                                <th class="px-5 py-3.5 text-right font-medium sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($posts as $post)
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-semibold text-slate-800">{{ data_get($post, 'title') }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ data_get($post, 'slug') }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse (data_get($post, 'tags', []) as $tag)
                                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700">
                                                    {{ data_get($tag, 'name') }}
                                                </span>
                                            @empty
                                                <span class="text-sm text-slate-400">—</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @php($status = data_get($post, 'status'))
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $status === 'published',
                                            'bg-amber-50 text-amber-700' => $status === 'draft',
                                            'bg-slate-100 text-slate-600' => $status === 'archived',
                                        ])>{{ ucfirst($status) }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ data_get($post, 'published_at') ? \Illuminate\Support\Carbon::parse(data_get($post, 'published_at'))->format('M j, Y') : '—' }}
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a class="icon-button" href="{{ route('role.knowledge-posts.show', data_get($post, 'id')) }}" aria-label="View article">
                                                <x-icon name="eye" class="h-4 w-4" />
                                            </a>
                                            <a class="icon-button" href="{{ route('role.knowledge-posts.edit', data_get($post, 'id')) }}" aria-label="Edit article">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <x-crud.delete-button
                                                :action="route('role.knowledge-posts.destroy', data_get($post, 'id'))"
                                                title="Delete article?"
                                                :message="'Delete ' . data_get($post, 'title', 'this article') . '?'"
                                                aria-label="Delete article"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $knowledgeposts->links() }}</div>
            @else
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="book-open" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900">No knowledge articles yet</h3>
                    <p class="mt-1 text-sm text-slate-500">Create the first article to share practical guidance.</p>
                    <a class="btn-primary mt-5" href="{{ route('role.knowledge-posts.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> New article
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
