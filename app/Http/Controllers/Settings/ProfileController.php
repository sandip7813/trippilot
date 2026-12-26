<?php

namespace App\Http\Controllers\Settings;

use App\Enums\CountryDialCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Trip;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'homeCity' => $request->user()->homeCityLocation(),
            'countryDialCodes' => CountryDialCode::options(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $user->fill([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'mobile_country_code' => filled($validated['mobile_number'] ?? null) ? $validated['mobile_country_code'] : null,
            'mobile_number' => $validated['mobile_number'] ?? null,
        ]);

        if (array_key_exists('bio', $validated)) {
            $user->bio = $validated['bio'];
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $preferences = is_array($user->travel_preferences) ? $user->travel_preferences : [];

        if (array_key_exists('home_city', $validated)) {
            $preferences['home_city'] = Trip::normalizeLocation($validated['home_city']);
        }

        $user->travel_preferences = $preferences;
        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
