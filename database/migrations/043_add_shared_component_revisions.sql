CREATE TABLE page_builder_component_revisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    component_id INTEGER NOT NULL,
    revision_number INTEGER NOT NULL CHECK (revision_number >= 1),
    name TEXT NOT NULL,
    component_json TEXT NOT NULL,
    checksum TEXT NOT NULL,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL,
    UNIQUE (component_id, revision_number)
);

CREATE INDEX ix_page_builder_component_revisions_component ON page_builder_component_revisions (component_id, revision_number DESC);
