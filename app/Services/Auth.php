<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Support\Clock;
use App\Support\Str;

final class Auth
{
    private ?array $user = null;
    private bool $loaded = false;
    private static ?string $dummyHash = null;

    public function __construct(private Database $db, private Session $session, private RateLimiter $limiter)
    {
    }

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public function user(): ?array
    {
        if ($this->loaded) {
            return $this->user;
        }
        $this->loaded = true;
        $uid = $this->session->get('uid');
        $token = $this->session->get('auth_token');
        if (!$uid || !is_string($token)) {
            return null;
        }
        $now = time();
        $idle = ((int) config('app.session.idle_minutes', 120)) * 60;
        $absolute = ((int) config('app.session.absolute_hours', 12)) * 3600;
        if ($now - (int) $this->session->get('last_activity', 0) > $idle || $now - (int) $this->session->get('login_at', 0) > $absolute) {
            $this->logout();
            $this->session->flash('expired', true);
            return null;
        }
        $row = $this->db->one(
            'SELECT u.* FROM user_sessions s JOIN users u ON u.id = s.user_id WHERE s.session_token_hash = ? AND s.expires_at > ? AND u.id = ?',
            [hash('sha256', $token), Clock::nowUtc(), (int) $uid]
        );
        if (!$row || $row['status'] !== 'active') {
            $this->logout();
            return null;
        }
        unset($row['password_hash']);
        $this->session->put('last_activity', $now);
        return $this->user = $row;
    }

    public function id(): ?int
    {
        $user = $this->user();
        return $user ? (int) $user['id'] : null;
    }

    public function isAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && $user['role'] === 'admin';
    }

    public function isDeveloper(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }
        return in_array(strtolower((string) $user['email']), (array) config('app.developer_emails', []), true);
    }

    public function attempt(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));
        $accountKey = 'login:account:' . $email;
        $ipKey = 'login:ip:' . $ip;
        $window = 900;
        if ($this->limiter->count($accountKey, $window) >= 5 || $this->limiter->count($ipKey, $window) >= 20) {
            return ['ok' => false, 'reason' => 'throttled', 'retry_after' => max($this->limiter->retryAfter($accountKey, $window), $this->limiter->retryAfter($ipKey, $window))];
        }
        $row = $this->db->one('SELECT * FROM users WHERE email = ?', [$email]);
        $valid = password_verify($password, $row['password_hash'] ?? self::dummyHash());
        if (!$row || !$valid) {
            $this->limiter->hit($accountKey, $window);
            $this->limiter->hit($ipKey, $window);
            Logger::info('auth.failed', 'Failed sign-in attempt', ['ip_hash' => substr(hash('sha256', $ip . '|' . config('app.url')), 0, 32)]);
            return ['ok' => false, 'reason' => 'invalid'];
        }
        if ($row['status'] === 'pending_verification') {
            return ['ok' => false, 'reason' => 'unverified'];
        }
        if ($row['status'] !== 'active') {
            return ['ok' => false, 'reason' => 'inactive'];
        }
        $this->limiter->clear($accountKey);
        if (password_needs_rehash($row['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->db->update('users', ['password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])], 'id = ?', [$row['id']]);
        }
        if ((new MfaService($this->db, $this->session))->enabled((int) $row['id'])) {
            $this->session->put('mfa_pending_user', (int) $row['id']);
            $this->session->put('mfa_pending_at', time());
            $this->session->put('mfa_pending_provider', 'password');
            return ['ok' => false, 'reason' => 'mfa_required'];
        }
        $this->login($row);
        return ['ok' => true, 'user' => $row];
    }

    public function pendingMfa(): bool
    {
        $userId = (int) $this->session->get('mfa_pending_user', 0);
        $started = (int) $this->session->get('mfa_pending_at', 0);
        if ($userId < 1 || $started < time() - 300) {
            $this->cancelPendingMfa();
            return false;
        }
        return (bool) $this->db->value("SELECT 1 FROM users WHERE id = ? AND status = 'active'", [$userId])
            && (new MfaService($this->db, $this->session))->enabled($userId);
    }

    public function completeMfa(string $code): bool
    {
        if (!$this->pendingMfa()) {
            return false;
        }
        $userId = (int) $this->session->get('mfa_pending_user');
        if (!(new MfaService($this->db, $this->session))->verify($userId, $code)) {
            return false;
        }
        $user = $this->db->one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$userId]);
        if (!$user) {
            $this->cancelPendingMfa();
            return false;
        }
        $this->cancelPendingMfa();
        $this->login($user);
        return true;
    }

    public function cancelPendingMfa(): void
    {
        $this->session->forget('mfa_pending_user');
        $this->session->forget('mfa_pending_at');
        $this->session->forget('mfa_pending_provider');
    }

    public function login(array $user): void
    {
        $this->session->regenerate();
        $token = Str::token(32);
        $absolute = ((int) config('app.session.absolute_hours', 12)) * 60;
        $this->db->insert('user_sessions', [
            'user_id' => $user['id'],
            'session_token_hash' => hash('sha256', $token),
            'expires_at' => Clock::plusMinutes($absolute),
            'last_activity_at' => Clock::nowUtc(),
            'created_at' => Clock::nowUtc(),
        ]);
        $this->db->run('DELETE FROM user_sessions WHERE expires_at < ?', [Clock::nowUtc()]);
        $this->db->update('users', ['last_login_at' => Clock::nowUtc()], 'id = ?', [$user['id']]);
        $this->session->put('uid', (int) $user['id']);
        $this->session->put('auth_token', $token);
        $this->session->put('login_at', time());
        $this->session->put('last_activity', time());
        $this->session->put('_csrf', Str::token(32));
        $this->loaded = false;
        $this->user = null;
    }

    public function logout(): void
    {
        $this->cancelPendingMfa();
        foreach (['webauthn_action', 'webauthn_user', 'webauthn_challenge', 'webauthn_started_at', 'passkey_reauth_at'] as $key) {
            $this->session->forget($key);
        }
        $token = $this->session->get('auth_token');
        if (is_string($token)) {
            $this->db->run('DELETE FROM user_sessions WHERE session_token_hash = ?', [hash('sha256', $token)]);
        }
        $this->session->forget('uid');
        $this->session->forget('auth_token');
        $this->session->forget('login_at');
        $this->session->forget('last_activity');
        $this->session->forget('cart_key');
        $this->session->put('_csrf', Str::token(32));
        $this->session->regenerate();
        $this->user = null;
        $this->loaded = true;
    }

    public function revokeAllSessions(int $userId): void
    {
        $this->db->run('DELETE FROM user_sessions WHERE user_id = ?', [$userId]);
    }

    public function register(array $data): int
    {
        $now = Clock::nowUtc();
        $id = $this->db->transaction(function (Database $db) use ($data, $now): int {
            $id = $db->insert('users', [
                'public_id' => Str::publicId(),
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                'phone' => $data['phone'] ?? null,
                'role' => 'student',
                'status' => 'pending_verification',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $db->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
            $db->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
            PolicyAcceptanceService::record($db, $id, 'email_registration');
            return $id;
        });
        $this->sendEmailVerification($id);
        return $id;
    }

    public function resendEmailVerification(string $email): bool
    {
        $user = $this->db->one('SELECT id, status FROM users WHERE email = ?', [strtolower(trim($email))]);
        if (!$user || $user['status'] !== 'pending_verification') {
            return false;
        }
        return $this->sendEmailVerification((int) $user['id']);
    }

    private function sendEmailVerification(int $userId): bool
    {
        $token = Str::token(32);
        $now = Clock::nowUtc();
        $user = $this->db->transaction(function (Database $db) use ($userId, $token, $now): ?array {
            $user = $db->one('SELECT id, name, email, status FROM users WHERE id = ? AND status = ?', [$userId, 'pending_verification']);
            if (!$user) {
                return null;
            }
            $db->run('UPDATE email_verification_tokens SET verified_at = ? WHERE user_id = ? AND verified_at IS NULL', [$now, $userId]);
            $db->insert('email_verification_tokens', [
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => Clock::plusMinutes(1440),
                'created_at' => $now,
            ]);
            return $user;
        });
        if (!$user) {
            return false;
        }
        $link = abs_url('/verify-email/' . $token);
        $subject = 'Confirm your SmartStudyPro email address';
        $text = "Hello {$user['name']},\n\nYou are one step away from getting started with SmartStudyPro. Confirm your email address within 24 hours using this link:\n{$link}\n\nIf you did not create this account, you can ignore this message.";
        $html = \App\Core\EmailTemplate::action(
            'Let’s get your learning started',
            'Confirm your email address to activate your SmartStudyPro account.',
            $user['name'],
            ['Thanks for joining SmartStudyPro. Confirm this email address to activate your account and access your learning dashboard.', 'This link is valid for 24 hours and can only be used once.'],
            'Verify my email',
            $link
        );
        return app('mailer')->send($user['email'], $subject, $text, $html);
    }

    public function verifyEmail(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return false;
        }
        return $this->db->transaction(function (Database $db) use ($token): bool {
            $now = Clock::nowUtc();
            $row = $db->one(
                'SELECT t.user_id FROM email_verification_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.verified_at IS NULL AND t.expires_at > ? AND u.status = ?',
                [hash('sha256', $token), $now, 'pending_verification']
            );
            if (!$row) {
                return false;
            }
            $userId = (int) $row['user_id'];
            $updated = $db->execute(
                'UPDATE users SET status = ?, email_verified_at = ?, updated_at = ? WHERE id = ? AND status = ?',
                ['active', $now, $now, $userId, 'pending_verification']
            );
            if ($updated !== 1) {
                return false;
            }
            $db->run('UPDATE email_verification_tokens SET verified_at = ? WHERE user_id = ? AND verified_at IS NULL', [$now, $userId]);
            return true;
        });
    }

    public function googleLogin(array $claims, bool $allowRegistration = true): array
    {
        $subject = trim((string) ($claims['sub'] ?? ''));
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $name = trim((string) ($claims['name'] ?? ''));
        $authoritative = !empty($claims['email_authoritative']);
        if ($subject === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            return ['ok' => false, 'reason' => 'invalid_identity'];
        }
        $now = Clock::nowUtc();
        $result = $this->db->transaction(function (Database $db) use ($subject, $email, $name, $authoritative, $now, $allowRegistration): array {
            $identity = $db->one('SELECT user_id FROM user_identities WHERE provider = ? AND provider_user_id = ?', ['google', $subject]);
            if ($identity) {
                $user = $db->one('SELECT * FROM users WHERE id = ?', [(int) $identity['user_id']]);
                if (!$user || in_array($user['status'], ['suspended', 'deactivated'], true)) {
                    return ['ok' => false, 'reason' => 'inactive'];
                }
                if ($user['status'] === 'pending_verification') {
                    return ['ok' => true, 'verified' => false, 'user' => $user];
                }
                if ($user['status'] !== 'active') {
                    return ['ok' => false, 'reason' => 'inactive'];
                }
                return ['ok' => true, 'verified' => true, 'user' => $user];
            }
            $user = $db->one('SELECT * FROM users WHERE email = ?', [$email]);
            if ($user) {
                if (!$authoritative) {
                    return ['ok' => false, 'reason' => 'email_conflict'];
                }
                if ($user['status'] === 'suspended' || $user['status'] === 'deactivated') {
                    return ['ok' => false, 'reason' => 'inactive'];
                }
                $db->insert('user_identities', [
                    'user_id' => $user['id'], 'provider' => 'google', 'provider_user_id' => $subject,
                    'provider_email' => $email, 'created_at' => $now,
                ]);
                if ($user['status'] === 'pending_verification') {
                    $db->update('users', ['status' => 'active', 'email_verified_at' => $now, 'updated_at' => $now], 'id = ?', [$user['id']]);
                    $db->run('UPDATE email_verification_tokens SET verified_at = ? WHERE user_id = ? AND verified_at IS NULL', [$now, $user['id']]);
                    $user['status'] = 'active';
                    $user['email_verified_at'] = $now;
                }
                return ['ok' => true, 'verified' => true, 'user' => $user];
            }
            if (!$allowRegistration) {
                return ['ok' => false, 'reason' => 'policy_required'];
            }
            $status = $authoritative ? 'active' : 'pending_verification';
            $id = $db->insert('users', [
                'public_id' => Str::publicId(), 'name' => $name, 'email' => $email,
                'password_hash' => password_hash(Str::token(48), PASSWORD_BCRYPT, ['cost' => 12]),
                'role' => 'student', 'status' => $status,
                'email_verified_at' => $authoritative ? $now : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $db->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
            $db->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
            $db->insert('user_identities', [
                'user_id' => $id, 'provider' => 'google', 'provider_user_id' => $subject,
                'provider_email' => $email, 'created_at' => $now,
            ]);
            PolicyAcceptanceService::record($db, $id, 'google_registration');
            return ['ok' => true, 'verified' => $authoritative, 'user' => $db->one('SELECT * FROM users WHERE id = ?', [$id])];
        });
        if (!$result['ok']) {
            return $result;
        }
        if (!$result['verified']) {
            $this->sendEmailVerification((int) $result['user']['id']);
            return $result;
        }
        if ((new MfaService($this->db, $this->session))->enabled((int) $result['user']['id'])) {
            $this->session->put('mfa_pending_user', (int) $result['user']['id']);
            $this->session->put('mfa_pending_at', time());
            $this->session->put('mfa_pending_provider', 'google');
            $result['mfa_required'] = true;
            return $result;
        }
        $this->login($result['user']);
        return $result;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM users WHERE email = ?' . ($exceptId ? ' AND id != ?' : '');
        return (bool) $this->db->value($sql, $exceptId ? [strtolower($email), $exceptId] : [strtolower($email)]);
    }

    public function requestPasswordReset(string $email): ?string
    {
        $email = strtolower(trim($email));
        $token = Str::token(32);
        $now = Clock::nowUtc();
        $user = $this->db->transaction(function (Database $db) use ($email, $token, $now): ?array {
            $user = $db->one('SELECT id, name, email, status FROM users WHERE email = ? AND status = ?', [$email, 'active']);
            if (!$user) {
                return null;
            }
            $db->run('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [$now, $user['id']]);
            $db->insert('password_resets', [
                'user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => Clock::plusMinutes(60),
                'created_at' => $now,
            ]);
            return $user;
        });
        if (!$user) {
            return null;
        }
        $link = abs_url('/reset-password/' . $token);
        $text = "Hello {$user['name']},\n\nWe received a request to change the password on your SmartStudyPro account. Use this link within 60 minutes to choose a new password:\n{$link}\n\nIf you did not ask for this, you can ignore this message.";
        $html = \App\Core\EmailTemplate::action(
            'Choose a new password',
            'A secure link to update your SmartStudyPro password.',
            $user['name'],
            ['We received a request to change the password for your SmartStudyPro account.', 'For your security, this link expires in 60 minutes and can only be used once. If you did not make this request, no changes will be made.'],
            'Reset my password',
            $link,
            'SmartStudyPro account security'
        );
        $sent = app('mailer')->send($user['email'], 'Reset your SmartStudyPro password', $text, $html);
        if (!$sent) {
            $this->db->run('UPDATE password_resets SET used_at = ? WHERE token_hash = ? AND used_at IS NULL', [Clock::nowUtc(), hash('sha256', $token)]);
            Logger::warning('auth.password_reset_delivery_failed', 'Password reset email could not be delivered', ['user_id' => (int) $user['id']]);
            return null;
        }
        return $token;
    }

    public function validResetToken(string $token): ?array
    {
        return $this->db->one(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), Clock::nowUtc()]
        );
    }

    public function resetPassword(string $token, string $password): bool
    {
        return $this->db->transaction(function (Database $db) use ($token, $password): bool {
            $now = Clock::nowUtc();
            $reset = $db->one('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), $now]);
            if (!$reset) {
                return false;
            }
            $claimed = $db->execute('UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL AND expires_at > ?', [$now, $reset['id'], $now]);
            if ($claimed !== 1) {
                return false;
            }
            $db->update('users', ['password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), 'updated_at' => $now], 'id = ?', [$reset['user_id']]);
            $db->run('DELETE FROM user_sessions WHERE user_id = ?', [$reset['user_id']]);
            return true;
        });
    }
}
