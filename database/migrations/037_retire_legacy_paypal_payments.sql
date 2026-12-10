CREATE TABLE payments_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    provider TEXT NOT NULL CHECK (provider IN ('dpo', 'demo', 'free', 'legacy_paypal')),
    provider_reference TEXT,
    transaction_reference TEXT,
    amount_minor INTEGER NOT NULL CHECK (amount_minor >= 0),
    currency TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'initiated' CHECK (status IN ('initiated', 'pending', 'successful', 'failed', 'cancelled', 'refunded', 'partially_refunded')),
    idempotency_key TEXT NOT NULL UNIQUE,
    verified_at TEXT,
    failure_reason TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO payments_new (
    id, public_id, order_id, provider, provider_reference, transaction_reference,
    amount_minor, currency, status, idempotency_key, verified_at, failure_reason,
    created_at, updated_at
)
SELECT
    id, public_id, order_id,
    CASE WHEN provider = 'paypal' THEN 'legacy_paypal' ELSE provider END,
    provider_reference, transaction_reference, amount_minor, currency,
    CASE WHEN provider = 'paypal' AND status IN ('initiated', 'pending') THEN 'failed' ELSE status END,
    idempotency_key, verified_at,
    CASE
        WHEN provider = 'paypal' AND status IN ('initiated', 'pending')
            THEN COALESCE(failure_reason, 'provider_retired_paypal')
        ELSE failure_reason
    END,
    created_at, updated_at
FROM payments;

CREATE TABLE payment_events_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    payment_id INTEGER REFERENCES payments_new (id) ON DELETE SET NULL,
    provider TEXT NOT NULL,
    provider_event_id TEXT NOT NULL,
    event_type TEXT NOT NULL,
    processing_status TEXT NOT NULL,
    received_at TEXT NOT NULL DEFAULT (datetime('now')),
    processed_at TEXT,
    UNIQUE (provider, provider_event_id)
);

INSERT INTO payment_events_new (
    id, payment_id, provider, provider_event_id, event_type,
    processing_status, received_at, processed_at
)
SELECT
    id, payment_id,
    CASE WHEN provider = 'paypal' THEN 'legacy_paypal' ELSE provider END,
    provider_event_id, event_type, processing_status, received_at, processed_at
FROM payment_events;

CREATE TABLE reimbursements_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    order_item_id INTEGER REFERENCES order_items (id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    payment_id INTEGER REFERENCES payments_new (id) ON DELETE SET NULL,
    amount_minor INTEGER NOT NULL CHECK (amount_minor > 0),
    currency TEXT NOT NULL,
    reason TEXT,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected', 'completed')),
    reviewed_at TEXT,
    completed_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO reimbursements_new (
    id, public_id, order_id, order_item_id, user_id, payment_id,
    amount_minor, currency, reason, status, reviewed_at, completed_at,
    created_at, updated_at
)
SELECT
    id, public_id, order_id, order_item_id, user_id, payment_id,
    amount_minor, currency, reason, status, reviewed_at, completed_at,
    created_at, updated_at
FROM reimbursements;

CREATE TABLE payment_reconciliation_locks_new (
    payment_id INTEGER PRIMARY KEY REFERENCES payments_new (id) ON DELETE CASCADE,
    worker_id TEXT,
    locked_until TEXT,
    next_attempt_at TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_attempt_at TEXT,
    last_error TEXT,
    updated_at TEXT NOT NULL
);

INSERT INTO payment_reconciliation_locks_new (
    payment_id, worker_id, locked_until, next_attempt_at, attempts,
    last_attempt_at, last_error, updated_at
)
SELECT
    l.payment_id, l.worker_id, l.locked_until, l.next_attempt_at, l.attempts,
    l.last_attempt_at, l.last_error, l.updated_at
FROM payment_reconciliation_locks l
JOIN payments_new p ON p.id = l.payment_id
WHERE p.status IN ('initiated', 'pending');

DROP TABLE payment_reconciliation_locks;
DROP TABLE payment_events;
DROP TABLE reimbursements;
DROP TABLE payments;

ALTER TABLE payments_new RENAME TO payments;
ALTER TABLE payment_events_new RENAME TO payment_events;
ALTER TABLE reimbursements_new RENAME TO reimbursements;
ALTER TABLE payment_reconciliation_locks_new RENAME TO payment_reconciliation_locks;

CREATE INDEX ix_payments_order_status ON payments (order_id, status);
CREATE INDEX ix_payments_provider_ref ON payments (provider, provider_reference);
CREATE INDEX ix_reimbursements_order ON reimbursements (order_id, status);
CREATE INDEX ix_payment_reconciliation_due ON payment_reconciliation_locks (next_attempt_at, locked_until);
