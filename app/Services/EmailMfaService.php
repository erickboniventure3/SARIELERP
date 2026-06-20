<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EmailMfaService
{
    public function sendCode(User $user): bool
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'two_factor_code' => Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes(10),
        ])->save();

        try {
            Mail::raw($this->message($code), function ($message) use ($user): void {
                $message->to($user->email)->subject('Your SarielERP verification code');
            });
        } catch (Throwable $exception) {
            Log::warning('MFA email failed to send.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        return true;
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->two_factor_code || ! $user->two_factor_expires_at || $user->two_factor_expires_at->isPast()) {
            return false;
        }

        return Hash::check(Str::of($code)->trim()->toString(), $user->two_factor_code);
    }

    public function clear(User $user): void
    {
        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();
    }

    private function message(string $code): string
    {
        return implode(PHP_EOL, [
            'Your SarielERP verification code is:',
            '',
            $code,
            '',
            'This code expires in 10 minutes.',
            'If you did not try to sign in, contact your administrator immediately.',
        ]);
    }
}
