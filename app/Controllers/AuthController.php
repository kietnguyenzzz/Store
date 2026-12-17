<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\GoogleOAuthService;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
        $mode = (string) $request->query('mode', 'password');
        if (!in_array($mode, ['password', 'email'], true)) {
            $mode = 'password';
        }
        Response::html(View::render('auth/login', [
            'pageTitle' => 'Đăng nhập',
            'next' => $this->safeNext((string) $request->query('next', '/')),
            'mode' => $mode,
            'otpEmail' => (string) Session::get('_otp_email', ''),
            'devOtpCode' => Session::pullFlash('dev_otp_code'),
            'googleEnabled' => (new GoogleOAuthService())->isConfigured(),
        ]));
    }

    public function login(Request $request): void
    {
        $identifier = (string) $request->input('username', '');
        $password = (string) $request->input('password', '');
        $next = $this->safeNext((string) $request->input('next', '/'));

        try {
            $user = (new AuthService())->login($identifier, $password, $request->ip());
            Session::forget('_otp_email');
            Session::flash('success', 'Chào mừng trở lại, ' . $user['full_name'] . '!');
            Response::redirect($user['role'] === 'ADMIN' && $next === '/' ? '/admin' : $next);
        } catch (AppException $e) {
            Session::flashOldInput($request->allPost());
            Session::flash('error', $e->getMessage());
            Response::redirect('/login?next=' . urlencode($next));
        }
    }

    public function redirectToGoogle(Request $request): void
    {
        $next = $this->safeNext((string) $request->query('next', '/'));
        try {
            $oauth = new GoogleOAuthService();
            $state = bin2hex(random_bytes(16));
            Session::set('_google_oauth_state', $state);
            Session::set('_google_oauth_next', $next);
            Response::redirect($oauth->buildAuthorizationUrl($state));
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/login?next=' . urlencode($next));
        }
    }

    public function handleGoogleCallback(Request $request): void
    {
        $expectedState = (string) Session::get('_google_oauth_state', '');
        $next = $this->safeNext((string) Session::get('_google_oauth_next', '/'));
        Session::forget('_google_oauth_state');
        Session::forget('_google_oauth_next');

        $incomingState = (string) $request->query('state', '');
        $error = (string) $request->query('error', '');
        $code = (string) $request->query('code', '');

        if ($error !== '') {
            Session::flash('error', 'Bạn đã hủy đăng nhập Google.');
            Response::redirect('/login?next=' . urlencode($next));
        }
        if ($expectedState === '' || !hash_equals($expectedState, $incomingState)) {
            Session::flash('error', 'Phiên xác thực Google không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            Response::redirect('/login?next=' . urlencode($next));
        }

        try {
            $profile = (new GoogleOAuthService())->exchangeCodeForProfile($code);
            $user = (new AuthService())->loginWithGoogleProfile($profile);
            Session::flash('success', 'Đăng nhập Google thành công! Chào mừng ' . $user['full_name'] . '.');
            Response::redirect($user['role'] === 'ADMIN' && $next === '/' ? '/admin' : $next);
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/login?next=' . urlencode($next));
        }
    }

    public function sendEmailCode(Request $request): void
    {
        $email = (string) $request->input('email', '');
        $next = $this->safeNext((string) $request->input('next', '/'));

        try {
            $result = (new AuthService())->sendEmailLoginCode($email, $request->ip());
            Session::set('_otp_email', $result['email']);
            if ($result['dev_code'] !== null) {
                Session::flash('dev_otp_code', $result['dev_code']);
                Session::flash('success', 'Môi trường local (chưa cấu hình SMTP): mã OTP đã được tạo sẵn bên dưới.');
            } else {
                Session::flash('success', 'Mã xác thực 6 số đã được gửi tới ' . $result['email'] . '.');
            }
            Response::redirect('/login?mode=email&next=' . urlencode($next));
        } catch (AppException $e) {
            Session::flashOldInput($request->allPost());
            Session::flash('error', $e->getMessage());
            Response::redirect('/login?mode=email&next=' . urlencode($next));
        }
    }

    public function verifyEmailCode(Request $request): void
    {
        $email = (string) ($request->input('email', '') ?: Session::get('_otp_email', ''));
        $code = (string) $request->input('code', '');
        $next = $this->safeNext((string) $request->input('next', '/'));

        try {
            $user = (new AuthService())->verifyEmailLoginCode($email, $code, $request->ip());
            Session::forget('_otp_email');
            Session::flash('success', 'Đăng nhập bằng Email thành công! Chào mừng ' . $user['full_name'] . '.');
            Response::redirect($user['role'] === 'ADMIN' && $next === '/' ? '/admin' : $next);
        } catch (AppException $e) {
            Session::set('_otp_email', $email);
            Session::flash('error', $e->getMessage());
            Response::redirect('/login?mode=email&next=' . urlencode($next));
        }
    }

    public function showForgotPassword(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
        Response::html(View::render('auth/forgot-password', [
            'pageTitle' => 'Khôi phục mật khẩu',
            'resetEmail' => (string) Session::get('_reset_email', ''),
            'devResetCode' => Session::pullFlash('dev_reset_code'),
        ]));
    }

    public function sendResetCode(Request $request): void
    {
        $email = (string) $request->input('email', '');
        try {
            $result = (new AuthService())->sendPasswordResetCode($email, $request->ip());
            Session::set('_reset_email', $result['email']);
            if ($result['dev_code'] !== null) {
                Session::flash('dev_reset_code', $result['dev_code']);
                Session::flash('success', 'Môi trường local: mã khôi phục mật khẩu đã được hiển thị bên dưới.');
            } else {
                Session::flash('success', 'Nếu email tồn tại trong hệ thống, mã khôi phục 6 số đã được gửi.');
            }
        } catch (AppException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/forgot-password');
    }

    public function resetPassword(Request $request): void
    {
        $email = (string) ($request->input('email', '') ?: Session::get('_reset_email', ''));
        $code = (string) $request->input('code', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');

        try {
            (new AuthService())->resetPasswordWithCode($email, $code, $password, $confirm, $request->ip());
            Session::forget('_reset_email');
            Session::flash('success', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
            Response::redirect('/login');
        } catch (AppException $e) {
            Session::set('_reset_email', $email);
            Session::flash('error', $e->getMessage());
            Response::redirect('/forgot-password');
        }
    }

    public function showRegister(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
        Response::html(View::render('auth/register', [
            'pageTitle' => 'Đăng ký tài khoản',
            'googleEnabled' => (new GoogleOAuthService())->isConfigured(),
        ]));
    }

    public function register(Request $request): void
    {
        try {
            $user = (new AuthService())->register($request->allPost());
            Session::flash('success', 'Tạo tài khoản thành công! Chào mừng ' . $user['full_name'] . ' đến với cửa hàng.');
            Response::redirect('/store');
        } catch (AppException $e) {
            Session::flashOldInput($request->allPost());
            Session::flash('error', $e->getMessage());
            Response::redirect('/register');
        }
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        Session::flash('success', 'Bạn đã đăng xuất thành công.');
        Response::redirect('/');
    }

    private function safeNext(string $next): string
    {
        if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '/';
        }
        return $next;
    }
}
