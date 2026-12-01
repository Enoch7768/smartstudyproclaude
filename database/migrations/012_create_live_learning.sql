CREATE TABLE live_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    description TEXT,
    platform TEXT NOT NULL CHECK (platform IN ('zoom', 'google_meet', 'physical', 'other')),
    meeting_url TEXT,
    external_meeting_id TEXT,
    venue_name TEXT,
    venue_address TEXT,
    starts_at TEXT NOT NULL,
    ends_at TEXT NOT NULL,
    timezone TEXT NOT NULL,
    capacity INTEGER,
    status TEXT NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'live', 'completed', 'cancelled')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    CHECK (ends_at > starts_at)
);
CREATE INDEX ix_live_sessions_starts_status ON live_sessions (starts_at, status);
CREATE INDEX ix_live_sessions_course ON live_sessions (course_id);

CREATE TABLE live_session_attendees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    live_session_id INTEGER NOT NULL REFERENCES live_sessions (id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    status TEXT NOT NULL DEFAULT 'registered' CHECK (status IN ('registered', 'attended', 'absent', 'cancelled')),
    registered_at TEXT NOT NULL DEFAULT (datetime('now')),
    attended_at TEXT,
    UNIQUE (live_session_id, user_id)
);

CREATE TABLE certificates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE RESTRICT,
    enrollment_id INTEGER NOT NULL UNIQUE REFERENCES enrollments (id) ON DELETE RESTRICT,
    certificate_number TEXT NOT NULL UNIQUE,
    course_title_snapshot TEXT NOT NULL,
    student_name_snapshot TEXT NOT NULL,
    issued_at TEXT NOT NULL,
    revoked_at TEXT,
    file_path TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_certificates_user ON certificates (user_id);
