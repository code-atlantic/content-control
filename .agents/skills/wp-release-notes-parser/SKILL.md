---
name: wp-release-notes-parser
description: Build a conservative, source-preserving release-note parser and modular WordPress rendering blocks for Markdown, Keep a Changelog, WordPress readme, categorized headings, prefixes, nested lists, badges, grouping, and safe item truncation. Use when changelog source must become structured visual output without losing evidence or editorial control.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, changelog, markdown, parsing, blocks
---

# Release Notes Parsing and Rendering

Parsing is a display transformation, not canonical storage. Preserve the exact source body and a separately sanitized editorial override. Rebuild derived groups whenever source, parser profile, or label rules change.

## Supported conservative profiles

- Keep a Changelog headings: Added, Changed, Deprecated, Removed, Fixed, Security.
- WordPress `readme.txt` changelog sections and version headings.
- Categorized Markdown headings such as Features, Improvements, Fixes, Security, Performance, Compatibility, Maintenance, and Developer.
- Prefix-per-item lists such as `Fixed: Correct the query`, `Added - New report`, or `Security — Harden output`.
- Source-preserving fallback for unrecognized or mixed content.

Read [references/parser-contract.md](references/parser-contract.md) before adding a profile, prefix rule, or truncation behavior.

## Invariants

- Never change protected source notes during parsing.
- Never silently discard unmatched headings, prose, links, code, nested lists, or evidence.
- Preserve nested content under its parent item. A heading inside an item's explanation is not automatically a new top-level group.
- Prefix removal is optional and requires a recognized delimiter. Do not remove a leading word merely because it resembles a label.
- When removing `Fixed:` or similar, trim whitespace and uppercase the first visible letter without corrupting links or inline markup.
- Truncate only between complete top-level items. Keep the chosen item's full nested list and inline formatting. Never cut in the middle of an `<li>`.
- If grouped parsing yields no reliable groups, render the safe source layout.
- Expose a custom parser hook/profile contract for product-specific legacy formats; keep the bundled parser tied to formats that can be documented with a standard or clear visual grammar.

## Modular rendering

Provide:

- full source-notes block;
- grouped change-list block with optional category;
- attributes for source/grouped layout, parser profile, group order, label placement, label style, prefix stripping, heading visibility, and maximum items;
- server-rendered safe HTML and structural/theme-inheriting classes;
- an editorial rich-text override UI independent from post block content.

Do not require every item to have a category. Mixed entries may retain an uncategorized group or source fallback.

## Verification

Build fixtures for every profile plus mixed/unrecognized source, paragraphs between lists, nested lists, links/emphasis/code, malicious HTML, delimiter/no-delimiter prefixes, empty groups, category-only rendering, whole-item truncation, parser setting changes after sync, and editorial override preservation.
