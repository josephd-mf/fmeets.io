<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Models\SocialIdentity;
use App\Models\User;
use App\Notifications\VerifyRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        return $this->sendVerification($data['name'], $data['email'], Hash::make($data['password']));
    }

    public function socialEmail(Request $request): View|RedirectResponse
    {
        if (! $this->pendingSocial($request)) {
            return redirect()->route('register')->withErrors(['social' => 'Please start provider registration again.']);
        }

        return view('auth.social-email');
    }

    public function sendSocialEmail(Request $request): RedirectResponse
    {
        $social = $this->pendingSocial($request);
        if (! $social) {
            return redirect()->route('register')->withErrors(['social' => 'Please start provider registration again.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $response = $this->sendVerification(
            $data['name'], $data['email'], Hash::make(Str::random(64)), $social
        );
        $request->session()->forget('registration.social');

        return $response;
    }

    public function verify(Request $request, PendingRegistration $registration): RedirectResponse
    {
        if ($registration->expires_at->isPast()) {
            abort(403, 'The verification link has expired.');
        }

        $this->ensureEmailAvailable($registration->email);

        $user = DB::transaction(function () use ($registration): User {
            $registration = PendingRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if ($registration->provider && SocialIdentity::where('provider', $registration->provider)
                ->where('provider_id', $registration->provider_id)->exists()) {
                throw ValidationException::withMessages(['social' => 'This provider account is already connected. Sign in instead.']);
            }

            $user = User::create([
                'name' => $registration->name,
                'email' => $registration->email,
                'password' => $registration->password,
                'role' => 'User',
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            if ($registration->provider) {
                SocialIdentity::create([
                    'user_id' => $user->id,
                    'provider' => $registration->provider,
                    'provider_id' => $registration->provider_id,
                ]);
            }
            $registration->delete();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    private function sendVerification(string $name, string $email, string $password, ?array $social = null): RedirectResponse
    {
        $email = Str::lower(trim($email));
        $this->ensureEmailAvailable($email);
        PendingRegistration::where('expires_at', '<', now())->delete();
        $pending = PendingRegistration::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'provider' => $social['provider'] ?? null,
            'provider_id' => $social['id'] ?? null,
            'expires_at' => now()->addHour(),
        ]);
        Notification::route('mail', $email)->notify(new VerifyRegistration($pending));

        return redirect()->route('login')->with('status', 'Check your email for a verification link to finish registering.');
    }

    private function ensureEmailAvailable(string $email): void
    {
        if (User::whereRaw('LOWER(email) = ?', [Str::lower($email)])->exists()) {
            throw ValidationException::withMessages(['email' => 'An account already uses this email. Sign in and connect your provider instead.']);
        }
    }

    private function pendingSocial(Request $request): ?array
    {
        $social = $request->session()->get('registration.social');

        return is_array($social) && isset($social['provider'], $social['id'], $social['expires'])
            && $social['expires'] >= now()->timestamp ? $social : null;
    }
}
