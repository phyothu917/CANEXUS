<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use App\Models\Factory;
use App\Models\FactoryJoinRequest;
use Illuminate\Support\Facades\Hash;
use App\Contracts\UserInterface;
use App\Events\UserRegistered;
use App\Events\UserAccountRegistered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationService extends Common
{
    protected $userRepository;

    protected int $verificationExpiry = 60;

    protected int $resendCooldown = 45;

    /**
     * Roles that require approval from a selected factory.
     */
    protected array $staffRoles = [
        'factory_manager',
        'warehouse',
        'transport_leader',
    ];

    public function __construct(UserInterface $userRepository)
    {
        parent::__construct($userRepository);

        $this->userRepository = $userRepository;
    }

    /**
     * Store pending WEB registration in Redis.
     * The account is not created until OTP verification succeeds.
     */
    public function storeWebPendingRegistration(array $data): void
    {
        $email = strtolower(trim($data['email']));

        $otp = $this->generateCode();

        $pending = [
            'name' => $data['name'],
            'email' => $email,
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'account_type' => $data['account_type'],
            'factory_id' => $data['factory_id'] ?? null,
            'otp_hash' => Hash::make($otp),
        ];

        Redis::setex(
            "register:web:{$email}",
            $this->verificationExpiry * 60,
            json_encode($pending)
        );

        Redis::del("register:web:attempts:{$email}");
        Redis::del("register:web:resend:{$email}");

        event(new UserRegistered($email, $otp));
    }

    /**
     * Verify WEB registration OTP and create the account.
     *
     * Staff accounts receive a pending factory membership.
     * Factory accounts do not automatically receive a factory profile.
     */
    public function verifyWebCode(string $email, string $code): ?User
    {
        $email = strtolower(trim($email));

        $key = "register:web:{$email}";
        $attemptKey = "register:web:attempts:{$email}";

        $stored = Redis::get($key);

        if (! $stored) {
            return null;
        }

        $attempts = Redis::incr($attemptKey);

        if ($attempts === 1) {
            Redis::expire(
                $attemptKey,
                $this->verificationExpiry * 60
            );
        }

        if ($attempts > 5) {
            Redis::del($key);
            Redis::del($attemptKey);

            return null;
        }

        $data = json_decode($stored, true);

        if (
            ! $data ||
            empty($data['otp_hash']) ||
            ! Hash::check($code, $data['otp_hash'])
        ) {
            return null;
        }

        // Prevent duplicate account creation.
        if (User::where('email', $email)->exists()) {
            Redis::del($key);
            Redis::del($attemptKey);

            return null;
        }

        // Retrieve the selected Canexus role.
        $role = Role::query()
            ->where('name', $data['account_type'])
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            throw new \RuntimeException(
                'The selected registration role does not exist.'
            );
        }

        $isStaff = in_array(
            $data['account_type'],
            $this->staffRoles,
            true
        );

        $factoryId = $data['factory_id'] ?? null;

        // Verify that the selected factory still exists and is active.
        if ($isStaff) {
            $factoryIsAvailable = $factoryId
                && Factory::query()
                ->whereKey($factoryId)
                ->where('is_active', true)
                ->exists();

            if (! $factoryIsAvailable) {
                return null;
            }
        }

        // Create the user and their related factory or membership.
        $user = DB::transaction(function () use (
            $data,
            $email,
            $role,
            $isStaff,
            $factoryId
        ) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role_id' => $role->id,
            ]);

            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            // Factory accounts automatically receive their factory profile.
            if ($data['account_type'] === 'factory_account') {
                Factory::create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                ]);
            }

            // Staff accounts receive a pending factory membership.
            // Staff accounts submit a factory join request.
            if ($isStaff) {
                FactoryJoinRequest::create([
                    'factory_id' => $factoryId,
                    'user_id' => $user->id,
                    'requested_role_id' => $role->id,
                    'status' => FactoryJoinRequest::STATUS_PENDING,
                ]);
            }

            return $user;
        });

        event(new UserAccountRegistered($user));

        Redis::del($key);
        Redis::del($attemptKey);

        return $user;
    }

    /**
     * Create a new account through Google OAuth.
     *
     * Google has already verified the user's email.
     * Factory staff will apply for factory membership later.
     */
    public function registerWithGoogle(
        string $name,
        string $email,
        string $accountType
    ): User {
        $email = strtolower(trim($email));
        $name = trim($name);

        $allowedRoles = [
            'user',
            'factory_account',
            'factory_manager',
            'warehouse',
            'transport_leader',
        ];

        if (! in_array($accountType, $allowedRoles, true)) {
            throw new \InvalidArgumentException(
                'Invalid registration role.'
            );
        }

        if (User::where('email', $email)->exists()) {
            throw new \RuntimeException(
                'An account with this email already exists.'
            );
        }

        $role = Role::query()
            ->where('name', $accountType)
            ->where('guard_name', 'web')
            ->firstOrFail();

        // Ensure both required name columns receive values.
        $nameParts = preg_split('/\s+/', $name, 2);

        $firstName = $nameParts[0] ?? 'Google User';
        $lastName = $nameParts[1] ?? $firstName;

        $user = DB::transaction(function () use (
            $email,
            $name,
            $role,
            $accountType,
            $firstName,
            $lastName
        ) {
            $user = User::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => null,
                'password' => Str::random(64),
                'role_id' => $role->id,
            ]);

            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            // Create the initial factory profile for Factory Accounts.
            if ($accountType === 'factory_account') {
                Factory::create([
                    'user_id' => $user->id,
                    'name' => $name,
                ]);
            }

            // Factory staff apply for membership separately.
            // No factory membership or join request is created here.

            return $user;
        });

        event(new UserAccountRegistered($user));

        return $user;
    }


    /**
     * Resend WEB registration OTP with a cooldown.
     */
    public function resendWebCode(string $email): bool
    {
        $email = strtolower(trim($email));

        $key = "register:web:{$email}";
        $resendKey = "register:web:resend:{$email}";

        if (Redis::exists($resendKey)) {
            return false;
        }

        $stored = Redis::get($key);

        if (! $stored) {
            return false;
        }

        $data = json_decode($stored, true);

        if (! $data) {
            return false;
        }

        $otp = $this->generateCode();

        $data['otp_hash'] = Hash::make($otp);

        Redis::setex(
            $key,
            $this->verificationExpiry * 60,
            json_encode($data)
        );

        Redis::setex($resendKey, $this->resendCooldown, 1);

        event(new UserRegistered($email, $otp));

        return true;
    }

    /** Store OTP in Redis */
    public function storeTempUser(array $data, ?UploadedFile $image = null): void
    {
        if ($image) {
            $data['image'] = $image;
        }

        $data['code'] = $this->generateCode();

        Redis::setex(
            "register:{$data['email']}",
            $this->verificationExpiry * 60,
            json_encode($data)
        );

        event(new UserRegistered($data['email'], $data['code']));
    }

    /** Resend OTP */
    public function resendCode(string $email): ?string
    {
        $resendKey = "resend_limit:{$email}";

        if (Redis::exists($resendKey)) {
            return null;
        }

        $stored = Redis::get("register:{$email}");

        if (! $stored) {
            return null;
        }

        $data = json_decode($stored, true);
        $data['code'] = $this->generateCode();

        Redis::setex(
            "register:{$email}",
            $this->verificationExpiry * 60,
            json_encode($data)
        );

        Redis::setex($resendKey, $this->resendCooldown, true);

        event(new UserRegistered($data['email'], $data['code']));

        return $data['code'];
    }

    /** Verify OTP */
    public function verifyCode(string $email, string $code): ?array
    {
        $stored = Redis::get("register:{$email}");

        if (! $stored) {
            return null;
        }

        $data = json_decode($stored, true);

        if (! $data || ! isset($data['code'])) {
            return null;
        }

        if ((string) $data['code'] !== (string) $code) {
            return null;
        }

        Redis::del("register:{$email}");

        $user = $this->userRepository->create([
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        if (! empty($data['image'])) {
            $this->handleMedia($user, $data['image']);
        }

        event(new UserAccountRegistered($user));

        return [
            'user' => $user,
            'role' => $user->getRoleNames()->first(),
            'message' => 'Registration successful',
        ];
    }

    /** Generate 6-digit OTP */
    protected function generateCode(): string
    {
        return str_pad(
            random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}
