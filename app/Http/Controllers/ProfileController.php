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
use App\Models\Village;
use App\Support\AdminDashboardAccess;
use App\Traits\HasMedia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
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

        $this->authorize('view', $request->user());

        $user = $request->user();

        $user->loadMissing(['role', 'media']);

        // Load all saved addresses with their geographic relationships.
        $addresses = $user->addresses()
            ->with([
                'township.region.country',
                'ward.township.region.country',
                'street.ward.township.region.country',
                'village.township.region.country',
            ])
            ->latest()
            ->get();

        // Find the address being edited, if any.
        $editingAddressId = $request->query('edit_address');

        $address = $editingAddressId
            ? $user->addresses()->findOrFail($editingAddressId)
            : new Address();

        // Load the selected address's geographic relationships.
        $address->load([
            'township.region.country',
            'ward.township.region.country',
            'street.ward.township.region.country',
            'village.township.region.country',
        ]);

        // Determine the township from the most-specific location.
        $township = $address->street?->ward?->township
            ?? $address->ward?->township
            ?? $address->village?->township
            ?? $address->township;

        $ward = $address->street?->ward ?? $address->ward;

        $region = $township?->region;
        $country = $region?->country;

        // Preserve submitted values when validation fails.
        $countryId = old('country_id', $country?->id);
        $regionId = old('region_id', $region?->id);
        $townshipId = old('township_id', $township?->id);
        $wardId = old('ward_id', $ward?->id);

        return view('profile.edit', [
            'user' => $user,
            'addresses' => $addresses,

            'countries' => Country::query()
                ->orderBy('name')
                ->get(),

            'locationOptions' => [
                'region_id' => $countryId
                    ? Region::where('country_id', $countryId)
                    ->orderBy('name')
                    ->get()
                    : collect(),

                'township_id' => $regionId
                    ? Township::where('region_id', $regionId)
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

                'village_id' => $townshipId
                    ? Village::where('township_id', $townshipId)
                    ->orderBy('name')
                    ->get()
                    : collect(),
            ],

            'address' => $address,
            'roleDashboard' => $request->routeIs('role.profile'),
        ]);
    }

    /**
     * Update the user's profile information.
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
     * Update the user's profile image.
     */
    public function updateImage(
        Request $request,
        ?string $roleSlug = null
    ): RedirectResponse {
        if ($redirect = $this->legacyProfileRedirect($request)) {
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
        if ($redirect = $this->legacyProfileRedirect($request)) {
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

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, max-age=3600']
        );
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
        Request $request
    ): ?RedirectResponse {
        if (! $request->routeIs('profile.*')) {
            return null;
        }

        $role = AdminDashboardAccess::activeRole($request->user());

        return $role
            ? Redirect::to(
                route('role.profile', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ]),
                307
            )
            : null;
    }
}
