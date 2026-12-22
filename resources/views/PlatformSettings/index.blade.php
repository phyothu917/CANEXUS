@extends('layouts.app')

@section('title', 'Platform Settings')
@section('description', 'Manage database-backed platform settings.')

@section('content')
    <section class="space-y-5" aria-labelledby="platform-settings-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 id="platform-settings-heading" class="text-2xl font-semibold tracking-tight text-slate-900">
                    Platform Settings
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Manage settings stored for the platform. These values are not automatically applied to application behavior.
                </p>
            </div>
            <a href="{{ route('role.platform-settings.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Add setting
            </a>
        </div>

        <section class="surface-card overflow-hidden" aria-label="Platform settings list">
            @if ($platformsettings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[60rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th class="px-5 py-3 font-medium sm:px-6">Setting</th>
                                <th class="px-5 py-3 font-medium">Value</th>
                                <th class="px-5 py-3 font-medium">Type / Group</th>
                                <th class="px-5 py-3 font-medium">Visibility</th>
                                <th class="px-5 py-3 font-medium">Last updated by</th>
                                <th class="px-5 py-3 text-right font-medium sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($platformsettings as $setting)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="font-mono text-sm font-medium text-slate-800">{{ $setting->key }}</p>
                                        @if ($setting->description)
                                            <p class="mt-1 max-w-xs text-xs text-slate-500">
                                                {{ $setting->description }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="max-w-sm px-5 py-4">
                                        <span class="block max-w-sm truncate text-sm text-slate-700"
                                            title="{{ $setting->value }}">
                                            {{ $setting->value ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        <span>{{ $setting->type }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $setting->setting_group }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $setting->is_public ? 'Public' : 'Private' }}
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $setting->updater?->name ?: '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <div class="inline-flex items-center gap-3">
                                            <a href="{{ route('role.platform-settings.edit', ['id' => $setting->id]) }}"
                                                class="text-sm font-medium text-amber-700 hover:text-amber-800">
                                                Edit
                                            </a>
                                            <form method="POST"
                                                action="{{ route('role.platform-settings.destroy', ['id' => $setting->id]) }}"
                                                onsubmit="return confirm('Delete this platform setting?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-sm font-medium text-rose-600 hover:text-rose-700">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $platformsettings->links() }}
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-slate-700">No platform settings yet.</p>
                    <p class="mt-1 text-sm text-slate-500">Create a setting to add it to the platform settings catalog.</p>
                </div>
            @endif
        </section>
    </section>
@endsection
