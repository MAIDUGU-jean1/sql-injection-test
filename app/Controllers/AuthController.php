<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\ForensicsService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\RbacService;
use App\Validators\Validator;

final class AuthController extends Controller
{
    public function showLogin(): Response
    {
        if ($this->currentUser() !== null) {
            return $this->redirect(role_dashboard_path($this->currentUser()->roles));
        }

        return $this->view('auth/login', [
            'title' => 'Sign In — MarketX',
            'redirect' => (string) $this->request->query('redirect', ''),
        ], 'auth');
    }

    public function login(): Response
    {
        $email = (string) $this->request->post('email', '');
        $password = (string) $this->request->post('password', '');
        $redirect = (string) $this->request->post('redirect', '');

        $auth = $this->makeAuthService();
        $result = $auth->attemptLogin($email, $password, $this->request);

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            return $this->redirect('/login');
        }

        $user = $result['user'];
        (new CartService(Database::marketplace()))->mergeGuestCartIntoUser($user->id);

        Session::flash('success', $result['message']);
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return $this->redirect($redirect);
        }
        return $this->redirect(role_dashboard_path($user->roles));
    }

    public function showRegister(): Response
    {
        if ($this->currentUser() !== null) {
            return $this->redirect(role_dashboard_path($this->currentUser()->roles));
        }

        return $this->view('auth/register', [
            'title' => 'Create Account — MarketX',
            'referralCode' => (string) $this->request->query('ref', ''),
        ], 'auth');
    }

    public function register(): Response
    {
        $data = $this->request->post();
        $validator = new Validator();
        if (!$validator->validate($data, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:128',
        ])) {
            Session::flash('error', $validator->firstError() ?? 'Invalid registration details.');
            return $this->redirect('/register');
        }

        if (($data['password'] ?? '') !== ($data['password_confirm'] ?? '')) {
            Session::flash('error', 'Password confirmation does not match.');
            return $this->redirect('/register');
        }

        $auth = $this->makeAuthService();
        $result = $auth->register($data, $this->request);

        if (!$result['ok']) {
            Session::flash('error', $result['message']);
            return $this->redirect('/register');
        }

        if (!empty($result['verification_token'])) {
            Session::flash('info', 'Simulated verification link: /verify-email?token=' . $result['verification_token']);
        }
        Session::flash('success', $result['message']);
        return $this->redirect('/login');
    }

    public function logout(): Response
    {
        $user = $this->currentUser();
        $this->makeAuthService()->logout($user?->id, $this->request);
        Session::start(require dirname(__DIR__, 2) . '/config/security.php');
        Session::flash('success', 'You have been signed out safely.');
        return $this->redirect('/login');
    }

    public function showForgotPassword(): Response
    {
        return $this->view('auth/forgot-password', [
            'title' => 'Reset Password — MarketX',
            'simulatedToken' => Session::getFlash('simulated_reset_token'),
        ], 'auth');
    }

    public function requestPasswordReset(): Response
    {
        $email = (string) $this->request->post('email', '');
        $token = $this->makeAuthService()->createPasswordResetToken($email, $this->request);

        Session::flash('success', 'If an active account matches that email, a reset link has been generated.');
        if ($token !== null) {
            Session::flash('simulated_reset_token', $token);
        }
        return $this->redirect('/forgot-password');
    }

    public function showResetPassword(): Response
    {
        return $this->view('auth/reset-password', [
            'title' => 'Set New Password — MarketX',
            'token' => (string) $this->request->query('token', ''),
        ], 'auth');
    }

    public function resetPassword(): Response
    {
        $token = (string) $this->request->post('token', '');
        $password = (string) $this->request->post('password', '');
        $confirm = (string) $this->request->post('password_confirm', '');

        if ($password !== $confirm) {
            Session::flash('error', 'Passwords do not match.');
            return $this->redirect('/reset-password?token=' . urlencode($token));
        }

        $res = $this->makeAuthService()->resetPasswordWithToken($token, $password, $this->request);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        return $this->redirect($res['ok'] ? '/login' : '/reset-password?token=' . urlencode($token));
    }

    public function verifyEmail(): Response
    {
        $token = (string) $this->request->query('token', '');
        $ok = $token !== '' && $this->makeAuthService()->verifyEmailToken($token);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Email verified successfully!' : 'Invalid or expired verification token.');
        return $this->redirect('/login');
    }

    private function makeAuthService(): AuthService
    {
        $db = Database::marketplace();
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

