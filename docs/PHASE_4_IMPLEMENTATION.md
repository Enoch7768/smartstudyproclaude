# SmartStudyPro — Phase 4: AI Companion Reliability

**Status:** Implementation complete; live-provider and real-browser verification remain external release gates  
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

## 4. Message endpoint diagnostics

The browser JSON request path is now covered through the authenticated route, CSRF middleware and controller. The regression test sends a JSON payload with a deliberate 2,001-character question and verifies that the endpoint returns the specific 2,000-character validation message rather than treating the body as empty. Groq validation failures retain a sanitized, length-bounded provider error message in internal logs while the student still receives a generic temporary-unavailability response. This gives operators actionable evidence for a provider-side 422 without exposing provider details to students.

## 5. Conversation privacy

Students can permanently delete an individual conversation or clear their entire conversation history from the conversation list. The delete operation is scoped by both public conversation ID and authenticated user ID; message rows cascade with the conversation. A student cannot delete another student's conversation; bulk deletion is scoped to the authenticated user ID. Message rows cascade with deleted conversations, while aggregate provider usage accounting is retained with its conversation reference cleared. If a provider reply succeeds but saving the conversation fails, the service closes the usage reservation with the actual provider token counts and removes a newly-created empty conversation where possible; the student receives a controlled save-failure message.

## 6. Conversation history bounds

Conversation screens load only the latest 100 user/assistant messages, returned in chronological order. AI prompts load only the latest eight messages. Both limits are enforced in SQL, so older conversations do not require loading every stored message into PHP memory on each request.

## 7. Retrieval relevance and course boundaries

Retrieval filters common stop words, weights exact matches in lesson titles and section names above course titles and lesson body text, and returns a bounded ranked set. Explicit course selection is isolated to that course. If a selected course is no longer enrolled or is invalid, retrieval is blocked rather than silently falling back to a conversation's previous course context. Regression coverage verifies unrelated course lessons are not returned and stop-word-only questions do not retrieve unrelated material.

## 8. Student chat accessibility and responsive layout

The chat renderer continues to build Markdown output with safe DOM nodes rather than injecting HTML. Pending responses are announced as a polite status; failed responses are announced assertively as alerts; the form exposes its busy state while a request is in progress and clears it on completion. Short mobile viewports use a bounded chat height and a flexible input width to avoid forcing the chat panel beyond the available screen. These are automated source-level checks; keyboard and screen-reader verification on real browsers remains part of release sign-off.

## 9. Regression suites

- `tests/cases/08_ai_privacy.php`
- `tests/cases/11_theme_contrast.php`
- `tests/cases/31_ai_reliability.php`

## 10. Phase 4 closeout and release gates

The implementation work is complete: provider fallback and sanitized diagnostics, request-rate enforcement without a daily student token quota, owner-scoped conversation deletion, bounded prompt/history reads, course-context isolation, stale reservation recovery, persistence-failure recovery, and student chat accessibility/responsive safeguards are implemented and regression-tested.

The latest `main` CI run completed successfully with **1,538 passed and 0 failed**. PHP lint, JavaScript lint, fresh application/administrator provisioning, and the PHP built-in-server smoke test also passed.

The following are external release-verification gates, not unfinished code tasks:
1. Reproduce the original Groq 422 using the deployment's configured credentials and inspect the sanitized `ai.failed` diagnostic. The fake-client suite verifies fallback behavior but does not prove live provider acceptance.
2. Verify a successful Groq answer and provider 429 behavior against the live API.
3. Exercise keyboard, screen-reader and responsive chat behavior in real desktop, tablet and phone browsers.

Conversation retention is user-controlled: students can delete individual chats or clear all chats. Aggregate provider usage accounting is retained for operational reporting after chat deletion; it is not a transcript. No automatic transcript expiry is introduced without an agreed retention policy. No daily token quota is enforced.

These gates must be recorded during deployment/release sign-off. They are not represented as completed in this repository-only implementation run.
