---
name: wp-contextual-blocks-tokens
description: Implement canonical WordPress values as server-rendered contextual blocks and insertable RichText tokens for posts, templates, Query Loops, patterns, and compatible builders. Use when editors need flexible layouts without duplicating mutable metadata in saved content.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, gutenberg, blocks, richtext, tokens
---

# Contextual Blocks and RichText Tokens

Expose one canonical resolver through two complementary editor surfaces:

- Atomic dynamic blocks for layout-level values and links.
- RichText formats for values inserted inline inside Paragraph, Heading, List, Button, and other compatible RichText fields.

Do not bind mutable facts into copied static text.

## Contextual blocks

- Register dynamic blocks in PHP with `uses_context` for `postId` and `postType`.
- Resolve values through a domain service, not directly from scattered meta calls in each render callback.
- Validate `field`, `destination`, and `tagName` against fixed allowlists.
- Escape by output context and use `get_block_wrapper_attributes()` so spacing, typography, color, and class supports work.
- Provide one generic Value block and one generic Link block before creating many one-field blocks.
- Link destinations may include canonical post, source, product/update, previous, and next. Adjacent links must define their ordering and taxonomy/product boundary.
- In editor/template contexts without a real post, render a truthful placeholder rather than empty or invalid markup.

## RichText tokens

Read [references/token-contract.md](references/token-contract.md) before implementing token serialization or resolution.

- Register an atomic RichText format with a toolbar insertion UI and a fixed token registry.
- Serialize a semantic inert element such as `<data>` with a plugin class and exact token attribute. Do not interpret arbitrary brace syntax from visitor input.
- Resolve only the exact element/class/attribute shape emitted by the editor format.
- Resolve at server render time from the current canonical post context.
- Leave unknown tokens untouched so content remains recoverable across versions.
- Tokens are for text interpolation, not query logic, arbitrary PHP execution, or nested block generation.

## Builder compatibility

Gutenberg is the reference implementation. Keep the resolver public/filterable enough for Bricks, Etch, or another builder integration to request the same values without duplicating domain rules. Add builder-native controls later; do not make the canonical storage depend on a builder.

## Verification

Test every token and block in single-post content, FSE single templates, Query Loop Post Templates, editor preview, REST-rendered blocks, missing context, invalid fields, changed canonical metadata, unsafe values, and deactivated/reactivated plugin recovery.
