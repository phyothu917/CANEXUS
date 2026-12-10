@extends('layouts.app')

@section('title', 'User details')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-800">User details</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Review this account and its effective access.
                </p>
            </div>

            <a href="{{ route('role.users.index') }}"
                class="inline-flex items-center justify-center rounded-lg border border-slate-200
                   bg-white px-4 py-2 text-sm font-medium text-slate-700
                   transition hover:bg-slate-50">
                Back to users
            </a>
        </div>

        <div class="surface-card space-y-6 p-6">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">
                        {{ $data->name }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $data->email }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($data->is_active)
                        <span class="inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                            Active
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                            Inactive
                        </span>
                    @endif

                    @if ($data->email_verified_at)
                        <span class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                            Email verified
                        </span>
                    @else
                        <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                            Email unverified
                        </span>
                    @endif
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-800">
                    Account information
                </h3>

                <dl class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Full name
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->name }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Email address
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->email }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Phone number
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->phone ?: 'Not provided' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Assigned role
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->role?->name ?? 'No role assigned' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Email verification
                        </dt>
                        <dd class="mt-1 text-sm text-slate-800">
                            {{ $data->email_verified_at?->format('d M Y, h:i A') ?? 'Not verified' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Account created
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

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-800">
                    Effective permissions
                </h3>

                @php
                    $permissions = $data->getAllPermissions()->sortBy('name');
                @endphp

                @if ($permissions->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($permissions as $permission)
                            <span
                                class="inline-flex rounded-full bg-slate-100 px-3 py-1
                                   text-xs font-medium text-slate-700">
                                {{ $permission->name }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-500">
                        No permissions assigned to this account.
                    </p>
                @endif
            </div>

            @can('manage users')
                @if ($data->is_active)
                    @can('deactivate', $data)
                        <form method="POST" action="{{ route('role.users.deactivate', ['user' => $data->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-danger">
                                Deactivate account
                            </button>
                        </form>
                    @endcan
                @else
                    @can('activate', $data)
                        <form method="POST" action="{{ route('role.users.activate', ['user' => $data->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                Activate account
                            </button>
                        </form>
                    @endcan
                @endif
            @endcan

        </div>
    </div>
@endsection
