# Changelog

## Unreleased

### Visual site builder — Phase 1
- Added versioned JSON documents for visual page layouts, with per-page revision history and a shared theme-token record.
- Added a strict document schema for the initial node vocabulary, responsive style overrides, bounded document size/depth and safe URLs/CSS values.
- Added admin-only document read/save/history endpoints using the existing session, administrator and CSRF middleware.
- Added optimistic revision checks to prevent stale editors from overwriting newer work.
- Preserved existing block-based CMS pages until a deliberate legacy-to-builder import is implemented in a later phase.
- Added focused schema, persistence, conflict and access-control tests.

