ALTER TABLE pages ADD COLUMN draft_history_position INTEGER NOT NULL DEFAULT 0;
CREATE TABLE page_draft_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES pages (id) ON DELETE CASCADE,
    position INTEGER NOT NULL,
    snapshot_json TEXT NOT NULL,
    created_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (page_id, position)
);
CREATE INDEX ix_page_draft_history_page_position ON page_draft_history (page_id, position);
