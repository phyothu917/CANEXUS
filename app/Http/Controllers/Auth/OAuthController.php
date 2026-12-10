<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Throwable;

class OAuthController extends Controller
{
    // -------------------
    // Google OAuth
    // -------------------
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $providerUser = Socialite::driver('google')->user();

            $email = strtolower(trim((string) $providerUser->getEmail()));
            $name = trim((string) $providerUser->getName());

            $emailVerified = filter_var(
                $providerUser->user['verified_email'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            if (! $email || ! $emailVerified) {
                return redirect()->route('login')->withErrors([
                    'oauth' => 'Google must provide a verified email address to continue.',
                ]);
            }

            $user = User::where('email', $email)->first();

            if ($user) {
                if (! $user->is_active) {
                    return redirect()->route('login')->withErrors([
                        'oauth' => 'Your account is currently inactive. Please contact the administrator.',
                    ]);
                }

                if ($user->two_factor_enabled) {
                    session()->regenerate();
                    session([
                        '2fa:web:user:id' => $user->id,
                    ]);

                    return redirect()->route('twofactor.verify');
                }

                Auth::login($user);
                request()->session()->regenerate();

                if ($user->role?->name === 'user') {
                    return redirect()->route('home');
                }

                return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
            }

            session()->regenerate();

            session([
                'google_registration' => [
                    'name' => $name ?: Str::before($email, '@'),
                    'email' => $email,
                ],
            ]);

            return redirect()->route('google.register');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'oauth' => 'Google sign-in could not be completed. Please try again.',
            ]);
        }
    }

    public function showRoleSelection()
    {
        $googleUser = session('google_registration');

        if (! $googleUser) {
            return redirect()->route('login');
        }

        return view('auth.register', [
            'googleRegistration' => true,
            'googleUser' => $googleUser,
        ]);
    }
    public function completeRegistration(
        Request $request,
        RegistrationService $registrationService
    ) {
        $googleUser = session('google_registration');

        if (! $googleUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'account_type' => [
                'required',
                Rule::in([
                    'user',
                    'factory_account',
                    'factory_manager',
                    'warehouse',
                    'transport_leader',
                    'driver',
                ]),
            ],
        ]);

        if (User::where('email', $googleUser['email'])->exists()) {
            session()->forget('google_registration');

            return redirect()->route('login')->withErrors([
                'oauth' => 'An account with this Google email already exists. Please sign in.',
            ]);
        }

        $user = $registrationService->registerWithGoogle(
            $googleUser['name'],
            $googleUser['email'],
            $validated['account_type']
        );

        session()->forget('google_registration');

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role?->name === 'user') {
            return redirect()->route('home');
        }

        return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
    }
}
