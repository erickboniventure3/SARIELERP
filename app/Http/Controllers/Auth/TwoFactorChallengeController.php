<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginActivity;
use App\Models\User;
use App\Services\EmailMfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('mfa.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'email' => $request->session()->get('mfa.email'),
        ]);
    }

    public function verify(Request $request, EmailMfaService $mfa): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = User::find($request->session()->get('mfa.user_id'));

        if (! $user || ! $mfa->verify($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'The verification code is invalid or has expired.',
            ]);
        }

        $mfa->clear($user);
        Auth::login($user, (bool) $request->session()->pull('mfa.remember', false));
        $request->session()->forget(['mfa.user_id', 'mfa.email']);
        $request->session()->regenerate();

        $this->recordLoginActivity($request, $user, 'Successful');

        return redirect()->intended(route($this->homeRoute($user)));
    }

    public function resend(Request $request, EmailMfaService $mfa): RedirectResponse
    {
        $user = User::find($request->session()->get('mfa.user_id'));

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $mfa->sendCode($user)) {
            return back()->withErrors(['code' => 'Verification email could not be sent. Please try again or contact your administrator.']);
        }

        return back()->with('status', 'A new verification code has been sent.');
    }

    private function recordLoginActivity(Request $request, User $user, string $status): void
    {
        LoginActivity::create([
            'organization_id' => $user->organization_id,
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'status' => $status,
            'is_suspicious' => false,
            'logged_in_at' => now(),
        ]);
    }

    private function homeRoute(User $user): string
    {
        return match ($user->role) {
            'Super Admin' => 'admin.platform.overview',
            'Employee' => 'self-service.index',
            'Finance Manager' => 'payroll.runs.index',
            default => 'dashboard',
        };
    }
}
