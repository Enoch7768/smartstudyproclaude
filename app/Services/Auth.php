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
        $tokenHash = hash('sha256', $token);
        $nowUtc = Clock::nowUtc();
        $row = $this->db->one(
            'SELECT u.*, s.last_activity_at AS session_last_activity_at FROM user_sessions s JOIN users u ON u.id = s.user_id WHERE s.session_token_hash = ? AND s.expires_at > ? AND u.id = ?',
            [$tokenHash, $nowUtc, (int) $uid]
        );
        if (!$row || $row['status'] !== 'active') {
            $this->logout();
            return null;
        }
        $activityCutoff = gmdate('Y-m-d H:i:s', time() - 300);
        if ((string) $row['session_last_activity_at'] <= $activityCutoff) {
            $this->db->execute(
                'UPDATE user_sessions SET last_activity_at = ? WHERE session_token_hash = ? AND last_activity_at <= ?',
                [$nowUtc, $tokenHash, $activityCutoff]
            );
        }
        unset($row['password_hash'], $row['session_last_activity_at']);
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
        // A single source IP must not be able to lock an account for everyone.
        // Keep a tight email+IP pair ceiling, plus higher independent account and
        // IP ceilings to slow distributed guessing and broad single-IP attacks.
        $accountKey = 'login:account:' . $email;
        $ipKey = 'login:ip:' . $ip;
        $pairKey = 'login:pair:' . $email . '|' . $ip;
        $window = 900;
        $limits = [$pairKey => 5, $accountKey => 20, $ipKey => 20];
        $retryAfter = max(
            $this->limiter->retryAfter($pairKey, $window),
            $this->limiter->retryAfter($accountKey, $window),
            $this->limiter->retryAfter($ipKey, $window)
        );
        if ($this->limiter->count($pairKey, $window) >= 5
            || $this->limiter->count($accountKey, $window) >= 20
            || $this->limiter->count($ipKey, $window) >= 20) {
            return ['ok' => false, 'reason' => 'throttled', 'retry_after' => $retryAfter];
        }
        $row = $this->db->one('SELECT * FROM users WHERE email = ?', [$email]);
        $valid = password_verify($password, $row['password_hash'] ?? self::dummyHash());
        if (!$row || !$valid) {
            if (!$this->limiter->hitWithinLimits($limits, $window)) {
                return ['ok' => false, 'reason' => 'throttled', 'retry_after' => max(
                    $this->limiter->retryAfter($pairKey, $window),
                    $this->limiter->retryAfter($accountKey, $window),
                    $this->limiter->retryAfter($ipKey, $window)
                )];
            }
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
        $this->limiter->clear($pairKey);
        if (password_needs_rehash($row['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            $row['password_hash'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->db->update('users', ['password_hash' => $row['password_hash']], 'id = ?', [$row['id']]);
        }
        if ((new MfaService($this->db, $this->session))->enabled((int) $row['id'])) {
            $this->session->put('mfa_pending_user', (int) $row['id']);
            $this->session->put('mfa_pending_at', time());
            $this->session->put('mfa_pending_provider', 'password');
            $this->session->put('mfa_pending_password_hash', (string) $row['password_hash']);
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
        $user = $this->db->one("SELECT password_hash FROM users WHERE id = ? AND status = 'active'", [$userId]);
        $pendingHash = $this->session->get('mfa_pending_password_hash');
        if (!$user || !is_string($pendingHash) || !hash_equals((string) $user['password_hash'], $pendingHash)
            || !(new MfaService($this->db, $this->session))->enabled($userId)) {
            $this->cancelPendingMfa();
            return false;
        }
        return true;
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
        $this->session->forget('mfa_pending_password_hash');
    }

    public function login(array $user): void
    {
        $this->cancelPendingMfa();
        foreach (['webauthn_action', 'webauthn_user', 'webauthn_challenge', 'webauthn_started_at', 'passkey_reauth_at'] as $key) {
            $this->session->forget($key);
        }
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
        foreach ([
            'webauthn_action', 'webauthn_user', 'webauthn_challenge', 'webauthn_started_at',
            'passkey_reauth_at', 'mfa_totp_setup_uri', 'mfa_totp_setup_secret', 'mfa_recovery_codes_once',
            'google_oauth_state', 'google_oauth_nonce', 'google_oauth_verifier', 'google_oauth_started_at',
            'google_policy_acceptance', 'intended',
        ] as $key) {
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

    public function activeSessions(int $userId): array
    {
        $token = $this->session->get('auth_token');
        $currentHash = is_string($token) ? hash('sha256', $token) : '';
        $rows = $this->db->all(
            'SELECT id, session_token_hash, created_at, last_activity_at, expires_at FROM user_sessions WHERE user_id = ? AND expires_at > ? ORDER BY last_activity_at DESC, id DESC',
            [$userId, Clock::nowUtc()]
        );
        return array_map(static function (array $row) use ($currentHash): array {
            $row['is_current'] = $currentHash !== '' && hash_equals((string) $row['session_token_hash'], $currentHash);
            unset($row['session_token_hash']);
            return $row;
        }, $rows);
    }

    public function revokeSession(int $userId, int $sessionId): bool
    {
        $token = $this->session->get('auth_token');
        $currentHash = is_string($token) ? hash('sha256', $token) : '';
        $row = $this->db->one('SELECT session_token_hash FROM user_sessions WHERE id = ? AND user_id = ?', [$sessionId, $userId]);
        if (!$row || ($currentHash !== '' && hash_equals((string) $row['session_token_hash'], $currentHash))) {
            return false;
        }
        return $this->db->execute('DELETE FROM user_sessions WHERE id = ? AND user_id = ?', [$sessionId, $userId]) === 1;
    }

    public function revokeOtherSessions(int $userId): int
    {
        $token = $this->session->get('auth_token');
        if (!is_string($token) || $token === '') {
            return 0;
        }
        return $this->db->execute(
            'DELETE FROM user_sessions WHERE user_id = ? AND session_token_hash != ?',
            [$userId, hash('sha256', $token)]
        );
    }

    public function revokeAllSessions(int $userId): void
    {
        $this->db->run('DELETE FROM user_sessions WHERE user_id = ?', [$userId]);
    }

    public function register(array $data): int
    {
        return $this->createPendingRegistration($data, 'student');
    }

    public function registerAdmin(array $data): int
    {
        return $this->createPendingRegistration($data, 'admin');
    }

    private function createPendingRegistration(array $data, string $role): int
    {
        $now = Clock::nowUtc();
        $email = strtolower(trim((string) $data['email']));
        $id = $this->db->transaction(function (Database $db) use ($data, $role, $now, $email): int {
            $db->run('DELETE FROM pending_registrations WHERE expires_at <= ?', [$now]);
            if ($db->value('SELECT 1 FROM users WHERE email = ?', [$email])
                || $db->value('SELECT 1 FROM pending_registrations WHERE email = ?', [$email])) {
                throw new \RuntimeException('An account or pending registration already uses this email address.');
            }
            if ($role === 'admin' && ($db->value("SELECT 1 FROM users WHERE role = 'admin'") || $db->value("SELECT 1 FROM pending_registrations WHERE role = 'admin'"))) {
                throw new \RuntimeException('An administrator account or verification is already pending.');
            }
            return $db->insert('pending_registrations', [
                'name' => trim((string) $data['name']),
                'email' => $email,
                'password_hash' => password_hash((string) $data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                'phone' => $data['phone'] ?? null,
                'role' => $role,
                'expires_at' => Clock::plusMinutes(1440),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
        if (!$this->sendPendingRegistrationVerification($id)) {
            Logger::warning('auth.verification_delivery_failed', 'Registration verification email could not be delivered', ['registration_id' => $id]);
            throw new \RuntimeException('We could not send the verification email. Please check the mail configuration and try again.');
        }
        return $id;
    }

    public function resendEmailVerification(string $email): bool
    {
        $email = strtolower(trim($email));
        $pending = $this->db->one('SELECT id FROM pending_registrations WHERE email = ? AND expires_at > ?', [$email, Clock::nowUtc()]);
        if ($pending) {
            return $this->sendPendingRegistrationVerification((int) $pending['id']);
        }
        $legacy = $this->db->one('SELECT id, status FROM users WHERE email = ?', [$email]);
        if (!$legacy || $legacy['status'] !== 'pending_verification') {
            return false;
        }
        return $this->sendEmailVerification((int) $legacy['id']);
    }

    private function sendPendingRegistrationVerification(int $registrationId): bool
    {
        $token = Str::token(32);
        $now = Clock::nowUtc();
        $registration = $this->db->transaction(function (Database $db) use ($registrationId, $token, $now): ?array {
            $row = $db->one('SELECT id, name, email FROM pending_registrations WHERE id = ? AND expires_at > ?', [$registrationId, $now]);
            if (!$row) {
                return null;
            }
            $db->run('UPDATE pending_registration_tokens SET used_at = ? WHERE pending_registration_id = ? AND used_at IS NULL', [$now, $registrationId]);
            $db->insert('pending_registration_tokens', [
                'pending_registration_id' => $registrationId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => Clock::plusMinutes(1440),
                'created_at' => $now,
            ]);
            return $row;
        });
        if (!$registration) {
            return false;
        }
        $link = abs_url('/verify-email/' . $token);
        $text = "Hello {$registration['name']},\n\nConfirm your email address within 24 hours to finish creating your SmartStudyPro account:\n{$link}\n\nIf you did not request this, you can ignore this message.";
        $html = \App\Core\EmailTemplate::action(
            'Finish creating your account',
            'Confirm your email address to complete your SmartStudyPro registration.',
            $registration['name'],
            ['Your account will only be created after you confirm ownership of this email address.', 'This verification link expires in 24 hours and can only be used once.'],
            'Verify my email',
            $link
        );
        $sent = app('mailer')->send($registration['email'], 'Verify your SmartStudyPro email address', $text, $html);
        if (!$sent) {
            $this->db->run('UPDATE pending_registration_tokens SET used_at = ? WHERE token_hash = ? AND used_at IS NULL', [Clock::nowUtc(), hash('sha256', $token)]);
        }
        return $sent;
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
        $text = "Hello {$user['name']},\n\nConfirm your email address within 24 hours using this link:\n{$link}\n\nIf you did not request this, ignore this message.";
        $html = \App\Core\EmailTemplate::action('Confirm your email address', 'Confirm your email address to activate your SmartStudyPro account.', $user['name'], ['This link is valid for 24 hours and can only be used once.'], 'Verify my email', $link);
        return app('mailer')->send($user['email'], 'Confirm your SmartStudyPro email address', $text, $html);
    }

    public function validEmailVerificationToken(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return false;
        }
        $now = Clock::nowUtc();
        $hash = hash('sha256', $token);
        return (bool) $this->db->value(
            'SELECT 1 FROM pending_registration_tokens t JOIN pending_registrations p ON p.id = t.pending_registration_id WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > ? AND p.expires_at > ?',
            [$hash, $now, $now]
        ) || (bool) $this->db->value(
            "SELECT 1 FROM email_verification_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.verified_at IS NULL AND t.expires_at > ? AND u.status = 'pending_verification'",
            [$hash, $now]
        );
    }

    public function verifyEmail(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token) || strlen($password) < 8 || strlen($password) > 200) {
            return false;
        }
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->db->transaction(function (Database $db) use ($token, $passwordHash): bool {
            $now = Clock::nowUtc();
            $tokenHash = hash('sha256', $token);
            $pending = $db->one(
                'SELECT p.* FROM pending_registration_tokens t JOIN pending_registrations p ON p.id = t.pending_registration_id WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > ? AND p.expires_at > ?',
                [$tokenHash, $now, $now]
            );
            if ($pending) {
                $claimed = $db->execute(
                    'UPDATE pending_registration_tokens SET used_at = ? WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
                    [$now, $tokenHash, $now]
                );
                if ($claimed !== 1 || $db->value('SELECT 1 FROM users WHERE email = ?', [$pending['email']])) {
                    return false;
                }
                $id = $db->insert('users', [
                    'public_id' => Str::publicId(),
                    'name' => $pending['name'],
                    'email' => $pending['email'],
                    'password_hash' => $passwordHash,
                    'phone' => $pending['phone'],
                    'role' => $pending['role'],
                    'status' => 'active',
                    'email_verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $db->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
                $db->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
                if ($pending['role'] === 'student') {
                    PolicyAcceptanceService::record($db, $id, 'email_registration');
                }
                $db->run('UPDATE pending_registration_tokens SET used_at = ? WHERE pending_registration_id = ? AND used_at IS NULL', [$now, $pending['id']]);
                $db->run('DELETE FROM pending_registrations WHERE id = ?', [$pending['id']]);
                return true;
            }
            $legacy = $db->one(
                'SELECT t.user_id FROM email_verification_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.verified_at IS NULL AND t.expires_at > ? AND u.status = ?',
                [$tokenHash, $now, 'pending_verification']
            );
            if (!$legacy) {
                return false;
            }
            $userId = (int) $legacy['user_id'];
            $updated = $db->execute(
                'UPDATE users SET status = ?, password_hash = ?, email_verified_at = ?, updated_at = ? WHERE id = ? AND status = ?',
                ['active', $passwordHash, $now, $now, $userId, 'pending_verification']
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
        $result = $this->db->transaction(function (Database $db) use ($subject, $email, $name, $now, $allowRegistration, $authoritative): array {
            $identity = $db->one('SELECT user_id FROM user_identities WHERE provider = ? AND provider_user_id = ?', ['google', $subject]);
            if ($identity) {
                $user = $db->one('SELECT * FROM users WHERE id = ?', [(int) $identity['user_id']]);
                if (!$user || $user['status'] !== 'active') {
                    return ['ok' => false, 'reason' => 'inactive'];
                }
                return ['ok' => true, 'verified' => true, 'user' => $user];
            }
            $user = $db->one('SELECT * FROM users WHERE email = ?', [$email]);
            if ($user) {
                if (!$authoritative) {
                    return ['ok' => false, 'reason' => 'email_conflict'];
                }
                if ($user['status'] !== 'active') {
                    return ['ok' => false, 'reason' => 'inactive'];
                }
                $db->insert('user_identities', [
                    'user_id' => $user['id'], 'provider' => 'google', 'provider_user_id' => $subject,
                    'provider_email' => $email, 'created_at' => $now,
                ]);
                return ['ok' => true, 'verified' => true, 'user' => $user];
            }
            if ($db->value('SELECT 1 FROM pending_registrations WHERE email = ? AND expires_at > ?', [$email, $now])) {
                return ['ok' => false, 'reason' => 'pending_registration'];
            }
            if (!$allowRegistration) {
                return ['ok' => false, 'reason' => 'policy_required'];
            }
            if (!$authoritative) {
                return ['ok' => false, 'reason' => 'email_unverified'];
            }
            $id = $db->insert('users', [
                'public_id' => Str::publicId(), 'name' => $name, 'email' => $email,
                'password_hash' => password_hash(Str::token(48), PASSWORD_BCRYPT, ['cost' => 12]),
                'role' => 'student', 'status' => 'active', 'email_verified_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $db->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
            $db->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
            $db->insert('user_identities', [
                'user_id' => $id, 'provider' => 'google', 'provider_user_id' => $subject,
                'provider_email' => $email, 'created_at' => $now,
            ]);
            PolicyAcceptanceService::record($db, $id, 'google_registration');
            return ['ok' => true, 'verified' => true, 'user' => $db->one('SELECT * FROM users WHERE id = ?', [$id])];
        });
        if (!$result['ok']) {
            return $result;
        }
        if ((new MfaService($this->db, $this->session))->enabled((int) $result['user']['id'])) {
            $this->session->put('mfa_pending_user', (int) $result['user']['id']);
            $this->session->put('mfa_pending_at', time());
            $this->session->put('mfa_pending_provider', 'google');
            $this->session->put('mfa_pending_password_hash', (string) $result['user']['password_hash']);
            $result['mfa_required'] = true;
            return $result;
        }
        $this->login($result['user']);
        return $result;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $email = strtolower(trim($email));
        $sql = 'SELECT 1 FROM users WHERE email = ?' . ($exceptId ? ' AND id != ?' : '');
        if ($this->db->value($sql, $exceptId ? [$email, $exceptId] : [$email])) {
            return true;
        }
        return (bool) $this->db->value('SELECT 1 FROM pending_registrations WHERE email = ? AND expires_at > ?', [$email, Clock::nowUtc()]);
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
