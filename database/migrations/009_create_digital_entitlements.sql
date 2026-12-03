CREATE TABLE digital_entitlements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products (id) ON DELETE RESTRICT,
    order_item_id INTEGER NOT NULL REFERENCES order_items (id) ON DELETE RESTRICT,
    access_type TEXT NOT NULL CHECK (access_type IN ('read', 'download')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'revoked', 'expired')),
    granted_at TEXT NOT NULL DEFAULT (datetime('now')),
    expires_at TEXT,
    revoked_at TEXT
);
CREATE UNIQUE INDEX ux_entitlements_active ON digital_entitlements (user_id, product_id, access_type) WHERE status = 'active';
CREATE UNIQUE INDEX ux_entitlements_order_item ON digital_entitlements (order_item_id, access_type);
CREATE INDEX ix_entitlements_user ON digital_entitlements (user_id, status);
