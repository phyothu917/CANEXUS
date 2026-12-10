@extends('layouts.app')

@section('title', 'Factory details')
@section('description', 'Review registered factory information.')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-800">Factory details</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Review this factory profile and its associated account.
                </p>
            </div>

            <a href="{{ route('role.factories.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-200
                   bg-white px-4 py-2 text-sm font-medium text-slate-700
                   transition hover:bg-slate-50">
                Back to factories
            </a>
        </div>

        <div class="surface-card space-y-6 p-6">

            {{-- Factory heading --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">
                        {{ $data->name }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Factory ID: #{{ $data->id }}
                    </p>
                </div>

                @if ($data->is_active)
                    <span class="inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                        Active
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                        Inactive
                    </span>
                @endif
            </div>

            {{-- Factory information --}}
            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-800">
                    Factory information
                </h3>

                <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Factory name
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->name }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Factory status
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->is_active ? 'Active' : 'Inactive' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Description
                        </dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-slate-800">
                            {{ $data->description ?: 'Not provided' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Supply requirements
                        </dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-slate-800">
                            {{ $data->supply_requirements ?: 'Not provided' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Contact phone
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->contact_phone ?: 'Not provided' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Contact email
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->contact_email ?: 'Not provided' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Registered
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->created_at?->format('d M Y, h:i A') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Last updated
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->updated_at?->format('d M Y, h:i A') ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Associated factory account --}}
            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-800">
                    Factory Account
                </h3>

                @if ($data->user)
                    <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Account holder
                            </dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ collect([$data->user->first, $data->user->middle, $data->user->last])->filter()->implode(' ') ?:
                                    '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Email address
                            </dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ $data->user->email ?: 'Not provided' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Phone number
                            </dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ $data->user->phone ?: 'Not provided' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Account status
                            </dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ $data->user->is_active ? 'Active' : 'Inactive' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Email verification
                            </dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ $data->user->email_verified_at ? 'Verified' : 'Not verified' }}
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-slate-500">
                        No associated Factory Account was found.
                    </p>
                @endif
            </div>

        </div>
    </div>
@endsection
