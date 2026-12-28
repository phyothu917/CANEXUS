<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Models\Address;
use App\Models\Country;
use App\Models\Region;
use App\Models\Township;
use App\Models\Ward;
use App\Models\Street;
use App\Support\AdminDashboardAccess;
use App\Traits\HasMedia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    use AuthorizesRequests;
    use HasMedia;

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $this->authorize('view', $request->user());

        $user = $request->user();

        $user->loadMissing(['role', 'media']);

        // Load the user's personal addresses.
        $addresses = $user->addresses()
            ->with([
                'township.district.region.country',
                'ward.township.district.region.country',
                'street.ward.township.district.region.country',
            ])
            ->latest()
            ->get();

        // Find the personal address being edited, if any.
        $editingAddressId = $request->query('edit_address');

        $address = $editingAddressId
            ? $user->addresses()->findOrFail($editingAddressId)
            : new Address();

        $address->load([
            'township.district.region.country',
            'ward.township.district.region.country',
            'street.ward.township.district.region.country',
        ]);

        $locationOptions = $this->locationOptions($address);

        // Factory information is only loaded for Factory Accounts.
        $factory = null;
        $factoryAddress = new Address();

        $factoryLocationOptions = [
            'region_id' => collect(),
            'township_id' => collect(),
            'ward_id' => collect(),
            'street_id' => collect(),
        ];

        if ($user->role?->name === 'factory_account') {
            $factory = $user->factory()
                ->with([
                    'address.township.district.region.country',
                    'address.ward.township.district.region.country',
                    'address.street.ward.township.district.region.country',
                ])
                ->first();

            if ($factory) {
                $factoryAddress = $factory->address ?? new Address();

                $factoryLocationOptions = $this->locationOptions(
                    $factoryAddress
                );
            }
        }

        return view('profile.edit', [
            'user' => $user,
            'addresses' => $addresses,

            'countries' => Country::query()
                ->orderBy('name')
                ->get(),

            'locationOptions' => $locationOptions,

            'address' => $address,

            'factory' => $factory,
            'factoryAddress' => $factoryAddress,
            'factoryLocationOptions' => $factoryLocationOptions,

            'roleDashboard' => $request->routeIs('role.profile'),
        ]);
    }

    /**
     * Update the user's personal profile information.
     */
    public function update(
        ProfileUpdateRequest $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $this->authorize('update', $request->user());

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::to($this->profileUrl($roleSlug))
            ->with('status', 'profile-updated');
    }

    /**
     * Update Factory Information for the authenticated Factory Account.
     */
    public function updateFactory(
        Request $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        $user = $request->user();

        // Only Factory Accounts may update factory information.
        abort_unless(
            $user && $user->role?->name === 'factory_account',
            403
        );

        // Always retrieve the factory through the authenticated user.
        $factory = $user->factory()->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('factories', 'name')->ignore($factory->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'supply_requirements' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'contact_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9]{7,19}$/',
            ],
            'contact_email' => [
                'nullable',
                'email',
                'max:255',
            ],
        ]);

        // A factory may save its information before entering its location.
        $addressFields = [
            'country_id',
            'region_id',
            'township_id',
            'ward_id',
            'street_id',
            'address_line',
            'postal_code',
            'latitude',
            'longitude',
        ];

        $hasAddressInput = collect($addressFields)->contains(
            fn(string $field) => $request->filled($field)
        );

        $addressData = null;

        if ($hasAddressInput) {
            $addressData = $request->validate([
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

            $this->assertAddressHierarchy($addressData);

            $addressData = array_merge([
                'township_id' => null,
                'ward_id' => null,
                'street_id' => null,
                'address_line' => $addressData['address_line'],
                'postal_code' => $addressData['postal_code'] ?? null,
                'latitude' => $addressData['latitude'] ?? null,
                'longitude' => $addressData['longitude'] ?? null,
            ], $this->selectedLocation($addressData));
        }

        DB::transaction(function () use (
            $factory,
            $validated,
            $addressData
        ): void {
            $factory->update($validated);

            // Leave the existing factory address unchanged when no
            // location information was submitted.
            if ($addressData !== null) {
                $factory->address()->updateOrCreate(
                    [],
                    $addressData
                );
            }
        });

        return Redirect::to($this->profileUrl($roleSlug))
            ->with('status', 'factory-profile-updated');
    }

    /**
     * Update the user's profile image.
     */
    public function updateImage(
        Request $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        if ($redirect = $this->legacyProfileRedirect($request, 'role.profile.image.update')) {
            return $redirect;
        }

        $user = $request->user();

        $this->authorize('update', $user);

        $validated = $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $this->updateMedia($user, $validated['image']);
        $user->unsetRelation('media');

        return Redirect::to($this->profileUrl($roleSlug))
            ->with('status', 'profile-image-updated');
    }

    /**
     * Delete the user's profile image.
     */
    public function deleteImage(
        Request $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        if ($redirect = $this->legacyProfileRedirect($request, 'role.profile.image.delete')) {
            return $redirect;
        }

        $user = $request->user();

        $this->authorize('update', $user);

        $this->deleteMedia($user);

        return Redirect::to($this->profileUrl($roleSlug))
            ->with('status', 'profile-image-removed');
    }

    /**
     * Display a user's profile image.
     */
    public function image(Request $request, User $user): StreamedResponse
    {
        $this->authorize('view', $user);

        $media = $user->profileImage();

        if (! $media || ! Storage::disk('private')->exists($media->url)) {
            abort(404);
        }

        $response = Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );

        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    /**
     * Delete the user's account.
     */
    public function destroy(
        Request $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $this->authorize('delete', $user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Build geographic dropdown options for an address.
     */
    /**
     * Build geographic dropdown options for an address.
     */
    private function locationOptions(Address $address): array
    {
        $township = $address->street?->ward?->township
            ?? $address->ward?->township
            ?? $address->township;

        $ward = $address->street?->ward ?? $address->ward;

        $region = $township?->district?->region;
        $country = $region?->country;

        $countryId = $country?->id;
        $regionId = $region?->id;
        $townshipId = $township?->id;
        $wardId = $ward?->id;

        return [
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
        ];
    }
    /**
     * An address stores exactly one geographic reference.
     */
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
    /**
     * Validate the selected geographic hierarchy.
     */
    /**
     * Validate the selected geographic hierarchy.
     */
    private function assertAddressHierarchy(array $data): void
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
            $validTownship = Township::query()
                ->whereKey($data['township_id'])
                ->whereHas('district', function ($query) use ($data) {
                    $query->where('region_id', $data['region_id']);
                })
                ->exists();

            if (! $validTownship) {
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
    /**
     * Generate the correct profile URL.
     */
    private function profileUrl(?string $roleSlug): string
    {
        return $roleSlug
            ? route('role.profile', ['roleSlug' => $roleSlug])
            : route('profile.edit');
    }

    /**
     * Redirect legacy profile routes to the active role dashboard.
     */
    private function legacyProfileRedirect(
        Request $request,
        ?string $roleRoute = null
    ): ?RedirectResponse {
        if (! $request->routeIs('profile.*')) {
            return null;
        }

        $role = AdminDashboardAccess::activeRole($request->user());

        return $role
            ? Redirect::to(
                route($roleRoute ?? 'role.profile', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ]),
                307
            )
            : null;
    }
}
