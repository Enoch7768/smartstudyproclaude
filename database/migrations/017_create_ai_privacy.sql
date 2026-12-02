CREATE TABLE ai_user_settings (
    user_id INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
    personalization_enabled INTEGER NOT NULL DEFAULT 0 CHECK (personalization_enabled IN (0, 1)),
    memory_enabled INTEGER NOT NULL DEFAULT 0 CHECK (memory_enabled IN (0, 1)),
    consent_version INTEGER NOT NULL DEFAULT 1,
    consented_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE ai_user_memories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    memory_type TEXT NOT NULL CHECK (memory_type IN ('learning_preference', 'learning_goal', 'current_focus')),
    memory_text TEXT NOT NULL CHECK (length(memory_text) BETWEEN 3 AND 240),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_ai_user_memories_user ON ai_user_memories (user_id, updated_at DESC);
