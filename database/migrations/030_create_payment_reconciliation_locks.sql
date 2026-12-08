CREATE TABLE payment_reconciliation_locks (
    payment_id INTEGER PRIMARY KEY REFERENCES payments (id) ON DELETE CASCADE,
    worker_id TEXT,
    locked_until TEXT,
    next_attempt_at TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_attempt_at TEXT,
    last_error TEXT,
    updated_at TEXT NOT NULL
);
CREATE INDEX ix_payment_reconciliation_due ON payment_reconciliation_locks (next_attempt_at, locked_until);
