# Protected course and digital-product media source audit — 17

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch reviewed:** `main`  
**Scope:** Source-level review of protected lesson media, digital-product reader/stream/download authorization, public media routing, storage validation, and related automated tests.

## Execution limitation

The local Playwright session is still unavailable. This report is based on the current `main` source and test files retrieved from GitHub. It does not claim authenticated browser testing, real video playback, or production-host verification.

## Files inspected

- `routes/web.php`
- `routes/student.php`
- `app/Controllers/MediaController.php`
- `app/Controllers/Student/LearnController.php`
- `app/Controllers/Student/LibraryController.php`
- `app/Services/MediaService.php`
- `app/Services/ProductService.php`
- `tests/cases/05_learning.php`
- `tests/cases/04_products.php`

## Findings

### 1. Course lesson media

The lesson media endpoint is registered under the authenticated student route group. Its controller:

- Loads the requested lesson within the requested course and requires it to be published.
- Calls the learning access policy before returning the file.
- Requires the attached media record to be private.
- Checks that the media category matches the lesson content type.
- Restricts served formats to the supported browser-viewable image, video, audio, PDF, and text formats.
- Always sends course media inline, regardless of a `download=1` query parameter.
- Sets private no-store/no-cache headers and `X-Robots-Tag: noindex, nofollow, noarchive`.

The automated learning test covers an enrolled student streaming protected course media, inline disposition despite `download=1`, no-store headers, public-route denial for protected media, and denial to another signed-in student without enrollment.

### 2. Digital-product files

The student library controller separates read and download authorization:

- Read/stream requires an active read entitlement, or an administrator role.
- Download requires an active download entitlement, or an administrator role.
- File records must belong to the requested product and be private.
- A file's configured access type must match the requested operation or be `both`.
- Read streams are sent inline with private no-store/no-cache headers.
- Download requests use attachment disposition and are audited.

The product service checks entitlement status and expiry. Its file-removal logic also prevents removing the last file backing published read/download access or existing non-cancelled purchases unless an appropriate replacement remains.

Automated product tests cover no entitlement/no access, read entitlement creation after payment, inline read behavior, inability to turn read streaming into a download using a query parameter, and denial of download to a read-only buyer.

### 3. Public media endpoint

The public `/media/{id}` controller only serves media marked public and belonging to the image or video categories. It additionally checks whether the same media record is referenced by a lesson or digital product file and rejects that public request. This is a useful defense against accidentally exposing a protected asset through its public media identifier.

### 4. Storage and upload validation

The media service:

- Requires an allowed extension and checks the detected MIME type against the configured allowlist.
- Verifies image content with image parsing.
- Checks ZIP signatures for selected Office/ZIP formats.
- Stores files under generated names and applies restrictive file permissions.
- Resolves stored paths and checks that the resolved file remains under the configured storage root.
- Revalidates replacement uploads and preserves the existing media record's stable public identifier.

The source notes that archive-entry inspection and malware scanning are not implemented; extension/MIME/signature validation is not equivalent to antivirus scanning or safe archive extraction. The inspected media service does not extract uploaded Office/ZIP files.

## Important limitation: “cannot download” is not absolute

Serving protected content inline and denying the attachment endpoint prevents the application from offering an authorized file download to read-only users. It cannot prevent a person who is allowed to view content from capturing it through browser developer tools, cache/memory inspection, screen recording, screenshots, or external recording equipment. Browser-delivered media is not DRM. Stronger video protection requires a suitable DRM delivery architecture and compatible playback ecosystem; even DRM does not eliminate all capture risks.

## Remaining verification

1. Resume authenticated Playwright testing once the browser session is available. Verify lesson video/audio/document playback and product read/download UI with separate entitlement states.
2. Verify HTTP range requests and seeking for video/audio, including partial-content responses and correct cache headers.
3. Test direct media URLs after logout, session expiry, entitlement expiry/revocation, and access from a different account.
4. Test large files, malformed MIME/extension combinations, interrupted uploads, and unsupported formats against the actual configured upload limits.
5. Verify that production storage is outside the public web root and that web-server rules cannot serve private storage paths directly.
6. Review actual browser behavior for PDF, image, audio and video formats across supported browsers and mobile devices.

## Status

**Source review completed; browser and production verification outstanding.** No application code was changed in this audit. The inspected source and automated tests provide meaningful access-control coverage, but they do not establish that all deployed media paths, server configuration, or browser playback behavior are secure.
