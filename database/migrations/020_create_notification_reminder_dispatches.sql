CREATE TABLE notification_reminder_dispatches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    reminder_key TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (user_id, reminder_key)
);
CREATE INDEX ix_notification_reminder_dispatches_created ON notification_reminder_dispatches (created_at);
