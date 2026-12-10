CREATE TABLE pending_registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    phone TEXT,
    role TEXT NOT NULL CHECK (role IN ('student', 'admin')),
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE INDEX ix_pending_registrations_expires ON pending_registrations (expires_at);

CREATE TABLE pending_registration_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pending_registration_id INTEGER NOT NULL REFERENCES pending_registrations (id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX ix_pending_registration_tokens_registration ON pending_registration_tokens (pending_registration_id, expires_at);
