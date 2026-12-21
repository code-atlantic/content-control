# Parser profile contract

## Normalized model

Return an ordered document model rather than only flat strings:

```text
document
  groups[]
    key
    source_label
    normalized_label
    source_position
    items[]
      original_html
      visible_html
      prefix_key|null
      nested_content
  unmatched_blocks[]
  confidence
  profile
```

Keep source position so “source order” remains possible after normalization. Keep original item HTML so changing labels or prefix stripping does not require reparsing already-mutated text.

## Detection order

For `auto`, prefer strong structural evidence:

1. Explicit configured profile.
2. Keep a Changelog version/category headings.
3. WordPress readme version sections.
4. Recognized categorized Markdown headings followed by lists.
5. Delimited item prefixes.
6. Source fallback.

Do not blend profiles merely to maximize the number of classified lines. A false classification is worse than a visible uncategorized source block.

## Prefix grammar

Recognize a configured prefix only when followed by a delimiter such as `:`, `-`, or an em dash with surrounding whitespace. Examples:

- `Fixed: Prevent duplicate requests.` -> Fixed + `Prevent duplicate requests.`
- `Added - export support.` -> Added + `Export support.`
- `Fixed an issue with exports.` -> no prefix removal

Match text nodes without flattening anchors, emphasis, code, or nested lists.

## Safe HTML

- Convert Markdown with an established parser configured for the expected GitHub/WordPress subset.
- Sanitize the result with a documented allowlist.
- Use WordPress HTML processing APIs where they support the required traversal; use a DOM parser or CHOPHPER-style fragment helper only when the project's supported PHP/WP versions make it reliable.
- Never concatenate unsanitized source into block attributes or admin notices.

## Reparsing

Changing parser profile, label rules, order, or stripping must affect existing entries without resync. Prefer render-time parsing with caching keyed by source hash plus settings version, or an explicit reconciliation job that invalidates/rebuilds every derived entry. Do not mutate protected source or editorial HTML in place.
