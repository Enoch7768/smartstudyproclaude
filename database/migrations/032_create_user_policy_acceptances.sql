CREATE TABLE user_policy_acceptances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    policy_type TEXT NOT NULL CHECK (policy_type IN ('terms', 'privacy_notice')),
    policy_version TEXT NOT NULL,
    accepted_at TEXT NOT NULL,
    source TEXT NOT NULL DEFAULT 'registration',
    UNIQUE (user_id, policy_type, policy_version)
);
CREATE INDEX ix_user_policy_acceptances_user ON user_policy_acceptances (user_id, accepted_at DESC);
