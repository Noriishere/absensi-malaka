<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|max:32', as: 'NIM')]
    public string $nim = '';

    #[Validate('required|string', as: 'password')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * The resolved rate limiting throttle key.
     */
    protected ?string $throttleKey = null;

    /**
     * Attempt to authenticate the request's credentials. Deactivated members are rejected.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = ['nim' => trim($this->nim), 'password' => $this->password];

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->is_active, $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.nim' => $this->isDeactivatedWithValidPassword()
                    ? 'Akun kamu sudah dinonaktifkan. Hubungi BPH jika ini keliru.'
                    : trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Only reveal the deactivated state to someone who knows the correct password.
     */
    protected function isDeactivatedWithValidPassword(): bool
    {
        $user = Auth::getLastAttempted();

        return $user instanceof User
            && ! $user->is_active
            && Auth::getProvider()->validateCredentials($user, ['password' => $this->password]);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.nim' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return $this->throttleKey ??= Str::transliterate(Str::lower(trim($this->nim)).'|'.request()->ip());
    }
}
