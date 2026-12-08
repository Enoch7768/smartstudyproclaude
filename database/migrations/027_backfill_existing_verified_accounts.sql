UPDATE users
SET email_verified_at = COALESCE(email_verified_at, created_at, datetime('now'))
WHERE status = 'active' AND email_verified_at IS NULL;
