# SMARTSTUDYPRO
## Technical Requirements Document (TRD)

**Document Version:** 1.0  
**Document Type:** Technical Requirements Document  
**Product:** SmartStudyPro  
**Status:** Development Specification  
**Last Updated:** 29 November 2026

---

# 1. Introduction

## 1.1 Purpose

This document defines the technical architecture, infrastructure, implementation standards, integrations, database requirements, security controls, and quality assurance requirements for SmartStudyPro.

It translates the Product Requirements Document (PRD) into an actionable technical specification.

The document serves as a reference for:

- Backend development.
- Frontend development.
- Database engineering.
- System architecture.
- Integration development.
- Security engineering.
- Testing and quality assurance.
- Deployment and maintenance.

## 1.2 Technical Vision

SmartStudyPro must be built as a modular, integrated PHP application that delivers educational services, digital commerce, physical commerce, and learning management through one coherent platform.

The architecture must prioritize simplicity, reliability, security, maintainability, and extensibility.

## 1.3 Technical Objectives

1. Build a unified application without unnecessary architectural complexity.
2. Maintain compatibility with PHP 8+.
3. Use SQLite for persistent application data.
4. Implement a centralized routing architecture.
5. Provide a secure integrated CMS.
6. Implement modular learning and commerce systems.
7. Integrate external services through controlled adapters.
8. Protect student data and digital assets.
9. Support local development using PHP's built-in server.
10. Provide reliable production deployment and recovery.

---

# 2. Technology Stack

## 2.1 Approved Technology Stack

| Layer | Technology | Responsibility |
|---|---|---|
| Backend | PHP 8+ | Business logic and server operations |
| Database | SQLite | Persistent application data |
| Database access | PDO | Database communication |
| Frontend | HTML5 | Application structure |
| Styling | CSS3 | Design system and responsive layouts |
| Client logic | Vanilla JavaScript | Interactive functionality |
| Routing | Native PHP | Centralized URL handling |
| AI | Groq API | AI learning companion |
| Payments | PayPal | Payment processing |
| Payments | DPO | Payment processing |
| Live meetings | Zoom | Online learning |
| Live meetings | Google Meet | Online learning |
| Development | PHP built-in server | Local development |
| Browser testing | Playwright | End-to-end testing |

## 2.2 Technology Constraints

- No unnecessary external frameworks.
- No mandatory Composer vendor dependencies.
- No external CMS dependency.
- No Legacy Cockpit runtime.
- No public installation wizard.
- No unnecessary frontend build pipeline.
- Existing dependencies must remain untouched unless a change is justified.
- All critical application functionality must work without external JavaScript CDNs.

## 2.3 Runtime Requirements

Minimum requirements:

- PHP 8.0 or later.
- PDO.
- PDO SQLite.
- SQLite3 support where required.
- Fileinfo extension.
- JSON support.
- OpenSSL support.
- cURL or another supported HTTP transport for external integrations.
- Writable private storage.
- Supported PHP-compatible hosting environment.

Production deployments should use a currently supported PHP release.

---

# 3. System Architecture

## 3.1 Architectural Approach

SmartStudyPro will use a modular monolithic architecture.

This means that all major application modules operate within one application while maintaining clear separation of responsibilities.

Microservices are not required for the initial architecture.

### Architectural layers

1. Presentation layer.
2. Routing layer.
3. Controller layer.
4. Application/service layer.
5. Domain/business logic layer.
6. Data access layer.
7. Infrastructure and integration layer.
8. Storage layer.

## 3.2 High-Level Architecture

```text
                 SMARTSTUDYPRO
                       |
                 index.php
                       |
                 ROUTER SYSTEM
                       |
              MIDDLEWARE PIPELINE
                       |
                CONTROLLERS
                       |
              APPLICATION SERVICES
                       |
        +--------------+--------------+
        |              |              |
      DOMAIN         DATA          EXTERNAL
      MODULES        ACCESS        INTEGRATIONS
        |              |              |
   +----+-----+     PDO/SQLite    +----+------+
   |    |     |                   |    |      |
  LMS  CMS  COMMERCE              AI  PAYMENTS MEETINGS
   |    |     |                   |    |      |
   +----+-----+                   +----+------+
        |
    STORAGE
        |
  PRIVATE FILES
```

## 3.3 Architectural Rules

**TR-ARCH-001:** `index.php` must be the single HTTP application entry point.

**TR-ARCH-002:** Controllers must not contain large amounts of business logic.

**TR-ARCH-003:** Business rules must be implemented in appropriate services or domain modules.

**TR-ARCH-004:** Database operations must be separated from presentation logic.

**TR-ARCH-005:** External providers must be accessed through integration adapters.

**TR-ARCH-006:** Modules must not directly manipulate unrelated modules' internal data.

**TR-ARCH-007:** Shared functionality must be implemented through reusable services.

**TR-ARCH-008:** Dependencies between modules must remain explicit.

---

# 4. Proposed Project Structure

The application should use a clear and maintainable directory structure.

```text
smartstudypro/
│
├── index.php
├── .env
├── .env.example
├── .htaccess
├── README.md
│
├── app/
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Database.php
│   │   ├── Session.php
│   │   ├── Auth.php
│   │   ├── Middleware.php
│   │   └── Validator.php
│   │
│   ├── Controllers/
│   │   ├── PublicController.php
│   │   ├── AuthController.php
│   │   ├── StudentController.php
│   │   ├── CourseController.php
│   │   ├── ProductController.php
│   │   ├── CheckoutController.php
│   │   ├── PaymentController.php
│   │   ├── MeetingController.php
│   │   ├── AIController.php
│   │   ├── CMSController.php
│   │   └── AdminController.php
│   │
│   ├── Services/
│   │   ├── CourseService.php
│   │   ├── EnrollmentService.php
│   │   ├── ProductService.php
│   │   ├── OrderService.php
│   │   ├── PaymentService.php
│   │   ├── EntitlementService.php
│   │   ├── NotificationService.php
│   │   ├── CertificateService.php
│   │   └── AnalyticsService.php
│   │
│   ├── Modules/
│   │   ├── Learning/
│   │   ├── Commerce/
│   │   ├── CMS/
│   │   ├── Meetings/
│   │   ├── AI/
│   │   └── Administration/
│   │
│   ├── Integrations/
│   │   ├── Groq/
│   │   ├── PayPal/
│   │   ├── DPO/
│   │   ├── Zoom/
│   │   └── GoogleMeet/
│   │
│   ├── Middleware/
│   ├── Repositories/
│   ├── Validators/
│   ├── Helpers/
│   └── Views/
│       ├── layouts/
│       ├── public/
│       ├── auth/
│       ├── student/
│       ├── admin/
│       ├── cms/
│       └── errors/
│
├── bootstrap/
│   ├── app.php
│   └── services.php
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── storage.php
│   ├── payments.php
│   ├── ai.php
│   └── integrations.php
│
├── database/
│   ├── migrations/
│   ├── seeds/
│   └── schema/
│
├── public/
│   └── assets/
│       ├── css/
│       ├── js/
│       ├── images/
│       ├── fonts/
│       └── icons/
│
├── routes/
│   ├── web.php
│   ├── admin.php
│   └── api.php
│
├── storage/
│   └── .gitkeep
│
├── tests/
│   ├── Unit/
│   ├── Integration/
│   ├── Security/
│   └── E2E/
│
├── tools/
│   ├── migrate.php
│   ├── backup.php
│   ├── diagnostics.php
│   └── validate.php
│
└── docs/
    ├── PRD.md
    ├── TRD.md
    ├── SRS.md
    ├── ARCHITECTURE.md
    ├── DATABASE.md
    ├── SECURITY.md
    ├── DEPLOYMENT.md
    └── CHANGELOG.md
```

This is a proposed logical structure, not an instruction to blindly restructure an existing repository. Existing application conventions and dependencies must be inspected before moving files.

---

# 5. Routing and Request Handling

## 5.1 Centralized Routing

All HTTP requests must enter through `index.php`.

The router must:

- Match HTTP methods.
- Match URL patterns.
- Extract route parameters.
- Dispatch controller actions.
- Execute required middleware.
- Return appropriate HTTP responses.
- Handle unmatched routes.
- Support route groups.

## 5.2 URL Requirements

Example routes:

| Method | Route | Purpose |
|---|---|---|
| GET | / | Homepage |
| GET | /about | About page |
| GET | /courses | Course catalogue |
| GET | /courses/{slug} | Course details |
| GET | /products | Product catalogue |
| GET | /products/{slug} | Product details |
| GET | /login | Login |
| POST | /login | Authenticate |
| GET | /register | Registration |
| POST | /register | Create account |
| GET | /dashboard | Student dashboard |
| GET | /learn/{course} | Learning environment |
| GET | /cart | Shopping cart |
| GET | /checkout | Checkout |
| POST | /checkout | Create order |
| GET | /admin | Administration dashboard |
| GET | /admin/courses | Course administration |
| GET | /admin/products | Product administration |
| GET | /admin/cms | CMS |
| GET | /admin/diagnostics | Developer diagnostics |

## 5.3 Routing Security

- Route parameters must be validated.
- Protected routes must enforce authentication.
- Administrative routes must enforce administrative authorization.
- HTTP methods must be enforced.
- Unsupported methods must return appropriate errors.
- Redirect destinations must be validated.
- Public requests must not expose internal filesystem paths.

---

# 6. Database Architecture

## 6.1 Database Engine

SQLite will serve as the primary relational database.

PDO must be used for database access.

The application must use:

- Foreign key constraints.
- Parameterized SQL.
- Transactions.
- Database migrations.
- Appropriate indexes.
- Explicit data types and constraints.
- Consistent timestamp handling.

## 6.2 Database Configuration

Recommended SQLite settings:

```sql
PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;
PRAGMA busy_timeout = 5000;
PRAGMA synchronous = NORMAL;
```

The application must enable and verify foreign-key enforcement for every database connection.

WAL mode should be evaluated against the production storage environment and backup strategy.

## 6.3 Proposed Database Tables

### Identity and accounts

| Table | Purpose |
|---|---|
| users | User accounts |
| user_profiles | Extended profile information |
| password_resets | Password recovery |
| sessions | Persistent session records where applicable |
| admin_accounts | Administrative account configuration if separated |

The initial administration model must support one administrator account with complete administrative permissions.

### Learning management

| Table | Purpose |
|---|---|
| course_categories | Course categories |
| courses | Course records |
| course_modules | Course modules |
| lessons | Individual lessons |
| lesson_resources | Learning resources |
| enrollments | Student enrollments |
| lesson_progress | Learning progress |
| bookmarks | Saved lessons |
| assessments | Assessment records |
| questions | Assessment questions |
| answer_options | Possible answers |
| submissions | Student submissions |
| submission_answers | Individual answers |
| certificates | Issued certificates |
| learning_goals | Student goals |
| achievements | Achievement definitions |
| student_achievements | Student achievements |

### Commerce

| Table | Purpose |
|---|---|
| product_categories | Product categories |
| products | Product information |
| product_files | Digital product assets |
| product_prices | Reading and downloading prices |
| carts | Shopping carts |
| cart_items | Cart products |
| orders | Customer orders |
| order_items | Purchased products |
| payments | Payment records |
| payment_events | Payment callback history |
| entitlements | Purchased access rights |
| inventory | Physical product inventory |
| delivery_zones | Delivery pricing areas |
| shipments | Physical fulfillment records |
| reimbursements | Eligible online reimbursements |

### CMS

| Table | Purpose |
|---|---|
| pages | Website pages |
| page_sections | Page content sections |
| media | Media metadata |
| navigation_menus | Navigation definitions |
| navigation_items | Navigation entries |
| content_revisions | Content revision history |
| site_settings | Configurable site settings |

### Meetings

| Table | Purpose |
|---|---|
| meeting_sessions | Scheduled sessions |
| meeting_attendance | Attendance records |
| meeting_integrations | Provider configuration references |

### AI and notifications

| Table | Purpose |
|---|---|
| ai_conversations | AI conversations |
| ai_messages | Conversation messages |
| ai_usage | Token and usage tracking |
| notifications | User notifications |
| notification_preferences | Notification settings |

### System administration

| Table | Purpose |
|---|---|
| audit_logs | Administrative audit records |
| system_logs | Application events |
| support_references | Diagnostic support references |
| migration_history | Applied migrations |

## 6.4 Database Design Rules

**TR-DB-001:** All tables must have clear ownership and responsibility.

**TR-DB-002:** Primary keys must be consistent.

**TR-DB-003:** Foreign keys must enforce relationships.

**TR-DB-004:** Monetary values must use integer minor units rather than floating-point storage.

**TR-DB-005:** Payment transactions must have unique provider references where appropriate.

**TR-DB-006:** Order and payment states must use controlled values.

**TR-DB-007:** Sensitive information must not be unnecessarily duplicated.

**TR-DB-008:** Database migrations must be version-controlled.

**TR-DB-009:** Critical workflows must use transactions.

**TR-DB-010:** Database backups must be performed consistently.

## 6.5 Database Transaction Requirements

The following operations require transaction boundaries:

- Creating orders.
- Recording verified payments.
- Granting product entitlements.
- Creating course enrollments.
- Updating inventory after purchases.
- Recording assessment submissions.
- Processing reimbursements.
- Publishing related content changes where atomicity is required.

Payment provider calls must not be held inside long-running database transactions.

---

# 7. Authentication and Authorization Architecture

## 7.1 Authentication

Authentication must be handled through a centralized authentication service.

Responsibilities:

- Registration.
- Login.
- Logout.
- Password verification.
- Password recovery.
- Session management.
- Authentication checks.

PHP password hashing APIs should be used.

## 7.2 Session Security

Requirements:

- Secure session identifiers.
- Session regeneration after authentication.
- HttpOnly cookies.
- Secure cookies in HTTPS environments.
- Appropriate SameSite configuration.
- Session expiration.
- Session invalidation on logout.
- Protection against session fixation.

## 7.3 Authorization

Authorization must be enforced on the server.

Initial account categories:

1. Student/customer.
2. Administrator.

Administrative permissions are assigned to the administrator account.

A capability-based authorization service may be used internally without introducing unnecessary administrative roles.

## 7.4 Access Control Matrix

| Resource | Visitor | Student | Administrator |
|---|---|---|---|
| Public pages | Yes | Yes | Yes |
| Course catalogue | Yes | Yes | Yes |
| Protected lessons | No | Enrolled only | Yes |
| Student dashboard | No | Yes | Yes |
| Personal orders | No | Own orders | All orders |
| CMS | No | No | Yes |
| Course management | No | No | Yes |
| Product management | No | No | Yes |
| Diagnostics | No | No | Developer-authorized only |

---

# 8. Learning Management Technical Requirements

## 8.1 Course Data Model

A course must support:

- Unique identifier.
- Title.
- Slug.
- Description.
- Thumbnail.
- Category.
- Price.
- Delivery format.
- Publication state.
- Enrollment configuration.
- Completion requirements.
- Created and updated timestamps.

## 8.2 Course Structure

```text
Course
  |
  +-- Module 1
  |     |
  |     +-- Lesson 1
  |     +-- Lesson 2
  |     +-- Lesson 3
  |
  +-- Module 2
  |     |
  |     +-- Lesson 4
  |     +-- Lesson 5
  |
  +-- Assessments
  |
  +-- Resources
  |
  +-- Completion Requirements
```

## 8.3 Progress Tracking

Progress must be associated with:

- Student.
- Course.
- Module.
- Lesson.
- Completion state.
- Last accessed position.
- Last updated timestamp.

Progress updates must be idempotent where practical.

Students must not be able to update another student's learning records.

## 8.4 Course Completion

Course completion must be calculated using configurable rules.

Examples:

- All mandatory lessons completed.
- Required assessments passed.
- Required learning activities completed.

Certificates must only be generated after completion requirements are satisfied.

---

# 9. Commerce Architecture

## 9.1 Product Types

The product system must distinguish:

**Digital products**
- Reading access.
- Download access.
- Reading and downloading access.

**Physical products**
- Inventory.
- Quantity.
- Delivery pricing.
- Fulfillment.

## 9.2 Pricing Model

All monetary amounts must be stored as integer minor units.

The platform must have an explicit currency configuration.

For Uganda, UGX should be the initial default currency.

Currency conversion must not be assumed to occur automatically.

## 9.3 Digital Entitlement Model

Digital access must be implemented using a centralized entitlement service.

Example:

```text
Verified Purchase
       |
   Entitlement
       |
  +----+------+
  |           |
 Read Access  Download Access
  |           |
 Secure       Authorized
 Reader       Download
```

The system must verify:

- User identity.
- Order status.
- Payment status.
- Product identity.
- Access type.
- Entitlement validity.

## 9.4 Order Lifecycle

```text
Cart
  |
Checkout
  |
Pending Payment
  |
Payment Verification
  |
+--------------------+
|                    |
Successful          Failed
|                    |
Confirmed            Failed
|
Fulfillment
|
Completed
```

Physical and digital fulfillment must follow separate workflows.

Digital entitlements must not be granted merely because a browser returns to a success URL.

## 9.5 Payment Integration Architecture

Payment processing must use provider adapters.

Suggested interface:

```php
interface PaymentGateway
{
    public function initiate(array $payment): array;

    public function verify(string $reference): array;

    public function processCallback(array $payload): array;
}
```

Each provider must implement its own adapter.

The payment service coordinates the internal order lifecycle.

Provider responses must be normalized into consistent internal payment states.

## 9.6 Payment Security

- Verify signatures where supported.
- Verify transactions with the provider.
- Validate amounts and currencies.
- Validate order references.
- Reject replayed events.
- Record callback events.
- Make payment processing idempotent.
- Never trust frontend payment status.
- Avoid storing raw card details.

---

# 10. Digital Storage and File Management

## 10.1 Storage Architecture

Private files must be stored outside the public document root.

Recommended production configuration:

```env
STORAGE_PATH=/home/account/private/smartstudypro-storage
```

Public assets must be stored separately.

## 10.2 Upload Validation

Every uploaded file must undergo:

1. File size validation.
2. Extension validation.
3. MIME validation.
4. Filename normalization.
5. Randomized storage naming.
6. Private storage assignment.
7. Database metadata recording.

## 10.3 Allowed File Types

The allowlist must be configurable and limited to required educational formats.

Examples:

- PDF.
- JPEG.
- PNG.
- WebP.
- MP4.
- MP3.
- DOCX.
- XLSX.
- PPTX.
- TXT.
- ZIP.

The system must never execute uploaded files.

Archives must be protected against path traversal and unsafe extraction.

## 10.4 Secure File Delivery

Private files must be delivered through an authenticated controller.

The controller must verify entitlements before allowing access.

Private storage paths must never be exposed to users.

---

# 11. CMS and Page Builder Architecture

## 11.1 CMS Architecture

The CMS must be implemented as an integrated application module.

Responsibilities:

- Page creation.
- Page editing.
- Section management.
- Media management.
- Navigation management.
- Publication.
- Preview.
- Revision history.

## 11.2 Page Builder Model

Pages should consist of structured content sections.

Example:

```text
Page
  |
  +-- Hero Section
  |
  +-- Introduction Section
  |
  +-- Course Showcase
  |
  +-- Feature Section
  |
  +-- Testimonials
  |
  +-- Call To Action
```

Sections must use approved components and design tokens.

## 11.3 Content Safety

- HTML must be sanitized.
- Scripts must not be allowed in ordinary content fields.
- Image uploads must be validated.
- Publishing must be restricted to the administrator.
- Preview must not accidentally publish content.
- Revision history must support controlled recovery.

## 11.4 Page Builder Scope

The page builder must work on all supported public website pages and relevant CMS-managed content surfaces.

The developer diagnostics terminal is explicitly excluded.

---

# 12. AI Integration Architecture

## 12.1 Provider

Groq is the selected AI provider.

## 12.2 AI Service Responsibilities

- Request construction.
- Model configuration.
- Authentication.
- Context retrieval.
- Token tracking.
- Usage limits.
- Error handling.
- Conversation persistence.

## 12.3 Contextual Learning

The AI companion should retrieve relevant learning materials before answering course-specific questions.

The retrieval process should:

1. Identify the authenticated student.
2. Identify the relevant course or lesson.
3. Verify access permissions.
4. Retrieve relevant published content.
5. Build a limited context payload.
6. Send the request to Groq.
7. Record usage.
8. Return the response.

## 12.4 Token Management

The system must track:

- Model identifier.
- Input tokens.
- Output tokens.
- Request status.
- User identifier.
- Conversation identifier.
- Request timestamp.

Limits must be configurable.

The application must handle provider rate limits, timeouts, and unavailable models gracefully.

## 12.5 AI Security

- API credentials must remain server-side.
- User prompts must be treated as untrusted input.
- AI must not bypass course access controls.
- Private information must not enter unrelated conversations.
- AI output must not be treated as trusted executable instructions.
- The application must not expose provider credentials or internal prompts.

---

# 13. Meeting Integrations

## 13.1 Zoom

The integration should support:

- Meeting creation where authorized.
- Meeting metadata retrieval.
- Meeting updates.
- Meeting cancellation.
- Meeting links.
- Session association.

Use Zoom's supported authentication and API mechanisms.

## 13.2 Google Meet

Google Meet integration should use supported Google Calendar and Google Meet APIs.

Where applicable, OAuth authorization and calendar permissions must be configured.

## 13.3 Integration Architecture

External meeting providers must be isolated from the core meeting management module.

A provider failure must not prevent administrators from maintaining internal session records.

---

# 14. Notification Architecture

The notification service must provide a unified interface for application notifications.

Supported events:

- Registration.
- Enrollment.
- Payment confirmation.
- Payment failure.
- Course updates.
- Upcoming sessions.
- Assessment results.
- Certificates.
- Order updates.

Notifications must support:

- User ownership.
- Read/unread status.
- Creation timestamps.
- Notification categories.
- Optional expiration.
- Delivery status where external delivery is used.

Email delivery must use a configured mail provider.

---

# 15. Frontend Architecture

## 15.1 Design System

The frontend must use a shared design system.

The design system must define:

- Colors.
- Typography.
- Spacing.
- Layout widths.
- Breakpoints.
- Buttons.
- Cards.
- Forms.
- Navigation.
- Modals.
- Tables.
- Notifications.
- Icons.
- Motion.

Existing SmartStudyPro brand colors and identity must be preserved.

## 15.2 CSS Architecture

Styles should be organized by responsibility.

```text
public/assets/css/
  |
  +-- tokens.css
  +-- reset.css
  +-- typography.css
  +-- layout.css
  +-- components.css
  +-- public.css
  +-- student.css
  +-- admin.css
  +-- responsive.css
```

Avoid uncontrolled duplication and excessive specificity.

## 15.3 JavaScript Architecture

Use native JavaScript modules where appropriate.

JavaScript should handle:

- Interactive navigation.
- Form enhancement.
- Page builder interactions.
- Learning progress updates.
- Modals.
- Notifications.
- Dashboard interactions.
- Accessible animations.

Core functionality must remain usable when nonessential JavaScript fails.

## 15.4 Asset Delivery

Static files must be served directly by the web server.

The application must not accidentally route CSS, JavaScript, font, or image requests into HTML error responses.

MIME types and static asset paths must be validated during testing.

---

# 16. API Architecture

## 16.1 API Standards

Internal APIs should use:

- HTTP methods appropriately.
- JSON request and response formats.
- Consistent response structures.
- Authentication.
- Authorization.
- Input validation.
- Appropriate HTTP status codes.

## 16.2 Example Response

```json
{
  "success": true,
  "data": {},
  "message": "Operation completed successfully"
}
```

Error example:

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The submitted information is invalid"
  }
}
```

Sensitive technical details must not appear in public responses.

## 16.3 API Versioning

External or public API interfaces should use an explicit versioning strategy.

Example:

```text
/api/v1/courses
/api/v1/products
/api/v1/orders
/api/v1/notifications
```

Internal browser interactions should not require unnecessary API abstraction.

---

# 17. Security Architecture

## 17.1 Required Protections

| Threat | Required Protection |
|---|---|
| SQL injection | PDO parameterized queries |
| Cross-site scripting | Context-aware output escaping and sanitization |
| CSRF | CSRF tokens |
| Session fixation | Session regeneration |
| Unauthorized access | Server-side authorization |
| Brute force | Rate limiting and abuse controls |
| File execution | Private storage and strict allowlists |
| Payment manipulation | Provider-side verification |
| Webhook replay | Idempotency and event tracking |
| Secret exposure | Environment-based configuration |
| Path traversal | Validated storage references |
| Information disclosure | Safe error responses |

## 17.2 Security Logging

Record important security events:

- Failed login attempts.
- Password changes.
- Administrative actions.
- Authorization failures.
- Payment verification failures.
- Sensitive configuration changes.
- File access denials.

Do not log passwords, access tokens, payment secrets, or unnecessary personal information.

---

# 18. Configuration Management

The application must use environment-based configuration.

Example:

```env
APP_NAME=SmartStudyPro
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_TIMEZONE=Africa/Kampala

DATABASE_PATH=/home/account/private/smartstudypro.sqlite

STORAGE_PATH=/home/account/private/smartstudypro-storage

GROQ_API_KEY=

PAYPAL_MODE=production
PAYPAL_CLIENT_ID=
PAYPAL_CLIENT_SECRET=

DPO_API_KEY=
DPO_COMPANY_TOKEN=

ZOOM_CLIENT_ID=
ZOOM_CLIENT_SECRET=

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=

DEMO_PAYMENTS_ALLOWED=false
```

These are configuration examples, not production credentials.

Requirements:

- `.env` must not be publicly accessible.
- Production debugging must be disabled.
- Secrets must not be committed.
- Configuration must be validated during application startup.
- Missing optional integrations must not crash unrelated features.

---

# 19. Logging and Diagnostics

## 19.1 Logging Architecture

The logging service must support:

- Error logs.
- Warning logs.
- Application logs.
- Security events.
- Payment events.
- Integration failures.
- Administrative activity.

## 19.2 Diagnostic Dashboard

A developer-only diagnostics interface must display:

- Application health.
- Database health.
- Storage health.
- Integration health.
- Recent exceptions.
- Support references.
- Request metadata.
- Response metadata.
- Probable failure causes.

## 19.3 Error Handling

Errors must have consistent handling.

Expected error categories:

- 400 Bad Request.
- 401 Unauthorized.
- 403 Forbidden.
- 404 Not Found.
- 405 Method Not Allowed.
- 419 CSRF or session-related failure, if used consistently.
- 422 Validation Error.
- 429 Too Many Requests.
- 500 Internal Server Error.
- 503 Service Unavailable.

Public error pages must be user-friendly.

Internal diagnostic information must remain restricted.

---

# 20. Deployment Architecture

## 20.1 Production Environment

The production environment must provide:

- Supported PHP runtime.
- HTTPS.
- SQLite support.
- Private writable storage.
- Environment configuration.
- Static asset serving.
- Scheduled maintenance capabilities.
- Database backup capabilities.

## 20.2 Directory Separation

Recommended deployment:

```text
/home/account/
  |
  +-- public_html/
  |     |
  |     +-- index.php
  |     +-- assets/
  |     +-- .htaccess
  |
  +-- private/
        |
        +-- application/
        +-- database/
        +-- storage/
        +-- logs/
        +-- backups/
```

Only explicitly public files should be accessible through the web server.

## 20.3 Local Development

The application must run using:

```bash
php -S localhost:3000
```

Static assets and application routes must work correctly.

Local development must not require a production hosting environment.

## 20.4 Deployment Requirements

- Validate configuration.
- Apply database migrations.
- Confirm file permissions.
- Verify storage accessibility.
- Verify HTTPS.
- Verify static assets.
- Test authentication.
- Test payment sandbox configuration.
- Verify database backup.
- Check application logs.

---

# 21. Backup and Recovery

## 21.1 Backup Requirements

The system must support backups of:

- SQLite database.
- Private digital files.
- Uploaded media.
- Important configuration.
- Relevant logs where retention is required.

## 21.2 SQLite Backup

Use SQLite's supported backup mechanisms or another safe snapshot strategy.

Do not rely on copying only the main database file while an active WAL database is being modified.

## 21.3 Recovery Requirements

Recovery must include:

1. Restore database.
2. Restore private storage.
3. Restore configuration.
4. Verify file permissions.
5. Verify database integrity.
6. Verify critical records.
7. Run application health checks.

Backup restoration must be tested rather than assumed to work.

---

# 22. Performance Requirements

The application must be optimized for ordinary shared hosting as well as more capable production environments.

Requirements:

- Efficient database indexing.
- Pagination.
- Query optimization.
- Image optimization.
- Static asset caching.
- Appropriate compression.
- Limited external requests.
- Controlled AI request sizes.
- Efficient file delivery.
- Graceful handling of concurrent requests.

SQLite write contention must be monitored.

If production concurrency eventually exceeds SQLite's practical operating limits, a future database migration should be considered.

---

# 23. Testing Architecture

## 23.1 Unit Testing

Test individual business services:

- Authentication.
- Course enrollment.
- Progress calculations.
- Product pricing.
- Order calculations.
- Entitlement checks.
- Payment normalization.
- Certificate eligibility.

## 23.2 Integration Testing

Test:

- Database operations.
- Payment adapters.
- AI adapter.
- Meeting adapters.
- Storage access.
- CMS publishing.
- Notifications.

## 23.3 End-to-End Testing

Use Playwright to test real browser workflows.

Critical scenarios:

1. User registration.
2. User login.
3. Course enrollment.
4. Lesson completion.
5. Quiz submission.
6. Digital product purchase.
7. Reading access.
8. Download access.
9. Physical product purchase.
10. Checkout and delivery.
11. Payment verification.
12. Admin content editing.
13. AI companion interaction.
14. Meeting scheduling.

## 23.4 Security Testing

Validate:

- Authentication bypass attempts.
- Authorization bypass attempts.
- CSRF protections.
- XSS protections.
- SQL injection protections.
- File upload restrictions.
- Payment callback validation.
- Private file access.
- Session security.

## 23.5 Manual Validation

Manually inspect:

- Visual consistency.
- Responsive layouts.
- Accessibility.
- Browser compatibility.
- Error pages.
- Loading states.
- Empty states.
- Real integration behavior.

---

# 24. Technical Acceptance Criteria

The technical implementation must satisfy these conditions:

1. PHP 8+ compatibility.
2. Successful local execution.
3. Centralized routing.
4. Consistent module boundaries.
5. Valid database migrations.
6. Secure authentication.
7. Server-side authorization.
8. Functional course management.
9. Reliable learning progress persistence.
10. Functional commerce workflows.
11. Verified payment processing.
12. Secure digital entitlements.
13. Integrated CMS.
14. Secure file handling.
15. Functional AI integration.
16. Graceful external service failures.
17. Consistent error handling.
18. Functional diagnostics.
19. Successful browser tests.
20. Documented deployment and recovery.

---

# 25. Technical Implementation Roadmap

## Phase 1: Foundation

- Inspect existing application architecture.
- Establish configuration management.
- Implement routing.
- Implement request and response handling.
- Establish database connections.
- Establish migrations.
- Implement logging.
- Implement error handling.

## Phase 2: Identity and Security

- Authentication.
- Sessions.
- Authorization.
- CSRF.
- Validation.
- Security middleware.
- Audit logging.

## Phase 3: Frontend and CMS

- Shared design system.
- Public templates.
- Navigation.
- CMS services.
- Page builder.
- Media management.
- Responsive layouts.

## Phase 4: Learning Infrastructure

- Course repositories.
- Course services.
- Enrollment.
- Lesson management.
- Progress persistence.
- Assessments.
- Certificates.

## Phase 5: Commerce Infrastructure

- Product management.
- Pricing.
- Cart.
- Checkout.
- Orders.
- Payment adapters.
- Entitlements.
- Physical fulfillment.
- Reimbursements.

## Phase 6: Integrations

- Groq.
- PayPal.
- DPO.
- Zoom.
- Google Meet.
- Email notifications.

## Phase 7: Administration and Analytics

- Dashboard.
- Reporting.
- System diagnostics.
- Administrative audit.
- Operational monitoring.

## Phase 8: Production Validation

- Security audit.
- Performance testing.
- Browser testing.
- Accessibility testing.
- Database backup.
- Recovery testing.
- Deployment validation.

---

# 26. Technical Risks and Mitigation

| Risk | Severity | Mitigation |
|---|---|---|
| SQLite write contention | Medium | WAL, short transactions, monitoring |
| External payment failures | High | Provider adapters and reconciliation |
| File exposure | Critical | Private storage and entitlement checks |
| AI provider limits | Medium | Token limits and graceful failures |
| Routing regressions | High | Centralized route tests |
| Database schema inconsistencies | High | Migrations and integrity checks |
| Frontend asset failures | High | Asset URL and MIME validation |
| Session vulnerabilities | High | Secure cookie and session controls |
| Integration credential leaks | Critical | Environment-based secret management |
| CMS content injection | High | Sanitization and output escaping |

---

# 27. Engineering Standards

All development work must follow these standards.

- Keep code compact and understandable.
- Avoid unnecessary abstractions.
- Avoid duplicated business logic.
- Keep controllers focused.
- Use reusable services.
- Keep database operations predictable.
- Validate every external input.
- Handle failures explicitly.
- Avoid unnecessary dependencies.
- Preserve existing functionality.
- Maintain backward compatibility where possible.
- Document important architectural decisions.
- Record meaningful changes in the changelog.
- Test before declaring a feature complete.

No feature should be considered complete merely because the frontend has been implemented.

---

# 28. Final Technical Direction

SmartStudyPro will be developed as a modular monolithic application using native PHP, SQLite, HTML, CSS, and JavaScript.

The architecture will provide a common foundation for:

- Learning management.
- Student experiences.
- Educational commerce.
- Payment processing.
- Digital content delivery.
- Physical product fulfillment.
- AI-powered assistance.
- Live learning.
- Website content management.
- Administration and diagnostics.

The technical architecture must preserve the original SmartStudyPro brand while enabling the product to evolve into a comprehensive education platform.

**The guiding engineering principle is to build a reliable, integrated system that is simple enough to maintain, powerful enough to support the complete product vision, and flexible enough to evolve without unnecessary rewrites.**

---

**End of Technical Requirements Document**

**Document Owner:** SmartStudyPro Product Development  
**Version:** 1.0  
**Status:** Foundational Technical Specification