# Browser-only protected media policy

**Date:** 2027-01-01  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`

## Decision

Course lesson media and digital product library files are delivered for in-browser viewing only. The application must not offer student/customer download routes, download-only purchase options, or attachment responses for these assets.

## Implemented controls

- Course media remains behind authenticated lesson and enrollment authorization and is always served inline with private no-store headers.
- Native course video/audio controls request that browsers hide download and remote-playback controls.
- Digital product library media uses the existing authenticated, entitlement-checked inline stream route. The student download route has been removed.
- Legacy download entitlements and legacy download-only file associations can still open supported browser-viewable formats in the protected reader; they cannot invoke an attachment endpoint.
- Digital product checkout rejects download access server-side. The public product page and administrator editor now offer online reading only.
- Legacy download-only product prices are treated as the online-reading price until an administrator saves updated pricing; saving digital pricing deactivates the old download price.
- Product library preview is limited to browser-viewable PDF, text, image, video and audio formats. Unsupported office/archive formats are not exposed through a download fallback.
- Responses retain private/no-store, noindex, nosniff and same-origin resource policy headers.

## Security boundary

This is download prevention at the application delivery layer, not DRM. Once a browser is authorized to display media, a sufficiently determined viewer can still capture pixels/audio, screen-record, inspect browser memory or use developer tools. The browser's hidden download controls and disabled context menus are deterrents, not security boundaries. Server-side authorization, private storage and inline delivery remain the actual access-control boundary.

## Verification status

Automated regression assertions were updated for removed download routes, blocked digital download purchases, legacy product access conversion and viewer controls. The GitHub connector can save and re-fetch source changes, but it cannot run this repository's PHP test suite or verify actual browser playback in this session. Run `php tests/run.php` locally and exercise course video/audio/PDF and product library PDF/image/video/audio with enrolled, entitled, expired and unrelated accounts before production release. Verify HTTP range seeking and private storage web-server configuration on the deployment host.
