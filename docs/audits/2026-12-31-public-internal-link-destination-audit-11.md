# Public internal-link destination audit — 11

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Unique same-origin anchor destinations discovered across the 18 public pages from the prior route inventory.  
**Method:** Playwright crawled the 18 starting pages, collected internal anchor hrefs, removed fragments, deduplicated destinations, and navigated to each unique destination.

## Results

- 18 unique internal destinations were discovered.
- All 18 returned HTTP 200.
- All 18 remained at the requested path; no unexpected redirect was observed.
- Every destination produced a page title.

| Destination | HTTP | Final path |
|---|---:|---|
| `/` | 200 | `/` |
| `/about` | 200 | `/about` |
| `/cart` | 200 | `/cart` |
| `/contact` | 200 | `/contact` |
| `/courses` | 200 | `/courses` |
| `/courses/hands-on-bookkeeping` | 200 | Same |
| `/courses/introduction-to-web-design` | 200 | Same |
| `/courses/public-speaking-workshop` | 200 | Same |
| `/courses/study-skills-foundations` | 200 | Same |
| `/faq` | 200 | `/faq` |
| `/forgot-password` | 200 | `/forgot-password` |
| `/login` | 200 | `/login` |
| `/privacy` | 200 | `/privacy` |
| `/products` | 200 | `/products` |
| `/products/exam-revision-guide` | 200 | Same |
| `/products/study-planner-notebook` | 200 | Same |
| `/register` | 200 | `/register` |
| `/terms` | 200 | `/terms` |

## Interpretation

No broken same-origin anchor destination was found in this crawl. The links discovered on public pages lead to routes that render successfully in the current local runtime.

## Limitations

- This only checks destinations present in anchor elements. It does not validate form actions, JavaScript-only controls, buttons, external URLs, mailto links, dynamically generated links behind authentication, or links shown only after interaction.
- HTTP 200 confirms a page response, not that the page content is correct or that a user task succeeds.
- The crawler removed URL fragments before navigation; it did not verify in-page anchor targets.
- The audit does not cover authenticated student or admin navigation because the local test accounts could not sign in.

## Next steps

Continue testing form actions and JavaScript-driven interactions, then repeat the link crawl after successful student and admin authentication so protected navigation and detail destinations are included.
