CREATE TABLE reimbursements_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    order_item_id INTEGER REFERENCES order_items (id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    payment_id INTEGER REFERENCES payments (id) ON DELETE SET NULL,
    amount_minor INTEGER NOT NULL CHECK (amount_minor > 0),
    currency TEXT NOT NULL,
    reason TEXT,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected', 'paid')),
    reviewed_at TEXT,
    completed_at TEXT,
    payout_method TEXT CHECK (payout_method IS NULL OR payout_method IN ('dpo', 'bank_transfer', 'mobile_money', 'other')),
    payout_reference TEXT,
    payout_note TEXT,
    paid_at TEXT,
    paid_by_user_id INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO reimbursements_new (
    id, public_id, order_id, order_item_id, user_id, payment_id, amount_minor, currency,
    reason, status, reviewed_at, completed_at, payout_method, payout_reference,
    payout_note, paid_at, paid_by_user_id, created_at, updated_at
)
SELECT
    id, public_id, order_id, order_item_id, user_id, payment_id, amount_minor, currency,
    reason,
    CASE WHEN status = 'completed' THEN 'approved' ELSE status END,
    CASE WHEN status = 'completed' THEN COALESCE(reviewed_at, completed_at) ELSE reviewed_at END,
    NULL, NULL, NULL,
    CASE WHEN status = 'completed' THEN 'Legacy completion had no recorded payout evidence; verify payment before marking paid.' ELSE NULL END,
    NULL, NULL, created_at, updated_at
FROM reimbursements;

DROP TABLE reimbursements;
ALTER TABLE reimbursements_new RENAME TO reimbursements;
CREATE INDEX ix_reimbursements_order ON reimbursements (order_id, status);
