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

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request, EmailMfaService $mfa): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->recordLoginActivity($request, $credentials['email'], null, 'Failed');

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = $request->user();

        if ($user->locked_at) {
            Auth::logout();
            $this->recordLoginActivity($request, $credentials['email'], $user, 'Locked');

            throw ValidationException::withMessages([
                'email' => 'This account is locked. Contact a Super Admin.',
            ]);
        }

        if ($user->two_factor_enabled) {
            Auth::logout();

            if (! $mfa->sendCode($user)) {
                throw ValidationException::withMessages([
                    'email' => 'Verification email could not be sent. Please try again or contact your administrator.',
                ]);
            }

            $request->session()->put([
                'mfa.user_id' => $user->id,
                'mfa.email' => $user->email,
                'mfa.remember' => $request->boolean('remember'),
            ]);

            $this->recordLoginActivity($request, $credentials['email'], $user, 'MFA Required');

            return redirect()->route('two-factor.show');
        }

        $this->recordLoginActivity($request, $credentials['email'], $user, 'Successful');

        $request->session()->regenerate();

        return redirect()->intended(route($this->homeRoute($user)));
    }

    private function recordLoginActivity(Request $request, string $email, ?User $user, string $status): void
    {
        LoginActivity::create([
            'organization_id' => $user?->organization_id,
            'user_id' => $user?->id,
            'email' => $email,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'status' => $status,
            'is_suspicious' => in_array($status, ['Failed', 'Locked'], true),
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

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

}
