<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class GoogleController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     *
     * When called by an already authenticated user, the callback links the
     * Google account to the current user instead of logging in/registering.
     */
    public function redirect(Request $request)
    {
        $request->session()->put('google_link_user_id', Auth::id());

        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'Failed to authenticate with Google');
        }

        $linkingUserId = $request->session()->pull('google_link_user_id');

        // Authenticated user is linking their Google account from the profile page.
        if ($linkingUserId) {
            return $this->link($linkingUserId, $googleUser);
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            $user->update([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
            ]);
        } else {
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // User exists with this email but no google_id, link the account.
                $user->update(['google_id' => $googleUser->getId()]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => null,
                    'email_verified_at' => now(),
                ]);
            }
        }

        Auth::login($user, remember: true);

        return redirect('/dashboard')->with('status', 'Logged in successfully with Google!');
    }

    /**
     * Link a Google account to an already authenticated user.
     */
    protected function link(int $linkingUserId, SocialiteUser $googleUser): RedirectResponse
    {
        $existing = User::where('google_id', $googleUser->getId())->first();

        if ($existing && $existing->id !== $linkingUserId) {
            return redirect()->route('profile.edit')->with('error', 'This Google account is already linked to another user.');
        }

        $user = User::findOrFail($linkingUserId);
        $user->update(['google_id' => $googleUser->getId()]);

        Auth::login($user, remember: true);

        return redirect()->route('profile.edit')->with('status', 'google-linked');
    }

    /**
     * Unlink the authenticated user's Google account.
     */
    public function unlink(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasPassword()) {
            throw ValidationException::withMessages([
                'google' => 'Set a password before unlinking your Google account, otherwise you will be locked out.',
            ]);
        }

        $user->update(['google_id' => null]);

        return redirect()->route('profile.edit')->with('status', 'google-unlinked');
    }
}
