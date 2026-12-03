CREATE TABLE assessments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL REFERENCES courses (id) ON DELETE CASCADE,
    lesson_id INTEGER REFERENCES lessons (id) ON DELETE SET NULL,
    title TEXT NOT NULL,
    instructions TEXT,
    passing_score INTEGER NOT NULL DEFAULT 50 CHECK (passing_score BETWEEN 0 AND 100),
    time_limit_minutes INTEGER,
    max_attempts INTEGER,
    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published', 'archived')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_assessments_course ON assessments (course_id, status);

CREATE TABLE assessment_questions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    assessment_id INTEGER NOT NULL REFERENCES assessments (id) ON DELETE CASCADE,
    question_type TEXT NOT NULL CHECK (question_type IN ('single_choice', 'multiple_choice', 'true_false')),
    question_text TEXT NOT NULL,
    options_json TEXT,
    correct_answer_json TEXT,
    explanation TEXT,
    points INTEGER NOT NULL DEFAULT 1 CHECK (points > 0),
    position INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_assessment_questions_assessment ON assessment_questions (assessment_id, position);

CREATE TABLE assessment_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    assessment_id INTEGER NOT NULL REFERENCES assessments (id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    enrollment_id INTEGER REFERENCES enrollments (id) ON DELETE SET NULL,
    attempt_number INTEGER NOT NULL,
    score INTEGER,
    passed INTEGER,
    status TEXT NOT NULL CHECK (status IN ('in_progress', 'submitted', 'graded', 'expired')),
    started_at TEXT NOT NULL,
    submitted_at TEXT,
    graded_at TEXT,
    UNIQUE (assessment_id, user_id, attempt_number)
);
CREATE INDEX ix_assessment_attempts_user_assessment ON assessment_attempts (user_id, assessment_id);

CREATE TABLE assessment_answers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    attempt_id INTEGER NOT NULL REFERENCES assessment_attempts (id) ON DELETE CASCADE,
    question_id INTEGER NOT NULL REFERENCES assessment_questions (id) ON DELETE CASCADE,
    answer_json TEXT,
    awarded_points INTEGER,
    is_correct INTEGER,
    feedback TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (attempt_id, question_id)
);
