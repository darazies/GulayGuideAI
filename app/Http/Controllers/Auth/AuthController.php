<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReCaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function __construct(private readonly ReCaptchaService $recaptchaService)
    {
    }

    public function login(Request $request)
    {
        $maxAttempts = 5;
        $decaySeconds = 10 * 60; // 10 minutes
        $captchaEnabled = config('services.recaptcha.enabled');

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required'],
            'g-recaptcha-response' => [$captchaEnabled ? 'required' : 'nullable', 'string'],
        ], [
            'login.required' => 'The username/email field is required.',
            'password.required' => 'The password field is required.',
            'g-recaptcha-response.required' => 'Please complete the CAPTCHA verification.',
        ]);

        // Verify reCAPTCHA token
        if (!$this->recaptchaService->verify($validated['g-recaptcha-response'] ?? '', $request->ip())) {
            return back()
                ->withErrors(['recaptcha' => 'CAPTCHA verification failed. Please try again.'])
                ->withInput($request->except('password', 'g-recaptcha-response'));
        }

        $login = $validated['login'];

        $user = User::where('email', $login)
            ->orWhere('name', $login)
            ->first();

        \Log::debug('Login attempt', [
            'login' => $login,
            'user_found' => (bool) $user,
            'ip' => $request->ip(),
        ]);

        if (!$user) {
            return back()
                ->with('login_attempts', 0)
                ->with('attempts_remaining', $maxAttempts)
                ->withErrors(['login' => 'The provided credentials do not match our records.']);
        }

        if ($user->lockout_until?->isFuture()) {
            $seconds = now()->diffInSeconds($user->lockout_until);

            return back()
                ->with('locked_out', true)
                ->with('login_attempts', $user->login_attempts)
                ->with('attempts_remaining', 1)
                ->withErrors(['login' => "Too many login attempts. Please try again in $seconds seconds."]);
        }

        if (!Hash::check($validated['password'], $user->password)) {
            $attempts = $user->login_attempts + 1; // increment on each failed password

            if ($attempts >= $maxAttempts) {
                $user->update([
                    'login_attempts' => $attempts,
                    'lockout_until' => now()->addSeconds($decaySeconds),
                ]);

                return back()
                    ->with('locked_out', true)
                    ->with('login_attempts', $attempts)
                    ->with('attempts_remaining', 1)
                    ->withErrors(['login' => 'Too many login attempts. Please try again later.']);
            }

            $user->update(['login_attempts' => $attempts]);
            $remaining = max($maxAttempts - $attempts, 1);

            return back()
                ->with('login_attempts', $attempts)
                ->with('attempts_remaining', $remaining)
                ->withErrors(['login' => 'The provided credentials do not match our records.']);
        }

        if ($user->mfa_enabled) {
            $this->issueMfaCode($user);
            $request->session()->put('mfa_pending_user_id', $user->id);
            $request->session()->put('mfa_remember', $request->boolean('remember'));

            return redirect()->route('login.otp')->with('status', 'A one-time code has been sent to your email. Enter it to finish signing in.');
        }

        $user->update(['login_attempts' => 0, 'lockout_until' => null]);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.plants.index');
        }

        // Check if user has completed survey
        if (!$user->hasCompletedSurvey()) {
            return redirect()->route('survey');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request)
    {
        $captchaEnabled = config('services.recaptcha.enabled');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'g-recaptcha-response' => [$captchaEnabled ? 'required' : 'nullable', 'string'],
        ], [
            'name.required' => 'Name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'Email already exists.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
            'g-recaptcha-response.required' => 'Please complete the CAPTCHA verification.',
        ]);

        // Verify reCAPTCHA token
        if (!$this->recaptchaService->verify($validated['g-recaptcha-response'] ?? '', $request->ip())) {
            return back()
                ->withErrors(['recaptcha' => 'CAPTCHA verification failed. Please try again.'])
                ->withInput($request->except('password', 'password_confirmation', 'g-recaptcha-response'));
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        return redirect()->route('survey');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function issueEmailVerificationOtp(User $user): void
    {
        $code = random_int(100000, 999999);
        $user->update([
            'email_verification_otp' => Hash::make((string) $code),
            'email_verification_otp_expires_at' => now()->addMinutes(10),
        ]);

        Mail::raw(
            "Your GulayGuideAI email verification code is: $code\n\nThis code expires in 10 minutes.",
            function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Your GulayGuideAI email verification code');
            }
        );
    }

    protected function issueMfaCode(User $user): void
    {
        $code = random_int(100000, 999999);
        $user->update([
            'mfa_otp_code' => Hash::make((string) $code),
            'mfa_otp_expires_at' => now()->addMinutes(10),
        ]);

        Mail::raw(
            "Your GulayGuideAI login code is: $code\n\nThis code expires in 10 minutes.",
            function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('Your GulayGuideAI login code');
            }
        );
    }

    public function showOtpForm()
    {
        return view('auth.otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ]);

        $pendingUserId = $request->session()->get('mfa_pending_user_id');
        $user = User::find($pendingUserId);

        if (!$user || !$user->mfa_otp_code || !$user->mfa_otp_expires_at || now()->gt($user->mfa_otp_expires_at)) {
            return back()->withErrors(['otp_code' => 'The verification code is invalid or has expired.'])->with('status', 'Please sign in again to request a fresh code.');
        }

        if (!Hash::check($request->input('otp_code'), $user->mfa_otp_code)) {
            return back()->withErrors(['otp_code' => 'The verification code is invalid.'])->with('status', 'Please try again.');
        }

        $user->update([
            'mfa_otp_code' => null,
            'mfa_otp_expires_at' => null,
            'login_attempts' => 0,
            'lockout_until' => null,
        ]);

        $remember = $request->session()->pull('mfa_remember', false);
        Auth::login($user, $remember);
        $request->session()->forget('mfa_pending_user_id');
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.plants.index');
        }

        if (!$user->hasCompletedSurvey()) {
            return redirect()->route('survey');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showEmailVerificationForm()
    {
        $user = Auth::user();
        if ($user->email_verified_at) {
            return redirect()->route('account.settings')->with('success', 'Email already verified.');
        }
        return view('auth.verify-email-otp');
    }

    public function verifyEmailOtp(Request $request)
    {
        $request->validate([
            'email_verification_otp' => ['required', 'digits:6'],
        ]);

        $user = Auth::user();

        if (!$user->email_verification_otp || !$user->email_verification_otp_expires_at || now()->gt($user->email_verification_otp_expires_at)) {
            return back()->withErrors(['email_verification_otp' => 'The verification code is invalid or has expired.']);
        }

        if (!Hash::check($request->input('email_verification_otp'), $user->email_verification_otp)) {
            return back()->withErrors(['email_verification_otp' => 'The verification code is invalid.']);
        }

        $user->update([
            'email_verified_at' => now(),
            'email_verification_otp' => null,
            'email_verification_otp_expires_at' => null,
        ]);

        return redirect()->route('account.settings')->with('success', 'Email verified! You can now enable MFA.');
    }

    public function sendMfaVerificationEmail(Request $request)
    {
        $user = Auth::user();

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email already verified.'], 200);
        }

        $this->issueEmailVerificationOtp($user);

        return response()->json([
            'message' => 'Verification code sent. Please check your inbox.',
            'redirect' => route('verify-email-otp'),
        ], 200);
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status == Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showNewPassword($token, $email)
    {
        return view('auth.new-password', ['token' => $token, 'email' => old('email', $email)]);
    }

    public function showResetPassword($token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => old('email')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required','email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status == Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withErrors(['email' => [__($status)]])->withInput();
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->withErrors(['oauth' => 'Failed to authenticate with Google. Please try again.']);
        }

        // Find user by google_id first, then by email
        $user = User::where('google_id', $googleUser->getId())->first();
        
        if (!$user) {
            $user = User::where('email', $googleUser->getEmail())->first();
        }
        
        if (!$user) {
            // Check if a user with this name already exists
            if (User::where('name', $googleUser->getName())->exists()) {
                // Store Google user info in session for later use
                session([
                    'google_user' => [
                        'name' => $googleUser->getName(),
                        'email' => $googleUser->getEmail(),
                        'google_id' => $googleUser->getId(),
                    ]
                ]);
                return redirect()->route('auth.choose-username');
            }
            
            // Create new user
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => null,
                'email_verified_at' => now(),
            ]);
        } else {
            // Update existing user if needed
            $updates = [];
            if (!$user->google_id) {
                $updates['google_id'] = $googleUser->getId();
            }
            if (!$user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($updates) {
                $user->update($updates);
            }
        }

        Auth::login($user);

        if ($user->isAdmin()) {
            return redirect()->route('admin.plants.index');
        }

        // Check if user has completed survey
        if (!$user->hasCompletedSurvey()) {
            return redirect()->route('survey');
        }

        return redirect()->route('dashboard');
    }

    public function saveUsernameAndLogin(Request $request)
    {
        $googleUser = session('google_user');
        
        if (!$googleUser) {
            return redirect()->route('login')
                ->withErrors(['oauth' => 'Session expired. Please try logging in again.']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:users,name',
        ], [
            'name.unique' => 'This username is already taken. Please choose another.',
        ]);

        // Create new user with chosen username
        $user = User::create([
            'name' => $validated['name'],
            'email' => $googleUser['email'],
            'google_id' => $googleUser['google_id'],
            'password' => null,
            'email_verified_at' => now(),
        ]);

        // Clear session
        session()->forget('google_user');

        // Login user
        Auth::login($user);

        if ($user->isAdmin()) {
            return redirect()->route('admin.plants.index');
        }

        // Check if user has completed survey
        if (!$user->hasCompletedSurvey()) {
            return redirect()->route('survey');
        }

        return redirect()->route('dashboard');
    }
};
