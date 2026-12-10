<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\users;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    protected $userService;

    public function __construct(users $userService)
    {
        $this->userService = $userService;

        parent::__construct($this->userService);
    }

    public function activate(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('activate', $user);

        $this->userService->activateForAdministration($user);

        return redirect()
            ->route('role.users.show', ['user' => $user])
            ->with('success', 'User account activated successfully.');
    }

    public function deactivate(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        $this->userService->deactivateForAdministration($user);

        return redirect()
            ->route('role.users.show', ['user' => $user])
            ->with(
                'success',
                'User account deactivated successfully. Existing Passport tokens have been revoked.'
            );
    }
}
