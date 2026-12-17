<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Env;
use App\Core\RateLimiter;
use App\Core\Validator;
use App\Repositories\EmailAuthTokenRepository;
use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly EmailAuthTokenRepository $tokens = new EmailAuthTokenRepository(),
        private readonly MailService $mailer = new MailService()
    ) {
    }

    public function register(array $input): array
    {
        $email = Validator::email((string) ($input['email'] ?? ''));
        $rawPhone = trim((string) ($input['phone'] ?? ''));
        $phone = null;
        if ($rawPhone !== '') {
            $phone = UserRepository::normalizePhone($rawPhone);
            if ($phone === null) {
                throw new AppException('Số điện thoại không hợp lệ (nhập 9–15 chữ số).', 422);
            }
            if ($this->users->existsByPhone($phone)) {
                throw new AppException('Số điện thoại này đã được đăng ký.', 409);
            }
        }
        $rawUsername = trim((string) ($input['username'] ?? ''));
        $username = $rawUsername !== ''
            ? Validator::username($rawUsername)
            : $this->generateUniqueUsernameFromEmail($email);
        $fullName = Validator::requireNonEmpty((string) ($input['full_name'] ?? ''), 'Họ và tên', 120);
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirmation'] ?? $password);

        if (strlen($password) < 6) {
            throw new AppException('Mật khẩu phải có ít nhất 6 ký tự.', 422);
        }
        if ($password !== $confirm) {
            throw new AppException('Mật khẩu xác nhận không khớp.', 422);
        }
        if ($this->users->existsByUsername($username)) {
            throw new AppException('Tên đăng nhập đã tồn tại.', 409);
        }
        if ($this->users->existsByEmail($email)) {
            throw new AppException('Email này đã được đăng ký.', 409);
        }

        // Public registration ALWAYS creates CUSTOMER
        $id = $this->users->create([
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'role' => 'CUSTOMER',
            'enabled' => 1,
        ]);

        $user = $this->users->findById($id);
        if (!$user) {
            throw new AppException('Không thể khởi tạo tài khoản.', 500);
        }
        Auth::login($user);
        return $user;
    }

    public function login(string $identifier, string $password, string $ip = '127.0.0.1'): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            throw new AppException('Vui lòng nhập đầy đủ email/tên đăng nhập và mật khẩu.', 422);
        }

        $rateKey = 'login:' . $ip . ':' . strtolower($identifier);
        RateLimiter::hit($rateKey, 10, 300);

        $user = $this->users->findByUsernameOrEmail($identifier);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            throw new AppException('Thông tin đăng nhập không chính xác.', 401);
        }
        if (!(int) ($user['enabled'] ?? 0)) {
            throw new AppException('Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ hỗ trợ.', 403);
        }

        RateLimiter::clear($rateKey);
        Auth::login($user);
        return $user;
    }

    /**
     * Logs in or auto-provisions a CUSTOMER account from a verified Google OAuth profile.
     *
     * @param array{google_id:string,email:string,name:string,avatar_url:?string} $profile
     */
    public function loginWithGoogleProfile(array $profile): array
    {
        $googleId = trim((string) ($profile['google_id'] ?? ''));
        $email = Validator::email((string) ($profile['email'] ?? ''));
        $fullName = trim((string) ($profile['name'] ?? ''));
        $avatarUrl = $profile['avatar_url'] ?? null;

        if ($googleId === '') {
            throw new AppException('Thiếu định danh Google OAuth.', 400);
        }

        $user = $this->users->findByGoogleId($googleId) ?? $this->users->findByUsernameOrEmail($email);

        if ($user) {
            if (!(int) ($user['enabled'] ?? 0)) {
                throw new AppException('Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ hỗ trợ.', 403);
            }
            if (empty($user['google_id']) || ($avatarUrl && empty($user['avatar_url']))) {
                $this->users->linkGoogleAccount((int) $user['id'], $googleId, $avatarUrl);
                $user = $this->users->findById((int) $user['id']) ?: $user;
            }
            Auth::login($user);
            return $user;
        }

        // Auto-provision CUSTOMER account on first Google sign-in
        $username = $this->generateUniqueUsernameFromEmail($email);
        $id = $this->users->create([
            'username' => $username,
            'full_name' => mb_substr($fullName !== '' ? $fullName : $username, 0, 120),
            'email' => $email,
            'google_id' => $googleId,
            'avatar_url' => $avatarUrl,
            'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            'role' => 'CUSTOMER',
            'enabled' => 1,
        ]);

        $created = $this->users->findById($id);
        if (!$created) {
            throw new AppException('Không thể khởi tạo tài khoản từ Google.', 500);
        }
        Auth::login($created);
        return $created;
    }

    public function sendEmailLoginCode(string $email, string $ip = '127.0.0.1'): array
    {
        $email = Validator::email($email);
        RateLimiter::hit('otp-send:' . $ip . ':' . strtolower($email), 5, 300);

        $existing = $this->users->findByUsernameOrEmail($email);
        if ($existing && !(int) ($existing['enabled'] ?? 0)) {
            throw new AppException('Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ hỗ trợ.', 403);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 600);

        $this->tokens->invalidatePending($email, 'LOGIN_OTP');
        $this->tokens->create($email, 'LOGIN_OTP', password_hash($code, PASSWORD_BCRYPT), $expiresAt);

        $html = $this->mailer->buildOtpHtml(
            'Mã đăng nhập nhanh',
            $code,
            'Nhập mã 6 chữ số bên dưới để đăng nhập ngay vào tài khoản của bạn. Nếu đây là lần đầu, hệ thống sẽ tự động khởi tạo tài khoản cho email này.',
            10
        );
        $sendResult = $this->mailer->send(
            $email,
            'Mã đăng nhập: ' . $code,
            $html,
            "Ma dang nhap cua ban la: {$code}. Co hieu luc trong 10 phut."
        );

        return [
            'email' => $email,
            'delivered' => $sendResult['delivered'],
            'mode' => $sendResult['mode'],
            'dev_code' => (!$sendResult['delivered'] && Env::isLocal()) ? $code : null,
        ];
    }

    public function verifyEmailLoginCode(string $email, string $code, string $ip = '127.0.0.1'): array
    {
        $email = Validator::email($email);
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';
        if (strlen($code) !== 6) {
            throw new AppException('Vui lòng nhập đúng mã xác thực gồm 6 chữ số.', 422);
        }

        RateLimiter::hit('otp-verify:' . $ip . ':' . strtolower($email), 10, 300);

        $token = $this->tokens->findLatestActive($email, 'LOGIN_OTP');
        if (!$token) {
            throw new AppException('Chưa có mã xác thực hợp lệ cho email này. Vui lòng gửi lại mã.', 422);
        }
        if (strtotime((string) $token['expires_at'] . ' UTC') < time()) {
            $this->tokens->markConsumed((int) $token['id']);
            throw new AppException('Mã xác thực đã hết hạn. Vui lòng yêu cầu mã mới.', 422);
        }
        if ((int) $token['attempts'] >= 5) {
            $this->tokens->markConsumed((int) $token['id']);
            throw new AppException('Bạn đã nhập sai quá số lần cho phép. Vui lòng gửi mã mới.', 429);
        }
        if (!password_verify($code, (string) $token['code_hash'])) {
            $this->tokens->incrementAttempts((int) $token['id']);
            throw new AppException('Mã xác thực không chính xác.', 401);
        }

        $this->tokens->markConsumed((int) $token['id']);
        RateLimiter::clear('otp-verify:' . $ip . ':' . strtolower($email));

        $user = $this->users->findByUsernameOrEmail($email);
        if (!$user) {
            // Auto-provision CUSTOMER account on verified email OTP
            $username = $this->generateUniqueUsernameFromEmail($email);
            $localName = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0] ?: 'Member'));
            $id = $this->users->create([
                'username' => $username,
                'full_name' => mb_substr($localName, 0, 120),
                'email' => $email,
                'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                'role' => 'CUSTOMER',
                'enabled' => 1,
            ]);
            $user = $this->users->findById($id);
        }

        if (!$user) {
            throw new AppException('Không thể đăng nhập vào tài khoản.', 500);
        }
        if (!(int) ($user['enabled'] ?? 0)) {
            throw new AppException('Tài khoản của bạn đang bị tạm khóa. Vui lòng liên hệ hỗ trợ.', 403);
        }

        Auth::login($user);
        return $user;
    }

    public function sendPasswordResetCode(string $email, string $ip = '127.0.0.1'): array
    {
        $email = Validator::email($email);
        RateLimiter::hit('pwd-reset-send:' . $ip . ':' . strtolower($email), 5, 300);

        $user = $this->users->findByUsernameOrEmail($email);
        if (!$user) {
            // Do not leak whether account exists in production
            return ['email' => $email, 'delivered' => true, 'mode' => 'silent', 'dev_code' => null];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 600);

        $this->tokens->invalidatePending($email, 'PASSWORD_RESET');
        $this->tokens->create($email, 'PASSWORD_RESET', password_hash($code, PASSWORD_BCRYPT), $expiresAt);

        $html = $this->mailer->buildOtpHtml(
            'Khôi phục mật khẩu',
            $code,
            'Sử dụng mã 6 chữ số dưới đây để đặt lại mật khẩu mới cho tài khoản của bạn.',
            10
        );
        $sendResult = $this->mailer->send(
            $email,
            'Mã đặt lại mật khẩu: ' . $code,
            $html,
            "Ma dat lai mat khau cua ban la: {$code}. Co hieu luc trong 10 phut."
        );

        return [
            'email' => $email,
            'delivered' => $sendResult['delivered'],
            'mode' => $sendResult['mode'],
            'dev_code' => (!$sendResult['delivered'] && Env::isLocal()) ? $code : null,
        ];
    }

    public function resetPasswordWithCode(
        string $email,
        string $code,
        string $newPassword,
        string $confirmPassword,
        string $ip = '127.0.0.1'
    ): void {
        $email = Validator::email($email);
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';
        if (strlen($code) !== 6) {
            throw new AppException('Vui lòng nhập đúng mã xác thực gồm 6 chữ số.', 422);
        }
        if (strlen($newPassword) < 6) {
            throw new AppException('Mật khẩu mới phải có ít nhất 6 ký tự.', 422);
        }
        if ($newPassword !== $confirmPassword) {
            throw new AppException('Mật khẩu xác nhận không khớp.', 422);
        }

        RateLimiter::hit('pwd-reset-verify:' . $ip . ':' . strtolower($email), 10, 300);

        $token = $this->tokens->findLatestActive($email, 'PASSWORD_RESET');
        if (!$token || strtotime((string) $token['expires_at'] . ' UTC') < time()) {
            throw new AppException('Mã khôi phục không hợp lệ hoặc đã hết hạn.', 422);
        }
        if ((int) $token['attempts'] >= 5) {
            $this->tokens->markConsumed((int) $token['id']);
            throw new AppException('Bạn đã nhập sai quá số lần cho phép. Vui lòng gửi lại mã mới.', 429);
        }
        if (!password_verify($code, (string) $token['code_hash'])) {
            $this->tokens->incrementAttempts((int) $token['id']);
            throw new AppException('Mã xác thực không chính xác.', 401);
        }

        $user = $this->users->findByUsernameOrEmail($email);
        if (!$user) {
            throw new AppException('Không tìm thấy tài khoản tương ứng.', 404);
        }

        $this->tokens->markConsumed((int) $token['id']);
        $this->users->updatePassword((int) $user['id'], password_hash($newPassword, PASSWORD_BCRYPT));
        RateLimiter::clear('pwd-reset-verify:' . $ip . ':' . strtolower($email));
    }

    public function updateProfile(int $userId, string $fullName, string $email): void
    {
        $fullName = Validator::requireNonEmpty($fullName, 'Họ và tên', 120);
        $email = Validator::email($email);
        if ($this->users->existsByEmail($email, $userId)) {
            throw new AppException('Email này đã được sử dụng bởi tài khoản khác.', 409);
        }
        $this->users->updateProfile($userId, $fullName, $email);
        Auth::resetCache();
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): void
    {
        $user = $this->users->findById($userId);
        if (!$user) {
            throw new AppException('Không tìm thấy tài khoản.', 404);
        }
        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new AppException('Mật khẩu hiện tại không đúng.', 422);
        }
        if (strlen($newPassword) < 6) {
            throw new AppException('Mật khẩu mới phải có ít nhất 6 ký tự.', 422);
        }
        if ($newPassword !== $confirmPassword) {
            throw new AppException('Mật khẩu mới xác nhận không khớp.', 422);
        }
        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_BCRYPT));
    }

    private function generateUniqueUsernameFromEmail(string $email): string
    {
        $prefix = strtolower(explode('@', $email)[0] ?? 'member');
        $base = preg_replace('/[^a-z0-9._-]+/', '', $prefix) ?? 'member';
        $base = trim($base, '._-');
        if (strlen($base) < 3) {
            $base = 'user' . $base;
        }
        $base = substr($base, 0, 22);
        $candidate = $base;
        $i = 1;
        while ($this->users->existsByUsername($candidate)) {
            $candidate = substr($base, 0, 18) . $i;
            $i++;
        }
        return $candidate;
    }
}
