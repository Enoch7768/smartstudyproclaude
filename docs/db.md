# SmartStudyPro — Database Design Specification

**File:** `docs/DATABASE.md`  
**Version:** 1.0  
**Status:** Proposed Database Specification  
**Database:** SQLite  
**Access layer:** PHP PDO  
**Product:** SmartStudyPro  
**Related documents:** PRD.md, TRD.md, APP_FLOW.md, UI_UX_DESIGN_BRIEF.md

---

> **Implementation note (7 December 2026):** This is the original database design specification. The executable source of truth is the ordered SQL migration set in `database/migrations/` (currently migrations 001–026). Where this proposal differs from those migrations, the migrations and current application queries take precedence.

## 1. Purpose

This document defines the database structure and data-management rules for SmartStudyPro.

It establishes:

- Database tables and their responsibilities.
- Relationships between entities.
- Primary and foreign keys.
- Data types and constraints.
- Indexing strategy.
- Data integrity requirements.
- Payment and order records.
- Course enrollment and learning progress.
- Digital product access.
- Physical inventory and fulfillment.
- CMS and page-builder storage.
- AI usage tracking.
- Notifications and audit records.
- Security, backup and migration requirements.

The database must support the complete platform without introducing unnecessary complexity.

## 2. Database Principles

### 2.1 Technology

- SQLite as the relational database.
- PDO for database access.
- Prepared statements for all user-controlled values.
- Foreign-key enforcement.
- Explicit database migrations.
- Transactions for multi-step operations.
- UTC timestamps stored consistently.
- Monetary values stored as integer minor units.

### 2.2 General conventions

| Convention | Standard |
|---|---|
| Table names | `snake_case`, plural where appropriate |
| Column names | `snake_case` |
| Primary key | `id` |
| Foreign keys | `{entity}_id` |
| Timestamps | `created_at`, `updated_at` |
| Boolean values | Integer `0` or `1` |
| Currency | ISO currency code |
| Monetary values | Integer minor units |
| JSON data | Valid JSON text |
| Deletion | Explicit deletion or soft deletion according to entity requirements |

Use integer IDs for internal relational references. Use separate public identifiers where exposing sequential database IDs would be undesirable.

### 2.3 Common timestamps

Where applicable:

- `created_at`: Record creation time.
- `updated_at`: Last modification time.
- `deleted_at`: Soft deletion timestamp, only for entities that require recoverability.

Store timestamps in a consistent UTC format. Convert to the configured application timezone, `Africa/Kampala`, for presentation.

## 3. Database Configuration

Recommended SQLite connection configuration:

- Enable foreign keys.
- Set a reasonable busy timeout.
- Use WAL mode where appropriate.
- Use parameterized queries.
- Use explicit transactions.
- Configure appropriate synchronous settings based on deployment requirements.

Foreign-key enforcement must be enabled for every database connection.

WAL mode should only be used where the deployment filesystem supports SQLite's locking and shared-memory requirements.

## 4. Entity Relationship Overview

The major relationships are:

```text
users
 ├── addresses
 ├── sessions
 ├── enrollments
 │    ├── course_progress
 │    ├── lesson_progress
 │    ├── bookmarks
 │    ├── assessment_attempts
 │    └── certificates
 ├── carts
 ├── orders
 │    ├── order_items
 │    ├── payments
 │    └── reimbursements
 ├── notifications
 ├── ai_conversations
 │    └── ai_messages
 └── activity_logs

courses
 ├── course_sections
 │    └── lessons
 ├── assessments
 ├── enrollments
 └── live_sessions

products
 ├── product_files
 ├── inventory_movements
 └── order_items

pages
 ├── page_revisions
 └── page_blocks

media_files
 └── referenced by pages, courses and products
```

This is a conceptual overview. The detailed definitions below are authoritative.

## 5. Core Tables

### 5.1 `users`

Stores customer, student and administrator accounts.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| name | TEXT | Not null |
| email | TEXT | Unique, not null |
| password_hash | TEXT | Not null |
| phone | TEXT | Nullable |
| status | TEXT | Not null, default `active` |
| email_verified_at | TEXT | Nullable |
| last_login_at | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Allowed account statuses:

- `active`
- `suspended`
- `pending_verification`
- `deactivated`

The initial platform uses one administrator account with all administrative permissions. Do not introduce a complex multi-role administrator hierarchy.

Developer diagnostics access must be separately restricted.

### 5.2 `user_profiles`

Stores optional profile information.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | Unique FK to users |
| avatar_media_id | INTEGER | Nullable FK to media_files |
| bio | TEXT | Nullable |
| country | TEXT | Nullable |
| preferred_language | TEXT | Default `en` |
| timezone | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 5.3 `user_addresses`

Stores delivery and billing addresses.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| address_type | TEXT | Not null |
| recipient_name | TEXT | Not null |
| phone | TEXT | Not null |
| address_line_1 | TEXT | Not null |
| address_line_2 | TEXT | Nullable |
| city | TEXT | Not null |
| region | TEXT | Nullable |
| postal_code | TEXT | Nullable |
| country | TEXT | Not null |
| is_default | INTEGER | Default 0 |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Address types: `billing`, `shipping`.

Orders must retain a snapshot of the delivery address at checkout so that subsequent address changes do not rewrite historical orders.

## 6. Authentication and Security Tables

### 6.1 `user_sessions`

Stores application sessions where database-backed session management is used.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| session_token_hash | TEXT | Unique, not null |
| expires_at | TEXT | Not null |
| last_activity_at | TEXT | Not null |
| created_at | TEXT | Not null |

Never store raw session tokens.

### 6.2 `password_resets`

Stores password-reset token metadata.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| token_hash | TEXT | Unique, not null |
| expires_at | TEXT | Not null |
| used_at | TEXT | Nullable |
| created_at | TEXT | Not null |

### 6.3 `email_verification_tokens`

Stores email-verification token metadata.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| token_hash | TEXT | Unique, not null |
| expires_at | TEXT | Not null |
| verified_at | TEXT | Nullable |
| created_at | TEXT | Not null |

Authentication tokens must be generated securely, hashed before storage and expired appropriately.

## 7. Course Management

### 7.1 `courses`

Stores course information.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| title | TEXT | Not null |
| slug | TEXT | Unique, not null |
| short_description | TEXT | Nullable |
| description | TEXT | Nullable |
| learning_outcomes | TEXT | Nullable |
| requirements | TEXT | Nullable |
| cover_media_id | INTEGER | Nullable FK to media_files |
| course_level | TEXT | Nullable |
| delivery_type | TEXT | Not null |
| status | TEXT | Not null |
| duration_minutes | INTEGER | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |
| published_at | TEXT | Nullable |

Delivery types:

- `app`
- `live_online`
- `physical`
- `hybrid`

Statuses:

- `draft`
- `published`
- `archived`

Course descriptions and other structured content should be validated before publication.

### 7.2 `course_sections`

Groups lessons into curriculum sections.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| course_id | INTEGER | FK to courses |
| title | TEXT | Not null |
| description | TEXT | Nullable |
| position | INTEGER | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 7.3 `lessons`

Stores individual learning units.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| section_id | INTEGER | FK to course_sections |
| title | TEXT | Not null |
| slug | TEXT | Not null |
| content_type | TEXT | Not null |
| content | TEXT | Nullable |
| media_id | INTEGER | Nullable FK to media_files |
| duration_minutes | INTEGER | Nullable |
| position | INTEGER | Not null |
| is_preview | INTEGER | Default 0 |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Content types:

- `text`
- `video`
- `document`
- `image`
- `audio`
- `resource`
- `assessment`

Use a unique constraint on `(section_id, slug)` and an index on `(section_id, position)`.

### 7.4 `course_pricing`

Stores course pricing and availability.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| course_id | INTEGER | FK to courses |
| price_minor | INTEGER | Not null |
| currency | TEXT | Not null |
| sale_price_minor | INTEGER | Nullable |
| delivery_fee_minor | INTEGER | Not null, default 0; non-negative |
| valid_from | TEXT | Nullable |
| valid_until | TEXT | Nullable |
| is_active | INTEGER | Default 1 |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

The application must validate that prices are non-negative and that a sale price is not greater than the standard price. In-person and hybrid course delivery fees use the same currency as the active course price, are included in checkout totals, and are snapshotted on the order item.

Historical order items must retain the actual purchased price independently of future pricing changes.

### 7.5 `enrollments`

Connects students to courses.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| course_id | INTEGER | FK to courses |
| order_item_id | INTEGER | Nullable FK to order_items |
| status | TEXT | Not null |
| enrolled_at | TEXT | Not null |
| completed_at | TEXT | Nullable |
| expires_at | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Statuses:

- `active`
- `completed`
- `suspended`
- `expired`
- `cancelled`

Use a uniqueness rule that prevents duplicate active enrollments for the same user and course, while allowing the system to retain historical enrollment records.

### 7.6 `course_progress`

Stores aggregate progress for an enrollment.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| enrollment_id | INTEGER | Unique FK to enrollments |
| completed_lessons | INTEGER | Default 0 |
| total_lessons | INTEGER | Default 0 |
| progress_percent | INTEGER | Default 0 |
| completed_sessions | INTEGER | Default 0; live-only courses |
| total_sessions | INTEGER | Default 0; live-only courses |
| completed_sessions | INTEGER | Default 0; session-only courses |
| total_sessions | INTEGER | Default 0; session-only courses |
| last_lesson_id | INTEGER | Nullable FK to lessons |
| last_accessed_at | TEXT | Nullable |
| updated_at | TEXT | Not null |

Lesson-based progress must be recalculated from authoritative lesson completion records. For live-only courses, session progress is recalculated from non-cancelled session records and verified attendance. Do not trust progress percentages submitted by the browser.

### 7.7 `lesson_progress`

Tracks individual lesson completion.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| enrollment_id | INTEGER | FK to enrollments |
| lesson_id | INTEGER | FK to lessons |
| status | TEXT | Not null |
| started_at | TEXT | Nullable |
| completed_at | TEXT | Nullable |
| updated_at | TEXT | Not null |

Use a unique constraint on `(enrollment_id, lesson_id)`.

### 7.8 `bookmarks`

Stores saved lessons and learning resources.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| lesson_id | INTEGER | Nullable FK to lessons |
| product_id | INTEGER | Nullable FK to products |
| note | TEXT | Nullable |
| created_at | TEXT | Not null |

A bookmark must reference exactly one supported target. Enforce this with a database check constraint where practical.

## 8. Assessments

### 8.1 `assessments`

Stores assessment definitions.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| course_id | INTEGER | FK to courses |
| lesson_id | INTEGER | Nullable FK to lessons |
| title | TEXT | Not null |
| instructions | TEXT | Nullable |
| passing_score | INTEGER | Not null |
| time_limit_minutes | INTEGER | Nullable |
| max_attempts | INTEGER | Nullable |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 8.2 `assessment_questions`

Stores questions.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| assessment_id | INTEGER | FK to assessments |
| question_type | TEXT | Not null |
| question_text | TEXT | Not null |
| options_json | TEXT | Nullable |
| correct_answer_json | TEXT | Nullable |
| points | INTEGER | Not null |
| position | INTEGER | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Correct answers must never be exposed to students before submission.

### 8.3 `assessment_attempts`

Stores individual attempts.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| assessment_id | INTEGER | FK to assessments |
| user_id | INTEGER | FK to users |
| enrollment_id | INTEGER | Nullable FK to enrollments |
| attempt_number | INTEGER | Not null |
| score | INTEGER | Nullable |
| status | TEXT | Not null |
| started_at | TEXT | Not null |
| submitted_at | TEXT | Nullable |
| graded_at | TEXT | Nullable |

### 8.4 `assessment_answers`

Stores submitted answers.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| attempt_id | INTEGER | FK to assessment_attempts |
| question_id | INTEGER | FK to assessment_questions |
| answer_json | TEXT | Nullable |
| awarded_points | INTEGER | Nullable |
| is_correct | INTEGER | Nullable |
| feedback | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Use a unique constraint on `(attempt_id, question_id)`.

## 9. Certificates

### 9.1 `certificates`

Stores issued certificates.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| user_id | INTEGER | FK to users |
| course_id | INTEGER | FK to courses |
| enrollment_id | INTEGER | FK to enrollments |
| certificate_number | TEXT | Unique, not null |
| issued_at | TEXT | Not null |
| revoked_at | TEXT | Nullable |
| file_path | TEXT | Nullable |
| created_at | TEXT | Not null |

Certificates must be issued only after server-side completion checks.

Certificate verification should use a public identifier or certificate number without exposing private student information.

## 10. Live and Physical Learning

### 10.1 `live_sessions`

Stores scheduled learning sessions.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| course_id | INTEGER | FK to courses |
| title | TEXT | Not null |
| description | TEXT | Nullable |
| platform | TEXT | Not null |
| meeting_url | TEXT | Nullable |
| external_meeting_id | TEXT | Nullable |
| starts_at | TEXT | Not null |
| ends_at | TEXT | Not null |
| timezone | TEXT | Not null |
| capacity | INTEGER | Nullable |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Platforms may include:

- `zoom`
- `google_meet`
- `physical`
- `other`

Do not expose private meeting credentials publicly.

### 10.2 `live_session_attendees`

Stores attendee registrations.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| live_session_id | INTEGER | FK to live_sessions |
| user_id | INTEGER | FK to users |
| status | TEXT | Not null |
| registered_at | TEXT | Not null |
| attended_at | TEXT | Nullable |

Use a unique constraint on `(live_session_id, user_id)`.

Physical session location details should be stored separately or as validated structured fields, depending on the scheduling requirements.

## 11. Commerce and Products

### 11.1 `products`

Stores digital and physical products.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| name | TEXT | Not null |
| slug | TEXT | Unique, not null |
| description | TEXT | Nullable |
| product_type | TEXT | Not null |
| cover_media_id | INTEGER | Nullable FK to media_files |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |
| published_at | TEXT | Nullable |

Product types:

- `digital`
- `physical`

### 11.2 `product_pricing`

Supports separate reading and downloading prices for digital products.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| product_id | INTEGER | FK to products |
| access_type | TEXT | Not null |
| price_minor | INTEGER | Not null |
| currency | TEXT | Not null |
| is_active | INTEGER | Default 1 |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Access types:

- `standard`
- `read`
- `download`

For physical products, use `standard`.

For digital products, use `read` and/or `download` as separate purchase options where required.

Do not create duplicate active pricing options for the same product and access type.

### 11.3 `product_files`

Stores references to digital product files.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| product_id | INTEGER | FK to products |
| media_file_id | INTEGER | FK to media_files |
| access_type | TEXT | Not null |
| created_at | TEXT | Not null |

Files must be stored outside the public web root when access is restricted.

### 11.4 `product_inventory`

Stores physical product stock.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| product_id | INTEGER | Unique FK to products |
| quantity_available | INTEGER | Not null |
| quantity_reserved | INTEGER | Default 0 |
| low_stock_threshold | INTEGER | Default 0 |
| updated_at | TEXT | Not null |

Stock must never become negative. Reservations and stock changes must be transaction-controlled.

### 11.5 `inventory_movements`

Records stock changes.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| product_id | INTEGER | FK to products |
| order_id | INTEGER | Nullable FK to orders |
| movement_type | TEXT | Not null |
| quantity_change | INTEGER | Not null |
| reason | TEXT | Nullable |
| created_at | TEXT | Not null |

Movement types:

- `restock`
- `reservation`
- `sale`
- `release`
- `adjustment`
- `return`

Maintain a reliable stock audit trail.

## 12. Shopping Cart and Orders

### 12.1 `carts`

Stores active customer carts.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | Nullable FK to users |
| session_key_hash | TEXT | Nullable |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Do not store raw anonymous session identifiers.

### 12.2 `cart_items`

Stores items in carts.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| cart_id | INTEGER | FK to carts |
| item_type | TEXT | Not null |
| item_id | INTEGER | Not null |
| access_type | TEXT | Nullable |
| quantity | INTEGER | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Because `item_id` can reference different tables, validate the referenced entity in application logic. Do not treat it as a conventional foreign key.

### 12.3 `orders`

Stores customer purchases.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| order_number | TEXT | Unique, not null |
| user_id | INTEGER | FK to users |
| status | TEXT | Not null |
| currency | TEXT | Not null |
| subtotal_minor | INTEGER | Not null |
| delivery_minor | INTEGER | Default 0 |
| discount_minor | INTEGER | Default 0 |
| tax_minor | INTEGER | Default 0 |
| total_minor | INTEGER | Not null |
| billing_snapshot_json | TEXT | Nullable |
| shipping_snapshot_json | TEXT | Nullable |
| notes | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Order statuses:

- `pending`
- `awaiting_payment`
- `paid`
- `processing`
- `fulfilled`
- `cancelled`
- `failed`
- `partially_refunded`
- `refunded`

An order must preserve the original pricing, delivery and customer details used at checkout.

### 12.4 `order_items`

Stores purchased items and their historical pricing.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| order_id | INTEGER | FK to orders |
| item_type | TEXT | Not null |
| item_id | INTEGER | Not null |
| item_name_snapshot | TEXT | Not null |
| access_type | TEXT | Nullable |
| quantity | INTEGER | Not null |
| unit_price_minor | INTEGER | Not null |
| total_price_minor | INTEGER | Not null |
| currency | TEXT | Not null |
| fulfillment_status | TEXT | Not null |
| created_at | TEXT | Not null |

The item reference is polymorphic and must be validated by application logic.

Historical item names and prices must remain available even if the original product or course is later renamed or removed.

## 13. Payments and Reimbursements

### 13.1 `payments`

Stores payment attempts and provider references.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| order_id | INTEGER | FK to orders |
| provider | TEXT | Not null |
| provider_reference | TEXT | Nullable |
| transaction_reference | TEXT | Nullable |
| amount_minor | INTEGER | Not null |
| currency | TEXT | Not null |
| status | TEXT | Not null |
| idempotency_key | TEXT | Unique, not null |
| verified_at | TEXT | Nullable |
| failure_reason | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Providers:

- `dpo`

Payment statuses:

- `initiated`
- `pending`
- `successful`
- `failed`
- `cancelled`
- `refunded`
- `partially_refunded`

Never treat a browser redirect as proof of payment.

Payment success must be verified server-side using the payment provider's supported verification mechanism.

Provider callbacks must be idempotent. Duplicate callback deliveries must not create duplicate payment effects.

### 13.2 `payment_events`

Stores payment provider event metadata.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| payment_id | INTEGER | Nullable FK to payments |
| provider | TEXT | Not null |
| provider_event_id | TEXT | Not null |
| event_type | TEXT | Not null |
| processing_status | TEXT | Not null |
| received_at | TEXT | Not null |
| processed_at | TEXT | Nullable |

Use a unique constraint on `(provider, provider_event_id)`.

Do not store sensitive payment credentials or unrestricted raw provider payloads. If payload metadata is retained for diagnostics, redact secrets and personal information.

### 13.3 `reimbursements`

Stores eligible reimbursement requests.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| order_id | INTEGER | FK to orders |
| order_item_id | INTEGER | Nullable FK to order_items |
| user_id | INTEGER | FK to users |
| payment_id | INTEGER | Nullable FK to payments |
| amount_minor | INTEGER | Not null |
| currency | TEXT | Not null |
| reason | TEXT | Nullable |
| status | TEXT | pending, approved, rejected or paid |
| reviewed_at | TEXT | Nullable |
| completed_at | TEXT | Legacy compatibility timestamp; set only when paid |
| payout_method | TEXT | Nullable; dpo, bank_transfer, mobile_money or other |
| payout_reference | TEXT | Nullable; provider or transfer reference |
| payout_note | TEXT | Nullable operator note |
| paid_at | TEXT | Nullable; set only after payout evidence is recorded |
| paid_by_user_id | INTEGER | Nullable FK to users |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Reimbursement eligibility must be enforced by the application and validated against the purchased item type.

**Physical product purchases are excluded from the reimbursement workflow.**

Online learning activities may be eligible according to the platform's published policies.

A reimbursement must never exceed the eligible paid amount after accounting for previous requests, approvals and payouts. Approval is not payment. The paid status requires a payout method, transaction/reference evidence and an explicit administrator confirmation that the repayment was sent and the reference verified; analytics count only paid records using paid_at. Historical completed records without evidence are migrated back to approved for operator verification.

## 14. Physical Fulfillment

### 14.1 `shipments`

Stores physical order delivery information.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| order_id | INTEGER | FK to orders |
| tracking_number | TEXT | Nullable |
| carrier | TEXT | Nullable |
| status | TEXT | Not null |
| shipped_at | TEXT | Nullable |
| delivered_at | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 14.2 `shipment_items`

Links shipments to purchased physical order items.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| shipment_id | INTEGER | FK to shipments |
| order_item_id | INTEGER | FK to order_items |
| quantity | INTEGER | Not null |

This supports partial fulfillment when an order contains multiple physical items.

## 15. Media and File Management

### 15.1 `media_files`

Stores metadata for uploaded media.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| original_name | TEXT | Not null |
| stored_name | TEXT | Unique, not null |
| storage_path | TEXT | Not null |
| mime_type | TEXT | Not null |
| extension | TEXT | Not null |
| size_bytes | INTEGER | Not null |
| media_category | TEXT | Not null |
| visibility | TEXT | Not null |
| uploaded_by | INTEGER | Nullable FK to users |
| created_at | TEXT | Not null |

Allowed file types must be enforced by application-level allowlists.

Never trust file extensions or browser-supplied MIME types.

Files must use generated storage names and must never be executable.

Private course and product files must not be directly exposed through public URLs. Access must be authorized before delivery.

ZIP uploads require safe handling and protection against archive traversal.

Automatic malware scanning is not a release requirement.

## 16. CMS and Page Builder

### 16.1 `pages`

Stores public website pages.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| title | TEXT | Not null |
| slug | TEXT | Unique, not null |
| page_type | TEXT | Not null |
| status | TEXT | Not null |
| seo_title | TEXT | Nullable |
| seo_description | TEXT | Nullable |
| published_at | TEXT | Nullable |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 16.2 `page_blocks`

Stores structured page-builder content.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| page_id | INTEGER | FK to pages |
| block_type | TEXT | Not null |
| content_json | TEXT | Not null |
| position | INTEGER | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

Block types must be validated against supported component definitions.

Do not allow arbitrary server-side code execution through page content.

### 16.3 `page_revisions`

Stores recoverable page revisions.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| page_id | INTEGER | FK to pages |
| revision_number | INTEGER | Not null |
| content_snapshot_json | TEXT | Not null |
| created_by | INTEGER | Nullable FK to users |
| created_at | TEXT | Not null |

Use a unique constraint on `(page_id, revision_number)`.

### 16.4 `site_settings`

Stores editable application and website settings.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| setting_key | TEXT | Unique, not null |
| setting_value | TEXT | Nullable |
| value_type | TEXT | Not null |
| is_public | INTEGER | Default 0 |
| updated_at | TEXT | Not null |

Secrets, payment credentials, database paths and API keys must not be stored as ordinary public CMS settings.

Sensitive configuration belongs in environment variables or protected server-side configuration.

## 17. Notifications

### 17.1 `notifications`

Stores user-facing notifications.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| type | TEXT | Not null |
| title | TEXT | Not null |
| message | TEXT | Not null |
| action_url | TEXT | Nullable |
| read_at | TEXT | Nullable |
| created_at | TEXT | Not null |

### 17.2 `notification_preferences`

Stores user notification preferences.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | Unique FK to users |
| email_enabled | INTEGER | Default 1 |
| in_app_enabled | INTEGER | Default 1 |
| marketing_enabled | INTEGER | Default 0 |
| updated_at | TEXT | Not null |

Transactional notifications must be distinguished from marketing communications.

## 18. AI Companion

### 18.1 `ai_conversations`

Stores AI conversation metadata.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| public_id | TEXT | Unique, not null |
| user_id | INTEGER | FK to users |
| title | TEXT | Nullable |
| status | TEXT | Not null |
| created_at | TEXT | Not null |
| updated_at | TEXT | Not null |

### 18.2 `ai_messages`

Stores conversation messages.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| conversation_id | INTEGER | FK to ai_conversations |
| role | TEXT | Not null |
| content | TEXT | Not null |
| model | TEXT | Nullable |
| input_tokens | INTEGER | Nullable |
| output_tokens | INTEGER | Nullable |
| created_at | TEXT | Not null |

Roles:

- `user`
- `assistant`
- `system`

System instructions and secrets must not be exposed to users.

### 18.3 `ai_usage`

Tracks AI usage and limits.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| conversation_id | INTEGER | Nullable FK to ai_conversations |
| provider | TEXT | Not null |
| model | TEXT | Nullable |
| input_tokens | INTEGER | Default 0 |
| output_tokens | INTEGER | Default 0 |
| usage_date | TEXT | Not null |
| created_at | TEXT | Not null |

Use indexed user/date queries for usage enforcement.

Usage limits must be checked server-side before requesting AI generation.

## 19. Activity, Audit and Diagnostics

### 19.1 `activity_logs`

Stores relevant platform activity.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | Nullable FK to users |
| event_type | TEXT | Not null |
| entity_type | TEXT | Nullable |
| entity_id | INTEGER | Nullable |
| metadata_json | TEXT | Nullable |
| ip_hash | TEXT | Nullable |
| created_at | TEXT | Not null |

Avoid collecting unnecessary personal information.

### 19.2 `admin_audit_logs`

Stores sensitive administrative changes.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| actor_user_id | INTEGER | FK to users |
| action | TEXT | Not null |
| entity_type | TEXT | Not null |
| entity_id | INTEGER | Nullable |
| before_json | TEXT | Nullable |
| after_json | TEXT | Nullable |
| support_reference | TEXT | Nullable |
| created_at | TEXT | Not null |

Audit records should be append-only through normal application workflows.

Do not store passwords, session tokens, API keys, payment credentials or other secrets in audit snapshots.

### 19.3 `system_logs`

Stores structured application diagnostics where database-backed logs are needed.

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| level | TEXT | Not null |
| category | TEXT | Not null |
| message | TEXT | Not null |
| support_reference | TEXT | Nullable |
| context_json | TEXT | Nullable |
| created_at | TEXT | Not null |

Operational logs may be stored in files instead of SQLite where that provides better performance and separation.

Logs must be redacted and protected from unauthorized access.

## 20. Database Indexes

Create indexes for frequently queried columns.

Recommended indexes:

| Table | Index |
|---|---|
| users | email |
| users | status |
| user_sessions | user_id, expires_at |
| courses | slug |
| courses | status, published_at |
| course_sections | course_id, position |
| lessons | section_id, position |
| enrollments | user_id, status |
| enrollments | course_id, status |
| lesson_progress | enrollment_id, lesson_id |
| assessment_attempts | user_id, assessment_id |
| live_sessions | starts_at, status |
| products | slug |
| products | product_type, status |
| orders | user_id, created_at |
| orders | status, created_at |
| order_items | order_id |
| payments | order_id, status |
| payment_events | provider, provider_event_id |
| notifications | user_id, read_at |
| ai_usage | user_id, usage_date |
| ai_messages | conversation_id, created_at |
| pages | slug, status |
| page_blocks | page_id, position |
| admin_audit_logs | actor_user_id, created_at |
| system_logs | level, created_at |

Unique constraints should be used where uniqueness is part of the business rules.

Avoid creating redundant indexes without evidence that they improve actual queries.

## 21. Data Integrity Rules

The application and database must enforce the following:

1. An email address must be unique.
2. A course slug must be unique.
3. A product slug must be unique.
4. A published course must have the required publication information.
5. An enrollment must reference an existing user and course.
6. Lesson progress must belong to an enrollment for the corresponding course.
7. Assessment attempts must belong to a valid user and assessment.
8. A certificate must reference a valid completed enrollment.
9. An order must preserve historical pricing.
10. An order total must reconcile with its item totals, discounts, fees and delivery charges.
11. Payment amounts and currencies must match the expected order payment.
12. Payment callbacks must be idempotent.
13. A reimbursement must not exceed the remaining eligible paid amount.
14. Physical inventory must never become negative.
15. A digital entitlement must reference a valid purchased item.
16. Private media must be delivered only after authorization.
17. Page blocks must reference valid pages.
18. AI usage limits must be enforced server-side.

Use database constraints for rules that can be safely enforced in SQL, and transactional application validation for rules involving multiple tables or external services.

## 22. Transactions and Concurrency

The following workflows must use database transactions:

- Order creation.
- Payment state changes.
- Enrollment creation.
- Course completion.
- Certificate issuance.
- Stock reservation.
- Stock deduction.
- Stock release.
- Reimbursement recording.
- Page revision creation.
- Administrative changes affecting multiple records.

For example, successful payment processing should:

1. Verify the provider result.
2. Check whether the event was already processed.
3. Validate the payment amount and currency.
4. Update the payment record.
5. Update the order status.
6. Create eligible enrollments or digital entitlements.
7. Record the processed payment event.
8. Commit the transaction.

Never hold a SQLite write transaction open while waiting for an external payment provider or AI service.

Use appropriate locking and retry handling for SQLite write contention.

## 23. Digital Entitlements

A dedicated entitlement table is recommended to control reading and downloading access.

### `digital_entitlements`

| Column | Type | Constraints |
|---|---|---|
| id | INTEGER | Primary key |
| user_id | INTEGER | FK to users |
| product_id | INTEGER | FK to products |
| order_item_id | INTEGER | FK to order_items |
| access_type | TEXT | Not null |
| status | TEXT | Not null |
| granted_at | TEXT | Not null |
| expires_at | TEXT | Nullable |
| revoked_at | TEXT | Nullable |

Access types:

- `read`
- `download`

Statuses:

- `active`
- `revoked`
- `expired`

The application must check the entitlement before serving restricted content.

Purchasing reading access must not automatically grant downloading access, and vice versa, unless the product's explicit pricing and entitlement rules say otherwise.

## 24. Database Migrations

All schema changes must be version-controlled.

Recommended migration structure:

```text
database/
    migrations/
        001_create_users.sql
        002_create_authentication.sql
        003_create_courses.sql
        004_create_learning_progress.sql
        005_create_assessments.sql
        006_create_products.sql
        007_create_orders.sql
        008_create_payments.sql
        009_create_digital_entitlements.sql
        010_create_media.sql
        011_create_cms.sql
        012_create_notifications.sql
        013_create_ai_tables.sql
        014_create_audit_and_logs.sql
        015_create_indexes.sql
```

### `schema_migrations`

| Column | Type | Constraints |
|---|---|---|
| version | TEXT | Primary key |
| applied_at | TEXT | Not null |

Migration requirements:

- Each migration runs once.
- Migrations execute in order.
- Failed migrations must not be marked as applied.
- Database backups must be taken before production schema changes.
- Destructive migrations require explicit review.
- Migration execution must be logged.
- Existing data must be preserved where possible.

Do not rely on manual database editing as the normal deployment process.

## 25. Backup and Recovery

Production database protection must include:

- Scheduled backups.
- Consistent SQLite backup procedures.
- Secure backup storage outside the public web root.
- Backup retention policy.
- Recovery instructions.
- Periodic restore testing.
- Protection of uploaded files alongside database backups.

A database backup without its associated private media files may not be a complete platform backup.

WAL-aware backup procedures must be used when WAL mode is enabled.

## 26. Privacy and Retention

The platform must:

- Collect only necessary personal information.
- Restrict access to personal records.
- Protect authentication and payment metadata.
- Avoid storing sensitive information in logs.
- Retain necessary transaction and audit records.
- Support appropriate account deactivation and data-retention workflows.
- Avoid deleting financial records required for legitimate operational or legal purposes.

Data deletion must respect historical transaction integrity and applicable retention requirements.

## 27. Database Testing

Local validation must cover:

### Schema

- All migrations execute successfully.
- Foreign keys are enabled.
- Required indexes exist.
- Unique constraints work.
- Check constraints work.
- No unintended duplicate records are created.

### Authentication

- Duplicate email registration is rejected.
- Expired reset tokens cannot be reused.
- Session expiration works.
- Suspended accounts cannot access protected features.

### Learning

- Students can enroll in eligible courses.
- Lesson progress is associated with the correct enrollment.
- Completion is calculated server-side.
- Certificates cannot be issued prematurely.

### Commerce

- Cart items are validated.
- Order totals are calculated server-side.
- Historical prices are retained.
- Duplicate payment callbacks do not duplicate effects.
- Failed payments do not grant entitlements.
- Reading and downloading access remain separate.
- Physical stock cannot become negative.
- Physical purchases cannot enter the online reimbursement workflow.

### CMS

- Pages can be created and edited.
- Page revisions are retained.
- Invalid blocks are rejected.
- Publishing updates the correct page.
- CMS content cannot execute arbitrary server-side code.

### Recovery

- Backups can be restored.
- Migration failures do not corrupt the database.
- Database integrity checks pass.

## 28. Implementation Priorities

Recommended implementation sequence:

1. Database connection and migration infrastructure.
2. Users and authentication.
3. Courses and curriculum.
4. Enrollments and progress.
5. Assessments and certificates.
6. Products and pricing.
7. Carts and orders.
8. Payments and payment events.
9. Digital entitlements.
10. Physical inventory and shipments.
11. Media storage.
12. CMS and page builder.
13. Notifications.
14. AI conversations and usage.
15. Activity logs and diagnostics.

## 29. Definition of Done

The database implementation is ready when:

- All required tables have migrations.
- Relationships and constraints are implemented.
- Foreign keys are enforced.
- Critical queries are indexed.
- Transactions protect important workflows.
- Payment processing is idempotent.
- Digital entitlements are enforced.
- Physical inventory is consistent.
- Historical orders remain accurate.
- Sensitive information is protected.
- Backup and recovery procedures are documented and tested.
- Local database tests pass.
- The schema works with the supported PHP and SQLite environment.

---

**Final database principle:** The database must preserve the integrity of learning, commerce, payments and content even when users retry actions, external services fail, records change or application requests arrive more than once.

## Operational and CMS support tables (migrations 019–021)

- `reusable_content_blocks`: shared, validated CMS block definitions; `page_blocks.reusable_block_id` links page sections to a shared definition. Deleting a library record detaches references while preserving the current page content.
- `notification_reminder_dispatches`: unique per-user reminder keys prevent repeated session and weekly learning reminders from being sent by overlapping cron runs.
- `request_summaries`: bounded slow/error request summaries with request ID, route template, response status, duration and content type. It deliberately stores no query string, request headers, request body or response body.


## Migration 022 — Page draft history

- Adds pages.draft_history_position as the current undo/redo cursor.
- Adds page_draft_history with bounded ordered draft snapshots per page, cascade deletion and a page/position uniqueness constraint.
- Draft snapshots preserve page title, SEO metadata, block content, reusable-block references and section order. Undo/redo changes only the draft and never publishes automatically.


---

## 2026-12-07 migration implementation addendum

The executable migration history currently ends at migration 038:

- **023 — Certificate signatures:** adds the Ed25519 signature payload, signature and key identifier fields used by certificate verification.
- **024 — Visual builder documents:** adds page builder documents/revisions and the shared site theme record.
- **025 — Reusable builder components:** adds the saved builder component library and its revision metadata.

The migration files, not this original proposed schema, define the exact deployed SQLite structure.

- **026 — System pages:** adds the `is_system` flag used to keep global header/footer builder documents out of the public page catalogue and sitemap while allowing the visual editor to publish them site-wide.
