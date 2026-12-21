# Query integration contract

## Context trap

The `query_loop_block_query_vars` filter may receive the rendered Post Template child rather than the parent Query block. Do not assume the namespace is always on the current parsed block. Verify the actual parsed block/context on the supported WordPress versions and propagate or detect a dedicated query marker deliberately.

## Safe query mutation

- Confirm the post type and plugin marker/namespace.
- Sanitize scalar GET values with `wp_unslash()` plus the appropriate sanitizer.
- Resolve taxonomy values to actual terms before adding a tax query.
- Validate year as a bounded four-digit integer.
- Use a unique query-var prefix per loop when multiple instances require independent state.
- Clamp `posts_per_page` and pagination inputs.
- Preserve WordPress's public-only status behavior.
- Never pass arbitrary `orderby`, meta keys, taxonomies, or SQL fragments from the request.

## Derived filters

For data such as release type:

1. Normalize the source value on ingestion.
2. Derive a protected low-cardinality meta value.
3. Recompute it when the protected source changes.
4. Supply a WP-CLI reconciliation/backfill command.
5. Omit or classify unrecognized data consistently.
6. Add a public filter hook for ecosystems that do not use the default grammar.

Avoid deriving expensive classifications inside every archive request.

## Pagination

Use the Query block's own pagination blocks where possible. Ensure generated pagination URLs retain active filter parameters. When a filter form submits, remove the current page parameter so a previously valid high page cannot produce a false empty result.
