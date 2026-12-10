ALTER TABLE courses ADD COLUMN enrollment_limit INTEGER CHECK (enrollment_limit IS NULL OR enrollment_limit BETWEEN 1 AND 100000);

CREATE TABLE course_enrollment_reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL REFERENCES courses(id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    order_item_id INTEGER NOT NULL UNIQUE REFERENCES order_items(id) ON DELETE CASCADE,
    status TEXT NOT NULL DEFAULT 'held' CHECK (status IN ('held','consumed','released')),
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE INDEX ix_course_reservations_capacity ON course_enrollment_reservations(course_id,status,expires_at);
CREATE UNIQUE INDEX ux_course_reservation_user_held ON course_enrollment_reservations(course_id,user_id) WHERE status = 'held';

CREATE TRIGGER trg_course_enrollment_limit_update
BEFORE UPDATE OF enrollment_limit ON courses
WHEN NEW.enrollment_limit IS NOT NULL AND NEW.enrollment_limit < (
    SELECT COUNT(*) FROM enrollments e
    WHERE e.course_id = OLD.id AND e.status IN ('active','completed')
) + (
    SELECT COUNT(*) FROM course_enrollment_reservations r
    WHERE r.course_id = OLD.id AND r.status = 'held' AND r.expires_at > datetime('now')
)
BEGIN
    SELECT RAISE(ABORT, 'course enrollment limit is below current enrollments and held reservations');
END;

CREATE TRIGGER trg_course_reservation_capacity_insert
BEFORE INSERT ON course_enrollment_reservations
WHEN (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id) IS NOT NULL
 AND (
    SELECT COUNT(*) FROM enrollments e
    WHERE e.course_id = NEW.course_id AND e.status IN ('active','completed')
 ) + (
    SELECT COUNT(*) FROM course_enrollment_reservations r
    WHERE r.course_id = NEW.course_id AND r.status = 'held' AND r.expires_at > datetime('now')
 ) >= (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id)
BEGIN
    SELECT RAISE(ABORT, 'course is full');
END;

CREATE TRIGGER trg_course_enrollment_capacity_insert
BEFORE INSERT ON enrollments
WHEN NEW.status IN ('active','completed')
 AND (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id) IS NOT NULL
 AND (
    SELECT COUNT(*) FROM enrollments e
    WHERE e.course_id = NEW.course_id AND e.status IN ('active','completed')
 ) + (
    SELECT COUNT(*) FROM course_enrollment_reservations r
    WHERE r.course_id = NEW.course_id AND r.status = 'held'
      AND r.expires_at > datetime('now')
      AND r.order_item_id != COALESCE(NEW.order_item_id, -1)
 ) >= (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id)
BEGIN
    SELECT RAISE(ABORT, 'course is full');
END;

CREATE TRIGGER trg_course_enrollment_capacity_update
BEFORE UPDATE OF course_id,status,order_item_id ON enrollments
WHEN NEW.status IN ('active','completed')
 AND (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id) IS NOT NULL
 AND (
    SELECT COUNT(*) FROM enrollments e
    WHERE e.course_id = NEW.course_id AND e.status IN ('active','completed') AND e.id != OLD.id
 ) + (
    SELECT COUNT(*) FROM course_enrollment_reservations r
    WHERE r.course_id = NEW.course_id AND r.status = 'held'
      AND r.expires_at > datetime('now')
      AND r.order_item_id != COALESCE(NEW.order_item_id, -1)
 ) >= (SELECT enrollment_limit FROM courses WHERE id = NEW.course_id)
BEGIN
    SELECT RAISE(ABORT, 'course is full');
END;
