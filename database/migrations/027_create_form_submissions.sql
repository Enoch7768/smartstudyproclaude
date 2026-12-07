CREATE TABLE form_submissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES pages (id) ON DELETE CASCADE,
    node_id TEXT NOT NULL,
    fields_json TEXT NOT NULL,
    ip_hash TEXT NOT NULL,
    user_agent TEXT,
    read_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_form_submissions_created ON form_submissions (created_at DESC);
CREATE INDEX ix_form_submissions_page_node ON form_submissions (page_id, node_id, created_at DESC);
