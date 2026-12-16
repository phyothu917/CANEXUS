@extends('layouts.public')

@section('title', 'My Notifications')

@section('content')
    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-5 text-xs font-medium text-[#7B7D78]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-[#A47C2D]">Home</a>
                <span class="mx-2 text-[#C8BEAA]">/</span>
                <span class="text-[#344054]">My Notifications</span>
            </nav>

            <header class="mb-7 flex flex-wrap items-end justify-between gap-5">
                <div class="flex items-start gap-4">
                    <span
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#F0E4C9] text-[#A47C2D] ring-1 ring-inset ring-[#E5D5B4]">
                        <x-icon name="bell" class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47C2D]">Farmer Portal</p>
                        <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#344054]">My Notifications</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-[#7C8491]">
                            Updates about your supply requests, deliveries, and payments.
                        </p>
                    </div>
                </div>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('farmer.notifications.read-all') }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg border border-[#D9C89F] bg-white px-4 py-2.5 text-sm font-semibold text-[#805E20] transition hover:bg-[#F8F3E9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#A47C2D]">
                            <x-icon name="check" class="h-4 w-4" />
                            Mark all as read
                        </button>
                    </form>
                @endif
            </header>

            <section class="overflow-hidden rounded-2xl border border-[#E7DECD] bg-white shadow-sm"
                aria-labelledby="notifications-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EEE9DF] px-5 py-5 sm:px-6">
                    <div>
                        <h2 id="notifications-heading" class="text-lg font-bold text-[#344054]">Activity updates</h2>
                        <p class="mt-1 text-sm text-[#8A8F98]">
                            {{ number_format($unreadCount) }} unread
                        </p>
                    </div>
                    @if ($notifications->total() > 0)
                        <span class="rounded-full bg-[#F8F3E9] px-3 py-1.5 text-xs font-semibold text-[#725A2C]">
                            {{ number_format($notifications->total()) }}
                            {{ \Illuminate\Support\Str::plural('notification', $notifications->total()) }}
                        </span>
                    @endif
                </div>

                @if ($notifications->isEmpty())
                    <div class="px-6 py-16 text-center">
                        <span
                            class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F8F3E9] text-[#A47C2D] ring-1 ring-inset ring-[#EEE2CA]">
                            <x-icon name="bell" class="h-7 w-7" />
                        </span>
                        <h3 class="mt-4 text-base font-semibold text-[#344054]">You’re all caught up</h3>
                        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#8A8F98]">
                            Updates about your requests, delivery trips, and payments will appear here.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-[#F1ECE2]">
                        @foreach ($notifications as $notification)
                            @php
                                $notificationData = $notification->data;
                                $categoryIcon = match ($notificationData['category'] ?? '') {
                                    'supply_request' => 'file-text',
                                    'delivery' => 'truck',
                                    'payment' => 'wallet',
                                    default => 'bell',
                                };
                            @endphp
                            <article @class([
                                'flex flex-wrap items-start gap-4 px-5 py-5 sm:px-6',
                                'bg-[#FCFAF5]' => $notification->unread(),
                            ])>
                                <span
                                    class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#F8F3E9] text-[#A47C2D] ring-1 ring-inset ring-[#EEE2CA]">
                                    <x-icon name="{{ $categoryIcon }}" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-semibold text-[#344054]">
                                            {{ $notificationData['title'] ?? 'Notification' }}
                                        </h3>
                                        @if ($notification->unread())
                                            <span
                                                class="rounded-full bg-[#F0E4C9] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#805E20]">
                                                New
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm leading-6 text-[#596273]">
                                        {{ $notificationData['message'] ?? '' }}
                                    </p>
                                    <p class="mt-2 text-xs text-[#8A8F98]">
                                        {{ $notification->created_at?->diffForHumans() }}
                                    </p>
                                </div>
                                <div class="ml-auto flex items-center gap-3">
                                    @if (!empty($notificationData['url']))
                                        <a href="{{ $notificationData['url'] }}"
                                            class="text-xs font-semibold text-[#805E20] hover:underline">
                                            Open
                                        </a>
                                    @endif
                                    @if ($notification->unread())
                                        <form method="POST"
                                            action="{{ route('farmer.notifications.read', ['notification' => $notification->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="text-xs font-semibold text-[#596273] hover:text-[#344054]">
                                                Mark as read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($notifications->hasPages())
                        <div class="border-t border-[#EEE9DF] px-5 py-4 sm:px-6">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </section>
@endsection
