<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\RegisterUserRequest;
use App\Models\Factory;
use App\Services\RegistrationService;
use App\Support\ReCaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    protected RegistrationService $registrationService;

    public function __construct(RegistrationService $registrationService)
    {
        $this->registrationService = $registrationService;
    }

    public function showRegistrationForm(): View
    {
        $factories = Factory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('auth.register', compact('factories'));
    }

    /**
     * Handle web registration.
     */
    public function storeWeb(RegisterRequest $request): RedirectResponse
    {
        if (! ReCaptcha::verify($request->input('recaptcha_token'), 'register')) {
            return back()->withInput(
                $request->only(
                    'account_type',
                    'name',
                    'factory_id',
                    'email',
                    'phone'
                )
            )->withErrors([
                'recaptcha_token' => 'Security verification failed. Please try again.',
            ]);
        }

        $validated = $request->validated();

        $email = strtolower(trim($validated['email']));

        $this->registrationService->storeWebPendingRegistration([
            'account_type' => $validated['account_type'],
            'name' => $validated['name'],
            'factory_id' => $validated['factory_id'] ?? null,
            'email' => $email,
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);

        $request->session()->put('pending_registration_email', $email);

        return redirect()->route('register.otp')
            ->with('status', 'We sent a verification code to your email.');
    }

    /**
     * Register user (API).
     */
    public function register(RegisterUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! ReCaptcha::verify($request->input('recaptcha_token'), 'register')) {
            return response()->json([
                'success' => false,
                'message' => 'Security verification failed',
            ], 422);
        }

        $validated['password'] = bcrypt($validated['password']);

        $this->registrationService->storeTempUser(
            $validated,
            $request->file('image')
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP sent to email',
            'email' => $validated['email'],
        ], 200);
    }

    /**
     * Resend OTP (API).
     */
    public function resendCode(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $code = $this->registrationService->resendCode($request->email);

        if (! $code) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot resend OTP now. Try later.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP resent successfully',
        ], 200);
    }

    public function showGoogleRegistrationForm()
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
}
