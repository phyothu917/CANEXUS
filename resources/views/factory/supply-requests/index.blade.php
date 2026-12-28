@extends('layouts.app')

@section('title', 'Supply Requests')
@section('description', 'Review supply requests submitted to your factory.')

@section('content')
    <style>
        @keyframes supply-request-row-enter {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .supply-request-row-enter {
            animation: supply-request-row-enter 280ms ease-out both;
        }

        @media (prefers-reduced-motion: reduce) {
            .supply-request-row-enter {
                animation: none;
            }
        }
    </style>

    <div class="space-y-6">
        <div>
            <p class="text-sm font-medium text-[#94702F]">{{ $factory->name }}</p>
            <h2 class="mt-1 text-2xl font-semibold text-slate-900">Supply Requests</h2>
            <p class="mt-1 text-sm text-slate-600">Review requests submitted by farmers and record your decision.</p>
        </div>


        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                [
                    'label' => 'Total Requests',
                    'value' => $totalCount,
                    'icon' => 'file-text',
                    'iconClasses' => 'bg-[#F5EBD5] text-[#94702F]',
                    'valueClasses' => 'text-slate-900',
                ],
                [
                    'label' => 'Pending',
                    'value' => $pendingCount,
                    'icon' => 'clock-3',
                    'iconClasses' => 'bg-amber-50 text-amber-700',
                    'valueClasses' => 'text-amber-700',
                ],
                [
                    'label' => 'Approved',
                    'value' => $acceptedCount,
                    'icon' => 'check-circle',
                    'iconClasses' => 'bg-emerald-50 text-emerald-700',
                    'valueClasses' => 'text-emerald-700',
                ],
                [
                    'label' => 'Rejected',
                    'value' => $rejectedCount,
                    'icon' => 'x',
                    'iconClasses' => 'bg-red-50 text-red-700',
                    'valueClasses' => 'text-red-700',
                ],
            ] as $summary)
                <div class="flex items-center gap-4 rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $summary['iconClasses'] }}">
                        <x-icon :name="$summary['icon']" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-sm text-slate-500">{{ $summary['label'] }}</p>
                        <p class="mt-1 text-2xl font-semibold {{ $summary['valueClasses'] }}">{{ $summary['value'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm">
            <div class="border-b border-[#EEE7D9] px-5 py-5 sm:px-6">
                <h3 class="text-sm font-bold text-[#1E293B]">Request history</h3>
                <p class="mt-1 text-xs text-slate-500">The latest requests for {{ $factory->name }}.</p>

                <form method="GET"
                    action="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                    class="mt-4 flex flex-nowrap items-center gap-2.5 overflow-x-auto">
                    <label for="request-search" class="sr-only">Farmer name or request ID</label>
                    <div class="relative min-w-[240px] flex-1">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        <input id="request-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="Search farmer or request ID..."
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-9 pr-8 text-xs text-[#1E293B] placeholder:text-slate-400 focus:border-[#9B752C] focus:outline-none">
                    </div>

                    <label for="request-status" class="sr-only">Status</label>
                    <div class="w-[180px] shrink-0">
                        <select id="request-status" name="status"
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-3 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All statuses</option>
                            @foreach ($requestStatuses as $requestStatus)
                                <option value="{{ $requestStatus->key }}"
                                    @selected(($filters['status'] ?? '') === $requestStatus->key)>
                                    {{ $requestStatus->label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <label for="request-area" class="sr-only">Procurement area</label>
                    <div class="w-[190px] shrink-0">
                        <select id="request-area" name="region_id"
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-3 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">All procurement areas</option>
                            @foreach ($procurementAreas as $area)
                                <option value="{{ $area->id }}" @selected((string) ($filters['region_id'] ?? '') === (string) $area->id)>
                                    {{ $area->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <label for="request-submitted" class="sr-only">Submission date</label>
                    <div class="w-[180px] shrink-0">
                        <select id="request-submitted" name="submitted"
                            class="w-full rounded-xl border border-[#E5DEC9] bg-white py-2 pl-3 pr-8 text-xs text-[#1E293B] focus:border-[#9B752C] focus:outline-none">
                            <option value="">Any submission date</option>
                            <option value="today" @selected(($filters['submitted'] ?? '') === 'today')>Today</option>
                            <option value="7_days" @selected(($filters['submitted'] ?? '') === '7_days')>Last 7 days</option>
                            <option value="30_days" @selected(($filters['submitted'] ?? '') === '30_days')>Last 30 days</option>
                            <option value="90_days" @selected(($filters['submitted'] ?? '') === '90_days')>Last 90 days</option>
                        </select>
                    </div>

                    <button type="submit"
                        class="btn-primary min-h-0 shrink-0 rounded-xl px-4 py-2 text-xs font-semibold">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
                        Search
                    </button>

                    @if (request()->hasAny(['search', 'status', 'region_id', 'submitted']))
                        <a href="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                            class="inline-flex shrink-0 items-center rounded-xl border border-[#D8CFBD] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] transition hover:bg-[#F9F7F3]">
                            Clear Filters
                        </a>
                    @endif
                </form>
            </div>

            <div class="w-full min-w-0 overflow-x-auto border-t border-slate-100">
                <table class="w-full min-w-[65rem] border-collapse text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th scope="col" class="px-5 py-3 font-medium sm:px-6">Request ID</th>
                            <th scope="col" class="px-5 py-3 font-medium">Farmer</th>
                            <th scope="col" class="px-5 py-3 font-medium">Location</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Quantity</th>
                            <th scope="col" class="px-5 py-3 font-medium">Submitted</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($supplyRequests as $supplyRequest)
                            @php
                                $status = $supplyRequest->statusItem?->key ?? 'unknown';
                                $statusClasses = match ($status) {
                                    'pending' => ['pill' => 'bg-amber-50 text-amber-800 ring-amber-200', 'dot' => 'bg-amber-500'],
                                    'accepted' => ['pill' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'dot' => 'bg-emerald-500'],
                                    'rejected' => ['pill' => 'bg-rose-50 text-rose-700 ring-rose-200', 'dot' => 'bg-rose-500'],
                                    'cancelled' => ['pill' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
                                    default => ['pill' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
                                };
                                $farmer = $supplyRequest->farmer;
                                $farmerName = $farmer?->name ?? 'Farmer unavailable';
                                $farmerProfileImage = $farmer?->profileImage();
                                $hasFarmerProfileImage = $farmerProfileImage
                                    && \Illuminate\Support\Facades\Storage::disk('private')->exists($farmerProfileImage->url);
                            @endphp
                            <tr class="supply-request-row-enter group text-sm transition-colors duration-200 hover:bg-slate-50/70 motion-reduce:transition-none"
                                style="animation-delay: {{ min($loop->index * 35, 280) }}ms">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="font-semibold text-slate-900">{{ $supplyRequest->request_number }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($farmer && $hasFarmerProfileImage)
                                            <img src="{{ route('role.factory.supply-requests.farmer-profile-image', [
                                                'roleSlug' => request()->route('roleSlug'),
                                                'supplyRequest' => $supplyRequest->id,
                                            ]) }}?v={{ sha1($farmerProfileImage->url) }}"
                                                alt="{{ $farmerName }} profile photo"
                                                class="h-9 w-9 shrink-0 rounded-full object-cover ring-1 ring-amber-100 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                        @else
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs font-semibold text-amber-800 transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                                {{ strtoupper(substr($farmerName, 0, 1)) }}
                                            </span>
                                        @endif
                                        <span class="font-medium text-slate-800">{{ $farmerName }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-medium text-slate-800">{{ $supplyRequest->township?->name ?? 'Not specified' }}</span>
                                    @if ($supplyRequest->farm_location)
                                        <span class="mt-1 block text-xs text-slate-500">{{ $supplyRequest->farm_location }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <span class="font-medium text-slate-800">{{ number_format((float) $supplyRequest->requested_quantity, 2) }} tons</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $supplyRequest->created_at?->format('d M Y') ?? 'Not available' }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusClasses['pill'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $statusClasses['dot'] }}"></span>
                                        {{ $supplyRequest->statusItem->label }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <a href="{{ route('role.factory.supply-requests.show', [
                                        'roleSlug' => request()->route('roleSlug'),
                                        'supplyRequest' => $supplyRequest,
                                    ]) }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors duration-200 hover:bg-slate-50 motion-reduce:transition-none">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <x-icon name="file-text" class="mx-auto h-10 w-10 text-slate-400" />
                                    <h4 class="mt-3 font-semibold text-slate-900">No supply requests found</h4>
                                    <p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($supplyRequests->total() > 0)
                <div class="flex flex-col gap-3 border-t border-[#EEE7D9] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-500">
                        Showing {{ $supplyRequests->firstItem() }}–{{ $supplyRequests->lastItem() }}
                        of {{ $supplyRequests->total() }} requests
                    </p>
                    @if ($supplyRequests->hasPages())
                        <div>{{ $supplyRequests->links() }}</div>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
