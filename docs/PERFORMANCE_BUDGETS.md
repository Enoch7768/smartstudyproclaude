# SmartStudyPro performance budgets

## What the 100 ms target means

A full page load below 100 ms cannot be guaranteed across every connection. Network round-trip latency alone can exceed that target on mobile, congested, satellite, or distant networks. The project therefore separates origin response time from user-perceived loading.

## Targets

| Metric | Target | Scope |
|---|---:|---|
| Origin TTFB | under 100 ms | Warm public HTML responses at the production origin, measured at the 75th percentile |
| Largest Contentful Paint | 2.5 s or less | 75th percentile of real users, segmented by device and connection |
| Interaction to Next Paint | 200 ms or less | 75th percentile of real users |
| Cumulative Layout Shift | 0.1 or less | 75th percentile of real users |
| First-screen assets | Prioritised | Hero image and essential CSS; below-the-fold imagery lazy-loaded |
| Third-party fonts | Non-blocking | Web-font CSS must not delay initial HTML rendering |

These are targets, not claims about current production measurements. Collect field data before declaring them achieved.

## Changes in this branch

- Public pages keep system-font fallbacks available while Google Fonts loads asynchronously.
- The base application stylesheet remains critical; secondary brand, interface, mentor, storefront, builder, and page-specific stylesheets download without blocking the initial HTML parse, then apply after the browser has had an opportunity to paint the base layout. A `noscript` fallback keeps the full styling available without JavaScript.
- Public pages load a dedicated 5.5 KB JavaScript bundle for navigation, theme switching, toasts, confirmation dialogs, and reveal effects instead of the full 63.9 KB application bundle. This is roughly 91% smaller before compression; admin and student layouts retain the full application bundle.
- The existing early theme selection remains in place to avoid a light/dark flash.
- Page-motion enhancement promotes the font stylesheet after HTML parsing.
- The homepage hero image already uses `fetchpriority="high"`; content and gallery images use lazy loading and asynchronous decoding, and the header logo decodes asynchronously.
- Static assets already receive one-year immutable cache headers on Apache, and text responses use DEFLATE where the hosting server has the relevant modules enabled.

## Verification

The browser smoke suite checks that web fonts are promoted only after initial parsing. The application also emits a `Server-Timing: app;dur=...` measurement that includes request-summary recording, allowing origin processing time to be separated from network latency. The throttled 3G run reports browser navigation TTFB, DOMContentLoaded, First Contentful Paint, resource count, and transferred bytes. These measurements are CI diagnostics, not production field data.

Before release, measure real-user Core Web Vitals and warm/cold origin TTFB from multiple regions. Configure equivalent cache, compression, HTTP/2 or HTTP/3, and CDN behaviour on the actual hosting platform; the repository's Apache rules do not configure Nginx, a reverse proxy, or a CDN automatically.
