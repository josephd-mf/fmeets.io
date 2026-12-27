<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\PendingEmailChange;
use App\Models\User;
use App\Notifications\VerifyEmailChange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(): View
    {
        return view('dashboard.account');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return back()->with('status', 'Account details updated.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $request->user()->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', 'Password updated.');
    }

    public function requestEmail(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower(trim($data['email']));
        $this->ensureAvailable($email);

        $change = DB::transaction(function () use ($request, $email): PendingEmailChange {
            PendingEmailChange::where('user_id', $request->user()->id)->delete();

            return PendingEmailChange::create([
                'user_id' => $request->user()->id,
                'email' => $email,
                'expires_at' => now()->addHour(),
            ]);
        });
        Notification::route('mail', $email)->notify(new VerifyEmailChange($change));

        return back()->with('status', 'A verification link was sent to your new email address.');
    }

    public function verifyEmail(Request $request, PendingEmailChange $change): RedirectResponse
    {
        DB::transaction(function () use ($request, $change): void {
            $change = PendingEmailChange::whereKey($change->id)->lockForUpdate()->firstOrFail();
            abort_unless($change->user_id === $request->user()->id && $change->expires_at->isFuture(), 403);
            $this->ensureAvailable($change->email);
            $request->user()->forceFill(['email' => $change->email, 'email_verified_at' => now()])->save();
            $change->delete();
        });

        return redirect()->route('account.edit')->with('status', 'Email address updated.');
    }

    private function ensureAvailable(string $email): void
    {
        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => 'That email address is already in use.']);
        }
    }
}
