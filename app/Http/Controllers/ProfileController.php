<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        return view('profile', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $regions = config('philippine_locations.regions', []);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'gender' => ['nullable', 'in:male,female,other,prefer-not-to-say'],
            'region' => ['required', 'string', Rule::in(array_keys($regions))],
            'city' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($request, $regions) {
                    $locations = $regions[$request->input('region')]['locations'] ?? [];

                    if (!in_array($value, $locations, true)) {
                        $fail('The selected province or city does not belong to the selected region.');
                    }
                },
            ],
        ]);

        // prevent modifying email for Google accounts
        if ($user->google_id) {
            unset($validated['email']);
        }

        $user->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully!'
            ]);
        }

        return back()->with('success', 'Profile updated successfully!');
    }

    public function settings()
    {
        $user = Auth::user();

        return view('account_settings', compact('user'));
    }

    public function updateSecurity(Request $request)
    {
        $user = Auth::user();

        $rules = [];
        if (!$user->google_id) {
            $rules['new_password'] = ['nullable', 'string', 'min:8', 'confirmed'];
        }
        $rules['mfa_action'] = ['nullable', 'in:enable,disable'];

        $validated = $request->validate($rules);

        if (!$user->google_id && !empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
            $user->save();
        }

        $message = 'Security settings updated successfully!';
        if (!empty($validated['mfa_action'])) {
            if (!$user->password) {
                return back()->withErrors(['mfa_action' => 'MFA is only available for users with a local password.']);
            }
            if (!$user->email_verified_at) {
                return back()->withErrors(['mfa_action' => 'Please verify your email before enabling MFA.']);
            }

            $user->mfa_enabled = $validated['mfa_action'] === 'enable';
            if (!$user->mfa_enabled) {
                $user->mfa_otp_code = null;
                $user->mfa_otp_expires_at = null;
            }
            $user->save();

            $message = $validated['mfa_action'] === 'enable'
                ? 'MFA enabled and security settings saved.'
                : 'MFA disabled and security settings saved.';
        }

        return back()->with('success', $message);
    }

    public function uploadAvatar(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        try {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Store new avatar
            $path = $request->file('avatar')->store('avatars', 'public');
            
            // Update user avatar
            $user->update(['avatar' => $path]);

            return response()->json([
                'success' => true,
                'message' => 'Avatar uploaded successfully',
                'path' => Storage::disk('public')->url($path)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error uploading avatar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function verifyDeletePassword(Request $request)
    {
        $user = Auth::user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['valid' => false], 200);
        }

        return response()->json(['valid' => true], 200);
    }

    public function destroy(Request $request)
    {
        $user = Auth::user();

        // If user has password, verify it
        if ($user->password) {
            $password = $request->input('password');
            if (!$password || !Hash::check($password, $user->password)) {
                return redirect()->back()->with('error', 'Invalid password');
            }
        }

        Auth::logout();
        $user->delete();

        return redirect('/')->with('success', 'Account deleted successfully!');
    }
}
