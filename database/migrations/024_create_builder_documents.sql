CREATE TABLE page_builder_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL UNIQUE REFERENCES pages (id) ON DELETE CASCADE,
    schema_version INTEGER NOT NULL DEFAULT 1 CHECK (schema_version = 1),
    revision INTEGER NOT NULL DEFAULT 1 CHECK (revision > 0),
    document_json TEXT NOT NULL,
    checksum TEXT NOT NULL,
    created_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    updated_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_page_builder_documents_updated ON page_builder_documents (updated_at);

CREATE TABLE page_builder_revisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES pages (id) ON DELETE CASCADE,
    revision_number INTEGER NOT NULL CHECK (revision_number > 0),
    schema_version INTEGER NOT NULL DEFAULT 1 CHECK (schema_version = 1),
    document_json TEXT NOT NULL,
    checksum TEXT NOT NULL,
    created_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (page_id, revision_number)
);
CREATE INDEX ix_page_builder_revisions_page_revision ON page_builder_revisions (page_id, revision_number DESC);

CREATE TABLE site_builder_theme (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    revision INTEGER NOT NULL DEFAULT 1 CHECK (revision > 0),
    tokens_json TEXT NOT NULL,
    updated_by INTEGER REFERENCES users (id) ON DELETE SET NULL,
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO site_builder_theme (id, revision, tokens_json, updated_at)
VALUES (1, 1, '{"color.brand":"#0C086B","color.accent":"#E66A00","color.text":"#172033","color.muted":"#64748B","color.surface":"#FFFFFF","color.surfaceAlt":"#F5F7FB","color.border":"#D8DEE9","font.body":"Plus Jakarta Sans","font.heading":"Outfit","radius.small":"6px","radius.medium":"12px","radius.large":"20px","space.section":"72px"}', datetime('now'));
