# Course enrolment and purchase-entry interaction audit — 13

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Course detail-page primary actions, cart handoff, cart totals, and safe cleanup.  
**Method:** Playwright used the visible primary actions on one free course and one paid course. Each test item was removed immediately after inspection. No checkout was submitted.

## Routes and interactions

| Course page | Primary action | Result |
|---|---|---|
| `/courses/study-skills-foundations` | “Enrol for free” | Navigated to `/cart`; cart displayed Study Skills Foundations at UGX 0 |
| `/courses/hands-on-bookkeeping` | “Add to cart” | Navigated to `/cart`; cart displayed Hands-on Bookkeeping at UGX 150,000 |

For both flows:
- The cart showed a confirmation message that the item was added.
- The cart count reflected one item.
- The item title and delivery/learning mode were visible.
- The free course total was UGX 0.
- The paid course total was UGX 150,000, with delivery included.
- The visible Remove action worked.
- After removal, the cart returned to its empty state.
- The test cart was left empty.

## UX observations

### Positive
- The primary action on each course page leads directly to a reviewable cart state.
- Free and paid course pricing are represented distinctly, without charging for the free course.
- Cart item removal and empty-state recovery both work in the tested cases.
- The cart explains that prices are confirmed server-side at checkout.

### Follow-up opportunities
- The free course CTA says “Enrol for free” but sends the visitor to a cart rather than completing enrolment. This may be a deliberate checkout/account step, but the next action should make that expectation clear (for example, “Continue to enrolment” or explanatory text).
- The cart's free item still uses the generic “Shopping Cart” title and review language. Consider a contextual title such as “Your enrolment” when the cart contains only free learning.
- The paid course's cart shows delivery as included, while the free course has no delivery row. Verify that mixed carts and all course/product combinations have unambiguous totals and delivery rules.

## Scope boundaries

- No checkout or payment was submitted.
- No account was created and no course enrolment was finalized.
- The course add-to-cart POST and subsequent cart UI were exercised, but server-side tampering, quantity changes, duplicate submissions, CSRF rejection, and rate limiting were not tested.
- Only one free and one paid course were interacted with. Other course detail pages were inspected for route/page rendering in earlier reports but their primary actions were not individually exercised here.
- Product cart behavior was covered separately in report 03 and is not re-certified here.

## Next steps

Test mixed carts, duplicate adds, quantity and removal behavior, server-side price recalculation, and the authenticated checkout boundary with a working test account. Then verify that a completed free enrolment appears in the student's course list and that paid enrolment becomes available only after confirmed payment.
