<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        Log::info('Email verification callback hit', [
            'user_id' => $user?->id,
            'email_verified_at_before' => $user?->email_verified_at,
        ]);

        if ($user->hasVerifiedEmail()) {
            Log::info('Email already verified, redirecting', [
                'user_id' => $user->id,
                'email_verified_at' => $user->email_verified_at,
            ]);

            return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
        }

        // If email is not verified, try to mark it.


        $marked = $user->markEmailAsVerified();

        Log::info('markEmailAsVerified() result', [
            'user_id' => $user->id,
            'marked' => $marked,
            'email_verified_at_after' => $user->fresh()?->email_verified_at,
        ]);

        if ($marked) {
            event(new Verified($user));
        }

        return redirect()->intended(route('dashboard', absolute: false) . '?verified=1');
    }
}

