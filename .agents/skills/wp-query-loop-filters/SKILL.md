---
name: wp-query-loop-filters
description: Build composable WordPress core Query Loop variations with editable Post Templates, server-side filters, pagination, contextual dynamic blocks, and accessible filter controls. Use when a plugin needs loop-builder flexibility instead of a monolithic listing block.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, gutenberg, query-loop, filters, pagination
---

# WordPress Query Loops and Filters

Prefer a configured `core/query` variation when site owners need to redesign each repeated card. Reserve a monolithic dynamic listing block for specialized synchronized timelines or cases where the repeated structure cannot be represented by core blocks.

## Build the loop

1. Register a `core/query` variation with a unique namespace and a marker in `query`, such as `query.myPlugin=true`.
2. Provide an `innerBlocks` starter containing `core/post-template`, contextual metadata blocks, pagination, and no-results content.
3. Keep the Post Template unlocked unless a real integrity requirement justifies locking.
4. Use dynamic blocks with `uses_context: [postId, postType]` inside cards.
5. Put filters in a separate server-rendered block before the Query block. Submit GET parameters so URLs remain shareable, crawlable, and usable without JavaScript.
6. Apply query changes only to the intended namespace/marker. Do not modify unrelated Query Loops on the page.

Read [references/query-contract.md](references/query-contract.md) before implementing the PHP query filter or adding a new filter dimension.

## Filter design

- Validate every public value against an allowlist or existing term set.
- Preserve other active filters and discard pagination when the filter set changes.
- Render explicit labels, keyboard-operable controls, a submit button, and a clear/reset path.
- Keep product/taxonomy constraints separate from presentation attributes.
- Pagination must retain active filters and must not collide when multiple loops appear on one page.
- A filter belongs in the UI only when the data is reliable and users can explain the result. Derived release type is optional: use protected derived `major`/`minor`/`patch` metadata for SemVer products, not a manually maintained taxonomy.
- For two visual columns that must remain chronologically synchronized, use one Query Loop and style/place cards from one ordered stream. Two independent loops cannot guarantee aligned dates or shared pagination.

## Verification

Test the editor preview, frontend query, product/taxonomy/year filters, combined filters, invalid values, empty results, pagination retention, multiple loops, inherited archive queries, REST block rendering, keyboard labels/focus, and responsive Post Template layouts.
