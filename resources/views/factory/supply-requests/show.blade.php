@extends('layouts.app')

@section('title', 'Review Supply Request')
@section('description', 'Request details and factory review.')

@section('content')
    @php
        $supplyRequest = $data;
        $factory = $supplyRequest->factory;
        $capacitySeason = $factory->procurementSeasons()
            ->withSum([
                'supplyRequests as accepted_cane_tons' => fn ($query) => $query
                    ->whereHas('statusItem', fn ($statusQuery) => $statusQuery
                        ->where('key', 'accepted')
                        ->whereHas('category', fn ($categoryQuery) =>
                            $categoryQuery->where('key', 'supply-request-status')
                        )
                    ),
            ], 'accepted_quantity')
            ->orderByDesc('starting_date')
            ->orderByDesc('id')
            ->first();
        $status = $supplyRequest->statusItem?->key ?? 'unknown';
        $statusClasses = match ($status) {
            'pending' => 'border-amber-200 bg-amber-50 text-amber-800',
            'accepted' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'rejected' => 'border-red-200 bg-red-50 text-red-800',
            'cancelled' => 'border-slate-200 bg-slate-50 text-slate-600',
            default => 'border-slate-200 bg-slate-50 text-slate-600',
        };
        $estimateCurrency = strtoupper($supplyRequest->estimated_currency ?? 'MMK');
        $estimateQuantity = (float) $supplyRequest->requested_quantity;
        $estimateDistance = (float) ($supplyRequest->estimated_distance_miles ?? 0);
        $transportMethod = $supplyRequest->estimated_transport_cost_method;
        $transportRate = (float) ($supplyRequest->estimated_transport_rate ?? 0);
        $laborMethod = $supplyRequest->estimated_labor_cost_method;
        $laborRate = (float) ($supplyRequest->estimated_labor_rate ?? 0);
        $transportBasis = match ($transportMethod) {
            \App\Models\FactoryCostSetting::METHOD_PER_TON =>
                number_format($estimateQuantity, 2) . ' tons × ' . number_format($transportRate, 2) . ' ' . $estimateCurrency . ' / ton',
            \App\Models\FactoryCostSetting::METHOD_PER_MILE =>
                number_format($estimateDistance, 2) . ' miles × ' . number_format($transportRate, 2) . ' ' . $estimateCurrency . ' / mile',
            \App\Models\FactoryCostSetting::METHOD_PER_TON_MILE =>
                number_format($estimateQuantity, 2) . ' tons × ' . number_format($estimateDistance, 2) . ' miles × ' . number_format($transportRate, 2) . ' ' . $estimateCurrency . ' / ton-mile',
            \App\Models\FactoryCostSetting::METHOD_PER_TRIP =>
                number_format($transportRate, 2) . ' ' . $estimateCurrency . ' / trip; trip count unavailable',
            default => 'Calculation details unavailable',
        };
        $laborBasis = match ($laborMethod) {
            \App\Models\FactoryCostSetting::METHOD_PER_TON =>
                number_format($estimateQuantity, 2) . ' tons × ' . number_format($laborRate, 2) . ' ' . $estimateCurrency . ' / ton',
            \App\Models\FactoryCostSetting::METHOD_PER_TRIP =>
                number_format($laborRate, 2) . ' ' . $estimateCurrency . ' / trip; trip count unavailable',
            default => 'Calculation details unavailable',
        };
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <a href="{{ route('role.factory.supply-requests.index', ['roleSlug' => request()->route('roleSlug')]) }}"
            class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to supply requests
        </a>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm text-slate-500">{{ $factory->name }}</p>
                    <h2 class="mt-1 text-xl font-semibold text-slate-900">{{ $supplyRequest->request_number }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Submitted {{ $supplyRequest->created_at?->format('d M Y, h:i A') }}
                    </p>
                </div>
                <span class="w-fit rounded-full border px-3 py-1 text-sm font-medium {{ $statusClasses }}">
                    {{ $supplyRequest->statusItem->label }}
                </span>
            </div>
        </section>

        @if ($status === 'pending')
            <section class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="font-semibold text-slate-900">Review decision</h3>
                <p class="mt-1 text-sm text-slate-500">Accept the requested quantity or reject the request with a reason.</p>

                <div class="mt-5 grid gap-6 lg:grid-cols-2">
                    <form method="POST" action="{{ route('role.factory.supply-requests.accept', [
                        'roleSlug' => request()->route('roleSlug'),
                        'supplyRequest' => $supplyRequest,
                    ]) }}" class="flex h-full flex-col rounded-lg border border-emerald-200 bg-emerald-50/40 p-4">
                        @csrf
                        @method('PUT')
                        <div class="flex-1">
                            <label for="accepted_quantity" class="text-sm font-medium text-slate-700">Accepted quantity (tons)</label>
                            <input id="accepted_quantity" name="accepted_quantity" type="number" min="0.01"
                                max="{{ $supplyRequest->requested_quantity }}" step="0.01" required
                                value="{{ old('accepted_quantity', $supplyRequest->requested_quantity) }}"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="mt-1 text-xs text-slate-500">Maximum {{ number_format((float) $supplyRequest->requested_quantity, 2) }} tons.</p>
                        </div>
                        <div class="mt-4">
                            <label for="transport_scheduled_at" class="text-sm font-medium text-slate-700">When we will bring the truck</label>
                            <input id="transport_scheduled_at" name="transport_scheduled_at" type="datetime-local"
                                min="{{ now()->format('Y-m-d\\TH:i') }}" required
                                value="{{ old('transport_scheduled_at') }}"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <x-input-error :messages="$errors->get('transport_scheduled_at')" />
                        </div>
                        <div class="mt-4">
                            <label for="transport_team_id" class="text-sm font-medium text-slate-700">Transport team that will collect the cane</label>
                            <select id="transport_team_id" name="transport_team_id" required
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Select transport team</option>
                                @foreach ($transportTeams as $transportTeam)
                                    <option value="{{ $transportTeam->id }}" @selected((int) old('transport_team_id') === (int) $transportTeam->id)>
                                        {{ $transportTeam->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('transport_team_id')" />
                        </div>
                        <div class="mt-4">
                            <label for="transport_note" class="text-sm font-medium text-slate-700">Note for farmer</label>
                            <textarea id="transport_note" name="transport_note" rows="3" maxlength="2000"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                placeholder="Example: Truck will arrive at the farm gate at 6:00 AM.">{{ old('transport_note') }}</textarea>
                            <x-input-error :messages="$errors->get('transport_note')" />
                        </div>
                        <button type="submit" class="btn-primary mt-5 w-full gap-2 py-3 font-semibold">
                            <x-icon name="check" class="h-4 w-4" />
                            Accept Supply Request
                        </button>
                    </form>

                    <form method="POST" action="{{ route('role.factory.supply-requests.reject', [
                        'roleSlug' => request()->route('roleSlug'),
                        'supplyRequest' => $supplyRequest,
                    ]) }}" class="space-y-4 rounded-lg border border-slate-200 p-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="rejection_reason" class="text-sm font-medium text-slate-700">Reason for rejection</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="2000" required
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('rejection_reason') }}</textarea>
                        </div>
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                            Reject request
                        </button>
                    </form>
                </div>
            </section>
        @else
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Review outcome</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                    @if ($status === 'accepted')
                        <div>
                            <dt class="text-sm text-slate-500">Accepted quantity</dt>
                            <dd class="mt-1 font-medium text-slate-900">{{ number_format((float) $supplyRequest->accepted_quantity, 2) }} tons</dd>
                        </div>
                        @if ($supplyRequest->transport_scheduled_at)
                            <div>
                                <dt class="text-sm text-slate-500">Scheduled transport</dt>
                                <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->transport_scheduled_at->format('d M Y, h:i A') }}</dd>
                            </div>
                        @endif
                        @if ($supplyRequest->transportTeam)
                            <div>
                                <dt class="text-sm text-slate-500">Transport team</dt>
                                <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->transportTeam->name }}</dd>
                            </div>
                        @endif
                    @endif
                    @if ($supplyRequest->rejection_reason)
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-slate-500">Rejection reason</dt>
                            <dd class="mt-1 whitespace-pre-line font-medium text-slate-900">{{ $supplyRequest->rejection_reason }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-sm text-slate-500">Reviewed by</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->reviewer?->name ?? 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Reviewed at</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->reviewed_at?->format('d M Y, h:i A') ?? 'Unavailable' }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        @if ($capacitySeason)
            @php
                $totalCapacity = (float) ($capacitySeason->total_capacity_tons ?? 0);
                $acceptedCane = (float) ($capacitySeason->accepted_cane_tons ?? 0);
                $remainingCapacity = max(0, $totalCapacity - $acceptedCane);
                $capacityPercent = $totalCapacity > 0
                    ? floor(min(100, ($acceptedCane / $totalCapacity) * 100) * 100) / 100
                    : 0;
                $seasonStatus = $capacitySeason->procurementStatus();
                $seasonStatusLabel = match ($seasonStatus) {
                    \App\Models\ProcurementSeason::STATUS_OPEN => 'Procurement open',
                    \App\Models\ProcurementSeason::STATUS_UPCOMING => 'Coming soon',
                    \App\Models\ProcurementSeason::STATUS_CLOSED => 'Season closed',
                    \App\Models\ProcurementSeason::STATUS_CAPACITY_REACHED => 'Capacity reached',
                    default => 'Dates not announced',
                };
                $seasonStatusClasses = match ($seasonStatus) {
                    \App\Models\ProcurementSeason::STATUS_OPEN => 'bg-emerald-100 text-emerald-800',
                    \App\Models\ProcurementSeason::STATUS_UPCOMING => 'bg-amber-100 text-amber-800',
                    default => 'bg-slate-100 text-slate-700',
                };
            @endphp
            <section class="overflow-hidden rounded-2xl border border-[#E8E0D1] bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4 bg-gradient-to-r from-[#263040] to-[#3D4B5F] px-5 py-5 text-white sm:px-6">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-[#E8C978]">
                            <x-icon name="gauge" class="h-6 w-6" />
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/65">Latest procurement season</p>
                            <h3 class="mt-1 text-lg font-bold">Factory Capacity Overview</h3>
                            <p class="mt-1 text-sm text-white/75">
                                @if ($capacitySeason->starting_date)
                                    {{ $capacitySeason->starting_date->format('d M Y') }}
                                    @if ($capacitySeason->ending_date)
                                        – {{ $capacitySeason->ending_date->format('d M Y') }}
                                    @endif
                                @else
                                    Dates not announced
                                @endif
                            </p>
                        </div>
                    </div>
                    <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $seasonStatusClasses }}">
                        {{ $seasonStatusLabel }}
                    </span>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-[#EEE7D9] bg-[#FCFAF5] p-4">
                            <p class="text-xs font-medium text-slate-500">Total capacity</p>
                            <p class="mt-2 text-xl font-bold text-slate-900">{{ number_format($totalCapacity, 2) }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">tons available this season</p>
                        </div>
                        <div class="rounded-xl border border-amber-100 bg-amber-50/70 p-4">
                            <p class="text-xs font-medium text-amber-800">Accepted cane</p>
                            <p class="mt-2 text-xl font-bold text-amber-900">{{ number_format($acceptedCane, 2) }}</p>
                            <p class="mt-0.5 text-xs text-amber-800/75">tons confirmed</p>
                        </div>
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                            <p class="text-xs font-medium text-emerald-800">Remaining capacity</p>
                            <p class="mt-2 text-xl font-bold text-emerald-900">{{ number_format($remainingCapacity, 2) }}</p>
                            <p class="mt-0.5 text-xs text-emerald-800/75">tons remaining</p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-700">Season capacity used</p>
                            <p class="text-sm font-bold text-[#94702F]">{{ number_format($capacityPercent, 2) }}%</p>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar"
                            aria-label="Latest season capacity used"
                            aria-valuenow="{{ $capacityPercent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#C49A45] to-[#E3C36F]"
                                style="width: {{ $capacityPercent }}%"></div>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-dashed border-[#DED3BF] bg-white p-6 shadow-sm">
                <h3 class="font-semibold text-slate-900">Factory Capacity Overview</h3>
                <p class="mt-2 text-sm text-slate-500">No procurement season has been configured for this factory.</p>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Farmer and farm</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-slate-500">Farmer</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->farmer?->name ?? 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Email</dt>
                        <dd class="mt-1 break-all font-medium text-slate-900">{{ $supplyRequest->farmer?->email ?? 'Unavailable' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Township</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->township?->name ?? 'Not specified' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Farm location</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $supplyRequest->farm_location }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Expected harvest</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            {{ $supplyRequest->expected_harvest_date?->format('d M Y') ?? 'Not specified' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500">Requested quantity</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ number_format((float) $supplyRequest->requested_quantity, 2) }} tons</dd>
                    </div>
                </dl>

                @if ($supplyRequest->additional_notes)
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h4 class="text-sm font-medium text-slate-700">Additional notes</h4>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $supplyRequest->additional_notes }}</p>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-slate-900">Estimated Amount Breakdown</h3>
                <p class="mt-1 text-sm text-slate-500">Saved rate and calculation basis from when the farmer submitted the request.</p>
                @if ($supplyRequest->estimated_net_amount === null)
                    <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        No estimate was available at submission because procurement is not configured for this township.
                    </p>
                @else
                <dl class="mt-4 divide-y divide-slate-100">
                    <div class="flex justify-between gap-4 py-3 text-sm">
                        <div>
                            <dt class="text-slate-600">Gross cane value</dt>
                            <dd class="mt-1 text-xs text-slate-500">
                                {{ number_format($estimateQuantity, 2) }} tons ×
                                {{ number_format((float) $supplyRequest->estimated_cane_price_per_ton, 2) }}
                                {{ $estimateCurrency }} / ton
                            </dd>
                        </div>
                        <dd class="font-medium text-slate-900">
                            {{ number_format((float) $supplyRequest->estimated_gross_amount, 2) }} {{ $estimateCurrency }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3 text-sm">
                        <div>
                            <dt class="text-slate-600">Less: transport cost</dt>
                            <dd class="mt-1 text-xs text-slate-500">{{ $transportBasis }}</dd>
                        </div>
                        <dd class="font-medium text-red-700">
                            − {{ number_format((float) $supplyRequest->estimated_transport_cost, 2) }} {{ $estimateCurrency }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3 text-sm">
                        <div>
                            <dt class="text-slate-600">Less: labor cost</dt>
                            <dd class="mt-1 text-xs text-slate-500">{{ $laborBasis }}</dd>
                        </div>
                        <dd class="font-medium text-red-700">
                            − {{ number_format((float) $supplyRequest->estimated_labor_cost, 2) }} {{ $estimateCurrency }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3 text-sm">
                        <dt class="text-slate-600">Other deductions</dt>
                        <dd class="font-medium text-red-700">
                            − {{ number_format((float) $supplyRequest->estimated_other_deductions, 2) }} {{ $estimateCurrency }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 bg-slate-50 px-3 py-3 text-sm">
                        <dt class="font-semibold text-slate-800">Estimated net amount</dt>
                        <dd class="font-semibold text-slate-900">
                            {{ number_format((float) $supplyRequest->estimated_net_amount, 2) }} {{ $estimateCurrency }}
                        </dd>
                    </div>
                </dl>
                @endif
                <p class="mt-3 text-xs leading-5 text-slate-500">Final payment may differ based on actual delivery and deductions.</p>
            </section>
        </div>

    </div>
@endsection
