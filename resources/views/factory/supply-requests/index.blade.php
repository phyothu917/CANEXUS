@extends('layouts.app')

@section('title', 'Supply Requests')
@section('description', 'Review supply requests submitted to your factory.')

@section('content')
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

        <section class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h3 class="font-semibold text-slate-900">Find a request</h3>
                <p class="mt-1 text-sm text-slate-500">Search and filter requests submitted to your factory.</p>
            </div>

            <form method="GET" action="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                class="space-y-4">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label for="request-search" class="sr-only">Farmer or request ID</label>
                        <input id="request-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="Farmer or request ID"
                            class="block w-full rounded-lg border-[#DED7CA] bg-[#FCFAF5] text-sm placeholder:text-slate-400 focus:border-[#C49A45] focus:ring-[#C49A45]">
                    </div>

                    <div>
                        <label for="request-status" class="sr-only">Status</label>
                        <select id="request-status" name="status"
                            class="block w-full rounded-lg border-[#DED7CA] bg-[#FCFAF5] text-sm text-slate-700 focus:border-[#C49A45] focus:ring-[#C49A45]">
                            <option value="">All statuses</option>
                            @foreach ($requestStatuses as $requestStatus)
                                <option value="{{ $requestStatus->key }}"
                                    @selected(($filters['status'] ?? '') === $requestStatus->key)>
                                    {{ $requestStatus->label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="request-area" class="sr-only">Procurement area</label>
                        <select id="request-area" name="region_id"
                            class="block w-full rounded-lg border-[#DED7CA] bg-[#FCFAF5] text-sm text-slate-700 focus:border-[#C49A45] focus:ring-[#C49A45]">
                            <option value="">All procurement areas</option>
                            @foreach ($procurementAreas as $area)
                                <option value="{{ $area->id }}" @selected((string) ($filters['region_id'] ?? '') === (string) $area->id)>
                                    {{ $area->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="request-submitted" class="sr-only">Submission date</label>
                        <select id="request-submitted" name="submitted"
                            class="block w-full rounded-lg border-[#DED7CA] bg-[#FCFAF5] text-sm text-slate-700 focus:border-[#C49A45] focus:ring-[#C49A45]">
                            <option value="">Any submission date</option>
                            <option value="today" @selected(($filters['submitted'] ?? '') === 'today')>Today</option>
                            <option value="7_days" @selected(($filters['submitted'] ?? '') === '7_days')>Last 7 days</option>
                            <option value="30_days" @selected(($filters['submitted'] ?? '') === '30_days')>Last 30 days</option>
                            <option value="90_days" @selected(($filters['submitted'] ?? '') === '90_days')>Last 90 days</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-[#344054] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#A47C2D]">
                        Apply filters
                    </button>
                    <a href="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                        class="text-sm font-medium text-slate-600 transition hover:text-[#94702F]">
                        Clear filters
                    </a>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm">
            <div class="border-b border-[#EEE7D9] px-5 py-4">
                <h3 class="font-semibold text-slate-900">Request history</h3>
                <p class="mt-1 text-sm text-slate-500">The latest requests for {{ $factory->name }}.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] divide-y divide-[#EEE7D9]">
                    <thead class="bg-[#FCFAF5]">
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Request ID</th>
                            <th class="px-5 py-3">Farmer</th>
                            <th class="px-5 py-3">Location</th>
                            <th class="px-5 py-3 text-right">Quantity</th>
                            <th class="px-5 py-3">Submitted</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1ECE2]">
                        @forelse ($supplyRequests as $supplyRequest)
                            @php
                                $status = $supplyRequest->statusItem?->key ?? 'unknown';
                                $statusClasses = match ($status) {
                                    'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                    'accepted' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                    'rejected' => 'bg-red-50 text-red-800 ring-red-200',
                                    'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
                                    default => 'bg-slate-100 text-slate-600 ring-slate-200',
                                };
                            @endphp
                            <tr class="text-sm">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="font-semibold text-slate-900">{{ $supplyRequest->request_number }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-medium text-slate-800">{{ $supplyRequest->farmer?->name ?? 'Farmer unavailable' }}</span>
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
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClasses }}">
                                        {{ $supplyRequest->statusItem->label }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="{{ route('role.factory.supply-requests.show', [
                                        'roleSlug' => request()->route('roleSlug'),
                                        'supplyRequest' => $supplyRequest,
                                    ]) }}"
                                        class="inline-flex items-center justify-center rounded-lg border border-[#D8CFBE] px-3 py-2 text-sm font-semibold text-[#725A2C] transition hover:bg-[#FBF6EA]">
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

    <script>
        document.querySelectorAll('.bulk-request-checkbox').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                const selected = document.querySelectorAll('.bulk-request-checkbox:checked');
                if (selected.length > 3) {
                    this.checked = false;
                    return;
                }
                const count = document.getElementById('bulk-selection-count');
                if (count) {
                    count.textContent = selected.length + ' of 3 requests selected';
                }
            });
        });
    </script>
@endsection
