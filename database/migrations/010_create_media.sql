CREATE TABLE media_files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    original_name TEXT NOT NULL,
    stored_name TEXT NOT NULL UNIQUE,
    storage_path TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    extension TEXT NOT NULL,
    size_bytes INTEGER NOT NULL,
    media_category TEXT NOT NULL CHECK (media_category IN ('images', 'documents', 'videos', 'audio')),
    visibility TEXT NOT NULL CHECK (visibility IN ('public', 'private')),
    alt_text TEXT,
    uploaded_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_media_category_visibility ON media_files (media_category, visibility);
