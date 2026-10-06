<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class UserSettingsController extends Controller
{
    /**
     * Update user's display name.
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user->update([
            'name' => $validated['name'],
        ]);

        return back()->with(
            'success',
            'Profile updated successfully.'
        );
    }

    /**
     * Add or change user's email address.
     */
    public function updateEmail(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $emailChanged = $user->email !== $validated['email'];

        if (! $emailChanged) {
            return back()->with(
                'message',
                'Your email address is already set to this address.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Update Email
        |--------------------------------------------------------------------------
        |
        | The new email becomes unverified immediately.
        |
        */

        $user->email = $validated['email'];
        $user->email_verified_at = null;
        $user->save();

        /*
        |--------------------------------------------------------------------------
        | Send Verification Email
        |--------------------------------------------------------------------------
        |
        | The email update itself must not fail just because Resend
        | is temporarily unavailable or misconfigured.
        |
        */

        try {
            $user->sendEmailVerificationNotification();

            return back()->with(
                'success',
                'Email address updated. A verification link has been sent to your new email.'
            );
        } catch (Throwable $e) {
            Log::error(
                'Failed to send email verification after email update.',
                [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]
            );

            return back()->with(
                'message',
                'Email address updated, but we could not send the verification email. Please request a new verification link.'
            );
        }
    }

    /**
     * Set or change user's password.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Existing password
        |--------------------------------------------------------------------------
        |
        | If password_set_at is null, this is the first time the user
        | is setting a password, so no current password is required.
        |
        */

        if ($user->password_set_at !== null) {
            $rules['current_password'] = [
                'required',
                'string',
            ];
        }

        $validated = $request->validate($rules);

        /*
        |--------------------------------------------------------------------------
        | Verify current password
        |--------------------------------------------------------------------------
        */

        if ($user->password_set_at !== null) {
            if (! Hash::check(
                $validated['current_password'],
                $user->password
            )) {
                return back()->withErrors([
                    'current_password' =>
                        'The current password is incorrect.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Save new password
        |--------------------------------------------------------------------------
        */

        $user->password = $validated['password'];
        $user->password_set_at = now();
        $user->save();

        return back()->with(
            'success',
            'Password updated successfully.'
        );
    }

    /**
     * Delete the authenticated user's account.
     */
    public function deleteAccount(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'in:DELETE'],
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($user) {
            $user->delete();
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with(
            'success',
            'Your account has been deleted successfully.'
        );
    }
}