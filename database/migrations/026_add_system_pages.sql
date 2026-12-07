ALTER TABLE pages ADD COLUMN is_system INTEGER NOT NULL DEFAULT 0 CHECK (is_system IN (0, 1));
CREATE INDEX ix_pages_system_status ON pages (is_system, status);
