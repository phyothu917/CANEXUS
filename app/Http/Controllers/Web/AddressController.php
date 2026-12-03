<?php

namespace App\Http\Controllers\Web;

use App\Models\Address;
use App\Models\Country;
use App\Models\Region;
use App\Models\Street;
use App\Models\Township;
use App\Models\Village;
use App\Models\Ward;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('addresses.index', [
            'addresses' => $request->user()->addresses()
                ->with([
                    'township.region.country',
                    'ward.township.region.country',
                    'street.ward.township.region.country',
                    'village.township.region.country',
                ])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('addresses.create', [
            'countries' => Country::query()->orderBy('name')->get(),
            'locationOptions' => [
                'region_id' => collect(),
                'township_id' => collect(),
                'ward_id' => collect(),
                'street_id' => collect(),
                'village_id' => collect(),
            ],
            'address' => new Address(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->addresses()->create($this->validatedData($request));

        return redirect()->route('addresses.index')->with('success', 'Address saved.');
    }

    public function edit(Request $request, Address $address): View
    {
        $this->ensureOwner($request, $address);

        $address->load([
            'township.region.country',
            'ward.township.region.country',
            'street.ward.township.region.country',
            'village.township.region.country',
        ]);

        $township = $address->street?->ward?->township
            ?? $address->ward?->township
            ?? $address->village?->township
            ?? $address->township;

        $ward = $address->street?->ward ?? $address->ward;
        $region = $township?->region;
        $country = $region?->country;

        $countryId = old('country_id', $country?->id);
        $regionId = old('region_id', $region?->id);
        $townshipId = old('township_id', $township?->id);
        $wardId = old('ward_id', $ward?->id);

        return view('addresses.edit', [
            'address' => $address,
            'countries' => Country::query()->orderBy('name')->get(),
            'locationOptions' => [
                'region_id' => $countryId
                    ? Region::where('country_id', $countryId)->orderBy('name')->get()
                    : collect(),
                'township_id' => $regionId
                    ? Township::where('region_id', $regionId)->orderBy('name')->get()
                    : collect(),
                'ward_id' => $townshipId
                    ? Ward::where('township_id', $townshipId)->orderBy('name')->get()
                    : collect(),
                'street_id' => $wardId
                    ? Street::where('ward_id', $wardId)->orderBy('name')->get()
                    : collect(),
                'village_id' => $townshipId
                    ? Village::where('township_id', $townshipId)->orderBy('name')->get()
                    : collect(),
            ],
        ]);
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwner($request, $address);

        $address->update($this->validatedData($request));

        return redirect()->route('addresses.index')->with('success', 'Address updated.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwner($request, $address);
        $address->delete();

        return redirect()->route('addresses.index')->with('success', 'Address deleted.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'country_id' => ['required', 'exists:countries,id'],
            'region_id' => ['required', 'exists:regions,id'],
            'township_id' => ['required', 'exists:townships,id'],
            'ward_id' => ['nullable', 'exists:wards,id'],
            'street_id' => ['nullable', 'exists:streets,id'],
            'village_id' => ['nullable', 'exists:villages,id'],
            'address_line' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $this->assertHierarchy($data);

        return array_merge([
            'township_id' => null,
            'ward_id' => null,
            'street_id' => null,
            'village_id' => null,
            'address_line' => $data['address_line'],
            'postal_code' => $data['postal_code'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $this->selectedLocation($data));
    }

    /**
     * An address stores exactly one geographic reference, so keep only the
     * most specific location chosen in the form.
     */
    private function selectedLocation(array $data): array
    {
        if (! empty($data['street_id'])) {
            return ['street_id' => (int) $data['street_id']];
        }

        if (! empty($data['ward_id'])) {
            return ['ward_id' => (int) $data['ward_id']];
        }

        if (! empty($data['village_id'])) {
            return ['village_id' => (int) $data['village_id']];
        }

        return ['township_id' => (int) $data['township_id']];
    }

    private function assertHierarchy(array $data): void
    {
        if (Region::whereKey($data['region_id'])->value('country_id') != $data['country_id']) {
            throw ValidationException::withMessages([
                'region_id' => 'The selected region does not belong to this country.',
            ]);
        }

        if (Township::whereKey($data['township_id'])->value('region_id') != $data['region_id']) {
            throw ValidationException::withMessages([
                'township_id' => 'The selected township does not belong to this region.',
            ]);
        }

        if (! empty($data['ward_id']) && Ward::whereKey($data['ward_id'])->value('township_id') != $data['township_id']) {
            throw ValidationException::withMessages([
                'ward_id' => 'The selected ward does not belong to this township.',
            ]);
        }

        if (! empty($data['street_id']) && Street::whereKey($data['street_id'])->value('ward_id') != ($data['ward_id'] ?? null)) {
            throw ValidationException::withMessages([
                'street_id' => 'The selected street does not belong to this ward.',
            ]);
        }

        if (! empty($data['village_id']) && Village::whereKey($data['village_id'])->value('township_id') != $data['township_id']) {
            throw ValidationException::withMessages([
                'village_id' => 'The selected village does not belong to this township.',
            ]);
        }
    }

    private function ensureOwner(Request $request, Address $address): void
    {
        abort_unless(
            $address->addressable_type === $request->user()::class
            && (string) $address->addressable_id === (string) $request->user()->getKey(),
            404
        );
    }
}
