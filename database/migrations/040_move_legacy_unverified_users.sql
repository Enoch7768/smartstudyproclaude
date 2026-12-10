INSERT OR IGNORE INTO pending_registrations (
    name, email, password_hash, phone, role, expires_at, created_at, updated_at
)
SELECT
    u.name,
    u.email,
    u.password_hash,
    u.phone,
    CASE WHEN u.role = 'admin' THEN 'admin' ELSE 'student' END,
    CASE
        WHEN COALESCE((
            SELECT MAX(t.expires_at)
            FROM email_verification_tokens t
            WHERE t.user_id = u.id AND t.verified_at IS NULL AND t.expires_at > datetime('now')
        ), '') > '' THEN (
            SELECT MAX(t.expires_at)
            FROM email_verification_tokens t
            WHERE t.user_id = u.id AND t.verified_at IS NULL AND t.expires_at > datetime('now')
        )
        ELSE datetime('now', '+1 day')
    END,
    u.created_at,
    u.updated_at
FROM users u
WHERE u.status = 'pending_verification';

INSERT OR IGNORE INTO pending_registration_tokens (
    pending_registration_id, token_hash, expires_at, created_at
)
SELECT
    p.id,
    t.token_hash,
    t.expires_at,
    t.created_at
FROM email_verification_tokens t
JOIN users u ON u.id = t.user_id
JOIN pending_registrations p ON p.email = u.email
WHERE u.status = 'pending_verification'
  AND t.verified_at IS NULL
  AND t.expires_at > datetime('now');

DELETE FROM users WHERE status = 'pending_verification';
