<?php

namespace App\Http\Controllers\Web;

use App\Models\Address;
use App\Models\Country;
use App\Models\Region;
use App\Models\Street;
use App\Models\Township;
use App\Models\Ward;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($this->isFactoryAccount($request)) {
            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address');
        }

        return view('addresses.index', [
            'addresses' => $request->user()->addresses()
                ->with([
                    'township.district.region.country',
                    'ward.township.district.region.country',
                    'street.ward.township.district.region.country',
                ])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->isFactoryAccount($request)) {
            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address');
        }

        return view('addresses.create', [
            'countries' => Country::query()->orderBy('name')->get(),
            'locationOptions' => [
                'region_id' => collect(),
                'township_id' => collect(),
                'ward_id' => collect(),
                'street_id' => collect(),
            ],
            'address' => new Address(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $addressData = $this->validatedData($request);

        if ($this->isFactoryAccount($request)) {
            $factory = $request->user()->factory()->firstOrFail();

            $factory->address()->updateOrCreate([], $addressData);

            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address')
                ->with('status', 'factory-profile-updated');
        }

        $request->user()->addresses()->create($addressData);

        if ($request->boolean('_address_form') || $request->has('_address_form')) {
            return redirect()
                ->to(route('profile.edit') . '#address-form')
                ->with('success', 'Address saved.');
        }

        return redirect()
            ->route('addresses.index')
            ->with('success', 'Address saved.');
    }

    public function edit(Request $request, Address $address): View|RedirectResponse
    {
        if ($this->isFactoryAccount($request)) {
            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address');
        }

        $this->ensureOwner($request, $address);

        $address->load([
            'township.district.region.country',
            'ward.township.district.region.country',
            'street.ward.township.district.region.country',
        ]);

        $township = $address->street?->ward?->township
            ?? $address->ward?->township
            ?? $address->township;

        $ward = $address->street?->ward ?? $address->ward;

        $region = $township?->district?->region;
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
                    ? Region::where('country_id', $countryId)
                    ->orderBy('name')
                    ->get()
                    : collect(),

                'township_id' => $regionId
                    ? Township::whereHas('district', function ($query) use ($regionId) {
                        $query->where('region_id', $regionId);
                    })
                    ->orderBy('name')
                    ->get()
                    : collect(),

                'ward_id' => $townshipId
                    ? Ward::where('township_id', $townshipId)
                    ->orderBy('name')
                    ->get()
                    : collect(),

                'street_id' => $wardId
                    ? Street::where('ward_id', $wardId)
                    ->orderBy('name')
                    ->get()
                    : collect(),
            ],
        ]);
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwner($request, $address);

        $address->update($this->validatedData($request));

        if ($request->boolean('_address_form') || $request->has('_address_form')) {
            return redirect()
                ->to(route('profile.edit') . '#address-form')
                ->with('success', 'Address updated.');
        }

        if ($this->isFactoryAccount($request)) {
            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address')
                ->with('status', 'factory-profile-updated');
        }

        return redirect()
            ->route('addresses.index')
            ->with('success', 'Address updated.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwner($request, $address);

        $address->delete();

        if ($request->boolean('_address_form') || $request->has('_address_form')) {
            return redirect()
                ->to(route('profile.edit') . '#address-form')
                ->with('success', 'Address deleted.');
        }

        if ($this->isFactoryAccount($request)) {
            return redirect()
                ->to(AdminDashboardAccess::profileUrlFor($request->user()) . '#factory-address')
                ->with('status', 'factory-profile-updated');
        }

        return redirect()
            ->route('addresses.index')
            ->with('success', 'Address deleted.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'country_id' => [
                'nullable',
                'required_with:region_id,township_id',
                'exists:countries,id',
            ],
            'region_id' => [
                'nullable',
                'required_with:township_id',
                'exists:regions,id',
            ],
            'township_id' => [
                'nullable',
                'exists:townships,id',
            ],
            'ward_id' => [
                'nullable',
                'exists:wards,id',
            ],
            'street_id' => [
                'nullable',
                'exists:streets,id',
            ],
            'address_line' => [
                'required',
                'string',
                'max:255',
            ],
            'postal_code' => [
                'nullable',
                'string',
                'max:20',
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],
        ]);

        $this->assertHierarchy($data);

        return array_merge([
            'township_id' => null,
            'ward_id' => null,
            'street_id' => null,
            'address_line' => $data['address_line'],
            'postal_code' => $data['postal_code'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $this->selectedLocation($data));
    }

    /**
     * Keep only the most specific geographic location selected.
     * Geographic information is optional.
     */
    private function selectedLocation(array $data): array
    {
        if (! empty($data['street_id'])) {
            return [
                'street_id' => (int) $data['street_id'],
            ];
        }

        if (! empty($data['ward_id'])) {
            return [
                'ward_id' => (int) $data['ward_id'],
            ];
        }

        if (! empty($data['township_id'])) {
            return [
                'township_id' => (int) $data['township_id'],
            ];
        }

        return [];
    }

    private function assertHierarchy(array $data): void
    {
        if (! empty($data['region_id'])) {
            if (
                Region::whereKey($data['region_id'])
                ->value('country_id') != $data['country_id']
            ) {
                throw ValidationException::withMessages([
                    'region_id' => 'The selected region does not belong to this country.',
                ]);
            }
        }

        if (! empty($data['township_id'])) {
            $townshipRegionId = Township::query()
                ->whereKey($data['township_id'])
                ->whereHas('district', function ($query) use ($data) {
                    $query->where('region_id', $data['region_id']);
                })
                ->exists();

            if (! $townshipRegionId) {
                throw ValidationException::withMessages([
                    'township_id' => 'The selected township does not belong to this region.',
                ]);
            }
        }

        if (! empty($data['ward_id'])) {
            if (
                empty($data['township_id'])
                || Ward::whereKey($data['ward_id'])
                ->value('township_id') != $data['township_id']
            ) {
                throw ValidationException::withMessages([
                    'ward_id' => 'The selected ward does not belong to this township.',
                ]);
            }
        }

        if (! empty($data['street_id'])) {
            if (
                empty($data['ward_id'])
                || Street::whereKey($data['street_id'])
                ->value('ward_id') != $data['ward_id']
            ) {
                throw ValidationException::withMessages([
                    'street_id' => 'The selected street does not belong to this ward.',
                ]);
            }
        }
    }

    private function ensureOwner(Request $request, Address $address): void
    {
        if ($this->isFactoryAccount($request)) {
            $factory = $request->user()->factory()->first();

            abort_unless(
                $factory
                    && $address->addressable_type === $factory::class
                    && (string) $address->addressable_id === (string) $factory->getKey(),
                404
            );

            return;
        }

        abort_unless(
            $address->addressable_type === $request->user()::class
                && (string) $address->addressable_id === (string) $request->user()->getKey(),
            404
        );
    }

    private function isFactoryAccount(Request $request): bool
    {
        return $request->user()?->role?->name === 'factory_account';
    }
}
