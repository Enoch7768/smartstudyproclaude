<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

T::group('Database migration: retire PayPal without losing payment history');
T::fresh();

$legacyPath = T::$tmp . '/legacy-payments.sqlite';
$legacy = new Database($legacyPath);
$pdo = $legacy->pdo();
$pdo->exec(<<<'SQL'
CREATE TABLE schema_migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL);
CREATE TABLE users (id INTEGER PRIMARY KEY);
CREATE TABLE orders (id INTEGER PRIMARY KEY);
CREATE TABLE order_items (id INTEGER PRIMARY KEY);
CREATE TABLE course_pricing (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_id INTEGER NOT NULL,
    price_minor INTEGER NOT NULL,
    currency TEXT NOT NULL,
    sale_price_minor INTEGER,
    valid_from TEXT,
    valid_until TEXT,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT,
    updated_at TEXT
);
CREATE TABLE course_progress (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL UNIQUE,
    completed_lessons INTEGER NOT NULL DEFAULT 0,
    total_lessons INTEGER NOT NULL DEFAULT 0,
    progress_percent INTEGER NOT NULL DEFAULT 0,
    last_lesson_id INTEGER,
    last_accessed_at TEXT,
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE TABLE payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    provider TEXT NOT NULL CHECK (provider IN ('paypal', 'dpo', 'demo', 'free')),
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
CREATE INDEX ix_payments_order_status ON payments (order_id, status);
CREATE INDEX ix_payments_provider_ref ON payments (provider, provider_reference);
CREATE TABLE payment_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    payment_id INTEGER REFERENCES payments (id) ON DELETE SET NULL,
    provider TEXT NOT NULL,
    provider_event_id TEXT NOT NULL,
    event_type TEXT NOT NULL,
    processing_status TEXT NOT NULL,
    received_at TEXT NOT NULL DEFAULT (datetime('now')),
    processed_at TEXT,
    UNIQUE (provider, provider_event_id)
);
CREATE TABLE reimbursements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    public_id TEXT NOT NULL UNIQUE,
    order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    order_item_id INTEGER REFERENCES order_items (id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    payment_id INTEGER REFERENCES payments (id) ON DELETE SET NULL,
    amount_minor INTEGER NOT NULL CHECK (amount_minor > 0),
    currency TEXT NOT NULL,
    reason TEXT,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected', 'completed')),
    reviewed_at TEXT,
    completed_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_reimbursements_order ON reimbursements (order_id, status);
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
SQL);

$pdo->exec("INSERT INTO users (id) VALUES (1)");
$pdo->exec("INSERT INTO orders (id) VALUES (1)");
$pdo->exec("INSERT INTO order_items (id) VALUES (1)");
$pdo->exec("INSERT INTO course_pricing (course_id, price_minor, currency) VALUES (1, 25000, 'UGX')");
$pdo->exec("INSERT INTO course_progress (enrollment_id) VALUES (1)");
$pdo->exec(<<<'SQL'
INSERT INTO payments (id, public_id, order_id, provider, provider_reference, transaction_reference, amount_minor, currency, status, idempotency_key, created_at, updated_at)
VALUES
    (1, 'pay-old-pending', 1, 'paypal', 'old-pending-ref', NULL, 25000, 'UGX', 'pending', 'legacy-key-1', '2025-01-01', '2025-01-01'),
    (2, 'pay-old-success', 1, 'paypal', 'old-success-ref', 'old-approval', 25000, 'UGX', 'successful', 'legacy-key-2', '2025-01-02', '2025-01-02'),
    (3, 'pay-dpo-pending', 1, 'dpo', 'dpo-token', NULL, 25000, 'UGX', 'pending', 'dpo-key-1', '2025-01-03', '2025-01-03');
INSERT INTO payment_events (id, payment_id, provider, provider_event_id, event_type, processing_status)
VALUES (1, 1, 'paypal', 'old-event-1', 'PAYMENT.PENDING', 'processed');
INSERT INTO reimbursements (id, public_id, order_id, order_item_id, user_id, payment_id, amount_minor, currency, reason, status, completed_at)
VALUES
    (1, 'reimburse-old-approved', 1, 1, 1, 2, 5000, 'UGX', 'Historical payment adjustment', 'approved', NULL),
    (2, 'reimburse-old-completed', 1, 1, 1, 2, 7000, 'UGX', 'Legacy completed without payout proof', 'completed', '2025-01-04');
INSERT INTO payment_reconciliation_locks (payment_id, next_attempt_at, attempts, updated_at)
VALUES (1, '2025-01-01', 2, '2025-01-01'), (3, '2025-01-03', 1, '2025-01-03');
SQL);

for ($version = 1; $version <= 36; $version++) {
    $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)')->execute([sprintf('%03d_%s', $version, 'legacy'), '2025-01-01']);
}
$pdo->exec("DELETE FROM schema_migrations");
for ($version = 1; $version <= 36; $version++) {
    $name = sprintf('%03d', $version);
    $files = glob(BASE_PATH . '/database/migrations/' . $name . '_*.sql') ?: [];
    if ($files) {
        $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)')->execute([basename($files[0], '.sql'), '2025-01-01']);
    }
}
foreach (['039_pending_email_registrations', '040_move_legacy_unverified_users'] as $version) {
    $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)')->execute([$version, '2025-01-01']);
}

$applied = (new Migrator($legacy, BASE_PATH . '/database/migrations'))->run();
T::eq($applied, ['037_retire_legacy_paypal_payments', '038_require_reimbursement_payout_evidence', '041_add_course_delivery_fee', '042_add_live_session_course_progress', '043_add_shared_component_revisions'], 'forward migrations apply to an already-installed schema');
T::eq((int) $legacy->value('SELECT delivery_fee_minor FROM course_pricing LIMIT 1'), 0, 'existing course pricing receives a zero delivery fee without changing historical prices');
T::eq((int) $legacy->value('SELECT total_sessions FROM course_progress LIMIT 1'), 0, 'existing course progress receives zero session counters without changing lesson progress');
T::eq((int) $legacy->value("SELECT COUNT(*) FROM payments WHERE provider = 'paypal'"), 0, 'retired PayPal provider value is removed from payment rows');
T::eq((int) $legacy->value("SELECT COUNT(*) FROM payments WHERE provider = 'legacy_paypal'"), 2, 'historical PayPal payment records are retained under a non-processable legacy provider');
T::eq($legacy->value('SELECT status FROM payments WHERE id = 1'), 'failed', 'unresolved legacy PayPal payment is closed so it cannot block a new DPO attempt');
T::eq($legacy->value('SELECT failure_reason FROM payments WHERE id = 1'), 'provider_retired_paypal', 'closed legacy payment explains why it was retired');
T::eq($legacy->value('SELECT status FROM payments WHERE id = 2'), 'successful', 'historical successful PayPal payment status is preserved');
T::eq($legacy->value('SELECT transaction_reference FROM payments WHERE id = 2'), 'old-approval', 'historical transaction references are preserved');
T::eq($legacy->value('SELECT status FROM payments WHERE id = 3'), 'pending', 'active DPO payment state is preserved');
T::eq($legacy->value('SELECT provider FROM payment_events WHERE id = 1'), 'legacy_paypal', 'historical payment events are retained and labelled as legacy');
T::eq((int) $legacy->value('SELECT payment_id FROM reimbursements WHERE id = 1'), 2, 'reimbursement payment links survive the table rebuild');
T::eq($legacy->value('SELECT status FROM reimbursements WHERE id = 2'), 'approved', 'legacy completed reimbursements without evidence return to approved for verification');
T::eq($legacy->value('SELECT payout_reference FROM reimbursements WHERE id = 2'), null, 'legacy completion is not assigned invented payout evidence');
T::contains($legacy->value('SELECT payout_note FROM reimbursements WHERE id = 2'), 'Legacy completion had no recorded payout evidence', 'legacy records explain why manual verification is required');
T::eq($legacy->all('PRAGMA foreign_key_check'), [], 'reimbursement payout migration preserves valid foreign keys');
T::eq((int) $legacy->value('SELECT COUNT(*) FROM payment_reconciliation_locks'), 1, 'only actionable payment reconciliation locks remain');
T::eq((int) $legacy->value('SELECT payment_id FROM payment_reconciliation_locks LIMIT 1'), 3, 'DPO reconciliation lock is preserved');
T::eq($legacy->all('PRAGMA foreign_key_check'), [], 'all rebuilt payment foreign keys remain valid');
T::ok((bool) $legacy->value("SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = 'ix_payments_order_status'"), 'payment query indexes are recreated');
T::ok((bool) $legacy->value("SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = 'ix_payment_reconciliation_due'"), 'reconciliation indexes are recreated');
