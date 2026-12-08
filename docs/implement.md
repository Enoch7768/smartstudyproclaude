# SmartStudyPro — Implementation Plan

**Document:** `docs/implement.md`  
**Version:** 1.0  
**Status:** Historical implementation sequence; current application baseline audited in Phase 0 on 9 December 2026. Current prioritized work is tracked in `docs/PRODUCT_IMPROVEMENT_PLAN.md`.  
**Product:** SmartStudyPro  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Primary runtime:** PHP 8.2+  
**Database:** SQLite through PDO  
**Frontend:** HTML, CSS, vanilla JavaScript  
**Timezone:** Africa/Kampala

---

## 1. Purpose

This document defines the implementation roadmap for SmartStudyPro. It translates the product requirements, software requirements, technical requirements, application flows, and architecture into a structured sequence of development activities.

The plan establishes:

- What must be implemented.
- The order in which features should be built.
- Dependencies between modules.
- Development milestones.
- Testing and quality requirements.
- Release-readiness criteria.
- Documentation and change-management expectations.

The goal is to deliver a complete, maintainable education and commerce platform without compromising the existing SmartStudyPro identity or introducing unnecessary complexity.

## 2. Implementation principles

All development must follow these principles:

1. **Preserve the product identity:** retain the SmartStudyPro name, existing logo, and original brand direction.
2. **Improve rather than replace:** improve the existing application and its design instead of unnecessarily rebuilding established working functionality.
3. **Build the foundation first:** routing, configuration, database access, authentication, and security must precede dependent features.
4. **Keep the architecture integrated:** use a modular PHP application rather than introducing unnecessary microservices.
5. **Avoid unnecessary dependencies:** use PHP, SQLite, PDO, HTML, CSS, and vanilla JavaScript wherever practical.
6. **Enforce permissions server-side:** frontend restrictions must never be treated as security controls.
7. **Test continuously:** each module must be verified locally before dependent modules are built on top of it.
8. **Design the entire experience:** public pages, authentication, student dashboards, commerce, administration, and diagnostics all require attention.
9. **Keep production and development separate:** debugging tools, diagnostics, and test payment behavior must not leak into production.
10. **Document every meaningful change:** implementation decisions, migrations, fixes, and known issues must be recorded.

## 3. Project scope

The implementation covers:

| Area | Deliverable |
|---|---|
| Application foundation | Configuration, routing, database, error handling |
| Public website | Complete responsive public-facing website |
| Authentication | Registration, login, logout, account recovery |
| Student experience | Dashboard, profile, learning overview |
| Learning management | Courses, lessons, assessments, progress |
| Live and physical learning | Scheduling, attendance, meeting information |
| Digital products | Reading, downloads, access entitlements |
| Physical products | Catalog, inventory, delivery |
| Commerce | Cart, checkout, orders |
| Payments | PayPal and DPO integrations |
| AI companion | Groq-powered learning assistance |
| Notifications | In-app notification system |
| Certificates | Completion validation and certificate generation |
| Administration | Integrated administrative dashboard |
| CMS | Page editing, content management, media management |
| Page builder | Controlled visual editing across eligible site pages |
| Diagnostics | Restricted developer diagnostics and logs |
| Deployment | Production configuration, backup, and release process |

## 4. Development phases

<escape>### Phase 0 — Repository assessment and baseline</escape>

**Objective:** Understand the existing application before changing it.

Tasks:

- Inspect the repository structure and existing PHP entry points.
- Identify existing routes, controllers, services, templates, database schemas, and assets.
- Review the original SmartStudyPro branding and existing design direction.
- Identify reusable components and working features.
- Identify duplicate, obsolete, incomplete, or conflicting implementations.
- Inspect database migrations and initialization logic.
- Inspect existing tests and determine which can run locally.
- Establish a reproducible local development environment.

Deliverables:

- Repository assessment.
- Existing-feature inventory.
- Technical debt and issue register.
- Baseline test report.
- Initial implementation checklist.

**Exit criteria:**

- The application can be started locally.
- Existing critical behavior is understood.
- Known failures are recorded.
- The implementation strategy does not unnecessarily discard working code.

### Phase 1 — Application foundation

**Objective:** Establish a stable application core.

Tasks:

1. Implement or verify environment-based configuration.
2. Establish the central application bootstrap.
3. Implement the front controller and clean URL routing.
4. Configure `APP_URL` and timezone handling.
5. Establish PDO database access.
6. Implement SQLite connection management.
7. Implement database migration and initialization mechanisms.
8. Establish centralized error handling.
9. Establish structured application logging.
10. Implement consistent response and error page handling.
11. Establish static asset delivery and cache behavior.
12. Configure private storage paths outside the public web root.

Core configuration:

- `APP_NAME`
- `APP_ENV`
- `APP_URL`
- `APP_DEBUG`
- `APP_TIMEZONE`
- `DB_PATH`
- `STORAGE_PATH`
- Payment provider credentials
- Groq API credentials

Deliverables:

- Working application bootstrap.
- Central router.
- Database foundation.
- Environment configuration.
- Error handling.
- Logging.
- Private storage foundation.

**Exit criteria:**

- Clean URLs resolve correctly.
- Static assets load correctly.
- SQLite connections work.
- Missing routes return controlled 404 responses.
- Production configuration does not expose sensitive details.
- Application startup works using the PHP built-in development server.

**Phase 1 progress — 8 December 2026**

Verified and implemented on the main branch:

- Environment configuration, central bootstrap, clean URL routing and the PDO/SQLite foundation are in place.
- SQLite transaction nesting recovers correctly after a failed deferred-constraint commit.
- Centralized error responses preserve HTTP status/content type, suppress exception details in production, and structured logs redact nested secrets and bearer tokens.
- Route parameters are decoded once, preventing double-encoded separators from changing route structure.
- Static asset URLs reject traversal and resolve file-version cache keys only inside public/assets.
- Apache applies immutable caching and nosniff to versioned static assets when mod_headers is enabled.
- Shared private-path validation rejects public-web-root paths and unprotected project-root paths for both STORAGE_PATH and DB_PATH, checks lexical paths and resolved symlink targets, preserves the protected storage subtree and external private paths, and keeps the explicit in-memory test database option. Apache independently denies direct web access to the storage subtree.
- CI starts the PHP built-in server and checks /health, a static CSS asset and a clean-route 404.
- The PHP suite reports 1030 passing assertions with no failures; CI also runs PHP lint, JavaScript syntax checks, fresh SQLite migrations and a built-in-server HTTP smoke test.

Still open before Phase 1 can be declared complete:

- Verify Apache/cPanel behavior for both supported document-root layouts on a real host.
- Perform a real backup-and-restore drill and verify private upload recovery.
- Verify storage permissions, log retention and session behavior under the production web-server user.
- Complete the remaining production-startup and operational checks; CI smoke coverage is not a substitute for production-host verification.
### Phase 2 — Security and authentication

**Objective:** Establish secure identity, sessions, and authorization.

Tasks:

- Registration.
- Login and logout.
- Password hashing and verification.
- Password recovery.
- Session regeneration.
- Session expiration.
- Login throttling.
- CSRF protection.
- Server-side authorization.
- Resource ownership checks.
- Centralized access policies.
- Administrative account protection.
- Separate developer diagnostics authorization.

Account model:

- Student/customer account.
- One administrator account with all administrative permissions for the initial release.
- Separate developer-only access for diagnostics.

Deliverables:

- Authentication module.
- Session management.
- Authorization policies.
- Account recovery.
- Security middleware or equivalent centralized request checks.

**Exit criteria:**

- Users cannot access another user's private records.
- Unauthenticated users cannot access protected routes.
- Administrative routes require administrator authorization.
- Developer diagnostics are independently restricted.
- State-changing requests are protected against CSRF.

### Phase 3 — Design system and complete frontend foundation

**Objective:** Establish a consistent, polished interface across the entire platform.

Tasks:

- Review and preserve the original SmartStudyPro brand colors.
- Integrate the existing logo.
- Define typography, spacing, layout, and component conventions.
- Establish navigation patterns.
- Create responsive page layouts.
- Build reusable buttons, forms, cards, tables, dialogs, and alerts.
- Implement accessible form validation and feedback.
- Implement theme preferences, including light and dark modes.
- Establish responsive breakpoints.
- Add purposeful transitions and motion.
- Respect reduced-motion preferences.
- Establish keyboard navigation and visible focus states.

Build reusable layouts for:

- Public website.
- Authentication.
- Student dashboard.
- Learning environment.
- Commerce.
- Administration.
- Developer diagnostics.

The frontend must be visually engaging without sacrificing clarity, performance, or accessibility.

Deliverables:

- Design system.
- Reusable frontend components.
- Responsive layouts.
- Navigation system.
- Theme support.
- Accessibility foundation.

**Implementation update — 3 December 2026:** Light/dark theme contrast was audited against the original SmartStudyPro palette without changing page composition. Admin primary buttons now use the theme-aware foreground token; focus rings and form focus borders use dedicated focus tokens. Automated checks verify 4.5:1 normal-text contrast and 3:1 focus-indicator contrast for the core light/dark tokens. This is a token-level gate, not a substitute for browser testing of every rendered component.

**Exit criteria:**

- Core layouts work on desktop, tablet, and mobile.
- Components are visually consistent.
- Keyboard navigation works.
- Text and interactive controls meet contrast requirements.
- No critical layout overflow or broken navigation remains.

### Phase 4 — Public website and content foundation

**Objective:** Deliver the complete public-facing website.

Tasks:

- Homepage.
- About page.
- Contact page.
- Course discovery.
- Course details.
- Product discovery.
- Product details.
- Frequently asked questions.
- Privacy policy.
- Terms and conditions.
- Other approved informational pages.
- Search and filtering.
- SEO metadata.
- Public content loading from the CMS.

Deliverables:

- Complete public website.
- Reusable page templates.
- Search and discovery.
- CMS-ready page structures.

**Exit criteria:**

- Public pages render correctly.
- Navigation links work.
- Content is consistent with SmartStudyPro branding.
- Pages are responsive.
- Search and filtering behave correctly.
- Public pages do not expose private application data.

### Phase 5 — Student dashboard and learning management

**Objective:** Implement the core learning experience.

Tasks:

**Student dashboard**

- Learning overview.
- Enrolled courses.
- Continue learning.
- Progress indicators.
- Bookmarks.
- Learning history.
- Goals and streaks.
- Certificates.
- Notifications.
- Account settings.

**Course management**

- Course creation and editing.
- Course categories.
- Course descriptions.
- Course pricing.
- Course delivery type.
- Course publication state.
- Course sections.
- Lesson organization.

**Learning experience**

- Lesson content.
- Video and document support.
- Lesson completion.
- Progress tracking.
- Bookmarks.
- Learning history.
- Course completion validation.

**Assessments**

- Quizzes.
- Questions and answer options.
- Attempt tracking.
- Score calculation.
- Pass thresholds.
- Assessment feedback.

Deliverables:

- Student dashboard.
- Course management.
- Lesson delivery.
- Progress tracking.
- Assessment engine.

**Exit criteria:**

- Students can access only courses they are entitled to use.
- Progress is persisted correctly.
- Assessment scores are calculated server-side.
- Course completion is based on configured completion rules.
- Learning data remains isolated between accounts.

### Phase 6 — Live and physical learning

**Objective:** Support learning beyond self-paced app courses.

Supported delivery types:

1. Self-paced app courses.
2. Live online courses.
3. Physical/in-person courses.
4. Hybrid courses.

Tasks:

- Course delivery configuration.
- Live session scheduling.
- Zoom integration support.
- Google Meet integration support.
- Meeting information management.
- Session capacity where required.
- Physical venue information.
- Attendance records.
- Session notifications.
- Enrollment validation.
- Access to meeting links for eligible students only.

Deliverables:

- Live learning management.
- Physical learning management.
- Session scheduling.
- Attendance management.
- Protected meeting information.

**Exit criteria:**

- Each delivery type has a clear student experience.
- Meeting links are not publicly exposed.
- Only eligible students can access session information.
- Session dates and times are stored consistently.
- Attendance records are associated with the correct student and session.

### Phase 7 — Digital and physical commerce

**Objective:** Deliver a complete product purchasing and fulfillment experience.

**Digital products**

- Digital product catalog.
- Product details.
- File metadata.
- In-app reading.
- Download access.
- Separate read and download prices.
- Digital entitlement records.
- Access expiration and revocation.

**Physical products**

- Product catalog.
- Product variations where applicable.
- Inventory tracking.
- Stock availability.
- Delivery pricing.
- Delivery address.
- Fulfillment status.

**Commerce foundation**

- Shopping cart.
- Server-side price calculation.
- Order creation.
- Order item snapshots.
- Checkout validation.
- Order history.
- Purchase confirmation.

Deliverables:

- Digital product module.
- Physical product module.
- Cart and checkout.
- Inventory management.
- Order management.
- Digital access entitlements.

**Exit criteria:**

- Prices are calculated on the server.
- Digital reading and downloading enforce separate entitlements.
- Physical inventory is updated safely.
- Delivery pricing is calculated correctly.
- Orders retain the prices and product details applicable at purchase time.
- Unauthorized users cannot retrieve private digital files.

### Phase 8 — Payment integrations and financial workflows

**Objective:** Implement secure payment processing.

Payment providers:

- PayPal.
- DPO.

Tasks:

- Define a common payment provider interface.
- Implement provider-specific payment initiation.
- Implement server-side payment verification.
- Verify payment amounts and currencies.
- Verify provider references.
- Process provider callbacks or webhooks.
- Handle duplicate callbacks safely.
- Implement idempotent payment processing.
- Update order states transactionally.
- Record payment attempts and outcomes.
- Handle failed and pending payments.
- Implement eligible online-activity reimbursement workflows.

**Reimbursement restriction:**

Reimbursements are restricted to eligible online activities. Physical product purchases must not enter the reimbursement workflow.

**Payment safety rules:**

- Never trust a browser redirect as proof of payment.
- Never store raw card information.
- Never mark an order paid without verified provider confirmation.
- Disable demo payments in production.
- Keep payment credentials outside source control.

Deliverables:

- Payment provider abstraction.
- PayPal integration.
- DPO integration.
- Payment verification.
- Webhook handling.
- Payment records.
- Online-activity reimbursement workflow.

**Exit criteria:**

- Successful payments update the correct orders.
- Failed payments do not grant paid access.
- Duplicate callbacks do not duplicate transactions or entitlements.
- Amount and currency mismatches are rejected.
- Reimbursements cannot be created for physical products.
- Sandbox and production credentials remain separated.

### Phase 9 — AI learning companion

**Objective:** Introduce AI-assisted learning through Groq.

Tasks:

- Server-side Groq integration.
- Secure API key management.
- AI request handling.
- Conversation context management.
- Usage tracking.
- Token limits.
- Request throttling.
- Configurable usage budgets.
- Error and timeout handling.
- Safe rendering of AI responses.
- Protection against unnecessary personal-data exposure.

The AI companion should support learning activities while remaining an assistance feature rather than an authority for grading, payment, or account permissions.

Deliverables:

- AI service.
- Student-facing AI interface.
- Usage tracking.
- Token-budget enforcement.
- Error handling.

**Exit criteria:**

- API keys are never exposed to the browser.
- Usage limits are enforced server-side.
- Provider failures do not break the learning platform.
- Untrusted AI output is safely rendered.
- AI usage can be monitored and limited.

### Phase 10 — Notifications and certificates

**Objective:** Complete important student and administrative communication workflows.

Tasks:

- In-app notifications.
- Unread notification counts.
- Notification history.
- Enrollment notifications.
- Payment notifications.
- Learning reminders.
- Session reminders.
- Assessment notifications.
- Certificate availability notifications.
- Certificate generation.
- Certificate verification.

Deliverables:

- Notification system.
- Notification preferences.
- Certificate generation.
- Certificate verification mechanism.

**Implementation update — 3 December 2026:** In-app history, unread state and preferences are implemented. Enrollment, payment, assessment-result and certificate-availability notifications are connected. The scheduled dispatcher now sends weekly learning reminders and 24-hour/one-hour reminders to registered live-session attendees. It is run through `tools/send-reminders.php`, with an every-15-minute cron entry documented in DEPLOYMENT.md. Dispatch records prevent duplicate reminders. Target-host cron and email delivery still require operational verification.

**Exit criteria:**

- Notifications are associated with the correct users.
- Unread and read states persist.
- Certificates are issued only when completion requirements are satisfied.
- Certificates can be verified without exposing private student information.

### Phase 11 — Administration and CMS

**Objective:** Deliver a complete integrated management experience.

**Administrative dashboard**

- Platform overview.
- Student management.
- Course management.
- Product management.
- Order management.
- Payment records.
- Eligible online-activity reimbursements.
- Inventory management.
- Session management.
- Notifications.
- Certificates.
- Platform settings.

**CMS**

- Page creation.
- Page editing.
- Page publishing.
- Draft management.
- Page metadata.
- Image and media management.
- Navigation management.
- Reusable content blocks.
- Visual main/footer navigation editing.
- Page starter templates.
- Content revisions where supported.

**Visual page builder — P0 release-critical by explicit product-owner priority override**

The page builder MUST work across eligible public website pages and approved editable content surfaces. The required quality bar is a professional visual publishing workflow comparable in polish and responsiveness to leading visual publishing tools.

Required capabilities:
- Visual draft canvas and accurate embedded preview.
- Drag-and-drop section placement/reordering with keyboard alternatives.
- Responsive desktop/tablet/mobile preview with per-device section width, spacing, alignment and visibility overrides.
- Shared background, spacing, width and alignment controls across every block type.
- Image focal-point positioning and bounded zoom.
- Searchable visual block/section library.
- Inline editing for supported content.
- Visual media picker with thumbnails, upload and alt text.
- Autosave or robust unsaved-change protection.
- Undo/redo and recoverable page revisions.
- Preview, validation and controlled publish/unpublish.
- Reusable shared sections with clear editing scope.
- Live unsaved storefront preview for catalogue and product detail copy, section ordering and visibility.

The developer terminal, diagnostics, security-sensitive application interfaces and system-controlled functionality remain excluded. Controlled components and validated content structures are mandatory; arbitrary PHP and unrestricted JavaScript must never execute.

**Verified CMS milestone — 3 December 2026:** the implementation includes drag-and-drop section insertion/reordering, reusable shared sections, inline canvas editing, searchable thumbnail media picker, stable-ID image replacement, gallery item editing, rich-text tools, serialized autosave, unsaved-change protection, durable undo/redo and revisions, nine-point image focal positioning, bounded zoom, shared section design controls, tablet/mobile layout overrides, responsive draft previews, and a live unsaved storefront preview for copy/order/visibility. The latest main-branch CI run [48071084048](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48068271344) passed 937 assertions, PHP lint, JavaScript syntax checks and fresh SQLite migrations. This remains PHP-level verification, not browser acceptance. The legacy CMS browser-acceptance suite is retired; manual browser/device and assistive-technology verification remain explicit release checks. Advanced image crop framing, deeper product-detail composition, full cross-template/device coverage and assistive-technology review remain open.

It must not provide editing access to:

- Developer terminal.
- Internal diagnostics.
- Security-sensitive application interfaces.
- System-controlled functionality that must not be changed through content editing.

The page builder must use controlled components and validated content structures. It must not execute arbitrary PHP or unrestricted JavaScript.

**Implementation update — 3 December 2026:** CMS block schemas now share validated background, spacing, width and alignment controls, with tablet/mobile width, spacing, alignment and visibility overrides. Hero, image and gallery blocks support focal positioning and bounded zoom. The storefront editor applies unsaved copy, section ordering and visibility to its preview without persisting those edits. The active browser workflow now covers the full authoring path; its latest run must pass before these additions are considered browser-verified.

Deliverables:

- Integrated admin dashboard.
- CMS.
- Media management.
- Visual page builder.
- Publishing workflow.

**Exit criteria:**

- The administrator can manage all approved platform content.
- CMS changes appear correctly on the public website.
- The page builder works across supported page templates.
- Sensitive system interfaces remain protected.
- Administrative actions are validated and authorized server-side.

### Phase 12 — Developer diagnostics and operational tooling

**Objective:** Provide a restricted environment for investigating application issues.

Tasks:

- Developer-only diagnostics interface.
- Application logs.
- Error references.
- Request and response summaries.
- Database health information.
- Storage health information.
- Integration health information.
- Performance indicators.
- Probable-cause information where available.
- Support-reference lookup.
- Safe diagnostic exports where appropriate.

The diagnostics area must remain separate from the student experience and regular administration.

Sensitive values must be redacted. Diagnostics must not expose passwords, session identifiers, API keys, payment credentials, or private file contents.

Deliverables:

- Restricted diagnostics interface.
- Structured logs.
- Support references.
- Health checks.
- Operational troubleshooting tools.

**Implementation update — 3 December 2026:** The developer-only screen now includes health checks, support-reference log lookup, secret redaction, probable-cause hints and bounded summaries for failed or slow requests. Summaries contain a request ID, route template, response status, duration and content type only; request/response payloads, query values and headers are not stored. The table retains the latest 1,000 records. Real-production incident review and validation of probable-cause usefulness remain outstanding.

**Exit criteria:**

- Diagnostics are inaccessible to unauthorized users.
- Errors can be traced using support references.
- Sensitive information is redacted.
- Production users receive safe error messages.
- Diagnostics do not expose internal server paths or secrets.

### Phase 13 — Full quality assurance

**Objective:** Validate the complete platform before release.

Testing must cover:

**Functional testing**

- Authentication.
- Course enrollment.
- Learning progress.
- Assessments.
- Certificates.
- Live sessions.
- Physical courses.
- Digital product access.
- Physical product checkout.
- Payments.
- Reimbursements.
- CMS publishing.
- Page builder behavior.
- Administration.
- Notifications.
- AI usage limits.

**Security testing**

- Authentication bypass.
- Authorization bypass.
- IDOR.
- CSRF.
- XSS.
- SQL injection.
- Session fixation.
- File upload validation.
- Private file access.
- Payment callback verification.
- Replay and duplicate processing.
- Secret exposure.

**Frontend testing**

- Responsive layouts.
- Browser compatibility.
- Navigation.
- Forms.
- Theme switching.
- Keyboard navigation.
- Screen-reader usability.
- Reduced-motion behavior.
- Loading, empty, error, and success states.

**Performance testing**

- Initial page rendering.
- Database query behavior.
- Large course catalogs.
- Product listings.
- File downloads.
- AI request handling.
- Concurrent payment callbacks.

**Regression testing**

Every critical fix must be followed by tests covering the affected functionality and relevant dependent modules.

Deliverables:

- Local test reports.
- Security test report.
- Accessibility review.
- Browser test report.
- Regression results.
- Defect register.

**Exit criteria:**

- No unresolved release-blocking defects.
- Critical user journeys pass.
- Payment and entitlement tests pass.
- No known critical security vulnerabilities remain.
- Responsive and accessibility checks meet release targets.

### Phase 14 — Deployment and release

**Objective:** Prepare and deploy a production-ready SmartStudyPro release.

Tasks:

1. Review production environment variables.
2. Configure the production database.
3. Configure private storage.
4. Configure HTTPS.
5. Configure production payment credentials.
6. Verify production Groq credentials and limits.
7. Disable debug mode.
8. Disable demo payments.
9. Restrict internal files and directories.
10. Configure backups.
11. Test database restoration.
12. Verify application permissions.
13. Run final smoke tests.
14. Verify all critical user journeys.
15. Prepare release notes.
16. Record the release version.

Deliverables:

- Production configuration.
- Deployment checklist.
- Backup and restoration procedure.
- Release notes.
- Final acceptance report.

**Exit criteria:**

- Production configuration is secure.
- HTTPS is active.
- Backups are verified.
- Payment integrations are configured correctly.
- Critical user journeys pass in the release environment.
- No known release-blocking issues remain.

---

## 5. Implementation priority

The following priority order should guide development when time or resources are limited.

| Priority | Features |
|---|---|
| P0 — Essential | Foundation, security, authentication, public website, courses, learning, commerce, payments, admin |
| P1 — Important | Live learning, physical learning, digital entitlements, notifications, certificates |
| P2 — Enhancement | AI companion enhancements, advanced analytics, additional themes, advanced diagnostics |

P0 does not mean that security, privacy, or accessibility can be postponed. These are cross-cutting requirements and must be addressed from the beginning.

## 6. Dependencies and implementation order

Some modules cannot be implemented reliably until their foundations exist.

| Module | Depends on |
|---|---|
| Authentication | Application foundation, database |
| Authorization | Authentication |
| Public website | Routing, frontend foundation |
| Student dashboard | Authentication, authorization |
| Course management | Database, administration |
| Learning experience | Courses, enrollment, authorization |
| Assessments | Courses, learning records |
| Certificates | Completion and assessment rules |
| Live learning | Courses, enrollment, notifications |
| Digital products | Commerce, private storage, entitlements |
| Physical products | Commerce, inventory |
| Checkout | Cart, products, pricing |
| Payments | Checkout, order management |
| Reimbursements | Verified payments, eligible online activities |
| AI companion | Authentication, server configuration |
| Notifications | User accounts, event-producing modules |
| CMS | Routing, database, storage, frontend foundation |
| Page builder | CMS, page templates, content validation, media library, responsive preview and revision controls |
| Diagnostics | Logging, configuration, authorization |
| Deployment | All release-critical modules |

## 7. Milestones

Milestones represent completed, testable outcomes rather than arbitrary dates.

| Milestone | Completion outcome |
|---|---|
| M0 | Repository assessment completed |
| M1 | Application foundation operational |
| M2 | Authentication and security foundation operational |
| M3 | Design system and public website operational |
| M4 | Student dashboard and LMS operational |
| M5 | Live and physical learning operational |
| M6 | Digital and physical commerce operational |
| M7 | Payments and financial workflows operational |
| M8 | AI, notifications, and certificates operational |
| M9 | Administration and core CMS operational |
| M9A | P0 visual CMS builder, drag-and-drop, live preview and visual media library accepted |
| M10 | Diagnostics and operational tooling operational |
| M11 | Quality assurance completed |
| M12 | Production release approved |

A milestone is not complete merely because its screens exist. Its backend behavior, authorization, validation, error handling, and tests must also be complete.

## 8. Development workflow

Every implementation task should follow the same workflow.

### Step 1 — Inspect

- Read the existing implementation.
- Identify affected modules.
- Review dependencies.
- Identify expected behavior.
- Check for existing reusable code.

### Step 2 — Plan

- Define the intended change.
- Identify affected database tables and routes.
- Identify security implications.
- Identify frontend and backend work.
- Define acceptance criteria.

### Step 3 — Implement

- Make the smallest coherent change.
- Follow existing architecture conventions.
- Avoid unnecessary dependencies.
- Preserve working functionality.
- Keep secrets outside source control.

### Step 4 — Test

- Run PHP syntax checks.
- Run relevant unit or smoke tests.
- Test database migrations.
- Test routes and user journeys.
- Verify authorization.
- Test responsive behavior where relevant.

### Step 5 — Review

- Inspect changed files.
- Check for regressions.
- Check logs and application output.
- Verify the intended behavior.
- Record any remaining limitations.

### Step 6 — Document

- Update the changelog.
- Update relevant technical documentation.
- Record migration details.
- Record test outcomes.
- Record known issues.

## 9. Local development and testing

GitHub Actions must not be a prerequisite for validating development work.

The application should support local validation on Windows using PHP CLI and the PHP built-in server.

Example commands:

```powershell
php -v
php -l index.php
php -S localhost:3000 -t public
```

The exact document root and server command must match the repository's actual directory structure.

Additional validation should include:

- PHP syntax checks across application files.
- Database migration checks.
- Route smoke tests.
- Authentication tests.
- Authorization tests.
- Commerce and payment tests using sandbox environments.
- Browser automation using Playwright where configured.
- Manual mobile and desktop checks.

A test result must be recorded accurately:

- **Passed:** the test was executed and succeeded.
- **Failed:** the test was executed and failed.
- **Blocked:** the test could not be executed because a dependency or environment requirement was unavailable.
- **Not run:** the test has not been executed.

Never describe an unexecuted test as passed.

## 10. Database implementation strategy

Database changes must be incremental and reversible where practical.

Requirements:

- Use versioned migrations.
- Avoid destructive schema changes without a migration plan.
- Add indexes for frequently queried fields.
- Use foreign keys where appropriate.
- Use transactions for multi-step financial and entitlement operations.
- Test migrations against a fresh database.
- Test migrations against an existing database.
- Preserve important existing user and business data.
- Document schema changes.

Financial and entitlement operations must be designed to avoid partial state updates.

For example, a verified payment and the corresponding order transition must be handled consistently, with duplicate provider callbacks safely rejected or treated idempotently.

## 11. Frontend implementation strategy

Frontend work should be organized around reusable components and consistent page layouts.

Recommended order:

1. Global tokens and typography.
2. Navigation and responsive layout.
3. Forms and validation.
4. Buttons and interactive components.
5. Cards and content layouts.
6. Dialogs and notifications.
7. Dashboard components.
8. Learning components.
9. Commerce components.
10. Administration components.
11. Page-builder components.
12. Diagnostics components.

Every major page must include:

- Loading state where applicable.
- Empty state.
- Validation state.
- Error state.
- Success state.
- Responsive behavior.
- Keyboard interaction.
- Appropriate accessibility labels.

Motion must support comprehension and interaction rather than becoming a distraction.

## 12. Security implementation gates

Security is a requirement throughout the implementation, not a final polishing phase.

Before a module is considered complete, verify:

- Authentication requirements.
- Server-side authorization.
- CSRF protection.
- Output escaping.
- Prepared SQL statements.
- Input validation.
- Safe file handling.
- Secure logging.
- Sensitive-data handling.
- Correct error behavior.

Additional gates apply to sensitive modules:

**Payments:** provider verification, amount and currency matching, idempotency, callback authenticity.

**Digital products:** private storage, per-request entitlement checks, protected downloads.

**CMS:** controlled content structures, safe rendering, restricted editing permissions.

**AI:** server-side credentials, token budgets, safe output rendering, data minimization.

**Diagnostics:** separate access restrictions and secret redaction.

## 13. Release acceptance criteria

SmartStudyPro is ready for production only when all release-critical criteria are satisfied.

### Platform

- [ ] Application starts in the target production environment.
- [ ] Clean URLs work.
- [ ] Static assets load correctly.
- [ ] Environment configuration is secure.
- [ ] Database initialization and migrations work.
- [ ] Error handling is consistent.

### Accounts and security

- [ ] Registration and login work.
- [ ] Password recovery works.
- [ ] Session handling is secure.
- [ ] Authorization is enforced server-side.
- [ ] Administrative access is protected.
- [ ] Developer diagnostics are restricted.

### Learning

- [ ] Course discovery works.
- [ ] Enrollment works.
- [ ] Lesson access is protected.
- [ ] Progress is persisted.
- [ ] Assessments are calculated correctly.
- [ ] Completion rules work.
- [ ] Certificates are issued correctly.

### Learning delivery

- [ ] App-based courses work.
- [ ] Live online sessions work.
- [ ] Physical sessions work.
- [ ] Hybrid delivery works.
- [ ] Meeting information is protected.

### Commerce

- [ ] Digital products can be purchased.
- [ ] Reading and download prices are enforced separately.
- [ ] Physical products can be purchased.
- [ ] Inventory is managed correctly.
- [ ] Delivery pricing works.
- [ ] Orders are persisted correctly.

### Payments

- [ ] PayPal sandbox tests pass.
- [ ] DPO integration tests pass.
- [ ] Payment verification works.
- [ ] Duplicate callbacks are safe.
- [ ] Failed payments do not grant entitlements.
- [ ] Reimbursement restrictions are enforced.
- [ ] Production demo payments are disabled.

### Administration and content

- [ ] Administrator dashboard works.
- [ ] Course and product management work.
- [ ] Order management works.
- [ ] CMS publishing works.
- [ ] Page builder works across supported pages.
- [ ] Protected system interfaces cannot be edited through the page builder.

### Quality and operations

- [ ] Responsive layouts pass review.
- [ ] Accessibility review is complete.
- [ ] Critical browser tests pass.
- [ ] Security checks pass.
- [ ] Backups are configured.
- [ ] Restoration is tested.
- [ ] Logs do not expose secrets.
- [ ] Release notes are prepared.

## 14. Risk register

| Risk | Impact | Mitigation |
|---|---|---|
| Existing code is tightly coupled | High | Inspect before modifying; implement incrementally |
| Database changes break existing data | High | Versioned migrations and backups |
| Static assets fail to load | High | Verify document root, asset URLs, MIME types, and routing |
| Payment callbacks are duplicated | High | Idempotency and transaction-safe processing |
| Unauthorized digital file access | High | Private storage and entitlement checks |
| CMS changes damage page layouts | Medium | Controlled blocks, validation, previews, and revisions |
| AI usage becomes expensive | Medium | Server-side quotas and token limits |
| Poor mobile experience | High | Responsive testing throughout development |
| Security issues remain undetected | High | Continuous security checks and release gates |
| CI usage is unavailable | Medium | Reproducible local test commands and recorded results |
| Scope expands excessively | Medium | Priorities, milestones, and explicit acceptance criteria |

## 15. Change management

Every meaningful implementation change must be recorded in `CHANGELOG.md`.

Each entry should include:

- Date.
- Version or development milestone.
- Changed modules.
- Files or areas affected.
- What changed.
- Why it changed.
- Tests executed.
- Test outcomes.
- Known limitations.

Recommended entry format:

```markdown
## [Unreleased]

### Added
- Description of new functionality.

### Changed
- Description of modified behavior.

### Fixed
- Description of the issue resolved.

### Security
- Description of security-related changes.

### Database
- Description of schema or migration changes.

### Testing
- Commands executed and their outcomes.

### Known Issues
- Remaining issues and blockers.
```

Do not claim that functionality is implemented until the code and its relevant tests confirm it.

## 16. Documentation maintenance

The implementation must keep these documents aligned:

| Document | Responsibility |
|---|---|
| `PRD.md` | Product goals and scope |
| `TRD.md` | Technical requirements |
| `APP_FLOW.md` | User journeys and navigation |
| `SRS.md` | Functional and non-functional requirements |
| `ARCHITECTURE.md` | Application structure and technical boundaries |
| `SECURITY.md` | Security controls and threat model |
| `IMPLEMENTATION_PLAN.md` | Development sequence and milestones |
| `UI_UX_DESIGN_BRIEF.md` | Visual design and experience requirements |
| `CHANGELOG.md` | Historical record of changes |

When implementation decisions change, update the relevant documentation instead of allowing conflicting specifications to accumulate.

## 17. Definition of done

A feature is complete only when:

1. Its intended behavior is implemented.
2. Its interface is integrated into the application.
3. Backend validation is present.
4. Authorization is enforced.
5. Database changes are documented and tested.
6. Error and empty states are handled.
7. Responsive behavior is verified.
8. Relevant automated or manual tests are executed.
9. No known critical regression remains.
10. Documentation and changelog entries are updated.

A visually complete screen is not equivalent to a completed feature.

## 18. Recommended immediate execution sequence

The first implementation cycle should focus on the following:

1. Audit the current SmartStudyPro repository.
2. Establish a reliable local baseline.
3. Resolve application startup, routing, and asset delivery issues.
4. Verify database initialization and migrations.
5. Establish configuration and security foundations.
6. Build the reusable design system.
7. Complete the public website.
8. Implement authentication and the student dashboard.
9. Build the learning management foundation.
10. Continue through commerce, payments, administration, and remaining modules.

Do not begin by implementing isolated visual features while the application foundation is unstable.

## 19. Final implementation objective

The completed SmartStudyPro platform must provide a coherent experience for visitors, students, customers, administrators, and authorized developers.

The platform must combine education, digital and physical commerce, online and in-person learning, AI-assisted learning, content management, and operational diagnostics within one maintainable application.

The final release must be secure, responsive, accessible, testable, and operational without unnecessary external dependencies or reliance on unavailable CI services.

**Implementation success is measured by working end-to-end user journeys, verified business rules, reliable operations, and a polished user experience—not by the number of screens or files created.**