# Phase 1 — Design system consolidation

## Scope

Visual-only changes. Preserve SmartStudyPro's existing structure, original logo, navy/orange identity, page layouts, and all existing workflows. No authentication, payments, database, CMS, or media-upload behavior changes.

## Original styling backup

Before modifying the shared styling layer, the original CSS files were copied unchanged to `docs/ui-ux/phase-1-original-css/`:

- `app.css`
- `mentor.css`
- `ssp-front.css`
- `brand.css`
- `interface-states.css`
- `upload-manager.css`
- `admin-workspace.css`
- `admin-operations.css`

The backup is a source-level rollback snapshot, not a replacement stylesheet.

## Changes in the first pass

- `app.css` is the authoritative owner of global light and dark theme tokens.
- Added shared semantic aliases for heading, navigation font, navy/orange brand references, accent hover, and accent text.
- Corrected the light accent foreground token so text on the orange accent has accessible contrast.
- Removed global root token overrides from `mentor.css`; its component styling remains, and its public-site token block stays scoped to `.ssp-public-site`.
- Updated Media Manager status/progress colors to use semantic success, danger, primary, muted, and surface tokens rather than unrelated hard-coded fallback colors.
- Updated the theme contrast test to read global tokens from `app.css` and assert that `mentor.css` does not redefine root-level global themes.

## Contrast checks calculated from the token values

| Pair | Light | Dark | Requirement |
|---|---:|---:|---:|
| Body text / surface | 17.85:1 | 16.96:1 | 4.5:1 |
| Muted text / surface | 7.58:1 | 11.95:1 | 4.5:1 |
| Accent text / surface | 5.60:1 | 10.15:1 | 4.5:1 |
| Accent button foreground / accent | 5.65:1 | 7.71:1 | 4.5:1 |
| Focus indicator / surface | 3.27:1 | 8.40:1 | 3:1 |

These are token-pair calculations, not a substitute for rendered-component testing.

## Not yet claimed as complete

- Browser screenshot comparison and live desktop/tablet/mobile rendering checks.
- Keyboard-only and screen-reader walkthroughs.
- Full PHP automated test execution and CI confirmation.
- Component-by-component audit of every admin, student, CMS, and public view.

The next pass should validate all component surfaces against the shared tokens, then consolidate component variants without changing their workflows.
