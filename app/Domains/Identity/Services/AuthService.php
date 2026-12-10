<?php

namespace App\Domains\Identity\Services;

use App\Domains\Audit\Services\AuditLogger;
use App\Domains\Settings\Services\SchoolSettingsService;
use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SchoolSettingsService $settingsService,
    ) {}

    /**
     * Authenticate a user by mandatory phone, optional email, or login_id.
     */
    public function attemptLogin(string $identifier, string $password, bool $remember = false, ?Request $request = null): User
    {
        $normalized = trim($identifier);
        $candidates = $this->findCandidatesByIdentifier($normalized);

        $user = $candidates->first(fn (User $candidate) => Hash::check($password, $candidate->password));

        if (! $user) {
            $candidate = $candidates->first();

            $this->auditLogger->log(
                event: 'auth.login.failed',
                actor: null,
                auditable: $candidate,
                newValues: ['identifier' => $normalized],
                request: $request,
            );

            throw new DomainException(__('Invalid credentials provided.'), 'INVALID_CREDENTIALS', 422);
        }

        if (! $user->is_active) {
            $this->auditLogger->log(
                event: 'auth.login.blocked_inactive',
                actor: $user,
                auditable: $user,
                request: $request,
            );

            throw new DomainException(__('Your account is inactive. Please contact the school administration.'), 'ACCOUNT_INACTIVE', 403);
        }

        if ($request && $request->hasSession()) {
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
        } else {
            Auth::guard('web')->setUser($user);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request?->ip(),
        ])->save();

        $this->auditLogger->log(
            event: 'auth.login.success',
            actor: $user,
            auditable: $user,
            request: $request,
        );

        return $user->load(['roles', 'permissions']);
    }

    public function logout(?User $user, ?Request $request = null): void
    {
        if ($user) {
            $this->auditLogger->log(
                event: 'auth.logout',
                actor: $user,
                auditable: $user,
                request: $request,
            );
        }

        if ($request && $request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new DomainException(__('Current password is incorrect.'), 'INVALID_CURRENT_PASSWORD', 422, [
                'current_password' => [__('Current password is incorrect.')],
            ]);
        }

        $this->validatePasswordPolicy($newPassword);

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'must_change_password' => false,
            'temporary_password_encrypted' => null,
        ])->save();

        $this->auditLogger->log(
            event: 'auth.password.changed',
            actor: $user,
            auditable: $user,
        );
    }

    /**
     * Issue a password reset token for a user (used when SMS/email is offline; admin shares token/code safely).
     */
    public function createResetToken(string $identifier, ?User $actor = null): array
    {
        $user = $this->findUserByIdentifier(trim($identifier));
        if (! $user || ! $user->is_active) {
            throw new DomainException(__('No active account found for the given identifier.'), 'ACCOUNT_NOT_FOUND', 404);
        }

        $plainToken = strtoupper(Str::random(8));

        DB::table('password_reset_tokens')->insert([
            'user_id' => $user->id,
            'identifier' => $user->phone,
            'token' => Hash::make($plainToken),
            'expires_at' => now()->addMinutes(60),
            'created_by' => $actor?->id,
            'created_at' => now(),
        ]);

        $this->auditLogger->log(
            event: 'auth.password_reset.requested',
            actor: $actor ?? $user,
            auditable: $user,
        );

        return [
            'user' => $user,
            'token' => $plainToken,
            'expires_at' => now()->addMinutes(60)->toIso8601String(),
        ];
    }

    public function resetPasswordWithToken(string $identifier, string $token, string $newPassword): void
    {
        $user = $this->findUserByIdentifier(trim($identifier));
        if (! $user || ! $user->is_active) {
            throw new DomainException(__('Invalid reset request.'), 'INVALID_RESET_TOKEN', 422);
        }

        $this->validatePasswordPolicy($newPassword);

        $record = DB::table('password_reset_tokens')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>=', now())
            ->orderByDesc('id')
            ->first();

        if (! $record || ! Hash::check($token, $record->token)) {
            throw new DomainException(__('Reset token is invalid or expired.'), 'INVALID_RESET_TOKEN', 422);
        }

        DB::transaction(function () use ($record, $user, $newPassword): void {
            DB::table('password_reset_tokens')
                ->where('id', $record->id)
                ->update(['used_at' => now()]);

            $user->forceFill([
                'password' => Hash::make($newPassword),
                'must_change_password' => false,
                'temporary_password_encrypted' => null,
            ])->save();

            $this->auditLogger->log(
                event: 'auth.password.reset_completed',
                actor: $user,
                auditable: $user,
            );
        });
    }

    public function validatePasswordPolicy(string $password): void
    {
        $minLength = (int) $this->settingsService->get('security.password_min_length', 8);
        $requireMixed = (bool) $this->settingsService->get('security.require_password_mixed_case', false);
        $requireNumbers = (bool) $this->settingsService->get('security.require_password_numbers', false);

        if (mb_strlen($password) < $minLength) {
            throw new DomainException(
                __('Password must be at least :min characters.', ['min' => $minLength]),
                'PASSWORD_POLICY_FAILED',
                422,
                ['password' => [__('Password must be at least :min characters.', ['min' => $minLength])]]
            );
        }

        if ($requireMixed && (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password))) {
            throw new DomainException(
                __('Password must include both uppercase and lowercase letters.'),
                'PASSWORD_POLICY_FAILED',
                422,
                ['password' => [__('Password must include both uppercase and lowercase letters.')]]
            );
        }

        if ($requireNumbers && ! preg_match('/\d/', $password)) {
            throw new DomainException(
                __('Password must include at least one number.'),
                'PASSWORD_POLICY_FAILED',
                422,
                ['password' => [__('Password must include at least one number.')]]
            );
        }
    }

    public function findUserByIdentifier(string $identifier): ?User
    {
        return $this->findCandidatesByIdentifier($identifier)->first();
    }

    /**
     * @return Collection<int, User>
     */
    private function findCandidatesByIdentifier(string $identifier): Collection
    {
        if ($identifier === '') {
            return collect();
        }

        $exactUnique = User::query()
            ->where('login_id', $identifier)
            ->orWhere('email', $identifier)
            ->get();

        if ($exactUnique->isNotEmpty()) {
            return $exactUnique;
        }

        return User::query()
            ->with('roles')
            ->where('phone', $identifier)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (User $u) => $u->hasRole('Student') ? 1 : 0)
            ->values();
    }
}
