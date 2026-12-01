# SmartStudyPro — System Architecture

**File:** `docs/ARCHITECTURE.md`  
**Version:** 1.0  
**Status:** Proposed Architecture Baseline  
**Product:** SmartStudyPro  
**Backend:** PHP 8+  
**Database:** SQLite  
**Database Access:** PDO  
**Frontend:** HTML, CSS, JavaScript  
**Architecture Style:** Modular Monolith  
**Related Documents:** PRD.md, TRD.md, APP_FLOW.md, UI_UX_DESIGN_BRIEF.md, DATABASE.md, SRS.md

---

# 1. Architecture Vision

SmartStudyPro will use a modular monolithic architecture built with native PHP 8+, SQLite and a lightweight frontend.

The objective is to create a maintainable, secure and cohesive education and commerce platform without introducing unnecessary infrastructure.

The architecture must support:

- Public website.
- Authentication.
- Student workspace.
- Learning management.
- Course and lesson administration.
- Assessments and certificates.
- Digital and physical commerce.
- Payment integrations.
- Physical fulfillment.
- Digital entitlements.
- CMS and page builder.
- AI companion.
- Notifications.
- Administration.
- Developer diagnostics.

All modules must operate within one application and share common infrastructure.

## 1.1 Core Principles

1. Modular organization.
2. Clear separation of responsibilities.
3. Centralized routing.
4. Server-side authorization.
5. Reusable business services.
6. Transaction-safe database operations.
7. Secure file handling.
8. Environment-based configuration.
9. Minimal dependencies.
10. Consistent error handling.
11. Testable modules.
12. Original SmartStudyPro brand preservation.

## 1.2 Architecture Decision

<badge color="success">Selected</badge> **Modular monolith**

A modular monolith is appropriate because the application needs integrated workflows, a simple deployment process and low operational overhead.

The application should not be split into microservices in the initial release.

---

# 2. High-Level Architecture

<escape>
┌─────────────────────────────────────────────────────┐
│                    CLIENT DEVICES                    │
│                                                     │
│       Desktop | Tablet | Mobile | Foldables          │
└─────────────────────────┬───────────────────────────┘
                          │ HTTPS
                          ▼
┌─────────────────────────────────────────────────────┐
│                  WEB SERVER / PHP                    │
│                                                     │
│  Static Assets              index.php               │
│       │                       │                     │
│       │                       ▼                     │
│       │                ROUTER / FRONT CONTROLLER     │
│       │                       │                     │
│       │                       ▼                     │
│       │                MIDDLEWARE                    │
│       │                       │                     │
│       │                       ▼                     │
│       │                CONTROLLERS                   │
│       │                       │                     │
│       │                       ▼                     │
│       │                APPLICATION SERVICES          │
│       │                       │                     │
│       │                       ▼                     │
│       │                DATA ACCESS LAYER              │
│       │                       │                     │
│       ▼                       ▼                     │
│  CSS / JS / MEDIA          PDO / SQLITE               │
└───────────────────────────────┬─────────────────────┘
                                │
             ┌──────────────────┼──────────────────┐
             ▼                  ▼                  ▼
       PRIVATE STORAGE     EXTERNAL SERVICES    LOGGING
                           │                    │
                           ├─ PayPal            ├─ App logs
                           ├─ DPO               ├─ Audit logs
                           ├─ Groq              └─ Diagnostics
                           ├─ Zoom
                           └─ Google Meet
</escape>

The diagram represents logical responsibilities, not a requirement to deploy separate servers.

# 3. Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8+ |
| Database | SQLite |
| Database access | PDO |
| Frontend | HTML5 |
| Styling | CSS3 |
| Frontend behavior | JavaScript |
| Routing | Native PHP router |
| Sessions | PHP sessions or protected database-backed sessions |
| AI | Groq API |
| Payments | PayPal and DPO |
| Live meetings | Zoom and Google Meet |
| Browser testing | Playwright |
| Development server | PHP built-in server |

Avoid introducing frameworks, package managers or third-party libraries unless a concrete requirement justifies them.

# 4. Application Structure

Recommended project structure:

```text
smartstudypro/
│
├── app/
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Config.php
│   │   ├── Session.php
│   │   ├── Validator.php
│   │   ├── View.php
│   │   └── ErrorHandler.php
│   │
│   ├── Middleware/
│   │   ├── AuthenticationMiddleware.php
│   │   ├── AdminMiddleware.php
│   │   ├── DeveloperMiddleware.php
│   │   ├── CsrfMiddleware.php
│   │   ├── RateLimitMiddleware.php
│   │   └── SecurityHeadersMiddleware.php
│   │
│   ├── Modules/
│   │   ├── Auth/
│   │   ├── Users/
│   │   ├── Courses/
│   │   ├── Learning/
│   │   ├── Assessments/
│   │   ├── Certificates/
│   │   ├── Products/
│   │   ├── Commerce/
│   │   ├── Payments/
│   │   ├── Fulfillment/
│   │   ├── LiveLearning/
│   │   ├── Media/
│   │   ├── CMS/
│   │   ├── Notifications/
│   │   ├── AI/
│   │   ├── Admin/
│   │   └── Diagnostics/
│   │
│   ├── Integrations/
│   │   ├── Payments/
│   │   │   ├── PaymentGatewayInterface.php
│   │   │   ├── PayPalGateway.php
│   │   │   └── DpoGateway.php
│   │   ├── AI/
│   │   │   └── GroqClient.php
│   │   └── Meetings/
│   │       ├── ZoomClient.php
│   │       └── GoogleMeetClient.php
│   │
│   ├── Services/
│   └── Support/
│
├── bootstrap/
│   └── app.php
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── payments.php
│   ├── storage.php
│   └── integrations.php
│
├── database/
│   ├── migrations/
│   └── seeds/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   ├── fonts/
│   │   └── icons/
│   └── robots.txt
│
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── components/
│   │   ├── public/
│   │   ├── auth/
│   │   ├── student/
│   │   ├── admin/
│   │   └── errors/
│   ├── css/
│   └── js/
│
├── routes/
│   ├── web.php
│   ├── auth.php
│   ├── student.php
│   ├── admin.php
│   ├── api.php
│   └── developer.php
│
├── storage/
│   └── .gitkeep
│
├── tests/
│   ├── Unit/
│   ├── Integration/
│   ├── Feature/
│   ├── Security/
│   └── Browser/
│
├── tools/
│
├── docs/
│
├── bootstrap.php
├── index.php
└── .env.example
```

This is a logical target structure. Existing repository paths must be audited before moving files or creating duplicate infrastructure.

The project must have one clearly defined public document root. If the current hosting environment requires the repository root as its document root, the root entry point must safely delegate to the application while keeping sensitive directories inaccessible.

Do not blindly relocate an existing working project to match this diagram.

# 5. Request Lifecycle

Every normal HTTP request should follow a consistent lifecycle.

1. Web server receives the request.
2. Request reaches the public entry point.
3. Application bootstrap loads configuration.
4. Error handling and security defaults are initialized.
5. Request information is normalized.
6. Router matches the route.
7. Middleware executes.
8. Controller validates and processes the request.
9. Application service executes business logic.
10. Repository accesses SQLite through PDO.
11. Controller prepares the response.
12. Response is returned to the client.
13. Relevant activity and diagnostic information is recorded safely.

External services must not be called directly from templates or frontend code.

# 6. Core Architecture Components

## 6.1 Front Controller

The front controller is the single entry point for application requests.

Responsibilities:

- Load application bootstrap.
- Initialize the application.
- Dispatch requests to the router.
- Handle uncaught exceptions through the configured error handler.

It must not contain business logic.

## 6.2 Router

The router maps HTTP methods and URL patterns to controllers.

Responsibilities:

- Route registration.
- Parameter extraction.
- Route matching.
- Middleware association.
- Not-found handling.
- Method validation.

The router must support clean URLs without requiring users to navigate to PHP filenames.

## 6.3 Request and Response

`Request` provides a normalized representation of the incoming request.

`Response` handles:

- HTML responses.
- JSON responses.
- Redirects.
- Downloads.
- HTTP status codes.
- Response headers.

Controllers must not manually construct inconsistent HTTP responses.

## 6.4 Middleware

Middleware handles cross-cutting request requirements.

| Middleware | Responsibility |
|---|---|
| Authentication | Verify authenticated identity |
| Admin | Verify administrator authorization |
| Developer | Verify restricted diagnostics access |
| CSRF | Validate state-changing requests |
| Rate limiting | Restrict sensitive request frequency |
| Security headers | Apply appropriate response headers |

Middleware must execute before protected controller actions.

## 6.5 Controllers

Controllers translate HTTP requests into application operations.

They should:

- Validate request structure.
- Call application services.
- Handle expected errors.
- Return suitable responses.

Controllers must not become repositories or contain large business workflows.

## 6.6 Application Services

Application services implement business use cases.

Examples:

- RegisterUser.
- AuthenticateUser.
- PublishCourse.
- EnrollStudent.
- CompleteLesson.
- SubmitAssessment.
- IssueCertificate.
- CreateOrder.
- VerifyPayment.
- GrantDigitalEntitlement.
- ReserveInventory.
- ProcessReimbursement.
- PublishPage.

Services coordinate repositories, transactions and external integrations.

## 6.7 Repositories

Repositories provide structured database access.

Examples:

- UserRepository.
- CourseRepository.
- EnrollmentRepository.
- ProductRepository.
- OrderRepository.
- PaymentRepository.
- MediaRepository.
- PageRepository.

All database queries must use PDO prepared statements for user-controlled values.

Repositories should not contain presentation logic.

# 7. Module Architecture

## 7.1 Authentication Module

Responsibilities:

- Registration.
- Login.
- Logout.
- Password recovery.
- Email verification.
- Session management.
- Account status checks.

Dependencies:

- UserRepository.
- Session service.
- Mail service where configured.
- Security utilities.

## 7.2 Users Module

Responsibilities:

- User profile management.
- Address management.
- Account status.
- User activity.

The module must not expose another user's private information.

## 7.3 Courses Module

Responsibilities:

- Course creation.
- Course editing.
- Curriculum management.
- Course publication.
- Pricing.
- Course discovery.

## 7.4 Learning Module

Responsibilities:

- Enrollment authorization.
- Lesson access.
- Progress tracking.
- Bookmarks.
- Resume learning.
- Course completion.

The module must validate the relationship between the student, enrollment, course and requested lesson.

## 7.5 Assessments Module

Responsibilities:

- Assessment definitions.
- Question management.
- Attempt tracking.
- Answer submission.
- Scoring.
- Feedback.

Correct answers must remain protected until the appropriate submission and grading stage.

## 7.6 Certificates Module

Responsibilities:

- Completion validation.
- Certificate issuance.
- Certificate storage.
- Verification.
- Revocation.

Certificate issuance must be idempotent for the same eligible completion event.

## 7.7 Products Module

Responsibilities:

- Digital products.
- Physical products.
- Product pricing.
- Product publication.
- Inventory configuration.
- Product media.

## 7.8 Commerce Module

Responsibilities:

- Shopping carts.
- Checkout.
- Order creation.
- Order history.
- Order item snapshots.
- Total calculations.

The module is responsible for producing authoritative order records.

## 7.9 Payments Module

Responsibilities:

- Payment initialization.
- Provider selection.
- Payment verification.
- Callback processing.
- Payment event tracking.
- Payment status transitions.

Provider-specific implementation must be isolated behind a common interface.

## 7.10 Fulfillment Module

Responsibilities:

- Stock reservation.
- Stock release.
- Stock deduction.
- Shipment records.
- Delivery tracking.
- Fulfillment status.

Inventory operations must use transactions and prevent overselling.

## 7.11 Digital Entitlements Module

Responsibilities:

- Grant reading access.
- Grant downloading access.
- Validate entitlements.
- Revoke access where permitted.
- Authorize protected file delivery.

The module must not infer downloading permission from reading permission.

## 7.12 Live Learning Module

Responsibilities:

- Session scheduling.
- Meeting information.
- Registration.
- Capacity management.
- Physical session details.
- Student access.

External meeting credentials must be protected.

## 7.13 CMS Module

Responsibilities:

- Page management.
- Page builder.
- Content blocks.
- Media selection.
- Revisions.
- Publishing.
- SEO metadata.

The page builder must use an allowlisted set of supported blocks. It must not execute arbitrary PHP or unrestricted server-side code.

## 7.14 Media Module

Responsibilities:

- Upload validation.
- File metadata.
- Storage.
- Private delivery.
- Media library.
- File access authorization.

The module must keep private assets outside the public document root.

## 7.15 Notifications Module

Responsibilities:

- In-app notifications.
- Read status.
- Preferences.
- Transactional notifications.
- Relevant learning notifications.

Notification delivery must follow the result of the underlying operation.

## 7.16 AI Module

Responsibilities:

- Conversation management.
- Groq integration.
- Usage tracking.
- Token-limit enforcement.
- Context preparation.
- Error handling.

The AI module must not expose provider credentials or permit browser-controlled usage-limit bypasses.

## 7.17 Admin Module

Responsibilities:

- Administrative dashboard.
- Operational management.
- Reports.
- Settings.
- Administrative workflows.

The initial implementation supports one administrator account with all administrative permissions.

## 7.18 Diagnostics Module

Responsibilities:

- Error logging.
- Support references.
- Integration health.
- Performance information.
- Request diagnostics.
- Probable-cause information.

This module must have a separate access boundary and redact sensitive information.

# 8. Dependency Rules

The architecture must follow these rules:

1. Controllers may depend on application services.
2. Application services may depend on repositories and integration interfaces.
3. Repositories may depend on the database connection.
4. Integrations may depend on configuration and HTTP transport services.
5. Templates may receive prepared data but must not execute business workflows.
6. Frontend JavaScript must communicate with server-side routes rather than accessing the database.
7. Modules must not reach into another module's internal implementation unnecessarily.
8. Shared functionality must be provided through explicit services or interfaces.

Example:

<escape>
HTTP Request
    ↓
PaymentController
    ↓
VerifyPaymentService
    ├── PaymentRepository
    ├── OrderRepository
    ├── PaymentGatewayInterface
    └── EnrollmentService
</escape>

# 9. Payment Integration Architecture

## 9.1 Provider Interface

Define a shared contract for payment providers.

Conceptual methods:

```php
interface PaymentGatewayInterface
{
    public function initialize(array $payment): array;

    public function verify(string $reference): array;

    public function processWebhook(array $payload): array;
}
```

Actual method signatures must be standardized during implementation and must use validated domain objects or structured results where practical.

## 9.2 Payment Flow

<escape>
Customer
   │
   ▼
Checkout
   │
   ▼
Order Creation
   │
   ▼
Payment Initialization
   │
   ▼
PayPal / DPO
   │
   ▼
Provider Confirmation
   │
   ▼
Server-Side Verification
   │
   ▼
Idempotency Check
   │
   ▼
Database Transaction
   ├── Mark Payment Successful
   ├── Update Order
   ├── Create Enrollment
   ├── Grant Digital Entitlements
   └── Record Payment Event
   │
   ▼
Confirmation
</escape>

A browser redirect is not authoritative payment evidence.

External provider verification must occur before committing successful payment effects.

# 10. Database Architecture

SQLite is the authoritative persistence layer for the initial release.

The database access layer must:

- Maintain one configured connection strategy.
- Enable foreign keys.
- Use prepared statements.
- Apply migrations.
- Use transactions.
- Handle busy and locked database conditions.
- Avoid unnecessary repeated connection initialization.

Critical business workflows must use explicit transaction boundaries.

Do not mix database transactions with long-running external network requests.

## 10.1 Migration System

Migrations must be versioned and ordered.

Migration execution must:

- Detect previously applied versions.
- Apply pending migrations.
- Record successful application.
- Stop safely on failure.
- Support backups before production changes.

## 10.2 Database Portability

Database-specific SQL must be isolated where possible.

SQLite remains the initial implementation target. Future database migration should not require rewriting every application module.

# 11. Frontend Architecture

## 11.1 Presentation Layers

The frontend should be divided into:

- Shared layouts.
- Reusable components.
- Page templates.
- Page-specific styles.
- Reusable JavaScript modules.
- Application-specific interactions.

## 11.2 Design System

Centralize design tokens for:

- Brand colors.
- Typography.
- Spacing.
- Shadows.
- Borders.
- Radii.
- Motion.
- Responsive breakpoints.

Maintain one coherent design system across public, student and administration experiences.

## 11.3 Layout Separation

Use distinct layouts for:

- Public website.
- Authentication.
- Student workspace.
- Administration.
- Developer diagnostics.

They must share visual foundations without forcing identical navigation or content density.

## 11.4 JavaScript

JavaScript should enhance the server-rendered experience.

Appropriate responsibilities include:

- Form interactions.
- Navigation behavior.
- Page-builder interactions.
- Dynamic filters.
- Search enhancements.
- Assessment interactions.
- Media previews.
- Dashboard visualizations.

Sensitive business rules must remain server-side.

# 12. Routing Architecture

Routes must be declared centrally and grouped by responsibility.

Example:

```php
$router->get('/', [HomeController::class, 'index']);

$router->get('/courses', [CourseController::class, 'index']);
$router->get('/courses/{slug}', [CourseController::class, 'show']);

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);

$router->get('/student/dashboard', [DashboardController::class, 'index']);

$router->get('/admin', [AdminDashboardController::class, 'index']);

$router->post('/payments/webhook/{provider}', [PaymentWebhookController::class, 'handle']);
```

These are architectural examples, not a final exhaustive route list.

Routes must specify:

- HTTP method.
- Path.
- Controller action.
- Middleware.
- Expected parameters.
- Response type.

Do not expose sensitive actions through GET requests.

# 13. API Architecture

Internal JSON endpoints may be used where asynchronous interactions are needed.

API conventions:

- Consistent JSON structure.
- Appropriate HTTP status codes.
- Server-side authorization.
- CSRF protection for cookie-authenticated state-changing operations.
- Request validation.
- Rate limiting where appropriate.
- Safe error responses.

Example success response:

```json
{
  "success": true,
  "data": {},
  "message": "Operation completed."
}
```

Example error response:

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Please check the submitted information."
  }
}
```

Do not return stack traces or secrets through API responses.

# 14. File Storage Architecture

Use separate storage areas for public and private files.

Conceptual structure:

```text
private-storage/
    database/
    uploads/
        images/
        documents/
        videos/
        audio/
    courses/
    products/
    certificates/
    logs/
    backups/
```

The actual storage path must come from protected configuration.

Rules:

- Private files must not be directly addressable through public URLs.
- Uploaded filenames must be generated.
- Original filenames must be retained only as metadata.
- MIME types must be validated server-side.
- File extensions must be allowlisted.
- Executable uploads must be rejected.
- ZIP extraction must protect against archive traversal.
- Access must be authorized before streaming files.

# 15. External Integration Architecture

## 15.1 Groq

The AI integration must:

- Use server-side credentials.
- Enforce usage limits.
- Validate input.
- Handle timeouts.
- Handle rate limits.
- Handle unavailable services.
- Track usage.
- Avoid exposing sensitive conversation context unnecessarily.

## 15.2 PayPal and DPO

Payment integrations must:

- Initialize transactions securely.
- Verify payment results.
- Validate amounts and currencies.
- Process provider events idempotently.
- Protect credentials.
- Log safe transaction references.

## 15.3 Zoom and Google Meet

Meeting integrations must:

- Store supported session metadata.
- Protect meeting access.
- Avoid exposing private host credentials.
- Handle unavailable meeting services gracefully.

Integration depth must match the capabilities and credentials actually available from each provider.

# 16. Security Architecture

Security must be enforced at multiple layers.

## 16.1 Request Security

- Validate HTTP methods.
- Normalize and validate input.
- Apply CSRF protection.
- Apply rate limits to sensitive operations.
- Set security headers.
- Use secure session configuration.

## 16.2 Authorization

- Authenticate protected requests.
- Verify ownership of user-specific resources.
- Verify course enrollment.
- Verify product entitlements.
- Verify administrator access.
- Verify developer diagnostics access.

## 16.3 Data Security

- Use prepared statements.
- Hash passwords.
- Protect tokens.
- Redact logs.
- Validate uploads.
- Keep secrets outside public source files.

## 16.4 Payment Security

- Never trust client-side payment success.
- Verify provider results server-side.
- Enforce idempotency.
- Reconcile amounts and currencies.
- Keep payment credentials private.

## 16.5 Error Security

Production errors must not reveal:

- Filesystem paths.
- Stack traces.
- SQL statements.
- Credentials.
- Internal environment configuration.
- Private customer data.

# 17. Error Handling and Diagnostics

Use one centralized exception and error-handling strategy.

Errors should be classified into:

- Validation.
- Authentication.
- Authorization.
- Not found.
- Conflict.
- External service failure.
- Database failure.
- Unexpected application failure.

Every unexpected production failure should receive a useful support reference where appropriate.

The diagnostics interface should provide:

- Timestamp.
- Error category.
- Support reference.
- Safe request context.
- Relevant integration status.
- Probable cause where available.

Never display unrestricted diagnostic details to ordinary users.

# 18. Configuration Architecture

Application configuration must be centralized and environment-driven.

Example:

```dotenv
APP_NAME=SmartStudyPro
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_TIMEZONE=Africa/Kampala

DB_CONNECTION=sqlite
DB_DATABASE=/home/account/private/smartstudypro-storage/database.sqlite

STORAGE_PATH=/home/account/private/smartstudypro-storage

DEMO_PAYMENTS_ALLOWED=false
```

Additional provider credentials must be loaded from protected environment configuration.

Rules:

- `.env` must not be publicly accessible.
- `.env.example` must contain placeholders only.
- Secrets must never be committed.
- Production debug output must be disabled.
- APP_URL must be used for canonical URLs and asset references.
- Configuration must be validated during bootstrap.

# 19. Deployment Architecture

The application must support conventional PHP hosting.

Recommended deployment arrangement:

```text
Web Server
    │
    ▼
Public Document Root
    ├── index.php
    ├── assets/
    └── robots.txt

Application Code
    ├── app/
    ├── config/
    ├── routes/
    ├── resources/
    └── database/

Private Storage
    ├── database.sqlite
    ├── uploads/
    ├── courses/
    ├── products/
    ├── logs/
    └── backups/
```

The private storage directory must not be publicly served.

If the hosting provider does not allow a separate public document root, use appropriate server configuration and deny rules to protect internal application and storage directories.

## 19.1 Local Development

The system must run with the PHP built-in server.

Example:

```powershell
php -S localhost:3000 -t public
```

The command assumes `public/` is the configured document root and that routing fallback is configured.

If the repository uses a root-level front controller instead, the development command must reflect the actual project structure.

## 19.2 Production

Production deployment must include:

- HTTPS.
- Protected configuration.
- Private storage.
- Database backup.
- Migration verification.
- Static asset verification.
- Payment integration verification.
- Error logging.
- Correct application URL configuration.

# 20. Performance Architecture

Performance improvements should focus on:

- Indexed database queries.
- Efficient page rendering.
- Image optimization.
- Lazy loading.
- Limited JavaScript.
- Reusable CSS.
- Appropriate caching.
- Reduced external requests.
- Avoiding unnecessary database queries.

Caching must not bypass authorization for private resources.

## 20.1 SQLite Operational Considerations

SQLite is appropriate for the initial deployment, but concurrent writes must be managed carefully.

The application should:

- Keep write transactions short.
- Avoid network requests during write transactions.
- Configure a busy timeout.
- Monitor database size.
- Maintain backups.
- Test write contention.
- Avoid unbounded log growth in the database.

# 21. Testing Architecture

Testing should be organized into:

```text
tests/
    Unit/
    Integration/
    Feature/
    Security/
    Browser/
```

### Unit tests

Test isolated business logic.

### Integration tests

Test database repositories and external service adapters.

### Feature tests

Test complete server-side workflows.

### Security tests

Test authorization, validation and attack resistance.

### Browser tests

Test actual user workflows and responsive behavior.

Critical browser workflows should include:

1. Registration and login.
2. Course discovery and enrollment.
3. Lesson access and completion.
4. Assessment submission.
5. Product purchase.
6. Payment verification.
7. Digital reading and downloading access.
8. Physical product checkout.
9. Admin course management.
10. CMS page editing and publishing.

All testing must be executable locally. A CI service must not be assumed available.

# 22. Architecture Decision Records

The following decisions establish the initial architecture baseline.

| ID | Decision | Rationale |
|---|---|---|
| ADR-001 | Modular monolith | Simple deployment and clear module boundaries |
| ADR-002 | Native PHP 8+ | Matches runtime requirements |
| ADR-003 | SQLite | Lightweight initial persistence |
| ADR-004 | PDO | Native database access and prepared statements |
| ADR-005 | Central front controller | Consistent routing and request handling |
| ADR-006 | Server-rendered HTML with JavaScript enhancements | Reduced frontend complexity |
| ADR-007 | Private file storage | Protects restricted content |
| ADR-008 | Payment gateway interface | Isolates provider-specific logic |
| ADR-009 | Centralized configuration | Protects secrets and simplifies deployment |
| ADR-010 | Local-first validation | Does not depend on unavailable CI usage |
| ADR-011 | Single administrator model | Matches initial administrative requirements |
| ADR-012 | Separate developer diagnostics | Limits exposure of sensitive technical information |

# 23. Architecture Quality Gates

Before implementation is accepted, verify:

- [ ] One authoritative application bootstrap exists.
- [ ] One authoritative router exists.
- [ ] Controllers are separated from business logic.
- [ ] Database access is centralized.
- [ ] PDO prepared statements are used.
- [ ] Critical workflows use transactions.
- [ ] Authorization is enforced server-side.
- [ ] Private storage is inaccessible publicly.
- [ ] Payment integrations are isolated.
- [ ] Provider callbacks are idempotent.
- [ ] CMS content cannot execute arbitrary server-side code.
- [ ] Error handling is centralized.
- [ ] Configuration is environment-driven.
- [ ] Developer diagnostics are restricted.
- [ ] The frontend uses a consistent design system.
- [ ] Local validation is documented.

# 24. Implementation Sequence

Recommended order:

1. Audit the existing repository.
2. Establish the actual application entry point.
3. Establish configuration loading.
4. Establish routing and middleware.
5. Establish database connection and migrations.
6. Establish shared response and error handling.
7. Implement authentication and user management.
8. Implement courses and learning.
9. Implement assessments and certificates.
10. Implement products and commerce.
11. Implement payments and entitlements.
12. Implement inventory and fulfillment.
13. Implement live learning.
14. Implement media storage.
15. Implement CMS and page builder.
16. Implement notifications.
17. Implement AI integration.
18. Implement administration.
19. Implement diagnostics.
20. Complete security, browser and performance testing.

The existing application must be audited before this sequence is applied. Do not duplicate existing working services or move tightly coupled files without validating their dependencies.

# 25. Definition of Done

The architecture is implemented successfully when:

1. The application has a clear modular structure.
2. The request lifecycle is consistent.
3. Routing and middleware work reliably.
4. Modules have defined responsibilities.
5. Database operations are safe and predictable.
6. Critical workflows are transaction-protected.
7. External integrations are isolated.
8. Private files are protected.
9. Business rules are enforced server-side.
10. Configuration is environment-driven.
11. Diagnostics are secure.
12. The system runs in the documented local and production environments.
13. Local tests validate critical workflows.
14. No unnecessary infrastructure or dependencies have been introduced.

---

# Final Architecture Principle

SmartStudyPro must be engineered as one integrated platform with clearly separated responsibilities.

The architecture should make the application easier to extend, test, debug and maintain without sacrificing the original product identity, operational simplicity or user experience.

**Build the platform as a cohesive system, not as disconnected features assembled into one website.**