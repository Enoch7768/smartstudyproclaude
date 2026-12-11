# SmartStudyPro — Phase 4: AI Companion Reliability

**Status:** Provider fallback and request-rate regression coverage added; full phase remains in progress  
**Branch:** `main`  
**Scope:** provider availability, request handling, course-aware retrieval, conversation persistence, privacy, usage controls and student-facing chat experience.

## 1. Provider reliability

The Groq client now retries one time with `openai/gpt-oss-120b` when a configured model returns HTTP 400, 404 or 422. This covers stale, retired or unsupported configured model names instead of limiting fallback to two historical Llama identifiers. The fallback is not recursive: if the fallback itself is rejected, the request fails with a controlled provider error. HTTP 429 remains a distinct rate-limit condition. Stale in-flight usage reservations are also recovered against the application clock, avoiding a second independent clock source.

The configured model and actual model returned by the provider continue to be recorded with usage data. Provider credentials are not included in error messages.

## 2. Student request controls

Student usage is governed by the configured per-minute request limit (`AI_REQUESTS_PER_MINUTE`, default six requests per minute), not a daily token quota. Provider token counts are retained for operational usage tracking. The input character limit and provider output-token ceiling remain request-shape safeguards, not student token allowances.

Regression coverage verifies six successful requests in a minute, rejection of the next request, no usage reservation for a rate-limited request, no recursive fallback loop, and stale reservation recovery.

## 3. Existing privacy and learning context

The existing opt-in model remains:
- Learning progress is off by default.
- Saved learning memories are off by default and are never automatically inferred from chat.
- A student can view, edit and delete their own saved learning memories.
- Only currently valid enrolled-course context is included when personalization is enabled.
- Course retrieval is restricted to published text lessons in courses the student is currently enrolled in.

No privacy defaults are broadened by this phase.

## 4. Conversation privacy

Students can permanently delete an individual conversation from the conversation list. The delete operation is scoped by both public conversation ID and authenticated user ID; message rows cascade with the conversation. A student cannot delete another student's conversation. Provider usage records retain aggregate accounting metadata with their conversation reference cleared by the existing foreign-key rule.

## 5. Regression suites

- `tests/cases/08_ai_privacy.php`
- `tests/cases/31_ai_reliability.php`

## 6. Remaining Phase 4 work

1. Validate the complete JSON message endpoint and eliminate any reproducible 422 path.
2. Review conversation ownership, history bounds, failure recovery and retention/deletion controls.
3. Improve retrieval relevance and ensure course-specific requests never cross enrollment boundaries.
4. Review usage reservation cleanup and operational visibility without adding a daily student token quota.
5. Verify the premium chat experience, keyboard behavior, responsive layout and accessible status/error announcements.
6. Run full CI and, where credentials are available, verify Groq success, rate-limit and provider-error behavior against the live sandbox/API.

Automated provider tests use a deterministic fake client; they do not claim that live Groq credentials or network calls were tested.
