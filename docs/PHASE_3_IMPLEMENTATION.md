# SmartStudyPro — Phase 3: Learning Integrity

**Status:** Existing capacity and lesson-access controls reviewed; learning activity metric corrections implemented with regression tests  
**Branch:** `main`  
**Scope:** course capacity, unpublished lesson access, progress accuracy and student dashboard data.

## 1. Course capacity and enrollment integrity

The existing capacity implementation was reviewed and retained:
- Courses may define an enrollment limit.
- SQLite triggers enforce the limit for direct/manual enrollment, reservation creation and enrollment state changes.
- Checkout creates a time-bounded seat reservation before payment.
- A second user cannot create a payable order when all seats are enrolled or held.
- Cancelling an unpaid order releases its reservation.
- Verified payment consumes the reservation in the same fulfilment transaction.
- A late payment after the reservation expires is recorded as successful provider payment but flagged for administrator review; it does not silently over-enroll the course.
- Admin cannot lower capacity below active/completed enrollments plus unexpired held reservations.

Regression suite: `tests/cases/26_course_enrollment_capacity.php`.

## 2. Unpublished lesson protection

The existing service-level and route-level protections were reviewed and confirmed:
- Student lesson retrieval only returns published lessons.
- Course and lesson publication are checked before lesson access.
- Starting and completing a lesson validates enrollment ownership, active/completed status, expiry, course publication, lesson publication and course membership.
- Unpublished lessons cannot create progress, bookmarks or completion records.
- Lesson progress totals and maps exclude unpublished lessons.
- Preview lessons remain available only to signed-in non-enrolled users; guests are redirected to sign in.
- Admin preview behavior remains separate from student access.

Regression suite: `tests/cases/05_learning.php`.

## 3. Progress and dashboard metric integrity

A consistency gap was found in aggregate student activity queries: suspended enrollments could contribute activity to history, weekly goals, streaks and lesson achievements. Expired-by-date enrollments could also contribute to lesson achievements, even though lesson access was no longer available.

The learning service now:
- Includes only `active` or `completed` enrollments in history, activity days, weekly goals and lesson achievement counts.
- Excludes enrollments whose `expires_at` has passed from these current-access metrics.
- Uses the application clock for the seven-day weekly goal and 120-day activity window instead of SQLite's independent wall clock.
- Retains completed-course achievements as historical accomplishments.

Regression suite: `tests/cases/30_learning_activity_integrity.php` covers active, suspended and expired enrollment activity.

## 4. Existing student workspace behavior retained

The student dashboard continues to use the existing learning service for:
- Continue-learning course selection.
- Course progress and completed lesson counts.
- Weekly goal and activity streak.
- Recent learning history.
- Certificates and achievements.
- Upcoming sessions and pending order links.

No dashboard redesign or course-flow rewrite was introduced in this phase.

## 5. Automated verification

Relevant suites:
- `tests/cases/05_learning.php`
- `tests/cases/26_course_enrollment_capacity.php`
- `tests/cases/30_learning_activity_integrity.php`

The full CI workflow also runs PHP lint, installer provisioning, JavaScript lint, built-in-server smoke tests and the complete custom PHP suite.

## 6. Remaining production sign-off

Automated tests do not replace:
1. Browser verification of the complete course discovery, checkout, enrollment and lesson journey.
2. Real lesson video/audio/PDF/download playback and entitlement checks on supported devices.
3. Administrator validation of course capacity edits and reserved-seat behavior in the actual UI.
4. Keyboard and screen-reader review of lesson player, curriculum navigation and progress controls.
5. Real live-session attendance and meeting-provider operations.

**Completion rule:** Phase 3 source work is complete when the latest main-branch CI run is green. Browser/device and external meeting-provider checks remain deployment QA, not assumed successes.
