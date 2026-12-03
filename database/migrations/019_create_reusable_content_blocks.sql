CREATE TABLE reusable_content_blocks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL CHECK (length(name) BETWEEN 2 AND 100),
    block_type TEXT NOT NULL,
    content_json TEXT NOT NULL,
    created_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    updated_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_reusable_content_blocks_type ON reusable_content_blocks (block_type, name);
ALTER TABLE page_blocks ADD COLUMN reusable_block_id INTEGER REFERENCES reusable_content_blocks (id) ON DELETE SET NULL;
CREATE INDEX ix_page_blocks_reusable ON page_blocks (reusable_block_id);
