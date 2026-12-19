<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\RecaptchaService;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Login Controller
 *
 * This controller handles the login functionality.
 *
 * @package App\Http\Controllers\Auth
 * @author Renatus Bernardo
 */
class LoginController extends Controller
{
    /**
     * Initialize dependencies for this class.
     */
    public function __construct(private RecaptchaService $recaptcha, private OtpService $otpService)
    {
    }

    /**
     * Display the login form
     */
    public function showLoginForm(Request $request)
    {
        $safeRedirect = $this->resolveSafeRedirectUrl($request, $request->query('redirect'));
        if ($safeRedirect !== null) {
            $request->session()->put('url.intended', $safeRedirect);
        }

        return view('auth.login');
    }

    /**
     * Resolve a safe same-origin post-auth redirect URL (prevents open redirects & auth loops).
     */
    protected function resolveSafeRedirectUrl(Request $request, ?string $candidate): ?string
    {
        $candidate = trim((string) $candidate);
        if ($candidate === '') {
            return null;
        }

        // Relative path starting with single '/'
        if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
            $path = (string) parse_url($candidate, PHP_URL_PATH);
            if (in_array(rtrim($path, '/'), ['/login', '/register', '/logout', '/login/otp'], true)) {
                return null;
            }
            return $candidate;
        }

        $parsed = parse_url($candidate);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        $allowedHosts = array_filter([
            $request->getHost(),
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);

        if (! in_array(strtolower($parsed['host']), array_map('strtolower', $allowedHosts), true)) {
            return null;
        }

        $path = $parsed['path'] ?? '/';
        if (in_array(rtrim($path, '/'), ['/login', '/register', '/logout', '/login/otp'], true)) {
            return null;
        }

        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
        $fragment = isset($parsed['fragment']) && $parsed['fragment'] !== '' ? '#' . $parsed['fragment'] : '';

        return $path . $query . $fragment;
    }

    /**
     * Handle login request
     * 
     */

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if ($this->recaptcha->enabled() && !$this->recaptcha->verify($request->input('g-recaptcha-response'), $request->ip(), 'login')) {
            return back()->withErrors([
                'g-recaptcha-response' => 'Recaptcha verification failed. Please try again.',
            ])->withInput();
        }

        /** @var User|null $existingUser */
        $existingUser = User::where('email', $credentials['email'])->first();

        if ($existingUser) {
            if ($existingUser->is_blocked) {
                return back()->withErrors([
                    'email' => 'Your account has been suspended. Please contact an administrator to unblock it.',
                ])->onlyInput('email');
            }

            if (settings('authentication.security.srs_lockout_enabled', true) && $existingUser->locked_until && $existingUser->locked_until->isFuture()) {
                $minutesLeft = max(1, (int) now()->diffInMinutes($existingUser->locked_until, false));
                return back()->withErrors([
                    'email' => "Account temporarily locked due to repeated failed attempts. Try again in {$minutesLeft} minute(s).",
                ])->onlyInput('email');
            }
        }

        if (!Auth::validate($credentials)) {
            if ($existingUser && settings('authentication.security.srs_lockout_enabled', true)) {
                $maxAttempts = max(2, (int) settings('authentication.security.srs_max_attempts', 3));
                $attempts = (int) $existingUser->failed_login_attempts + 1;
                $updates = ['failed_login_attempts' => $attempts];

                if ($attempts >= $maxAttempts) {
                    $lockCount = (int) $existingUser->lockout_count + 1;
                    $updates['failed_login_attempts'] = 0;
                    $updates['lockout_count'] = $lockCount;
                    $updates['locked_until'] = now()->addMinutes(5 * $lockCount);

                    if ($lockCount >= 3) {
                        $updates['is_blocked'] = true;
                        $updates['blocked_at'] = now();
                        $updates['blocked_reason'] = 'Auto-blocked after repeated login lockouts.';
                    }
                }

                $existingUser->forceFill($updates)->saveQuietly();

                try {
                    activity('security')
                        ->causedBy($existingUser)
                        ->event(! empty($updates['is_blocked']) ? 'auth_account_blocked' : (! empty($updates['locked_until']) ? 'auth_account_locked' : 'auth_failed_login'))
                        ->withProperties(['ip' => $request->ip(), 'email' => $credentials['email']])
                        ->log(! empty($updates['is_blocked']) ? 'Account auto-blocked after repeated lockouts' : (! empty($updates['locked_until']) ? 'Account temporarily locked after failed login attempts' : 'Failed login attempt'));
                } catch (\Throwable) {
                }
            }

            ToastMagic::warning('Invalid credentials. Please try again.');

            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        /** @var User|null $user */
        $user = $existingUser ?? User::where('email', $credentials['email'])->first();

        if (!$user) {
            ToastMagic::error('Authentication failed. Please try again.');

            return back()->withErrors([
                'email' => 'Authentication failed.',
            ])->onlyInput('email');
        }

        if (settings('authentication.security.email_verification_required', false) && !$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
            ToastMagic::error('Your email is not verified. A new verification link has been sent to your email.');
            return back()->withErrors([
                'email' => 'Your email is not verified. A new verification link has been sent to your email.',
            ])->onlyInput('email');
        }

        $explicitRedirect = $this->resolveSafeRedirectUrl($request, $request->input('redirect'));
        if ($explicitRedirect !== null) {
            $request->session()->put('url.intended', $explicitRedirect);
        }

        if ($this->otpService->enabled()) {
            $this->otpService->send($user);

            $request->session()->put('otp_login_user_id', $user->id);
            $request->session()->put('otp_login_remember', $request->filled('remember'));

            ToastMagic::info('Enter the verification code we sent to your email.');

            return redirect()->route('login.otp.show');
        }

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->forget('impersonating_admin_id');
            $request->session()->forget('impersonating_instructor_id');
            $request->session()->forget('impersonating_student_id');

            $request->session()->regenerate();


            $user = Auth::user();

            if (!$user) {
                ToastMagic::error('Authentication failed. Please try again.');
                return back()->withErrors(['email' => 'Authentication failed.'])->onlyInput('email');
            }

            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'active_session_id' => $request->session()->getId(),
                'last_activity_at' => now(),
            ])->saveQuietly();
            $request->session()->put('last_activity_ts', now()->timestamp);

            try {
                activity('security')
                    ->causedBy($user)
                    ->event('auth_login')
                    ->withProperties(['ip' => $request->ip(), 'role' => $user->primaryRoleLabel()])
                    ->log('User logged in successfully');
            } catch (\Throwable) {
            }

            if ($user->force_password_reset) {
                ToastMagic::info('Please update your default password before continuing.');
                return redirect()->route('password.force_change');
            }

            ToastMagic::success('Welcome back! ' . $user->name);

            /** @var User $user */
            $defaultRoute = $user->isAdmin()
                ? route('admin.dashboard')
                : ($user->isInstructor() ? route('instructor.dashboard') : route('student.dashboard'));

            $intendedTarget = $this->resolveSafeRedirectUrl(
                $request,
                $request->input('redirect') ?: $request->session()->pull('url.intended')
            );

            if ($intendedTarget !== null) {
                $request->session()->forget('url.intended');
                $isStudentPortalUrl = str_starts_with($intendedTarget, '/student/');
                if (! $isStudentPortalUrl || (! $user->isAdmin() && ! $user->isInstructor())) {
                    return redirect()->to($intendedTarget);
                }
            }

            return redirect()->to($defaultRoute);
        }

        ToastMagic::warning('Invalid credentials. Please try again.');

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        if (Auth::check()) {
            Auth::user()->forceFill(['active_session_id' => null])->saveQuietly();
        }

        $request->session()->forget('impersonating_admin_id');
        $request->session()->forget('impersonating_instructor_id');
        $request->session()->forget('impersonating_student_id');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        ToastMagic::info('You have been logged out.');

        return redirect()->route('home');
    }
}

