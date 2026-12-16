@extends('layouts.app')

@section('title', 'Knowledge Article Tags')
@section('description', 'Manage topics used to organize knowledge articles.')

@section('content')
    @php($tags = $knowledgetags?->getCollection() ?? collect())

    <section class="space-y-5">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <a href="{{ route('role.knowledge-posts.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">
                    ← Back to articles
                </a>
                <h2 class="mt-2 text-lg font-semibold tracking-tight text-slate-900">Article tags</h2>
                <p class="mt-1 text-sm text-slate-500">Keep knowledge articles organized by topic.</p>
            </div>
            <a class="btn-primary" href="{{ route('role.knowledge-tags.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> New tag
            </a>
        </div>

        <div class="surface-card overflow-hidden">
            @if ($tags->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3.5 font-medium sm:px-6">Tag</th>
                                <th class="px-5 py-3.5 font-medium">Description</th>
                                <th class="px-5 py-3.5 text-right font-medium sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($tags as $tag)
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4 text-sm font-semibold text-slate-800 sm:px-6">{{ data_get($tag, 'name') }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ data_get($tag, 'description') ?: '—' }}</td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a class="icon-button" href="{{ route('role.knowledge-tags.show', data_get($tag, 'id')) }}" aria-label="View tag">
                                                <x-icon name="eye" class="h-4 w-4" />
                                            </a>
                                            <a class="icon-button" href="{{ route('role.knowledge-tags.edit', data_get($tag, 'id')) }}" aria-label="Edit tag">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <x-crud.delete-button
                                                :action="route('role.knowledge-tags.destroy', data_get($tag, 'id'))"
                                                title="Delete tag?"
                                                :message="'Delete the ' . data_get($tag, 'name', 'tag') . ' tag? It will be removed from articles.'"
                                                aria-label="Delete tag"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $knowledgetags->links() }}</div>
            @else
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="tags" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900">No tags yet</h3>
                    <p class="mt-1 text-sm text-slate-500">Create tags to help categorize knowledge articles.</p>
                    <a class="btn-primary mt-5" href="{{ route('role.knowledge-tags.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> New tag
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
