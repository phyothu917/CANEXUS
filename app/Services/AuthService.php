<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use App\Contracts\UserInterface;
use App\Http\Resources\AuthResource;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(protected UserInterface $users) {}

    /**
     * API Login for frontend UI
     */
    /**
     * API Login for frontend UI
     */
    public function apiLogin(array $credentials, Request $request)
    {
        // Optional reCAPTCHA
        $recaptchaToken = $credentials['recaptcha_token'] ?? null;

        if ($recaptchaToken) {
            $recaptcha = Http::asForm()->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $recaptchaToken,
                ]
            )->json();

            if (!($recaptcha['success'] ?? false) || ($recaptcha['score'] ?? 0) < 0.5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Security verification failed',
                ], 422);
            }
        }

        // Validate credentials
        $user = $this->users->getByEmail($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        // Check account status
        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact the administrator.',
            ], 403);
        }

        // Handle API two-factor authentication
        if ($user->two_factor_enabled) {
            $challengeToken = Str::random(64);

            Cache::put(
                'api_2fa_challenge:' . hash('sha256', $challengeToken),
                $user->id,
                now()->addMinutes(5)
            );

            return response()->json([
                'success' => false,
                'two_factor' => true,
                'challenge_token' => $challengeToken,
                'expires_in' => 300,
                'message' => 'Two-factor verification required.',
            ]);
        }

        // Create Passport token
        $token = $user->createToken('API Token')->accessToken;

        $role = $user->getRoleNames()->first();
        $organization = $user->clientProfile?->organization;

        return new AuthResource(
            $user,
            $role,
            $token,
            $organization
        );
    }

    /**
     * Verify API two-factor authentication.
     */
    public function verifyApiTwoFactor(array $credentials)
    {
        $challengeToken = $credentials['challenge_token'];

        $cacheKey = 'api_2fa_challenge:' . hash('sha256', $challengeToken);

        $userId = Cache::get($cacheKey);

        if (! $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Verification session expired. Please login again.',
            ], 401);
        }

        $user = User::find($userId);

        if (! $user || ! $user->two_factor_enabled) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'Invalid verification session. Please login again.',
            ], 401);
        }

        if (! $user->is_active) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated.',
            ], 403);
        }

        // Verify authenticator code
        $google2fa = app('pragmarx.google2fa');

        $isValid = preg_match('/^\d{6}$/', $credentials['code']) === 1
            ? $google2fa->verifyKey($user->google2fa_secret, $credentials['code'])
            : false;

        // Verify recovery code if authenticator code is invalid
        if (! $isValid && is_array($user->two_factor_recovery_codes)) {
            $remainingCodes = $user->two_factor_recovery_codes;

            foreach ($remainingCodes as $index => $hashedCode) {
                if (Hash::check(strtoupper($credentials['code']), $hashedCode)) {
                    $isValid = true;

                    unset($remainingCodes[$index]);

                    $user->two_factor_recovery_codes = array_values($remainingCodes);
                    $user->save();

                    break;
                }
            }
        }

        if (! $isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid verification code.',
            ], 422);
        }

        // Consume the challenge after successful verification
        Cache::forget($cacheKey);

        // Issue Passport token
        $token = $user->createToken('API Token')->accessToken;

        $role = $user->getRoleNames()->first();
        $organization = $user->clientProfile?->organization;

        return new AuthResource(
            $user,
            $role,
            $token,
            $organization
        );
    }
    /**
     * API Logout
     */
    // public function apiLogout(Request $request)
    // {
    //     $user = $request->user();

    //     if ($user && $request->user()->token()) {
    //         // Revoke the current access token
    //         $request->user()->token()->revoke(); // Or ->delete()
    //     }

    //     // No need to call Auth::logout() for API tokens

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Logged out successfully'
    //     ]);
    // }

    public function apiLogout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            // Revoke all tokens for this user (optional: or only revoke current token)
            $user->tokens()->delete(); // Deletes all tokens
            // Or only revoke current token if you want:
            // $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }
}
