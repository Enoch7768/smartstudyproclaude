CREATE TABLE courses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    short_description TEXT,
    description TEXT,
    learning_outcomes TEXT,
    requirements TEXT,
    category TEXT,
    cover_media_id INTEGER REFERENCES media_files (id) ON DELETE SET NULL,
    course_level TEXT CHECK (course_level IS NULL OR course_level IN ('beginner', 'intermediate', 'advanced', 'all')),
    delivery_type TEXT NOT NULL CHECK (delivery_type IN ('app', 'live_online', 'physical', 'hybrid')),
    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published', 'archived')),
    duration_minutes INTEGER,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    published_at TEXT
);
CREATE INDEX ix_courses_status_published ON courses (status, published_at);
CREATE INDEX ix_courses_category ON courses (category);

CREATE TABLE course_sections (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    description TEXT,
    position INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_course_sections_course_position ON course_sections (course_id, position);

CREATE TABLE lessons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    section_id INTEGER NOT NULL REFERENCES course_sections (id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    slug TEXT NOT NULL,
    content_type TEXT NOT NULL CHECK (content_type IN ('text', 'video', 'document', 'image', 'audio', 'resource', 'assessment')),
    content TEXT,
    media_id INTEGER REFERENCES media_files (id) ON DELETE SET NULL,
    assessment_id INTEGER,
    duration_minutes INTEGER,
    position INTEGER NOT NULL DEFAULT 0,
    is_preview INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'published' CHECK (status IN ('draft', 'published')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (section_id, slug)
);
CREATE INDEX ix_lessons_section_position ON lessons (section_id, position);

CREATE TABLE course_pricing (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE CASCADE,
    price_minor INTEGER NOT NULL CHECK (price_minor >= 0),
    currency TEXT NOT NULL,
    sale_price_minor INTEGER CHECK (sale_price_minor IS NULL OR (sale_price_minor >= 0 AND sale_price_minor <= price_minor)),
    valid_from TEXT,
    valid_until TEXT,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE UNIQUE INDEX ux_course_pricing_active ON course_pricing (course_id) WHERE is_active = 1;

CREATE TABLE enrollments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE RESTRICT,
    order_item_id INTEGER,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'completed', 'suspended', 'expired', 'cancelled')),
    enrolled_at TEXT NOT NULL DEFAULT (datetime('now')),
    completed_at TEXT,
    expires_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE UNIQUE INDEX ux_enrollments_user_course_open ON enrollments (user_id, course_id) WHERE status IN ('active', 'completed', 'suspended');
CREATE INDEX ix_enrollments_user_status ON enrollments (user_id, status);
CREATE INDEX ix_enrollments_course_status ON enrollments (course_id, status);
