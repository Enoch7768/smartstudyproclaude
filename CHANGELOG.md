# Changelog

## Unreleased

### Visual site builder — Phase 2
- Added a server-side renderer for visual documents, including semantic elements, safe text and links, responsive breakpoint overrides, theme variables, media, forms and product catalogue output.
- Added a compatibility node that preserves existing CMS block types and content through the established block renderer.
- Added an explicit, admin-only legacy import endpoint. Imports create a visual document revision without deleting or rewriting existing CMS block rows.
- Integrated visual documents with the existing draft preview, page revision snapshots and publish workflow. Public routes continue to serve legacy snapshots when no visual document has been published.
- Added focused tests for import safety, compatibility rendering, responsive styles, escaping and public publishing.
- Publishing now writes versioned static HTML outside the web root and a separate compiled CSS asset under the public assets directory, using atomic file replacement and checksum verification.
- Public pages serve verified artifacts while retaining live rendering for reusable content and catalogue-bound sections.
- Added canonical, Open Graph, Twitter and JSON-LD WebPage metadata, plus dynamic sitemap.xml and robots.txt endpoints.
- Fixed responsive breakpoint declarations so tablet and mobile rules override desktop inline styles.
- Page revision restore now restores visual document snapshots as a new document revision without deleting the original legacy CMS records.
- Expanded Phase 2 coverage for artifact integrity, published asset links, SEO output, sitemap/robots responses and visual revision restore.


### Visual site builder — Phase 1
- Added versioned JSON documents for visual page layouts, with per-page revision history and a shared theme-token record.
- Added a strict document schema for the initial node vocabulary, responsive style overrides, bounded document size/depth and safe URLs/CSS values.
- Added admin-only document read/save/history endpoints using the existing session, administrator and CSRF middleware.
- Added optimistic revision checks to prevent stale editors from overwriting newer work.
- Preserved existing block-based CMS pages until a deliberate legacy-to-builder import is implemented in a later phase.
- Added focused schema, persistence, conflict and access-control tests.

