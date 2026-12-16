@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="mx-auto max-w-5xl">
        <header class="mb-7 flex flex-wrap items-end justify-between gap-5">
            <div class="flex items-start gap-4">
                <span
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-100">
                    <x-icon name="bell" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Factory Workspace</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Notifications</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                        Updates about supply requests, staff, trips, deliveries, and payments.
                    </p>
                </div>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('role.notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <x-icon name="check" class="h-4 w-4" />
                        Mark all as read
                    </button>
                </form>
            @endif
        </header>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            aria-labelledby="notifications-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div>
                    <h2 id="notifications-heading" class="text-lg font-bold text-slate-900">Activity updates</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ number_format($unreadCount) }} unread</p>
                </div>
                @if ($notifications->total() > 0)
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        {{ number_format($notifications->total()) }}
                        {{ \Illuminate\Support\Str::plural('notification', $notifications->total()) }}
                    </span>
                @endif
            </div>

            @if ($notifications->isEmpty())
                <div class="px-6 py-16 text-center">
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 text-indigo-500 ring-1 ring-inset ring-slate-200">
                        <x-icon name="bell" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">You’re all caught up</h3>
                    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                        Updates about your Factory activity will appear here.
                    </p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($notifications as $notification)
                        @php
                            $notificationData = $notification->data;
                            $categoryIcon = match ($notificationData['category'] ?? '') {
                                'supply_request' => 'clipboard-list',
                                'membership' => 'users-round',
                                'delivery' => 'truck',
                                'payment' => 'wallet',
                                default => 'bell',
                            };
                        @endphp
                        <article @class([
                            'flex flex-wrap items-start gap-4 px-5 py-5 sm:px-6',
                            'bg-indigo-50/40' => $notification->unread(),
                        ])>
                            <span
                                class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-indigo-600 ring-1 ring-inset ring-slate-200">
                                <x-icon name="{{ $categoryIcon }}" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-900">
                                        {{ $notificationData['title'] ?? 'Notification' }}
                                    </h3>
                                    @if ($notification->unread())
                                        <span
                                            class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-700">
                                            New
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm leading-6 text-slate-600">
                                    {{ $notificationData['message'] ?? '' }}
                                </p>
                                <p class="mt-2 text-xs text-slate-500">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </p>
                            </div>
                            <div class="ml-auto flex items-center gap-3">
                                @if (!empty($notificationData['url']))
                                    <a href="{{ $notificationData['url'] }}"
                                        class="text-xs font-semibold text-indigo-700 hover:underline">
                                        Open
                                    </a>
                                @endif
                                @if ($notification->unread())
                                    <form method="POST"
                                        action="{{ route('role.notifications.read', ['notification' => $notification->id]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                            Mark as read
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($notifications->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
