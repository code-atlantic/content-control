# Implementation notes

## Registration outline

```php
add_action(
    'init',
    static function () {
        if ( ! function_exists( 'register_block_template' ) ) {
            return;
        }

        register_block_template(
            'plugin-slug//archive-example',
            [
                'title'       => __( 'Archive: Example', 'plugin-slug' ),
                'description' => __( 'Default editable example archive.', 'plugin-slug' ),
                'content'     => plugin_archive_block_markup(),
                'post_types'  => [ 'example' ],
                'plugin'      => 'plugin-slug',
            ]
        );
    },
    35
);
```

Register custom block types before patterns/templates whose markup references them.

## Pattern ownership

- Plugin patterns are unsynced starting points. Insertion copies their blocks into the destination.
- A site owner may convert a Group/Columns composition into a site-owned synced pattern.
- Do not silently create `wp_block`, `wp_template`, or Page posts on activation.
- Do not overwrite a theme or site-owned template. Let WordPress template resolution choose the highest-priority user/theme version.

## Site Editor links

On the plugin Design screen, show links only when the Site Editor is available. Generate admin URLs with WordPress helpers and include:

- Edit archive template.
- Edit single template.
- Open Patterns.
- Reset guidance when a site-owned override hides a changed plugin default.

Do not place archive title, description, hero text, default CTA copy, or general SEO title controls in plugin settings when FSE/SEO plugins already own them.

## Classic themes

Choose the smallest fallback that preserves content:

- normal CPT archive/single template hierarchy plus dynamic blocks in post content;
- optional `template_include` fallback only when the plugin truly promises a full layout;
- shortcode only for explicit legacy compatibility.

Never make classic fallback a second, divergent design system.
