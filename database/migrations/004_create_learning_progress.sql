CREATE TABLE course_progress (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL UNIQUE REFERENCES enrollments (id) ON DELETE CASCADE,
    completed_lessons INTEGER NOT NULL DEFAULT 0,
    total_lessons INTEGER NOT NULL DEFAULT 0,
    progress_percent INTEGER NOT NULL DEFAULT 0,
    last_lesson_id INTEGER REFERENCES lessons (id) ON DELETE SET NULL,
    last_accessed_at TEXT,
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE lesson_progress (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL REFERENCES enrollments (id) ON DELETE CASCADE,
    lesson_id INTEGER NOT NULL REFERENCES lessons (id) ON DELETE CASCADE,
    status TEXT NOT NULL CHECK (status IN ('started', 'completed')),
    started_at TEXT,
    completed_at TEXT,
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (enrollment_id, lesson_id)
);

CREATE TABLE bookmarks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    lesson_id INTEGER REFERENCES lessons (id) ON DELETE CASCADE,
    product_id INTEGER,
    note TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    CHECK ((lesson_id IS NOT NULL AND product_id IS NULL) OR (lesson_id IS NULL AND product_id IS NOT NULL))
);
CREATE UNIQUE INDEX ux_bookmarks_user_lesson ON bookmarks (user_id, lesson_id) WHERE lesson_id IS NOT NULL;
CREATE UNIQUE INDEX ux_bookmarks_user_product ON bookmarks (user_id, product_id) WHERE product_id IS NOT NULL;

CREATE TABLE learning_goals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users (id) ON DELETE CASCADE,
    weekly_lessons_target INTEGER NOT NULL DEFAULT 3 CHECK (weekly_lessons_target BETWEEN 1 AND 50),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
