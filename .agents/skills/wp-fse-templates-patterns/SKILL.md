---
name: wp-fse-templates-patterns
description: Add plugin-owned WordPress block templates and starter patterns for custom post type archives, singles, and reusable page layouts. Use when a plugin must provide polished defaults while allowing Site Editor, theme, and site-owned overrides.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, gutenberg, fse, block-templates, patterns
---

# WordPress FSE Templates and Patterns

Provide complete plugin defaults without taking ownership away from the active theme or site editor.

## Architecture

- Register archive and single templates with `register_block_template()` on modern WordPress. Use stable names of `plugin-slug//archive-post_type` and `plugin-slug//single-post_type`.
- Treat registered plugin templates as defaults. Saving in the Site Editor creates the normal site-owned override; resetting returns to the plugin default.
- Include the theme's header/footer template parts only when they are appropriate for the active template context. Keep the meaningful body in reusable builder methods so the matching pattern and template cannot drift.
- Register patterns for complete archive and single layouts, a post-content starter, reusable Query Loops, compact feeds, and useful compositions. Scope them with `postTypes`, `templateTypes`, or `blockTypes` only when the pattern is genuinely contextual.
- Do not promise that a plugin pattern will appear first in WordPress's picker. WordPress does not provide a dependable public priority mechanism. The registered template is the reliable default.
- Keep post-content starters out of FSE template pickers. An entry starter describes content inside one post; the single template describes the shared page chrome around `core/post-content`.

Read [references/implementation.md](references/implementation.md) when adding templates, settings links, or fallback behavior.

## Composition rules

- Build serialized markup from registered block names and validated attributes. Never hand-write saved HTML for dynamic values.
- Use core Group, Columns, Query, Post Template, Post Title, Post Content, Featured Image, Pagination, and Template Part blocks wherever they can do the job.
- Use plugin blocks only for data or behavior core cannot provide.
- In template context, dynamic blocks must read `postId`/`postType` block context and render a useful editor placeholder when no post is selected.
- Defaults must inherit typography/colors and use `theme.json` presets or structural classes. Avoid product-brand colors, giant hero typography, and fixed widths.
- Ensure archive and single flows have parity: both registered defaults, both eligible starter patterns when useful, both direct edit links, and both editor/frontend verification.

## Verification

Create fresh archive and single templates in the Site Editor, inspect the pattern picker, save overrides, reset overrides, switch block themes, and verify public pages. Also test a classic theme fallback, invalid block recovery, missing header/footer parts, desktop/mobile layout, and full-page screenshots.
