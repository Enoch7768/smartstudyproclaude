ALTER TABLE course_progress ADD COLUMN completed_sessions INTEGER NOT NULL DEFAULT 0 CHECK (completed_sessions >= 0);
ALTER TABLE course_progress ADD COLUMN total_sessions INTEGER NOT NULL DEFAULT 0 CHECK (total_sessions >= 0);
