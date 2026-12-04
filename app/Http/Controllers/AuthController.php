<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use App\Validators\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

final class AuthController extends Controller
{
    public function showLogin(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        if ($user !== null) {
            return redirect(role_dashboard_path($user->roles));
        }

        return response()->view('auth.login', [
            'title' => 'Sign In — MarketX',
            'redirect' => (string) $request->query('redirect', ''),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');
        $redirect = (string) $request->input('redirect', '');

        $result = $this->makeAuthService()->attemptLogin($email, $password, $request);

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            return redirect('/login');
        }

        $user = $result['user'];
        (new CartService(SqlDatabase::marketplace()))->mergeGuestCartIntoUser($user->id);

        Session::flash('success', $result['message']);
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return redirect($redirect);
        }
        return redirect(role_dashboard_path($user->roles));
    }

    public function showRegister(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        if ($user !== null) {
            return redirect(role_dashboard_path($user->roles));
        }

        return response()->view('auth.register', [
            'title' => 'Create Account — MarketX',
            'referralCode' => (string) $request->query('ref', ''),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->all();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:128',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid registration details.');
            return redirect('/register');
        }

        if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            Session::flash('error', 'Password confirmation does not match.');
            return redirect('/register');
        }

        $result = $this->makeAuthService()->register($data, $request);

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            return redirect('/register');
        }

        if (!empty($result['verification_token'])) {
            Session::flash('info', 'Simulated verification link: /verify-email?token=' . $result['verification_token']);
        }
        Session::flash('success', $result['message']);
        return redirect('/login');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $this->makeAuthService()->logout($user?->id, $request);
        Session::flash('success', 'You have been signed out safely.');
        return redirect('/login');
    }

    public function showForgotPassword(): Response
    {
        return response()->view('auth.forgot-password', [
            'title' => 'Reset Password — MarketX',
            'simulatedToken' => Session::get('simulated_reset_token'),
        ]);
    }

    public function requestPasswordReset(Request $request): RedirectResponse
    {
        $email = (string) $request->input('email', '');
        $token = $this->makeAuthService()->createPasswordResetToken($email, $request);

        Session::flash('success', 'If an active account matches that email, a reset link has been generated.');
        if ($token !== null) {
            Session::flash('simulated_reset_token', $token);
        }
        return redirect('/forgot-password');
    }

    public function showResetPassword(Request $request): Response
    {
        return response()->view('auth.reset-password', [
            'title' => 'Set New Password — MarketX',
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');

        if ($password !== $confirm) {
            Session::flash('error', 'Passwords do not match.');
            return redirect('/reset-password?token=' . urlencode($token));
        }

        $res = $this->makeAuthService()->resetPasswordWithToken($token, $password, $request);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return redirect($res['ok'] ? '/login' : '/reset-password?token=' . urlencode($token));
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $token = (string) $request->query('token', '');
        $ok = $token !== '' && $this->makeAuthService()->verifyEmailToken($token);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Email verified successfully!' : 'Invalid or expired verification token.');
        return redirect('/login');
    }

    private function makeAuthService(): AuthService
    {
        $db = SqlDatabase::marketplace();
        $forensics = new ForensicsService($db);
        $notifications = new NotificationService($db);
        return new AuthService(
            $db,
            $forensics,
            new RbacService($db),
            new LoyaltyService($db, $notifications),
            $notifications
        );
    }
}

