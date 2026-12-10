CREATE TRIGGER trg_live_sessions_capacity_insert
BEFORE INSERT ON live_sessions
WHEN NEW.capacity IS NOT NULL AND (NEW.capacity < 1 OR NEW.capacity > 100000)
BEGIN
    SELECT RAISE(ABORT, 'live session capacity must be between 1 and 100000');
END;

CREATE TRIGGER trg_live_sessions_capacity_update
BEFORE UPDATE OF capacity ON live_sessions
WHEN NEW.capacity IS NOT NULL AND (
    NEW.capacity < 1
    OR NEW.capacity > 100000
    OR NEW.capacity < (
        SELECT COUNT(*)
        FROM live_session_attendees
        WHERE live_session_id = OLD.id
          AND status IN ('registered', 'attended')
    )
)
BEGIN
    SELECT RAISE(ABORT, 'live session capacity cannot be below existing attendees and must be between 1 and 100000');
END;

CREATE TRIGGER trg_live_session_attendees_capacity_insert
BEFORE INSERT ON live_session_attendees
WHEN NEW.status IN ('registered', 'attended')
 AND (SELECT capacity FROM live_sessions WHERE id = NEW.live_session_id) IS NOT NULL
 AND (
    SELECT COUNT(*)
    FROM live_session_attendees
    WHERE live_session_id = NEW.live_session_id
      AND user_id != NEW.user_id
      AND status IN ('registered', 'attended')
 ) >= (SELECT capacity FROM live_sessions WHERE id = NEW.live_session_id)
BEGIN
    SELECT RAISE(ABORT, 'live session is full');
END;

CREATE TRIGGER trg_live_session_attendees_capacity_update
BEFORE UPDATE OF live_session_id, status ON live_session_attendees
WHEN NEW.status IN ('registered', 'attended')
 AND (SELECT capacity FROM live_sessions WHERE id = NEW.live_session_id) IS NOT NULL
 AND (
    SELECT COUNT(*)
    FROM live_session_attendees
    WHERE live_session_id = NEW.live_session_id
      AND status IN ('registered', 'attended')
      AND id != OLD.id
 ) >= (SELECT capacity FROM live_sessions WHERE id = NEW.live_session_id)
BEGIN
    SELECT RAISE(ABORT, 'live session is full');
END;
