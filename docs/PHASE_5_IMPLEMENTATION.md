# SmartStudyPro — Phase 5: CMS and Commerce Quality

**Status:** Started — baseline audit and implementation sequencing  
**Branch:** `main`  
**Started:** 11 December 2026

## Objective

Bring the existing SmartStudyPro CMS and commerce workflows to a dependable, polished publishing and shopping experience. Build on the current visual builder and commerce services; do not create a second CMS, a parallel storefront, or a second payment implementation.

Preserve the SmartStudyPro identity, PHP 8.2+/SQLite architecture, one-administrator model, existing course and product behavior, and all Phase 1–4 integrity guarantees.

## Baseline confirmed on main

### CMS and visual builder

- Legacy CMS pages and the visual document builder coexist, with an explicit legacy-import path.
- Builder documents are schema-validated, size-bounded and revisioned.
- Saves use optimistic revision checks to prevent silent overwrites.
- The renderer supports controlled native nodes, legacy CMS blocks, navigation, forms, course/product collections, and global site header/footer documents.
- Published pages use generated artifacts when they have no live bindings; pages with dynamic collections, navigation, forms, reusable content or site actions retain live rendering.
- Theme tokens, responsive breakpoints, media selection, page revisions and storefront layout controls already exist.
- The builder's current implementation is substantial. Phase 5 must improve and complete it rather than replace its data model or regress legacy pages.

### Commerce

- Cart lines are re-resolved against current product/course state and pricing.
- Checkout snapshots order data inside a database transaction.
- Physical inventory is reserved transactionally; course seats use expiring enrollment reservations.
- Existing Phase 2 payment/reconciliation, shipment and reimbursement integrity must remain intact.
- Product access distinguishes digital read/download and physical fulfillment.

## Workstreams and order

### 5.1 Builder and publishing integrity

**Fixes verified on main:** publishing now reads the current page metadata and visual document within the same immediate transaction that creates the published revision. It rejects mismatched page identity and revalidates the document before artifact generation. Regression coverage verifies the published snapshot is bound to the correct page and contains the current saved document revision.

**Fix verified on main:** sections without an explicit semantic tag now render with the safe `section` default without reading a missing property. This removes the PHP warnings observed during builder regression rendering; a focused test captures PHP warnings while rendering the default document.

1. Audit document schema, nested node validation, CSS and URL allowlists, renderer escaping, media references, revision restore, and publication artifact lifecycle.
2. Fix concrete defects with focused regression coverage; preserve the existing editor document format.
3. Verify save conflicts, unsaved-change protection, autosave recovery, undo/redo, revision restoration and publish sequencing.
4. Ensure preview and published output use the same rendering rules, while draft preview remains isolated from public publication.
5. Preserve desktop/tablet/mobile style overrides and actual viewport preview behavior.

### 5.2 Visual editing quality

**Fix verified on main:** canvas resize handles, free dragging/reordering and slide-grid placement now capture the active pointer. Releasing the pointer outside the original element or iframe no longer leaves an editor gesture stuck. Regression checks cover the pointer-capture hooks. Browser-level pointer and touch testing remains a release gate.

1. Review element insertion, selection, nesting, reorder, free positioning, resizing, alignment, spacing, layers and keyboard operation.
2. Improve authoring controls so routine layout work is visual and does not require users to edit raw CSS-like properties.
3. Keep text, image, gallery and video workflows coherent with the existing media library and safety checks.
4. Preserve global header/footer and site theme editing.
5. Keep the editor responsive and usable on the user's Windows desktop as well as tablet and phone layouts.

### 5.3 Storefront and catalogue

1. Audit storefront copy/layout controls and their preview behavior.
2. Verify catalogue, course detail and product detail layout settings cannot hide required purchase/enrollment actions.
**Fix verified on main:** removing a digital product file is now transactional and protects the last file required by a published read/download option, active unexpired entitlements, and non-cancelled orders. Admins can replace files first and then remove redundant originals; archiving a product does not invalidate existing buyers' access. Regression coverage verifies both blocked deletion and replacement-file continuity.

**Fix verified on main:** removing a digital product file is now transactional and protects the last file required by a published read/download option, active unexpired entitlements, and non-cancelled orders. Admins can add replacement files before removing redundant originals; archiving a product does not invalidate existing buyers' access. Regression coverage verifies blocked deletion and continued read/download access through replacements.

3. Confirm live prices, stock, delivery, digital entitlements, course availability and permissions always come from trusted server-side data.
**Fix verified on main:** course detail data now calculates remaining places from active/completed enrollments and unexpired held checkout reservations. The course page displays remaining places (or fully booked) and suppresses the add-to-cart/enrol action when capacity is exhausted; checkout and database capacity enforcement remain authoritative for concurrent requests. Regression coverage verifies both enrolled and held-seat availability.

**Fix verified on main:** product status transitions now run in one immediate transaction. Publishing re-reads the current product and revalidates its description, pricing, inventory and digital-file requirements before setting it live, preventing an admin edit from invalidating the publish checks between validation and status update. A failed validation leaves the product in draft.

**Fix verified on main:** product deletion now runs transactionally with its order check. Purchased products remain protected, while deleting an unpurchased product also removes its stale cart lines. This prevents a checkout racing product deletion from creating an order for a missing product.

4. Improve empty, unavailable, out-of-stock, owned and error states without changing product policy.

### 5.4 Cart, order and inventory reliability

**First fix applied:** checkout now re-reads the cart inside the SQLite `BEGIN IMMEDIATE` transaction, verifies the cart still belongs to the authenticated buyer and is active, and recalculates current lines/prices before creating order snapshots. The final cart conversion is conditional on the same owner and active state. This closes the stale-cart/double-submit window where two requests could both carry a pre-transaction cart snapshot. A replay regression assertion was added to `tests/cases/03_commerce.php`; full CI verification is pending.

**Fixes verified on main:** cart creation now rechecks for an active cart inside a write transaction, preventing parallel first requests from creating multiple active carts. Cart item additions now revalidate availability and currency and serialize duplicate-line lookup plus insert/update in one transaction; this also protects course lines where SQLite's ordinary unique constraint does not treat `NULL` access types as equal. Guest-to-account cart merging is transactional, combines duplicate physical-product quantities (bounded by the cart quantity cap), keeps course/digital lines single-quantity, and closes the guest cart only after transfer. Regression coverage verifies all three paths.

**Additional fix verified on main:** cart quantity updates and removals now re-check the active cart and mutate its line inside a write transaction. Updates re-resolve current product availability/stock before applying quantity changes, and both actions refresh the cart timestamp. Regression coverage verifies the update and removal paths.

**Additional fixes verified on main:** active read/download prices for a digital product must use one currency. A conflicting price update is rejected within the transaction without deactivating the current price. Guest-to-account cart merging now checks the resolved currencies on both carts before transferring lines; when the carts have incompatible or internally mixed currencies, the guest cart and its items remain intact instead of creating a mixed-currency account cart. Regression coverage verifies preservation of both carts. Latest CI passed **1,575 assertions, 0 failures**.

1. Audit guest-to-account cart merge, duplicate line handling, stale carts, price changes, stock changes and course-seat reservations.
2. Ensure checkout is idempotent under refresh/double-submit and cannot create duplicate orders or double-reserve stock/seats.
3. Verify abandoned/expired orders release reservations exactly once.
4. Keep inventory movement records consistent with reservation, release and sale transitions.
5. Preserve currency consistency, server-side price calculation, private digital delivery and ownership checks.

### 5.5 Integration and release checks

1. Re-run relevant existing tests and the full custom PHP test suite; do not add the retired CMS browser-acceptance suite.
2. Verify PHP lint, JavaScript syntax, fresh database migration/provisioning and built-in-server smoke tests.
3. Keep live payment provider verification separate from deterministic regression tests.
4. Record browser/device and assistive-technology checks as release gates unless actually performed.

## Non-goals

- Replacing the current CMS or builder.
- Rebuilding payments or changing provider integrations already hardened in Phase 2.
- Introducing Composer/npm/CDN dependencies, frontend frameworks, daemons or a build step.
- Adding multi-role administration.
- Reintroducing the retired CMS acceptance tests.
- Changing SmartStudyPro branding or redesigning unrelated student/admin surfaces.

## Definition of done

- The existing builder safely supports its documented document model and publishing workflow.
- Preview, draft and published output remain consistent and isolated.
- Editing workflows are visual, responsive, accessible and recoverable.
- Storefront controls affect presentation only and cannot weaken commerce rules.
- Cart/order/inventory transitions remain atomic, idempotent and recoverable.
- Focused regression tests and the full suite pass.
- Changelog and implementation notes reflect verified changes only.
- External browser/provider/deployment checks are clearly distinguished from automated results.
