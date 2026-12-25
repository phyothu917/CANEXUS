@extends('layouts.public')

@section('title', 'Submit Supply Request')

@section('content')
    @php
        if (!isset($factory)) {
            $factoryParameter = request()->route('factory');
            $factory =
                $factoryParameter instanceof \App\Models\Factory
                    ? $factoryParameter
                    : \App\Models\Factory::query()->findOrFail((int) $factoryParameter);
        }

        if (!isset($townships)) {
            $farmer = auth()->user();
            abort_unless($farmer instanceof \App\Models\User, 401);
            $townships = app(\App\Services\SupplyRequestService::class)->eligibleTownshipsFor($farmer, $factory);
        }

        $farmer = auth()->user();
        $eligibleTownshipIds = $townships->pluck('id')->map(fn($id) => (int) $id);
        $registeredFarms =
            $farmer instanceof \App\Models\User
                ? $farmer
                    ->farms()
                    ->with(['addresses.township', 'addresses.ward.township', 'addresses.street.ward.township'])
                    ->orderBy('farm_name')
                    ->get()
                    ->map(function ($farm) use ($eligibleTownshipIds) {
                        $address = $farm->addresses->first();
                        $township =
                            $address?->street?->ward?->township ?? ($address?->ward?->township ?? $address?->township);

                        return [
                            'id' => $farm->id,
                            'name' => $farm->farm_name,
                            'address_line' => trim((string) ($address?->address_line ?? '')),
                            'township' => $township,
                            'estimate_available' => $township && $eligibleTownshipIds->contains((int) $township->id),
                        ];
                    })
                    ->values()
                : collect();
        $requestTownships = $townships->keyBy('id');
        $procurementRegionIds = $factory->procurementAreas()->where('is_active', true)->pluck('region_id');
        $procurementTownships = \App\Models\Township::query()
            ->whereHas('district', fn($query) => $query->whereIn('region_id', $procurementRegionIds))
            ->orderBy('name')
            ->get(['id', 'name', 'name_local']);

        foreach ($procurementTownships as $township) {
            $requestTownships->put((int) $township->id, $township);
        }

        foreach ($registeredFarms as $farm) {
            if ($farm['township']) {
                $requestTownships->put((int) $farm['township']->id, $farm['township']);
            }
        }

        $requestTownships = $requestTownships->sortBy('name')->values();
        $minimumVehicleCapacity = app(\App\Services\SupplyRequestService::class)
            ->minimumEligibleVehicleCapacityFor($factory);
    @endphp

    <section class="min-h-screen bg-[#F8F3E9] py-8 sm:py-10">
        <div class="mx-auto px-4 sm:px-6 lg:px-8" style="max-width: 1436px;">

            <nav class="mb-6 text-xs font-medium text-[#7B7D78]">
                <a href="{{ route('home') }}" class="hover:text-[#A47C2D]">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ route('factories.index') }}" class="hover:text-[#A47C2D]">Factories</a>
                <span class="mx-2">/</span>
                <span class="text-[#344054]">Supply Request</span>
            </nav>

            <div class="mb-7">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#A47C2D]">
                    Farmer Portal
                </p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#344054]">
                    Submit a Supply Request
                </h1>
                <p class="mt-2 text-sm leading-6 text-[#68717D]">
                    Provide your farm and harvest information to request sugarcane procurement
                    from your selected factory.
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-semibold">Please correct the following errors:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-data="{
                paymentMethod: @js(old('method_type', 'mobile_wallet')),
                registeredFarmId: @js((string) old('farm_id', '')),
            
                estimate: null,
                estimateStatus: 'idle',
                estimateError: '',
                requestedQuantityError: '',
                estimateWarnings: [],
                estimateTimer: null,
            
                init() {
                    const farmSelect = document.getElementById('farm_id');
            
                    if (this.registeredFarmId && farmSelect) {
                        const selectedFarm = farmSelect.selectedOptions[0];
            
                        if (selectedFarm?.value) {
                            document.getElementById('farm_location').value =
                                selectedFarm.dataset.location || '';
            
                            if (selectedFarm.dataset.townshipId) {
                                document.getElementById('township_id').value =
                                    selectedFarm.dataset.townshipId;
                            }
            
                            this.scheduleEstimate();
                        }
                    }
                },
            
                formatMoney(value) {
                    return new Intl.NumberFormat('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(Number(value || 0));
                },
            
                formatDecimal(value) {
                    return new Intl.NumberFormat('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(Number(value || 0));
                },
            
                scheduleEstimate() {
                    clearTimeout(this.estimateTimer);
                    this.estimate = null;
                    this.estimateError = '';
                    this.requestedQuantityError = '';
                    this.estimateWarnings = [];
            
                    const township = document.getElementById('township_id').value;
                    const townshipOption = document.getElementById('township_id').selectedOptions[0];
                    const quantity = document.getElementById('requested_quantity').value;
                    const date = document.getElementById('expected_harvest_date').value;
            
                    if (townshipOption?.dataset.estimateAvailable === 'false') {
                        this.estimateError = townshipOption.dataset.estimateReason;
                        this.estimateStatus = 'error';
                        return;
                    }
            
                    if (!township || !quantity || Number(quantity) <= 0 || !date) {
                        this.estimateStatus = 'idle';
                        return;
                    }

                    const minimumVehicleCapacity = @js($minimumVehicleCapacity);
                    if (minimumVehicleCapacity !== null && Number(quantity) < Number(minimumVehicleCapacity)) {
                        this.requestedQuantityError =
                            'Requested quantity must be at least ' +
                            Number(minimumVehicleCapacity).toFixed(2) +
                            ' tons, the minimum vehicle capacity.';
                        this.estimateStatus = 'idle';
                        return;
                    }
            
                    this.estimateStatus = 'waiting';
            
                    this.estimateTimer = setTimeout(() => {
                        this.loadEstimate(township, quantity, date);
                    }, 500);
                },
            
                selectRegisteredFarm(event) {
                    this.registeredFarmId = event.target.value;
            
                    if (!this.registeredFarmId) {
                        document.getElementById('farm_location').value =
                            @js(old('farm_location', ''));
                        this.scheduleEstimate();
                        return;
                    }
            
                    const selectedFarm = event.target.selectedOptions[0];
                    document.getElementById('farm_location').value = selectedFarm.dataset.location;
                    if (selectedFarm.dataset.townshipId) {
                        document.getElementById('township_id').value = selectedFarm.dataset.townshipId;
                    }
                    this.scheduleEstimate();
                },
            
                selectTownship(event) {
                    if (this.registeredFarmId) {
                        const selectedFarm = document.getElementById('farm_id').selectedOptions[0];
                        if (selectedFarm?.dataset.townshipId &&
                            selectedFarm.dataset.townshipId !== event.target.value) {
                            document.getElementById('farm_id').value = '';
                            this.registeredFarmId = '';
                        }
                    }
            
                    this.scheduleEstimate();
                },
            
                async loadEstimate(township, quantity, date) {
                    this.estimateStatus = 'loading';
            
                    try {
                        const response = await fetch(
                            @js(route('supply-requests.estimate', $factory)), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || @js(csrf_token())
                                },
                                body: JSON.stringify({
                                    township_id: township,
                                    requested_quantity: quantity,
                                    expected_harvest_date: date
                                })
                            }
                        );
            
                        const data = await response.json();
            
                        if (!response.ok) {
                            const errors = data.errors || {};
                            this.requestedQuantityError = errors.requested_quantity?.[0] || '';
                            const firstError = Object.values(errors).flat()[0];
            
                            throw new Error(
                                firstError || data.message || 'Unable to calculate the estimate.'
                            );
                        }
            
                        this.estimate = data.estimate;
                        this.estimateWarnings = data.estimate.warnings || [];
                        this.estimateStatus = 'success';
            
                    } catch (error) {
                        this.estimate = null;
                        this.estimateError = error.message;
                        this.estimateStatus = 'error';
                    }
                }
            }">
                <form method="POST" action="{{ route('supply-requests.store', $factory) }}"
                    class="grid items-stretch gap-6 lg:grid-cols-[minmax(0,1.8fr)_minmax(20rem,1fr)]">

                    @csrf

                    <div class="space-y-6">
                        {{-- Selected Factory --}}
                        <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-[#9A958A]">
                                        Selected Factory
                                    </p>
                                    <h2 class="mt-2 text-xl font-bold text-[#344054]">
                                        {{ $factory->name }}
                                    </h2>
                                    <p class="mt-1 text-sm text-[#7B7D78]">
                                        Your request will be submitted to this factory.
                                    </p>
                                </div>

                                <span class="rounded-full bg-[#F5EBD5] px-3 py-1 text-xs font-semibold text-[#8A6727]">
                                    Selected
                                </span>
                            </div>
                        </div>

                        {{-- Farm Information --}}
                        <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                            <div class="mb-5">
                                <h2 class="text-lg font-bold text-[#344054]">Farm Information</h2>
                                <p class="mt-1 text-sm text-[#81847F]">
                                    Tell the factory where your sugarcane will be harvested.
                                </p>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Farmer Name
                                    </label>
                                    <input type="text" value="{{ auth()->user()->name }}" readonly
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#F7F4EC] px-4 py-3 text-sm text-[#68717D]">
                                    <p class="mt-1.5 text-xs text-[#9A958A]">
                                        Automatically taken from your account.
                                    </p>
                                </div>

                                <div>
                                    <label for="township_id" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Farm Township <span class="text-red-500">*</span>
                                    </label>
                                    <select id="township_id" name="township_id" required @change="selectTownship($event)"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                        <option value="">Select your township</option>
                                        @foreach ($requestTownships as $township)
                                            @php
                                                $estimateAvailable = $eligibleTownshipIds->contains(
                                                    (int) $township->id,
                                                );
                                            @endphp
                                            <option value="{{ $township->id }}"
                                                data-estimate-available="{{ $estimateAvailable ? 'true' : 'false' }}"
                                                data-estimate-reason="The factory has not configured this township for procurement, so an estimate is unavailable. You can still submit your request."
                                                @selected(old('township_id') == $township->id)>
                                                {{ $township->name }}
                                                @if ($township->name_local)
                                                    ({{ $township->name_local }})
                                                @endif
                                                @unless ($estimateAvailable)
                                                    (estimate unavailable)
                                                @endunless
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('township_id')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    @if ($requestTownships->isEmpty())
                                        <p class="mt-2 text-xs text-amber-700">
                                            No eligible townships are currently configured for this factory.
                                        </p>
                                    @endif
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="farm_id" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Registered Farm <span class="text-[#9A958A]">(optional)</span>
                                    </label>
                                    <select id="farm_id" name="farm_id" @change="selectRegisteredFarm($event)"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                        <option value="">Enter a farm location manually</option>
                                        @foreach ($registeredFarms as $farm)
                                            <option value="{{ $farm['id'] }}"
                                                data-location="{{ $farm['address_line'] }}"
                                                data-township-id="{{ $farm['township']?->id }}"
                                                @selected((string) old('farm_id') === (string) $farm['id'])>
                                                {{ $farm['name'] }}
                                                @if ($farm['township'])
                                                    - {{ $farm['township']->name }}
                                                @else
                                                    - choose township manually
                                                @endif
                                                @if ($farm['township'] && !$farm['estimate_available'])
                                                    (estimate unavailable for this factory)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('farm_id')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                    @if ($registeredFarms->isEmpty())
                                        <p class="mt-1.5 text-xs text-[#9A958A]">
                                            No registered farms with a saved township are available. You can enter the
                                            location manually.
                                        </p>
                                    @else
                                        <p class="mt-1.5 text-xs text-[#9A958A]">
                                            You need to register your farms first in My Activities.
                                        </p>
                                    @endif
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="farm_location" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Farm Location / Village <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="farm_location" name="farm_location"
                                        value="{{ old('farm_location') }}"
                                        placeholder="Enter village name, farm area or nearby landmark" maxlength="255"
                                        :required="true"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @error('farm_location')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Harvest Information --}}
                        <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                            <div class="mb-5">
                                <h2 class="text-lg font-bold text-[#344054]">Harvest Information</h2>
                                <p class="mt-1 text-sm text-[#81847F]">
                                    Enter the quantity you expect to supply.
                                </p>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">

                                <div>
                                    <label for="requested_quantity" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Requested Quantity (tons) <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" inputmode="decimal" id="requested_quantity"
                                        name="requested_quantity" value="{{ old('requested_quantity') }}"
                                        pattern="[0-9]+([.][0-9]{1,2})?" required placeholder="e.g. 10"
                                        @input="scheduleEstimate()"
                                        :aria-invalid="requestedQuantityError ? 'true' : 'false'"
                                        aria-describedby="requested-quantity-capacity-error"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @if ($minimumVehicleCapacity !== null)
                                        <p class="mt-1 text-xs text-[#81847F]">
                                            Minimum vehicle capacity: {{ number_format($minimumVehicleCapacity, 2) }} tons
                                        </p>
                                    @else
                                        <p class="mt-1 text-xs text-red-600">
                                            This factory has no active eligible vehicle available.
                                        </p>
                                    @endif
                                    <p id="requested-quantity-capacity-error" x-show="requestedQuantityError" x-cloak
                                        role="alert" class="mt-1 text-xs text-red-600"
                                        x-text="requestedQuantityError"></p>
                                    @error('requested_quantity')
                                        <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="expected_harvest_date"
                                        class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Expected Harvest Date <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" id="expected_harvest_date" name="expected_harvest_date"
                                        value="{{ old('expected_harvest_date') }}" min="{{ now()->toDateString() }}"
                                        required @change="scheduleEstimate()"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @error('expected_harvest_date')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="additional_notes" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Additional Notes
                                    </label>
                                    <textarea id="additional_notes" name="additional_notes" rows="3" maxlength="2000"
                                        placeholder="Any additional information for the factory..."
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">{{ old('additional_notes') }}</textarea>
                                    @error('additional_notes')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                    </div>

                    <aside class="h-full">
                        <div class="h-full rounded-xl border border-[#E8D9B8] bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                <div>
                                    <h2 class="text-lg font-bold text-[#344054]">Estimated Amount Breakdown</h2>
                                    <p class="mt-1 text-xs text-[#929087]">
                                        Your estimated amount based on the selected factory's current cost settings.
                                    </p>
                                </div>
                                <span
                                    class="w-fit rounded-full bg-[#F5EBD5] px-3 py-1 text-xs font-semibold text-[#8A6727]">
                                    Estimate Only
                                </span>
                            </div>

                            <div x-show="estimateStatus === 'idle'"
                                class="mt-5 rounded-lg bg-[#F7F4EC] p-4 text-sm text-[#77766F]">
                                Select your township, quantity, and expected harvest date to calculate your estimated
                                amount.
                            </div>

                            <div x-show="estimateStatus === 'waiting' || estimateStatus === 'loading'"
                                class="mt-5 flex items-center gap-3 rounded-lg bg-[#F7F4EC] p-4 text-sm text-[#68717D]">
                                <svg class="h-5 w-5 animate-spin text-[#A47C2D]" xmlns="http://www.w3.org/2000/svg"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
                                    </path>
                                </svg>
                                Calculating your estimated amount...
                            </div>

                            <div x-show="estimateStatus === 'error'" x-cloak
                                class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                                <p class="font-semibold">Unable to calculate estimate</p>
                                <p class="mt-1" x-text="estimateError"></p>
                            </div>

                            <div x-show="estimateStatus === 'success' && estimate" x-cloak class="mt-5">
                                <div class="mb-4 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-lg bg-[#F7F4EC] p-3">
                                        <p class="text-xs text-[#929087]">Requested Quantity</p>
                                        <p class="mt-1 font-semibold text-[#344054]"
                                            x-text="formatDecimal(estimate.requested_quantity) + ' tons'"></p>
                                    </div>
                                    <div class="rounded-lg bg-[#F7F4EC] p-3">
                                        <p class="text-xs text-[#929087]">Factory Cane Price per Ton</p>
                                        <p class="mt-1 font-semibold text-[#344054]"
                                            x-text="formatMoney(estimate.cane_price_per_ton) + ' ' + estimate.currency">
                                        </p>
                                    </div>
                                </div>

                                <div class="overflow-hidden rounded-lg border border-[#EEE7D9]">
                                    <div class="flex items-center justify-between gap-4 bg-emerald-50 px-4 py-3">
                                        <div>
                                            <p class="text-xs font-medium text-emerald-700">Gross Cane Value</p>
                                            <p class="mt-0.5 text-xs text-emerald-600">Before deductions</p>
                                        </div>
                                        <p class="text-base font-bold text-emerald-800"
                                            x-text="formatMoney(estimate.gross_amount) + ' ' + estimate.currency"></p>
                                    </div>
                                    <div class="divide-y divide-[#EEE7D9] px-4">
                                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                                            <span class="text-[#68717D]">Less: Transport Cost</span>
                                            <span class="font-semibold text-red-700"
                                                x-text="'− ' + formatMoney(estimate.transport_cost) + ' ' + estimate.currency"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                                            <span class="text-[#68717D]">Less: Labor Cost</span>
                                            <span class="font-semibold text-red-700"
                                                x-text="'− ' + formatMoney(estimate.labor_cost) + ' ' + estimate.currency"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-4 py-3 text-sm">
                                            <span class="text-[#68717D]">Less: Other Deductions</span>
                                            <span class="font-semibold text-red-700"
                                                x-text="'− ' + formatMoney(estimate.other_deductions) + ' ' + estimate.currency"></span>
                                        </div>
                                    </div>
                                    <div
                                        class="flex flex-col justify-between gap-2 bg-[#FBF6EA] px-4 py-4 sm:flex-row sm:items-center">
                                        <div>
                                            <p class="font-bold text-[#344054]">Net Amount to Receive</p>
                                            <p class="mt-0.5 text-xs text-[#929087]">After all deductions</p>
                                        </div>
                                        <p class="text-xl font-bold text-[#8A6727]"
                                            x-text="formatMoney(estimate.net_amount) + ' ' + estimate.currency"></p>
                                    </div>
                                </div>

                                <template x-for="(warning, index) in estimateWarnings" :key="index">
                                    <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-800"
                                        x-text="warning"></p>
                                </template>
                            </div>

                            <p class="mt-4 text-xs leading-5 text-[#929087]">
                                This is an estimate, not a guaranteed payment. Final payment depends on actual delivered net
                                weight (gross weight minus tare weight), the applicable factory cane price, and actual
                                deductions.
                            </p>
                        </div>
                    </aside>

                    <div class="space-y-6 lg:col-span-2">
                        {{-- Payment Destination --}}
                        <div class="rounded-xl border border-[#E8E0D1] bg-white p-5 shadow-sm sm:p-6">
                            <div class="mb-5">
                                <h2 class="text-lg font-bold text-[#344054]">Preferred Payment Method</h2>
                                <p class="mt-1 text-sm leading-6 text-[#81847F]">
                                    Tell the factory how you prefer to receive payment if your delivered
                                    sugarcane is accepted. These details belong to this request, not your
                                    general farmer profile.
                                </p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <label class="cursor-pointer rounded-lg border p-4 transition"
                                    :class="paymentMethod === 'mobile_wallet' ? 'border-[#C49A45] bg-[#FBF6EA]' :
                                        'border-[#E8E0D1] bg-white'">
                                    <input type="radio" name="method_type" value="mobile_wallet"
                                        x-model="paymentMethod" class="mr-2 accent-[#A47C2D]">
                                    <span class="text-sm font-semibold text-[#344054]">Mobile Wallet</span>
                                    <p class="mt-1 text-xs text-[#81847F]">KPay, WavePay, etc.</p>
                                </label>

                                <label class="cursor-pointer rounded-lg border p-4 transition"
                                    :class="paymentMethod === 'bank_transfer' ? 'border-[#C49A45] bg-[#FBF6EA]' :
                                        'border-[#E8E0D1] bg-white'">
                                    <input type="radio" name="method_type" value="bank_transfer"
                                        x-model="paymentMethod" class="mr-2 accent-[#A47C2D]">
                                    <span class="text-sm font-semibold text-[#344054]">Bank Transfer</span>
                                    <p class="mt-1 text-xs text-[#81847F]">Bank account details</p>
                                </label>

                                <label class="cursor-pointer rounded-lg border p-4 transition"
                                    :class="paymentMethod === 'cash' ? 'border-[#C49A45] bg-[#FBF6EA]' :
                                        'border-[#E8E0D1] bg-white'">
                                    <input type="radio" name="method_type" value="cash" x-model="paymentMethod"
                                        class="mr-2 accent-[#A47C2D]">
                                    <span class="text-sm font-semibold text-[#344054]">Cash</span>
                                    <p class="mt-1 text-xs text-[#81847F]">Cash collection</p>
                                </label>
                            </div>

                            @error('method_type')
                                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <div x-show="paymentMethod !== 'cash'" x-cloak class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="provider_name" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        <span x-show="paymentMethod === 'mobile_wallet'">Wallet Provider</span>
                                        <span x-show="paymentMethod === 'bank_transfer'">Bank Name</span>
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="provider_name" name="provider_name"
                                        value="{{ old('provider_name') }}" maxlength="100"
                                        :required="paymentMethod !== 'cash'" :disabled="paymentMethod === 'cash'"
                                        placeholder="e.g. KBZPay or KBZ Bank"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @error('provider_name')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="account_holder_name"
                                        class="mb-2 block text-sm font-semibold text-[#344054]">
                                        Account Holder Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="account_holder_name" name="account_holder_name"
                                        value="{{ old('account_holder_name') }}" maxlength="150"
                                        :required="paymentMethod !== 'cash'" :disabled="paymentMethod === 'cash'"
                                        placeholder="Name registered with the provider"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @error('account_holder_name')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="account_number" class="mb-2 block text-sm font-semibold text-[#344054]">
                                        <span x-show="paymentMethod === 'mobile_wallet'">Wallet Phone / Account
                                            Number</span>
                                        <span x-show="paymentMethod === 'bank_transfer'">Bank Account Number</span>
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="account_number" name="account_number"
                                        value="{{ old('account_number') }}" maxlength="255"
                                        :required="paymentMethod !== 'cash'" :disabled="paymentMethod === 'cash'"
                                        placeholder="Enter your payment account number"
                                        class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">
                                    @error('account_number')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="mt-5">
                                <label for="additional_information"
                                    class="mb-2 block text-sm font-semibold text-[#344054]">
                                    Additional Payment Information
                                </label>
                                <textarea id="additional_information" name="additional_information" rows="2" maxlength="1000"
                                    placeholder="Optional payment instructions..."
                                    class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3 text-sm text-[#344054] placeholder:text-[#AAA396] focus:border-[#C49A45] focus:ring-[#C49A45]">{{ old('additional_information') }}</textarea>
                                @error('additional_information')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <p class="mt-4 rounded-lg bg-[#F7F4EC] p-3 text-xs leading-5 text-[#77766F]">
                                Your payment destination is saved with this supply request. The factory
                                will use it as a reference when arranging payment. Actual payment records
                                will be recorded separately by the factory.
                            </p>
                        </div>

                        {{-- Notice and Submit --}}
                        <div class="rounded-lg border border-[#E8D9B8] bg-[#FBF6EA] p-4">
                            <p class="text-sm font-semibold text-[#725A2C]">Before you submit</p>
                            <p class="mt-1 text-xs leading-5 text-[#806F4D]">
                                The displayed request quantity is an estimate of the cane you intend to
                                supply. Final payment will be based on actual delivered net weight,
                                the factory's applicable cane price, and actual deductions.
                                Submitting this request does not guarantee acceptance.
                            </p>
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <a href="{{ route('factories.index') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-[#D8CFBE] px-6 py-3 text-sm font-semibold text-[#596273] transition hover:bg-[#F1EADB]">
                                Cancel
                            </a>

                            <button type="submit" @disabled($requestTownships->isEmpty())
                                class="inline-flex items-center justify-center rounded-lg bg-[#344054] px-7 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#A47C2D] disabled:cursor-not-allowed disabled:opacity-50">
                                Submit Supply Request
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
