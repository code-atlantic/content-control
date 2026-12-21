# Token contract

## Registry

Define tokens once with:

- stable key, such as `entity.title` or `release.version`;
- editor label;
- placeholder text;
- resolver callback or field identifier;
- output type (`text`, `url`, `date`);
- availability rule by post type/context.

Make the registry filterable only if third parties need to add deliberate canonical values.

## Saved representation

Representative HTML:

```html
<data class="my-plugin-token" data-my-plugin-token="release.version" value="release.version">Version</data>
```

The server resolver should:

1. Exit quickly when the marker class is absent.
2. Confirm the current post type and ID.
3. Parse only `<data>` elements carrying the exact marker class.
4. Read only an allowlisted token key.
5. Replace the element with the same stable shape and escaped resolved text.
6. Preserve unrecognized or malformed elements unchanged.

Avoid a broad regular expression that replaces `{anything}` across arbitrary HTML. If modern WordPress HTML processing APIs are available and materially safer for the markup, prefer them; otherwise keep the accepted grammar intentionally narrow and test malformed attributes.

## Links

An inline URL token inside arbitrary block attributes is a different problem from RichText replacement. Prefer a contextual Link block or a supported Block Bindings source for URL attributes. Do not regex-rewrite serialized block comments.

## Block Bindings

Use Block Bindings when the target core/custom block attribute officially supports binding and the editor workflow is understandable. Keep dynamic blocks/tokens as the compatibility path for values or positions bindings cannot represent. Both should call the same canonical resolver.
