# System contract and acceptance matrix

## Content model

- Public REST-enabled release post type with stable archive and single permalinks.
- Product taxonomy; change-type taxonomy only when it is actually queried or edited. Remove unused taxonomies rather than maintaining decorative data.
- Sanitized protected metadata for source identity and exact evidence.
- Dedicated least-privilege sync capability set. A sync principal can create or refresh release drafts but cannot publish or edit unrelated post types.
- Database-level uniqueness strategy or transactional collision check for the configured immutable identity.
- Sync state records review reason and last source refresh without leaking tokens or raw HTTP responses.

## Editorial behavior

- Source edits refresh protected facts and mark published entries for re-review without unpublishing them.
- Human narrative, block markup, images, excerpts, post author, and editorial source override survive sync and retries.
- A WYSIWYG/editorial override exists for correcting historical source presentation without changing protected evidence.
- Release dates may use provider publish time or tag/target commit time by explicit site configuration. Post dates may be backdated to the selected canonical release date.

## Gutenberg surface

- Registered plugin defaults for archive and single templates.
- Patterns for archive, single, content starter, reusable query loop, and compact feeds.
- Query Loop variation and separate filter block.
- Atomic contextual value and link blocks.
- RichText tokens for canonical values inside Paragraph, Heading, List, Button, and compatible RichText fields.
- Source-note and grouped-change blocks with whole-item truncation.
- Direct settings links to applicable Site Editor templates when block themes are active.

## Sync surface

- Reusable, version-pinned GitHub workflow triggered by `release: published`, `release: edited`, and manual release ID.
- Explicit workflow-call secret mappings and protected environment secrets.
- WordPress bearer token or equivalent revocable scoped credential; no user/app-password dependency when the plugin owns token authentication.
- Useful job summary with draft/edit link. Sync failure is visible and retryable but never reverses the software release.
- Repository/product allowlist validation on both sender and WordPress receiver.
- Backfill command that paginates releases, skips or includes prereleases by policy, and is idempotent.

## Optional integrations

- EDD mapping belongs on the product term or an isolated integration screen, never as the plugin's primary navigation.
- SEO integration contributes schema only when the SEO plugin is active and never overrides explicit per-post choices.
- Site-specific tier logic, colors, icons, CTAs, or split-column rules belong to site configuration or a custom block/style variation.

## Rollout order

1. Prove one public/core repository.
2. Verify repeated delivery and edited-release preservation.
3. Verify manual retry and one historical backfill in staging.
4. Wire approved private/pro repositories with the same pinned reusable workflow.
5. Publish historical entries only with explicit approval and a reviewed date/slug/import report.
6. Update canonical links and downstream release notifications only after the WordPress entry exists and its CTA/content review is complete.

## Acceptance matrix

| Area | Required proof |
| --- | --- |
| Registration | CPT, taxonomies, meta schema, REST shape, rewrites |
| Authorization | anonymous denial, valid token, least privilege, publish denial |
| Identity | create, unchanged retry, edited update, collision rejection |
| Preservation | source refresh leaves human blocks and published status intact |
| Rendering | source and grouped layouts, nested lists, labels, safe truncation |
| Composition | archive/single template defaults, editable loop cards, patterns, tokens |
| Queries | product/change/year filters, pagination, invalid input, empty results |
| Accessibility | labels, focus, headings, semantic lists, mobile layout |
| GitHub | published, edited, manual retry, masked failure, job summary |
| Independence | full path succeeds with optional services unavailable |
