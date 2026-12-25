@php
    $setting = $setting ?? null;
    $townshipChoices = $townshipChoices ?? [];
    $isLegacyGlobalSetting = $isLegacyGlobalSetting
        ?? ($setting !== null && $setting->township_id === null);
    $selectedTownshipOption = old('township_selection', $selectedTownshipOption ?? '');
    $selectedTownshipLabel = $selectedTownshipLabel ?? $setting?->township?->name;
    $selectedFactoryId = old('factory_id', $setting?->factory_id ?? '');
    $selectedTownshipId = old('township_id', $setting?->township_id ?? '');
    $isLegacyCanePriceSetting = $setting?->cost_type === \App\Models\FactoryCostSetting::TYPE_CANE_PRICE;
    $costType = old(
        'cost_type',
        $setting?->cost_type ?? \App\Models\FactoryCostSetting::TYPE_TRANSPORT
    );
    if (! $isLegacyCanePriceSetting && ! in_array($costType, [
        \App\Models\FactoryCostSetting::TYPE_TRANSPORT,
        \App\Models\FactoryCostSetting::TYPE_LABOR,
    ], true)) {
        $costType = \App\Models\FactoryCostSetting::TYPE_TRANSPORT;
    }
    $calculationMethod = old(
        'calculation_method',
        $setting?->effectiveCalculationMethod() ?? \App\Models\FactoryCostSetting::METHOD_PER_TON
    );
    $isLegacyPerTripMethod = $calculationMethod === \App\Models\FactoryCostSetting::METHOD_PER_TRIP;
    if (in_array($calculationMethod, [
        \App\Models\FactoryCostSetting::METHOD_PER_TRIP,
        \App\Models\FactoryCostSetting::METHOD_PER_MILE,
        \App\Models\FactoryCostSetting::METHOD_PER_TON_MILE,
    ], true)) {
        $calculationMethod = \App\Models\FactoryCostSetting::METHOD_PER_TON;
    }
    $isLegacyDistanceMethod = $setting && in_array($setting->calculation_method, [
        \App\Models\FactoryCostSetting::METHOD_PER_MILE,
        \App\Models\FactoryCostSetting::METHOD_PER_TON_MILE,
    ], true);
    $methodOptions = [
        \App\Models\FactoryCostSetting::TYPE_CANE_PRICE => [
            ['value' => \App\Models\FactoryCostSetting::METHOD_PER_TON, 'label' => 'Per ton'],
        ],
        \App\Models\FactoryCostSetting::TYPE_TRANSPORT => [
            ['value' => \App\Models\FactoryCostSetting::METHOD_PER_TON, 'label' => 'Per ton'],
        ],
        \App\Models\FactoryCostSetting::TYPE_LABOR => [
            ['value' => \App\Models\FactoryCostSetting::METHOD_PER_TON, 'label' => 'Per ton'],
        ],
    ];
@endphp

<div class="grid gap-5 sm:grid-cols-2"
    x-data="{
        costType: @js($costType),
        calculationMethod: @js($calculationMethod),
        methodOptions: @js($methodOptions),
        townshipSelection: @js($selectedTownshipOption),
        factoryId: @js((string) $selectedFactoryId),
        townshipId: @js((string) $selectedTownshipId),
        get availableMethods() {
            return this.methodOptions[this.costType] || [];
        },
        updateCostType() {
            if (!this.availableMethods.some((method) => method.value === this.calculationMethod)) {
                this.calculationMethod = this.availableMethods[0]?.value || '';
            }
        },
        updateTownship() {
            const selection = this.townshipSelection.split(':');
            this.factoryId = selection.length === 2 ? selection[0] : '';
            this.townshipId = selection.length === 2 ? selection[1] : '';
        }
    }">
    @if ($isLegacyGlobalSetting)
        <div class="sm:col-span-2 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            This existing factory-wide rate remains a fallback for townships without a township-specific rate.
        </div>
        <input type="hidden" name="factory_id" value="{{ $setting->factory_id }}">
        <input type="hidden" name="township_id" value="">
    @elseif ($setting)
        <div class="sm:col-span-2 space-y-1.5">
            <label class="field-label">Procurement township</label>
            <p class="form-input w-full bg-slate-50">{{ $selectedTownshipLabel }}</p>
            <input type="hidden" name="factory_id" value="{{ $setting->factory_id }}">
            <input type="hidden" name="township_id" value="{{ $setting->township_id }}">
            <x-input-error :messages="$errors->get('township_id')" />
        </div>
    @else
        <div class="sm:col-span-2 space-y-1.5">
            <label for="township_selection" class="field-label">Procurement township</label>
            <select id="township_selection" name="township_selection" class="form-input w-full"
                x-model="townshipSelection" x-on:change="updateTownship()" required>
                <option value="">Select a township in an active Procurement Area</option>
                @foreach ($townshipChoices as $choice)
                    <option value="{{ $choice['value'] }}"
                        @selected($selectedTownshipOption === $choice['value'])>
                        {{ $choice['label'] }}
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="factory_id" :value="factoryId">
            <input type="hidden" name="township_id" :value="townshipId">
            <x-input-error :messages="$errors->get('township_id')" />
            <x-input-error :messages="$errors->get('factory_id')" />
        </div>
    @endif
    @if ($isLegacyDistanceMethod)
        <div class="sm:col-span-2 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800">
            This legacy distance-based rate is now calculated per ton. Saving this form updates its method to per ton.
        </div>
    @endif
    @if ($isLegacyPerTripMethod)
        <div class="sm:col-span-2 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Per-trip rates are no longer available. Saving this setting will convert the rate to per ton.
        </div>
    @endif

    @if ($isLegacyCanePriceSetting)
        <div class="space-y-1.5">
            <label class="field-label">Cost type</label>
            <p class="form-input w-full bg-slate-50">Cane price (legacy)</p>
            <input type="hidden" name="cost_type" value="{{ \App\Models\FactoryCostSetting::TYPE_CANE_PRICE }}">
        </div>
    @else
        <div class="space-y-1.5">
            <label for="cost_type" class="field-label">Cost type</label>
            <select id="cost_type" name="cost_type" class="form-input w-full" x-model="costType" x-on:change="updateCostType()" required>
                <option value="{{ \App\Models\FactoryCostSetting::TYPE_TRANSPORT }}">Transport</option>
                <option value="{{ \App\Models\FactoryCostSetting::TYPE_LABOR }}">Labor</option>
            </select>
            <x-input-error :messages="$errors->get('cost_type')" />
        </div>
    @endif

    <div class="space-y-1.5">
        <label for="calculation_method" class="field-label">Calculation method</label>
        <select id="calculation_method" name="calculation_method" class="form-input w-full"
            x-model="calculationMethod" required>
            <template x-for="method in availableMethods" :key="method.value">
                <option :value="method.value" x-text="method.label"></option>
            </template>
        </select>
        <x-input-error :messages="$errors->get('calculation_method')" />
    </div>

    <x-crud.field
        name="rate"
        label="Rate"
        type="number"
        :value="old('rate', $setting?->rate)"
        placeholder="0.00"
        min="0"
        step="0.01"
        is-required
    />

    <x-crud.field
        name="currency"
        label="Currency code"
        :value="old('currency', $setting?->currency ?? 'MMK')"
        placeholder="MMK"
        maxlength="3"
        is-required
    />

    <x-crud.field
        name="effective_from"
        label="Effective from"
        type="date"
        :value="old('effective_from', $setting?->effective_from?->format('Y-m-d'))"
        is-required
    />

    <x-crud.field
        name="effective_until"
        label="Effective until"
        type="date"
        :value="old('effective_until', $setting?->effective_until?->format('Y-m-d'))"
    />

    <div class="sm:col-span-2 space-y-1.5">
        <label for="notes" class="field-label">Notes</label>
        <textarea id="notes" name="notes" rows="3" maxlength="2000" class="form-input w-full"
            placeholder="Optional notes about this rate">{{ old('notes', $setting?->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name="is_active" value="1"
                @checked((bool) old('is_active', $setting?->is_active ?? true))
                class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
            Use this setting for estimates within its effective period
        </label>
        <x-input-error :messages="$errors->get('is_active')" />
    </div>
</div>
