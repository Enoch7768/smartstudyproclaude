# SmartStudyPro — Legal and privacy release checklist

**Status:** Draft engineering inventory. Not legal approval or a legal opinion.  
**Reviewed:** 10 December 2026

## Current application behavior observed in the repository

| Area | Current behavior | Release treatment |
|---|---|---|
| Account data | Name, email, optional phone, password hash, verification and session state | Explain account purpose, access, security and retention |
| Learning | Course enrolments, progress, lessons, assessments and certificates | Explain educational delivery and record retention |
| Academic support | Student requests, messages, status history and attached files | Explain private support handling and authorized staff access |
| Commerce | Cart, orders, payment state, provider references and optional shipping addresses | Explain fulfilment, accounting records and provider hand-off |
| AI | Prompts, conversation context, optional course context and separately saved memories | Explain Groq/provider processing and keep personalization/memory opt-in |
| Identity providers | Optional Google OpenID Connect | Explain the external identity provider and its processing |
| Live learning | Zoom/Google Meet integration where configured | Disclose the provider used for the specific session |
| Email | Verification, reset, order and notification email through configured mail transport | Identify the actual production mail provider and its region |
| Security/diagnostics | Session cookie, rate limiting, request summaries, audit and error logs | Approve a purpose-based retention schedule and restricted access |
| Browser storage | First-party `ssp_session` cookie and `ssp-theme` local-storage preference | Described in the public Cookie Notice |
| Optional tracking | No first-party analytics, advertising pixels or session-replay script found in the reviewed core assets | Do not enable any such technology until consent and notice are implemented |

## Jurisdiction applicability

The operator must obtain jurisdiction-specific advice based on where SmartStudyPro is established, where users are located, whether the service is marketed to them, and what processing actually occurs.

- **Uganda:** assess the Data Protection and Privacy Act, 2019 and applicable regulations; confirm controller/processor roles, PDPO registration and renewal, privacy notices, data-subject rights, security and breach duties, and cross-border transfer requirements.
- **EU/EEA:** assess GDPR territorial scope, lawful bases, transparency, data-subject rights, processor agreements, international transfers, children's consent rules and ePrivacy cookie/terminal-equipment rules where applicable.
- **United Kingdom:** assess UK GDPR, Data Protection Act and PECR, including applicable cookie and children's design requirements.
- **United States:** assess federal children's privacy requirements (including COPPA where relevant), applicable state privacy statutes, consumer protection and education-record rules where the service's users and activities bring them into scope.
- **Other markets:** assess local privacy, consumer, online safety, child-protection, accessibility, tax and digital-content requirements before marketing or accepting users there.

A checklist is not proof that every listed law applies. Applicability and thresholds must be determined by qualified counsel.

## Operator inputs required

Do not invent or infer these values. Complete and verify them before public launch:

- Registered legal entity name and business form.
- Registered address and public service contact.
- Privacy contact and appointed DPO contact, if required.
- Uganda PDPO registration status, certificate details, renewal date and declared processing purposes, if applicable.
- Countries in which accounts, marketing, sales and support will be offered.
- Minimum user age, treatment of minors and parent/guardian authorization process.
- Hosting provider, hosting country/data region and backup region.
- Actual email, AI, identity, video-meeting and payment provider entities, account settings, DPAs and transfer safeguards.
- Approved record-by-record retention schedule, deletion workflow and lawful retention exceptions.
- Approved course cancellation, digital-content withdrawal, physical delivery/returns, reimbursement and refund terms.
- Governing law, dispute process, complaint escalation and regulator contact.

## Consent and choice model

- Terms acceptance is recorded separately from Privacy Notice acknowledgement. A privacy notice acknowledgement is not treated as blanket consent to every processing purpose.
- Optional AI personalization and saved memory remain separate opt-in settings in the AI companion.
- The core application currently uses essential session storage and a user-selected theme preference. It does not display an accept/reject cookie banner while no optional tracking technology is loaded.
- If analytics, advertising, marketing pixels, session replay, non-essential embedded media or other consent-requiring storage is introduced, implement purpose-specific controls before loading it: reject-all as easy as accept-all, granular choices, versioned records, withdrawal and a persistent settings entry.
- Do not bundle optional marketing or profiling consent with account creation or purchase.

## Current engineering limitations to resolve

- Self-service export and deletion are not implemented; requests currently require manual handling through the Contact channel.
- A formal retention schedule and automated retention/deletion jobs are not established.
- Production provider contracts, processing regions and international-transfer safeguards have not been verified.
- Legal operator identity and privacy contact details are not yet configured in this repository.
- Legal text is a review draft. The application must not be represented as legally certified until counsel has reviewed the final facts and documents.

## Approval record

Complete only after documentary evidence is available.

| Approval | Owner | Evidence | Status |
|---|---|---|---|
| Legal entity and operating terms | Operator / counsel | Registration and approved terms | Pending |
| Uganda privacy registration and duties | Operator / privacy lead | PDPO evidence and legal review | Pending |
| International privacy and transfers | Counsel / privacy lead | Market applicability and provider agreements | Pending |
| Children's privacy | Operator / counsel | Age policy and guardian flow | Pending |
| Consumer and digital-content rights | Counsel / commerce owner | Published purchase, cancellation and refund terms | Pending |
| Accessibility | Product / QA | WCAG 2.2 AA audit evidence | Pending |
| Security and operations | Engineering / hosting owner | Production test and restore evidence | Pending |
