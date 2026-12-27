<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialIdentity;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialAuthController extends Controller
{
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        return $this->start($request, $provider, null);
    }

    public function connect(Request $request, string $provider): RedirectResponse
    {
        return $this->start($request, $provider, $request->user()->id);
    }

    public function connections(Request $request): View
    {
        return view('auth.connections', [
            'connected' => SocialIdentity::where('user_id', $request->user()->id)->pluck('provider')->all(),
        ]);
    }

    private function start(Request $request, string $provider, ?int $userId): RedirectResponse
    {
        $config = $provider === 'discord' ? config('services.discord') : config("oidc.connections.$provider");
        if (! filled($config['client_id'] ?? null) || ! filled($config['client_secret'] ?? null) || ! filled($config['redirect'] ?? null)) {
            return redirect()->route($userId ? 'connections' : 'login')
                ->withErrors(['social' => ucfirst($provider).' sign-in is not configured.']);
        }

        $request->session()->put('social.flow', ['provider' => $provider, 'user_id' => $userId]);

        try {
            $driver = Socialite::driver($provider === 'discord' ? 'discord' : 'oidc_'.$provider);
            if ($provider === 'discord') {
                $driver->enablePKCE()->withConsent();
            }

            return $driver->redirect();
        } catch (InvalidArgumentException|GuzzleException $exception) {
            Log::warning('Provider sign-in could not be started.', ['provider' => $provider, 'error' => get_class($exception)]);

            return redirect()->route($userId ? 'connections' : 'login')->withErrors(['social' => 'Provider sign-in is unavailable. Please try again.']);
        }
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $flow = $request->session()->pull('social.flow');
        if (! is_array($flow) || ($flow['provider'] ?? null) !== $provider
            || ($flow['user_id'] ?? null) !== $request->user()?->id) {
            abort(403, 'This sign-in request has expired. Please start again.');
        }

        if ($provider === 'discord' && $request->query('iss') !== 'https://discord.com') {
            abort(403, 'Invalid provider response.');
        }

        try {
            $driver = Socialite::driver($provider === 'discord' ? 'discord' : 'oidc_'.$provider);
            if ($provider === 'discord') {
                $driver->enablePKCE();
            }
            $profile = $driver->user();
        } catch (InvalidStateException|InvalidArgumentException|GuzzleException $exception) {
            Log::warning('Provider sign-in failed.', ['provider' => $provider, 'error' => get_class($exception)]);

            return redirect()->route($flow['user_id'] ? 'connections' : 'login')->withErrors(['social' => 'Provider sign-in failed or was cancelled. Please try again.']);
        }

        $id = (string) $profile->getId();
        if ($id === '' || strlen($id) > 255) {
            abort(422, 'The provider did not return a valid account identifier.');
        }
        $identity = SocialIdentity::where('provider', $provider)->where('provider_id', $id)->first();

        if ($flow['user_id']) {
            if (($identity && $identity->user_id !== $flow['user_id'])
                || SocialIdentity::where('user_id', $flow['user_id'])->where('provider', $provider)->where('provider_id', '!=', $id)->exists()) {
                return redirect()->route('connections')->withErrors(['social' => 'This provider is already connected to an account.']);
            }
            if (! $identity) {
                SocialIdentity::create(['user_id' => $flow['user_id'], 'provider' => $provider, 'provider_id' => $id]);
            }

            return redirect()->route('connections')->with('status', ucfirst($provider).' connected.');
        }

        if ($identity) {
            Auth::login($identity->user);
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        $email = $profile->getEmail();
        $raw = $profile->getRaw();
        $name = Str::limit($profile->getName() ?: $profile->getNickname() ?: ucfirst($provider).' user', 255, '');
        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)
            && strlen($email) <= 255 && ($raw[$provider === 'discord' ? 'verified' : 'email_verified'] ?? false) === true) {
            $email = Str::lower($email);
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect()->route('login')->withErrors(['social' => 'An account already uses this email. Sign in and connect your provider instead.']);
            }
            $user = DB::transaction(function () use ($name, $email, $provider, $id): User {
                $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make(Str::random(64)), 'role' => 'User']);
                $user->forceFill(['email_verified_at' => now()])->save();
                SocialIdentity::create(['user_id' => $user->id, 'provider' => $provider, 'provider_id' => $id]);

                return $user;
            });
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        $request->session()->put('registration.social', [
            'provider' => $provider, 'id' => $id, 'name' => $name, 'expires' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('registration.social-email');
    }
}
