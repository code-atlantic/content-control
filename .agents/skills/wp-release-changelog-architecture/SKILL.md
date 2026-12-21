---
name: wp-release-changelog-architecture
description: Design or implement a complete WordPress release-changelog product with canonical content, secure release sync, Gutenberg composition, source-note parsing, SEO integration, migration, and rollout safeguards. Use for end-to-end changelog work; use the narrower companion skills for isolated block, template, parser, query, or GitHub-sync tasks.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, changelog, releases, gutenberg, github-actions
---

# WordPress Release Changelog Architecture

Build a shop-agnostic system whose public truth lives in WordPress and whose shipped-state input is a published release, never a merged pull request.

## Route the work

Read only the companion skill needed for each implementation area:

- `wp-github-release-sync` for release-event delivery, authentication, idempotency, backfill, and secret rotation.
- `wp-fse-templates-patterns` for plugin-owned archive/single defaults, pattern eligibility, Site Editor overrides, and classic-theme fallback.
- `wp-query-loop-filters` for editable `core/query` listings, filter blocks, pagination, and contextual cards.
- `wp-contextual-blocks-tokens` for canonical values inside blocks, templates, loops, and RichText.
- `wp-release-notes-parser` for protected source notes, editorial overrides, conservative parsing, labels, nesting, and truncation.

For an end-to-end build, read [references/system-contract.md](references/system-contract.md) and use its acceptance matrix.

## Non-negotiable boundaries

- WordPress is the canonical public content store.
- A published software release is the shipped-state gate. Release edits may refresh protected source facts; merged PRs are not releases.
- Sync creates drafts unless the user explicitly authorizes a separate historical-publishing operation.
- Preserve exact source evidence separately from editor-authored narrative. Never let retries replace post content, screenshots, excerpts, taxonomy choices, or publication state.
- Use a stable immutable source identity. Prefer repository plus provider release ID; retain repository plus normalized tag as a separately indexed recovery identity and lock identity-mode changes after onboarding unless reconciliation proves there are no gaps or collisions.
- Keep public CSS structural and theme-inheriting. Brand presentation belongs to block styles, the active theme, or a site-specific integration.
- Keep optional commerce and SEO integrations isolated. The core changelog must work without EDD, Rank Math, CompanyKit, or any external heartbeat.
- Do not deploy, publish content, create credentials, rotate tokens, backfill, or mutate historical releases without the authorization required for that operation.

## Content ownership

Model three layers:

1. Protected synchronized facts: repository, provider release ID, tag/version, target SHA, release timestamps, source URL, and exact source body.
2. Derived presentation data: normalized version, parsed change groups, searchable labels, and optional derived release type.
3. Human editorial content: post blocks, title override, excerpt, screenshots, editorial notes, CTA choices, taxonomy decisions, and publication state.

Derived data may be rebuilt from protected source. Human content may not.

## Release type decision

Do not create a manually maintained Major/Minor/Patch taxonomy. Add an optional **Release type** filter only when products consistently use SemVer and users have a real browsing or merchandising use for it.

When enabled, derive and cache `major`, `minor`, or `patch` from a normalized stable version for query performance; omit non-SemVer entries or expose them as `other`. Call the third type **Patch**, not “Point/Patch.” Treat prerelease state separately and preserve the base version's derived type. Recompute on source reconciliation and provide a backfill command. Keep the field protected and overridable through a filter for non-SemVer ecosystems.

## Verification

Test content registration, capabilities, metadata exposure, authentication, draft-only enforcement, identity collisions, retries, edited releases, human-content preservation, invalid mappings, source sanitization, parser fallbacks, block contexts, filters, pagination, accessibility, responsive layouts, template overrides, action success/failure/manual retry, and operation with every optional service disabled.

Capture both archive and single-entry evidence at desktop and mobile widths. Verify editor rendering as well as the public page.
