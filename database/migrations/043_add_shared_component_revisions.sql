ALTER TABLE page_builder_components ADD COLUMN revision INTEGER NOT NULL DEFAULT 1 CHECK (revision >= 1);

CREATE TABLE page_builder_component_revisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    component_id INTEGER NOT NULL REFERENCES page_builder_components(id) ON DELETE CASCADE,
    revision_number INTEGER NOT NULL CHECK (revision_number >= 1),
    name TEXT NOT NULL,
    component_json TEXT NOT NULL,
    checksum TEXT NOT NULL,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL,
    UNIQUE (component_id, revision_number)
);

INSERT INTO page_builder_component_revisions (component_id, revision_number, name, component_json, checksum, created_by, created_at)
SELECT id, 1, name, component_json, checksum, created_by, created_at FROM page_builder_components;
