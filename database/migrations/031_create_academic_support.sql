CREATE TABLE support_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    category TEXT NOT NULL CHECK (category IN ('homework_help', 'science_project', 'academic_guidance')),
    subject_area TEXT NOT NULL,
    academic_level TEXT NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    deadline_at TEXT,
    status TEXT NOT NULL DEFAULT 'submitted' CHECK (status IN ('submitted', 'needs_information', 'quoted', 'awaiting_payment', 'in_progress', 'ready_for_review', 'completed', 'closed')),
    priority TEXT NOT NULL DEFAULT 'normal' CHECK (priority IN ('low', 'normal', 'high', 'urgent')),
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    closed_at TEXT
);
CREATE INDEX ix_support_requests_user_updated ON support_requests (user_id, updated_at);
CREATE INDEX ix_support_requests_status_priority ON support_requests (status, priority, updated_at);

CREATE TABLE support_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL REFERENCES support_requests (id) ON DELETE CASCADE,
    sender_user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
    sender_role TEXT NOT NULL CHECK (sender_role IN ('student', 'admin', 'system')),
    visibility TEXT NOT NULL DEFAULT 'student' CHECK (visibility IN ('student', 'internal')),
    body TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE INDEX ix_support_messages_request_created ON support_messages (request_id, created_at, id);

CREATE TABLE support_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL REFERENCES support_requests (id) ON DELETE CASCADE,
    actor_user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
    from_status TEXT,
    to_status TEXT NOT NULL,
    note TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX ix_support_status_history_request ON support_status_history (request_id, created_at, id);

CREATE TABLE support_attachments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL REFERENCES support_requests (id) ON DELETE CASCADE,
    message_id INTEGER REFERENCES support_messages (id) ON DELETE CASCADE,
    media_file_id INTEGER NOT NULL REFERENCES media_files (id) ON DELETE RESTRICT,
    uploaded_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    visible_to_student INTEGER NOT NULL DEFAULT 1 CHECK (visible_to_student IN (0, 1)),
    created_at TEXT NOT NULL,
    UNIQUE (request_id, media_file_id)
);
CREATE INDEX ix_support_attachments_request ON support_attachments (request_id, message_id);

CREATE TABLE support_quotes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id INTEGER NOT NULL REFERENCES support_requests (id) ON DELETE CASCADE,
    created_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    amount_minor INTEGER NOT NULL CHECK (amount_minor > 0),
    currency TEXT NOT NULL,
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'sent' CHECK (status IN ('sent', 'accepted', 'declined', 'paid', 'cancelled', 'expired')),
    order_id INTEGER REFERENCES orders (id) ON DELETE SET NULL,
    expires_at TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE INDEX ix_support_quotes_request ON support_quotes (request_id, id DESC);
CREATE UNIQUE INDEX ux_support_quote_open ON support_quotes (request_id) WHERE status = 'sent';
