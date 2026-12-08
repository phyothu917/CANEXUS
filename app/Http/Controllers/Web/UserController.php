<?php

namespace App\Http\Controllers\Web;

use App\Models\Role;
use App\Models\User;
use App\Services\users;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private users $userService) {}

    public function index(Request $request): View|Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
            'verified' => ['nullable', 'in:verified,unverified'],
            'sort' => [
                'nullable',
                Rule::in([
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'role_id',
                ]),
            ],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $viewData = [
            'users' => $this->userService->paginateForAdministration($filters),

            'roles' => $request->ajax()
                ? collect()
                : Role::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name']),

            'filters' => $filters,
        ];

        return $request->ajax()
            ? response()->view('users.partials.results', $viewData)
            : view('users.index', $viewData);
    }

    public function show(string $roleSlug, User $user): View
    {
        $this->authorize('view', $user);

        return view('users.show', [
            'user' => $this->userService->loadForAdministration($user),
        ]);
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
            ->with('success', 'User account deactivated successfully. Existing Passport tokens have been revoked.');
    }

    public function destroy(string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('deleteFromUserManagement', $user);

        $this->userService->deleteForAdministration($user);

        return redirect()
            ->route('role.users.index')
            ->with('success', 'User deleted.');
    }
}
