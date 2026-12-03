CREATE TABLE request_summaries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_id TEXT NOT NULL UNIQUE,
    method TEXT NOT NULL,
    route TEXT NOT NULL,
    response_status INTEGER NOT NULL,
    duration_ms INTEGER NOT NULL,
    content_type TEXT NOT NULL,
    user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_request_summaries_status_created ON request_summaries (response_status, created_at);
CREATE INDEX ix_request_summaries_created ON request_summaries (created_at);
