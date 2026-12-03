# SmartStudyPro — Software Requirements Specification (SRS)

**File:** `docs/SRS.md`  
**Version:** 1.0  
**Status:** Proposed — Requirements Baseline  
**Product:** SmartStudyPro  
**System Type:** Web-based Learning Management, E-commerce and Content Management Platform  
**Database:** SQLite  
**Backend:** PHP 8+  
**Frontend:** HTML, CSS and JavaScript  
**Related Documents:** PRD.md, TRD.md, APP_FLOW.md, UI_UX_DESIGN_BRIEF.md, DATABASE.md

---

# 1. Introduction

## 1.1 Purpose

This Software Requirements Specification defines the functional and non-functional requirements of SmartStudyPro.

It describes what the system must do, how its major components should behave, the constraints governing implementation, and the conditions used to determine whether requirements have been satisfied.

This document is intended for:

- Software developers.
- UI/UX designers.
- Quality assurance engineers.
- System administrators.
- Product owners.
- Technical reviewers.
- Future maintainers.

## 1.2 Product Scope

SmartStudyPro is an integrated education and commerce platform that enables users to discover, purchase, access and complete educational experiences and products.

The system must support:

1. Public website and content management.
2. User registration and authentication.
3. Student dashboards.
4. Online and physical courses.
5. Self-paced learning.
6. Live online learning through supported meeting platforms.
7. Physical learning sessions.
8. Assessments and certificates.
9. Digital and physical products.
10. Shopping carts and checkout.
11. Online payment processing.
12. Digital content entitlements.
13. Physical inventory and fulfillment.
14. AI-powered learning assistance.
15. Notifications.
16. Administrative management.
17. Developer diagnostics.

The platform must operate as one coherent application rather than several disconnected systems.

## 1.3 Definitions

| Term | Definition |
|---|---|
| Student | A registered user accessing learning content |
| Customer | A user purchasing a course or product |
| Administrator | The account responsible for platform administration |
| Developer diagnostics | Restricted technical monitoring and troubleshooting tools |
| Course | An organized educational offering |
| Lesson | An individual unit within a course |
| Enrollment | A user's authorized participation in a course |
| Entitlement | Permission to access a purchased digital resource |
| CMS | Content Management System |
| Page builder | Visual interface for editing supported website pages |
| Payment provider | External service that processes payments |
| Reimbursement | An eligible repayment associated with an online activity |
| Minor currency unit | The smallest supported unit of a currency |

## 1.4 Intended Audience

The specification is intended to establish a shared understanding of system behavior.

Developers should use requirement IDs to track implementation. Testers should use the acceptance criteria to verify behavior. Product stakeholders should use the document to confirm scope.

## 1.5 Requirement Language

The following terms are used:

- **MUST:** Mandatory requirement.
- **SHOULD:** Strongly recommended requirement.
- **MAY:** Optional capability.

Each requirement has a unique identifier for traceability.

---

# 2. Overall System Description

## 2.1 Product Perspective

SmartStudyPro is a modular PHP application using SQLite for persistent data storage.

The application includes:

- Public-facing website.
- Authentication and account management.
- Student learning environment.
- Course management.
- Commerce and payment processing.
- Digital asset delivery.
- Physical order management.
- CMS and visual page builder.
- AI companion.
- Administrative dashboard.
- Developer diagnostics.

These components share authentication, data models, application services and a common design system.

## 2.2 User Classes

### 2.2.1 Visitor

A visitor is not authenticated.

Visitors can:

- Browse public pages.
- Discover courses.
- View product listings.
- Read public information.
- Register.
- Sign in.
- Contact the platform.
- View public policies.

Visitors cannot access protected learning content, private files or administrative functions.

### 2.2.2 Registered User

A registered user can:

- Manage their profile.
- Purchase available courses.
- Purchase digital and physical products.
- View orders.
- Access purchased learning experiences.
- Receive notifications.
- Use available student features.

### 2.2.3 Student

A student is a registered user with active learning access.

Students can:

- Access enrolled courses.
- View lessons.
- Track progress.
- Complete assessments.
- Bookmark learning resources.
- Attend eligible live sessions.
- Access earned certificates.
- Use the AI companion within applicable limits.

### 2.2.4 Administrator

The initial release supports one administrator account with all administrative permissions.

The administrator can manage:

- Students.
- Courses.
- Lessons.
- Assessments.
- Products.
- Orders.
- Payments.
- Eligible reimbursements.
- Inventory.
- Live sessions.
- CMS pages.
- Media.
- Notifications.
- Reports.
- Platform settings.

### 2.2.5 Developer

Developer access is restricted separately from ordinary student and administration experiences.

Authorized developers can access diagnostics, logs, integration health and technical troubleshooting information.

Developer diagnostics must not expose secrets or unnecessary private information.

## 2.3 Operating Environment

The system must support:

- PHP 8 or later.
- SQLite.
- PDO with SQLite support.
- Modern HTML, CSS and JavaScript.
- Modern desktop browsers.
- Modern mobile browsers.
- PHP built-in development server.
- Conventional PHP hosting environments that support the required extensions and writable private storage.

The system must not depend on a legacy CMS runtime.

## 2.4 Design and Implementation Constraints

1. The backend must use native PHP 8+.
2. SQLite must be the primary database.
3. PDO must handle database access.
4. The frontend must use HTML, CSS and JavaScript.
5. The application must support a single front controller and clean URL routing.
6. The application must use environment-based configuration.
7. The original SmartStudyPro brand identity must be preserved and improved.
8. Unnecessary third-party dependencies must not be introduced.
9. Restricted files must be stored outside the public web root.
10. No public `/install` route or public dependency downloader may be introduced.
11. GitHub Actions must not be a prerequisite for local validation.
12. The developer terminal must remain outside the CMS page builder.

---

# 3. Functional Requirements

## 3.1 Public Website

### FR-PUB-001 — Homepage

The system MUST provide a public homepage presenting SmartStudyPro and its learning and commerce offerings.

### FR-PUB-002 — Navigation

The system MUST provide consistent navigation to the major public sections.

### FR-PUB-003 — Public Pages

The system MUST support public information pages, including:

- About.
- Contact.
- Privacy policy.
- Terms and conditions.
- Frequently asked questions.
- Other administrator-managed pages.

### FR-PUB-004 — Course Discovery

Visitors MUST be able to browse published courses.

### FR-PUB-005 — Product Discovery

Visitors MUST be able to browse published digital and physical products.

### FR-PUB-006 — Search

The system SHOULD provide search across supported courses and products.

### FR-PUB-007 — Filtering

The system SHOULD support category, type, price and other relevant filters where applicable.

### FR-PUB-008 — Public Access Control

The system MUST prevent visitors from accessing protected student, administrative and private resource pages.

## 3.2 Authentication and Accounts

### FR-AUTH-001 — Registration

The system MUST allow users to create accounts using validated registration details.

### FR-AUTH-002 — Duplicate Prevention

The system MUST prevent duplicate accounts using the same normalized email address.

### FR-AUTH-003 — Secure Password Storage

Passwords MUST be stored using PHP's secure password hashing facilities.

### FR-AUTH-004 — Sign In

Registered users MUST be able to authenticate using valid credentials.

### FR-AUTH-005 — Sign Out

Authenticated users MUST be able to terminate their sessions.

### FR-AUTH-006 — Password Recovery

The system MUST support secure password recovery using expiring, single-use tokens.

### FR-AUTH-007 — Email Verification

The system SHOULD support email verification.

### FR-AUTH-008 — Session Security

The system MUST protect sessions against fixation and unauthorized reuse.

### FR-AUTH-009 — Account Status

The system MUST prevent suspended or deactivated accounts from accessing protected features.

### FR-AUTH-010 — Profile Management

Users MUST be able to update permitted profile information.

## 3.3 Student Dashboard

### FR-STU-001 — Dashboard

The system MUST provide an authenticated student dashboard.

### FR-STU-002 — Active Learning

Students MUST be able to view their active enrollments.

### FR-STU-003 — Continue Learning

Students SHOULD be able to resume their most recently accessed eligible lesson.

### FR-STU-004 — Progress Overview

Students MUST be able to view their course completion progress.

### FR-STU-005 — Learning History

The system SHOULD provide recent learning activity.

### FR-STU-006 — Bookmarks

Students MUST be able to save and access supported learning bookmarks.

### FR-STU-007 — Certificates

Students MUST be able to access certificates they have legitimately earned.

### FR-STU-008 — Notifications

Students MUST be able to view and manage their in-app notifications.

### FR-STU-009 — Learning Goals

The system SHOULD support personal learning goals and progress indicators.

### FR-STU-010 — Learning Streaks

The system MAY provide learning streaks based on qualifying activity.

## 3.4 Course Management

### FR-CRS-001 — Course Creation

The administrator MUST be able to create courses.

### FR-CRS-002 — Course Editing

The administrator MUST be able to edit course information.

### FR-CRS-003 — Course Publication

The administrator MUST be able to publish, unpublish and archive courses.

### FR-CRS-004 — Course Information

Courses MUST support:

- Title.
- Description.
- Cover media.
- Learning outcomes.
- Requirements.
- Course level.
- Delivery format.
- Duration.
- Pricing.
- Publication status.

### FR-CRS-005 — Course Formats

The system MUST support:

- App-based courses.
- Live online courses.
- Physical courses.
- Hybrid courses.

### FR-CRS-006 — Curriculum

The administrator MUST be able to organize courses into sections and lessons.

### FR-CRS-007 — Lesson Types

The system MUST support text, video, documents, images, audio, downloadable resources and assessments.

### FR-CRS-008 — Lesson Ordering

The administrator MUST be able to arrange curriculum sections and lessons.

### FR-CRS-009 — Preview Access

The administrator SHOULD be able to mark eligible lessons as publicly previewable.

### FR-CRS-010 — Enrollment

Eligible students MUST be able to enroll in courses through supported purchase or authorization workflows.

### FR-CRS-011 — Enrollment Protection

The system MUST verify enrollment before serving restricted course content.

### FR-CRS-012 — Course Archiving

Archiving a course MUST NOT silently destroy historical enrollments, orders or certificates.

## 3.5 Learning Experience

### FR-LRN-001 — Lesson Access

Students MUST be able to access lessons belonging to their eligible enrollments.

### FR-LRN-002 — Lesson Navigation

Students MUST be able to navigate between permitted lessons.

### FR-LRN-003 — Lesson Completion

Students MUST be able to mark eligible lessons as complete.

### FR-LRN-004 — Progress Calculation

The system MUST calculate course progress using authoritative completion records.

### FR-LRN-005 — Resume Position

The system SHOULD remember the student's last accessed lesson.

### FR-LRN-006 — Learning Resources

The system MUST enforce access permissions for restricted learning resources.

### FR-LRN-007 — Bookmark Management

Students MUST be able to add and remove supported bookmarks.

### FR-LRN-008 — Access Expiration

The system MUST prevent access when an enrollment has expired or been revoked.

## 3.6 Assessments

### FR-ASM-001 — Assessment Creation

The administrator MUST be able to create assessments associated with courses or lessons.

### FR-ASM-002 — Question Management

The administrator MUST be able to add, edit, order and remove assessment questions.

### FR-ASM-003 — Question Types

The system SHOULD support multiple-choice, true/false and other explicitly implemented question types.

### FR-ASM-004 — Assessment Instructions

Students MUST be able to view assessment instructions before beginning.

### FR-ASM-005 — Assessment Attempts

The system MUST record assessment attempts.

### FR-ASM-006 — Attempt Limits

The system MUST enforce configured attempt limits.

### FR-ASM-007 — Time Limits

The system SHOULD enforce configured assessment time limits.

### FR-ASM-008 — Answer Submission

Students MUST be able to submit answers through a protected server-side workflow.

### FR-ASM-009 — Results

The system MUST record assessment results and permitted feedback.

### FR-ASM-010 — Answer Protection

Correct answers MUST NOT be exposed to students before submission.

## 3.7 Certificates

### FR-CER-001 — Eligibility

The system MUST verify course completion requirements before issuing a certificate.

### FR-CER-002 — Certificate Generation

The system MUST generate a certificate for an eligible student.

### FR-CER-003 — Unique Identification

Each certificate MUST have a unique identifier or certificate number.

### FR-CER-004 — Verification

The system SHOULD provide a public certificate verification mechanism that does not reveal unnecessary student information.

### FR-CER-005 — Revocation

The administrator SHOULD be able to revoke certificates under documented circumstances.

## 3.8 Live and Physical Learning

### FR-LIVE-001 — Session Creation

The administrator MUST be able to create learning sessions.

### FR-LIVE-002 — Meeting Platforms

The system MUST support meeting information for Zoom and Google Meet.

### FR-LIVE-003 — Session Scheduling

The administrator MUST be able to set session start and end times.

### FR-LIVE-004 — Session Access

Students MUST only receive meeting access when authorized.

### FR-LIVE-005 — Registration

The system SHOULD support student registration for scheduled sessions.

### FR-LIVE-006 — Physical Sessions

The system MUST support physical learning sessions with location and scheduling information.

### FR-LIVE-007 — Capacity

The system SHOULD enforce configured session capacity.

### FR-LIVE-008 — Session Notifications

The system SHOULD notify eligible students about relevant scheduled sessions and changes.

## 3.9 Product Management

### FR-PROD-001 — Product Creation

The administrator MUST be able to create products.

### FR-PROD-002 — Product Types

The system MUST distinguish digital and physical products.

### FR-PROD-003 — Product Editing

The administrator MUST be able to update product information.

### FR-PROD-004 — Product Publication

The administrator MUST be able to publish, unpublish and archive products.

### FR-PROD-005 — Product Media

Products MUST support relevant cover images and media.

### FR-PROD-006 — Digital Product Pricing

The system MUST support separate reading and downloading prices where both options are offered.

### FR-PROD-007 — Physical Product Pricing

The system MUST support standard physical product pricing.

### FR-PROD-008 — Inventory

The system MUST track physical stock.

### FR-PROD-009 — Stock Protection

The system MUST prevent sales that exceed available stock.

### FR-PROD-010 — Product Availability

The system MUST communicate product availability accurately.

## 3.10 Digital Product Access

### FR-DIG-001 — Reading Entitlement

The system MUST grant reading access when a valid reading purchase is confirmed.

### FR-DIG-002 — Download Entitlement

The system MUST grant downloading access when a valid download purchase is confirmed.

### FR-DIG-003 — Separate Permissions

Reading and downloading permissions MUST be enforced independently.

### FR-DIG-004 — Authorized Delivery

The system MUST authorize users before delivering private digital files.

### FR-DIG-005 — Revocation

The system MUST support revocation or expiration of digital entitlements where permitted.

### FR-DIG-006 — File Restrictions

The system MUST validate uploaded file types and prevent executable uploads.

### FR-DIG-007 — Archive Safety

The system MUST safely handle ZIP files and prevent archive traversal.

## 3.11 Shopping Cart and Checkout

### FR-COM-001 — Cart Creation

The system MUST support shopping carts for registered customers.

### FR-COM-002 — Cart Items

Customers MUST be able to add and remove eligible items.

### FR-COM-003 — Quantity Management

Customers MUST be able to update supported item quantities.

### FR-COM-004 — Cart Validation

The server MUST validate item availability and pricing before checkout.

### FR-COM-005 — Checkout Summary

The system MUST show item totals, delivery charges, applicable discounts, applicable taxes and the final amount.

### FR-COM-006 — Delivery Details

The system MUST collect delivery details for applicable physical products.

### FR-COM-007 — Price Integrity

The server MUST calculate the final order total. Browser-submitted prices MUST NOT be trusted.

### FR-COM-008 — Order Creation

The system MUST create a persistent order record before initiating payment.

### FR-COM-009 — Order History

Customers MUST be able to view their own order history.

### FR-COM-010 — Historical Records

Changes to product or course pricing MUST NOT alter historical order item prices.

## 3.12 Payment Processing

### FR-PAY-001 — Payment Providers

The system MUST support PayPal and DPO integrations.

### FR-PAY-002 — Payment Initialization

The system MUST initiate payment using the selected supported provider.

### FR-PAY-003 — Server Verification

Payment success MUST be verified server-side.

### FR-PAY-004 — Callback Processing

The system MUST process payment callbacks safely.

### FR-PAY-005 — Idempotency

Repeated provider callbacks MUST NOT duplicate enrollments, entitlements or financial effects.

### FR-PAY-006 — Payment Failure

The system MUST record failed or cancelled payment attempts.

### FR-PAY-007 — Payment History

The system MUST preserve payment records and provider references.

### FR-PAY-008 — Amount Validation

The system MUST verify payment amount and currency against the expected order.

### FR-PAY-009 — Demo Payment Restrictions

Demo payment functionality MUST remain disabled in production unless explicitly enabled through protected configuration.

### FR-PAY-010 — Secret Protection

Payment credentials MUST never be exposed in frontend code or ordinary logs.

## 3.13 Reimbursements

### FR-REF-001 — Eligible Requests

The system MUST support reimbursements for eligible online activities according to platform policy.

### FR-REF-002 — Physical Purchase Exclusion

Physical product purchases MUST NOT qualify for the online reimbursement workflow.

### FR-REF-003 — Eligibility Validation

The system MUST validate reimbursement eligibility on the server.

### FR-REF-004 — Amount Validation

The system MUST prevent reimbursements exceeding the remaining eligible paid amount.

### FR-REF-005 — Administrative Review

The administrator MUST be able to review eligible reimbursement requests.

### FR-REF-006 — Status Tracking

The system MUST maintain reimbursement status and relevant timestamps.

### FR-REF-007 — Auditability

Reimbursement decisions MUST be auditable.

## 3.14 Physical Fulfillment

### FR-FUL-001 — Delivery Charges

The system MUST support configured delivery charges for physical products.

### FR-FUL-002 — Stock Reservation

The system SHOULD reserve available stock during the applicable checkout process.

### FR-FUL-003 — Fulfillment Status

The administrator MUST be able to update fulfillment status.

### FR-FUL-004 — Shipment Records

The system SHOULD support shipment and tracking information.

### FR-FUL-005 — Delivery Confirmation

The system SHOULD support delivery completion records.

### FR-FUL-006 — Inventory History

The system MUST maintain a record of relevant stock movements.

## 3.15 Content Management System

### FR-CMS-001 — Page Management

The administrator MUST be able to create, edit, publish, unpublish and archive public pages.

### FR-CMS-002 — Visual Page Builder

The system MUST provide a professional visual page-building experience with a draft canvas, drag-and-drop section placement/reordering, inline editing for supported text and media, searchable reusable sections, and keyboard-accessible alternatives. Every block type MUST expose validated shared background, spacing, width and alignment controls plus tablet/mobile width, spacing, alignment and visibility overrides. Image blocks MUST support validated focal-point positioning and bounded zoom. The editor MUST protect unsaved changes and MUST keep the draft preview synchronized after edits and reordering. The page builder is a P0 release requirement by explicit product-owner priority override.

### FR-CMS-003 — Content Blocks

The page builder MUST support defined content block types.

### FR-CMS-004 — Page Preview

The administrator MUST be able to preview changes before publication.

### FR-CMS-005 — Responsive Preview

The page builder MUST support desktop, tablet and mobile preview modes with accurate viewport widths and MUST preview per-device section overrides accurately. This is P0 release-critical.

### FR-CMS-006 — Media Library

The administrator MUST be able to manage permitted uploaded media through a searchable visual library with image thumbnails, upload, alt-text editing and safe replacement. This is P0 release-critical.

### FR-CMS-007 — Page Revisions

The system MUST preserve recoverable page revisions and allow the administrator to inspect and restore a prior revision without publishing it automatically.

### FR-CMS-008 — Page Builder Scope

The page builder MUST support the intended public website pages and content areas, excluding the developer terminal.

### FR-CMS-009 — Safe Content

The system MUST prevent arbitrary server-side code execution through page content.

### FR-CMS-010 — SEO Metadata

The administrator MUST be able to manage page titles, descriptions, indexability and supported canonical/social preview metadata.

### FR-CMS-011 — Page Starter Templates

The system MUST provide ready-to-edit page starter layouts for common publishing goals, including informational, course landing, resource collection, FAQ and contact pages. Templates MUST use the controlled block registry and remain fully editable after creation.

### FR-CMS-012 — Visual Navigation Management

The system MUST provide visual management of main and footer navigation links, including add, edit, remove and reorder operations. The editor MUST provide keyboard-accessible ordering controls and MUST validate labels and destinations server-side.

### FR-CMS-013 — Storefront Template Editing

The system MUST allow the administrator to configure approved storefront layouts for the homepage, product catalogue/collection pages and product detail pages using controlled sections and dynamic catalogue data. The editor MUST preview unsaved copy, visibility and section-order changes before saving. Product prices, availability, access entitlements and checkout behavior MUST remain system-controlled and MUST NOT be editable as arbitrary page markup. This is P0 release-critical by product-owner priority override.

### FR-CMS-014 — Draft Editing History

The system MUST provide undo/redo for supported editor changes and recoverable page revisions. Undo/redo MUST NOT publish content automatically.

## 3.16 Notifications

### FR-NOT-001 — In-App Notifications

The system MUST support in-app notifications.

### FR-NOT-002 — Read Status

Users MUST be able to mark notifications as read.

### FR-NOT-003 — Notification Preferences

Users SHOULD be able to manage supported notification preferences.

### FR-NOT-004 — Transactional Notifications

The system SHOULD notify users about important transactions and learning events.

### FR-NOT-005 — Notification Accuracy

Notifications MUST not imply that an action succeeded before the underlying operation is confirmed.

## 3.17 AI Companion

### FR-AI-001 — AI Interface

The system MUST provide an integrated AI companion interface.

### FR-AI-002 — Provider

The AI integration MUST support the selected Groq provider.

### FR-AI-003 — Server-Side Requests

AI provider requests MUST originate from the server.

### FR-AI-004 — Usage Limits

The system MUST enforce configured usage and token limits.

### FR-AI-005 — Usage Tracking

The system MUST record relevant AI usage.

### FR-AI-006 — Conversation History

The system SHOULD preserve conversation history where enabled.

### FR-AI-007 — Failure Handling

The system MUST handle provider timeouts, errors and unavailable services gracefully.

### FR-AI-008 — Secret Protection

AI provider credentials MUST remain server-side.

### FR-AI-009 — Contextual Assistance

The system SHOULD support relevant learning context where authorized and technically available.

## 3.18 Administration

### FR-ADM-001 — Admin Authentication

The system MUST protect administrative routes with authenticated administrator access.

### FR-ADM-002 — Single Administrator Model

The initial release MUST support one administrator account with all administrative permissions.

### FR-ADM-003 — Student Management

The administrator MUST be able to view and manage permitted student records.

### FR-ADM-004 — Course Administration

The administrator MUST be able to manage courses, sections, lessons and enrollments.

### FR-ADM-005 — Product Administration

The administrator MUST be able to manage products, prices and inventory.

### FR-ADM-006 — Order Administration

The administrator MUST be able to review and manage orders.

### FR-ADM-007 — Payment Administration

The administrator MUST be able to inspect payment statuses and references.

### FR-ADM-008 — Content Administration

The administrator MUST be able to manage public website content.

### FR-ADM-009 — Reports

The system SHOULD provide useful operational and business reports.

### FR-ADM-010 — Audit Trail

The system MUST record sensitive administrative actions.

### FR-ADM-011 — Confirmation

Destructive administrative actions MUST require confirmation.

### FR-ADM-012 — Permission Enforcement

Administrative permissions MUST be enforced on the server, not only by hiding frontend controls.

## 3.19 Developer Diagnostics

### FR-DEV-001 — Restricted Access

Developer diagnostics MUST be available only to separately authorized developers.

### FR-DEV-002 — Error Monitoring

The system SHOULD provide structured application error logs.

### FR-DEV-003 — Support References

The system SHOULD generate support references for relevant failures.

### FR-DEV-004 — Request Diagnostics

The system SHOULD provide safe request and response diagnostics.

### FR-DEV-005 — Integration Health

The system SHOULD expose the operational status of supported integrations.

### FR-DEV-006 — Probable Cause

The diagnostics interface SHOULD provide useful error context and probable causes where possible.

### FR-DEV-007 — Secret Redaction

Diagnostics MUST redact credentials, tokens, passwords and other sensitive data.

### FR-DEV-008 — Access Separation

Developer diagnostics MUST remain separate from ordinary student and administrative navigation.

---

# 4. External Interface Requirements

## 4.1 User Interface

The interface MUST:

- Preserve the original SmartStudyPro brand identity.
- Provide consistent navigation.
- Support responsive layouts.
- Use reusable design components.
- Communicate validation and error states.
- Support keyboard navigation.
- Respect reduced-motion preferences.
- Provide accessible form controls.
- Distinguish student, public and administration experiences.

The detailed visual direction is defined in `UI_UX_DESIGN_BRIEF.md`.

## 4.2 Software Interfaces

The system must integrate with:

| Service | Purpose |
|---|---|
| PayPal | Online payments |
| DPO | Online payments |
| Groq | AI companion |
| Zoom | Live learning |
| Google Meet | Live learning |

External services must be integrated through server-side application services.

## 4.3 Database Interface

The application MUST:

- Use SQLite.
- Access the database through PDO.
- Use prepared statements.
- Enforce foreign keys.
- Execute schema migrations.
- Use transactions for critical workflows.
- Avoid direct database access from frontend JavaScript.

## 4.4 File Storage Interface

The system MUST support protected storage for restricted uploads and learning materials.

The storage system MUST:

- Keep private files outside the public web root.
- Use generated filenames.
- Validate file types.
- Enforce size limits.
- Authorize file delivery.
- Prevent executable uploads.

## 4.5 Routing Interface

The application MUST support clean URLs through its central routing architecture.

Routes MUST:

- Use consistent HTTP methods.
- Enforce authentication where required.
- Enforce authorization server-side.
- Validate request input.
- Return appropriate status codes.
- Provide consistent error responses.

---

# 5. Non-Functional Requirements

## 5.1 Performance

### NFR-PERF-001

Common application pages SHOULD render promptly under normal supported hosting conditions.

### NFR-PERF-002

Database queries SHOULD use appropriate indexes.

### NFR-PERF-003

Large media assets SHOULD be optimized and lazy-loaded where appropriate.

### NFR-PERF-004

The application SHOULD avoid unnecessary frontend dependencies and excessive JavaScript execution.

### NFR-PERF-005

External service failures MUST NOT unnecessarily block unrelated application functionality.

### NFR-PERF-006

The application SHOULD remain usable on lower-powered devices and slower connections.

## 5.2 Security

### NFR-SEC-001

All user-controlled database values MUST be handled using prepared statements.

### NFR-SEC-002

The application MUST implement CSRF protection for state-changing requests.

### NFR-SEC-003

The application MUST prevent unauthorized access to protected resources.

### NFR-SEC-004

Passwords MUST use secure password hashing.

### NFR-SEC-005

Sessions MUST use secure configuration appropriate to the deployment environment.

### NFR-SEC-006

The application MUST validate uploaded files using server-side checks.

### NFR-SEC-007

The application MUST prevent unauthorized private file access.

### NFR-SEC-008

The application MUST escape untrusted output appropriately.

### NFR-SEC-009

The application MUST protect against common web vulnerabilities, including SQL injection, XSS, CSRF, path traversal and insecure direct object references.

### NFR-SEC-010

Secrets MUST be supplied through protected environment configuration or equivalent server-side configuration.

### NFR-SEC-011

Payment and entitlement operations MUST be protected against duplicate processing.

### NFR-SEC-012

Production error responses MUST NOT expose stack traces or sensitive internal details.

### NFR-SEC-013

The application SHOULD apply rate limiting to sensitive operations.

## 5.3 Reliability

### NFR-REL-001

The system MUST preserve transaction integrity during critical operations.

### NFR-REL-002

The system MUST handle failed external integrations gracefully.

### NFR-REL-003

The system MUST provide recoverable database migration procedures.

### NFR-REL-004

The system MUST support reliable backups and restoration.

### NFR-REL-005

Critical payment and enrollment workflows MUST be idempotent where retries can occur.

## 5.4 Usability

### NFR-USE-001

Core user workflows SHOULD be understandable without technical knowledge.

### NFR-USE-002

Primary actions MUST be visually identifiable.

### NFR-USE-003

Errors MUST provide useful explanations and recovery guidance.

### NFR-USE-004

Forms MUST provide understandable validation feedback.

### NFR-USE-005

The student workspace MUST prioritize learning activities.

### NFR-USE-006

The administration workspace MUST prioritize operational efficiency.

## 5.5 Accessibility

### NFR-ACC-001

The application MUST target WCAG 2.2 AA.

### NFR-ACC-002

Core workflows MUST be operable using a keyboard.

### NFR-ACC-003

Interactive elements MUST have accessible names.

### NFR-ACC-004

Text and controls MUST provide sufficient contrast.

### NFR-ACC-005

The application MUST respect reduced-motion preferences.

### NFR-ACC-006

Color MUST NOT be the sole means of communicating important status.

## 5.6 Compatibility

### NFR-COMP-001

The application MUST support current versions of major desktop browsers.

### NFR-COMP-002

The application MUST support current mobile browsers.

### NFR-COMP-003

The interface MUST adapt to desktop, tablet, mobile and foldable screen sizes.

### NFR-COMP-004

The application MUST support its documented PHP and SQLite runtime requirements.

## 5.7 Maintainability

### NFR-MNT-001

The application MUST use a modular architecture.

### NFR-MNT-002

Business logic SHOULD be separated from presentation logic.

### NFR-MNT-003

Database schema changes MUST use migrations.

### NFR-MNT-004

Configuration MUST be separated from application code.

### NFR-MNT-005

Critical application errors MUST be logged safely.

### NFR-MNT-006

Changes MUST be validated locally without depending on GitHub Actions.

## 5.8 Privacy

### NFR-PRIV-001

The application MUST collect only necessary user information.

### NFR-PRIV-002

Private user data MUST only be accessible to authorized users.

### NFR-PRIV-003

Logs MUST avoid unnecessary personal information.

### NFR-PRIV-004

The application MUST provide clear privacy and data-handling information.

### NFR-PRIV-005

Data retention and deletion MUST respect transaction integrity and applicable requirements.

## 5.9 Scalability

### NFR-SCALE-001

The architecture SHOULD allow future migration from SQLite to another relational database if operational requirements justify it.

### NFR-SCALE-002

Application modules SHOULD minimize unnecessary coupling.

### NFR-SCALE-003

Media storage SHOULD be abstracted from application business logic.

### NFR-SCALE-004

External integrations SHOULD use replaceable service interfaces.

SQLite remains the initial database choice; scalability requirements do not authorize introducing unnecessary infrastructure in the initial release.

---

# 6. Business Rules

## BR-001 — Enrollment Authorization

A student can access restricted course content only when a valid enrollment exists.

## BR-002 — Payment Confirmation

An order is considered paid only after successful server-side payment verification.

## BR-003 — Digital Access

Reading and downloading access are separate entitlements.

## BR-004 — Physical Stock

A physical product cannot be sold beyond available stock.

## BR-005 — Delivery Charges

Applicable physical product delivery charges must be included in the order calculation.

## BR-006 — Reimbursement Eligibility

Only eligible online activities can enter the reimbursement workflow.

## BR-007 — Historical Pricing

Past orders retain their original purchased prices.

## BR-008 — Course Completion

Course completion is based on configured server-side learning requirements.

## BR-009 — Certificate Issuance

Certificates are issued only to eligible students.

## BR-010 — AI Usage

AI usage limits are enforced on the server.

## BR-011 — Administrator Model

The initial release uses one administrator account with all administrative permissions.

## BR-012 — Developer Access

Developer diagnostics require separate authorization.

## BR-013 — CMS Safety

CMS content cannot execute arbitrary server-side code.

## BR-014 — Production Payments

Demo payment functionality remains disabled in production by default.

---

# 7. Data Requirements

The database must support the following principal entities:

- Users.
- User profiles.
- Addresses.
- Authentication sessions.
- Password reset tokens.
- Email verification tokens.
- Courses.
- Course sections.
- Lessons.
- Course pricing.
- Enrollments.
- Course progress.
- Lesson progress.
- Bookmarks.
- Assessments.
- Assessment questions.
- Assessment attempts.
- Assessment answers.
- Certificates.
- Live sessions.
- Session attendees.
- Products.
- Product pricing.
- Product files.
- Product inventory.
- Inventory movements.
- Carts.
- Cart items.
- Orders.
- Order items.
- Payments.
- Payment events.
- Reimbursements.
- Shipments.
- Shipment items.
- Digital entitlements.
- Media files.
- Pages.
- Page blocks.
- Page revisions.
- Site settings.
- Notifications.
- Notification preferences.
- AI conversations.
- AI messages.
- AI usage.
- Activity logs.
- Administrative audit logs.
- System logs.

The authoritative table definitions and relationship requirements are maintained in `DATABASE.md`.

---

# 8. System Constraints and Deployment Requirements

## 8.1 Configuration

The system MUST support environment-based configuration.

Expected production configuration includes:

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

Provider credentials must be configured separately and securely.

The example domain and storage path must be replaced with actual deployment values.

## 8.2 Production Requirements

Production deployment MUST:

- Disable debug output.
- Protect private storage.
- Configure HTTPS.
- Protect environment files.
- Restrict writable directories.
- Configure payment credentials.
- Configure supported external integrations.
- Establish backups.
- Validate database migrations.
- Verify routing and static asset delivery.
- Prevent public access to logs and private files.

## 8.3 Development Requirements

The system MUST support local development using PHP's built-in development server.

Developers MUST be able to run local checks without relying on hosted CI services.

---

# 9. Error Handling Requirements

The system MUST provide consistent handling for:

- Invalid requests.
- Validation failures.
- Authentication failures.
- Authorization failures.
- Missing resources.
- Expired sessions.
- Payment failures.
- External integration failures.
- File access failures.
- Database errors.
- Unexpected application exceptions.

The application MUST:

1. Return an appropriate HTTP status.
2. Show a clear user-facing message.
3. Log relevant technical context safely.
4. Generate support references for important unexpected errors where appropriate.
5. Avoid exposing sensitive implementation details in production.

---

# 10. Testing and Acceptance Requirements

## 10.1 Functional Testing

Testing MUST cover:

- Registration and authentication.
- Account management.
- Course discovery.
- Course creation and publication.
- Enrollment.
- Lesson access.
- Progress tracking.
- Assessment submission.
- Certificate generation.
- Live session access.
- Product purchasing.
- Digital entitlements.
- Physical inventory.
- Checkout.
- Payment verification.
- Payment callback retries.
- Reimbursement eligibility.
- Physical fulfillment.
- CMS editing and publishing.
- AI usage enforcement.
- Notifications.
- Administrative access.
- Developer diagnostics restrictions.

## 10.2 Security Testing

Testing MUST include:

- SQL injection attempts.
- XSS attempts.
- CSRF attempts.
- Unauthorized route access.
- IDOR attempts.
- Session security.
- Password reset abuse.
- File upload validation.
- Private file access.
- Path traversal attempts.
- Payment callback duplication.
- Secret exposure checks.

## 10.3 Responsive Testing

Test the major workflows at:

- Small mobile widths.
- Large mobile widths.
- Tablet widths.
- Laptop widths.
- Desktop widths.
- Foldable viewport configurations.

## 10.4 Local Validation

The project MUST maintain locally executable validation tools.

Recommended checks:

- PHP syntax validation.
- Database migration tests.
- Database integrity checks.
- Route smoke tests.
- Authentication tests.
- Payment workflow tests using safe test configurations.
- File access tests.
- Responsive browser tests.
- Accessibility checks.
- Critical workflow browser automation.

No test result may be reported as passing unless it was actually executed and passed.

## 10.5 Acceptance Criteria

The system is acceptable when:

1. All mandatory functional requirements are implemented.
2. Core workflows operate end to end.
3. Protected resources are correctly authorized.
4. Payment verification is server-side.
5. Payment processing is idempotent.
6. Digital access is entitlement-based.
7. Physical stock is consistent.
8. The CMS can manage the intended public content.
9. The administration interface supports the required management operations.
10. The application meets its defined accessibility target.
11. Responsive layouts work across supported device classes.
12. Security checks pass.
13. Database migrations and backup procedures work.
14. Local validation is documented.
15. No critical unresolved defects remain.

---

# 11. Requirements Traceability

The following mapping connects requirements to their design and technical references.

| Requirement Area | Primary Reference |
|---|---|
| Product vision and scope | PRD.md |
| Application architecture | TRD.md |
| User journeys | APP_FLOW.md |
| Visual and interaction design | UI_UX_DESIGN_BRIEF.md |
| Data structure | DATABASE.md |
| Functional requirements | SRS.md |
| Security implementation | SECURITY.md |
| Verification procedures | TEST_PLAN.md |
| Technical architecture | ARCHITECTURE.md |

Every mandatory requirement should be traceable to at least one implementation module and one verification method.

---

# 12. Requirement Priorities

## P0 — Release Critical

- Authentication and authorization.
- Complete visual CMS/page builder, drag-and-drop section composition, responsive draft preview and visual media library (explicit product-owner priority override).
- Course discovery and enrollment.
- Lesson access and progress.
- Product purchasing.
- Order creation.
- Payment verification.
- Digital entitlements.
- Physical stock protection.
- Admin access protection.
- Database integrity.
- Private file security.
- Core responsive interfaces.

## P1 — Important

- Assessments.
- Certificates.
- Live sessions.
- Physical fulfillment.
- Notifications.
- Reimbursement workflow.
- AI companion.
- Administrative reporting.
- Developer diagnostics.

## P2 — Enhancement

- Advanced analytics.
- Learning streaks.
- Expanded personalization.
- Advanced discovery and recommendation features.
- Additional engagement features.

Priorities indicate implementation sequencing, not permission to ignore mandatory requirements.

---

# 13. Out of Scope for the Initial Release

Unless separately approved, the following are not initial-release requirements:

- Multi-tenant SaaS functionality.
- Complex multi-role administrator hierarchies.
- A separate native mobile application.
- Public plugin marketplace.
- Automatic malware scanning.
- Arbitrary user-executable code.
- Legacy Cockpit dependency.
- Public installation or dependency-downloader routes.
- Unnecessary microservice infrastructure.

Future extensions must preserve compatibility with the core product architecture.

---

# 14. Final Acceptance Statement

SmartStudyPro will be considered functionally ready when the implemented application satisfies its mandatory functional requirements, non-functional requirements, business rules, security requirements and acceptance criteria.

The SRS is the requirements baseline for development and testing. Changes to scope or behavior must be reflected in this document and the related technical specifications.

**The objective is a complete, cohesive SmartStudyPro platform—not a collection of disconnected pages or partially functional modules.**