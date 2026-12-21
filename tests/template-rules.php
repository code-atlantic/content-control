<?php
/**
 * Run with wp eval-file tests/template-rules.php on a disposable site with a published page and post.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

use ContentControl\Models\RuleEngine\Rule;

if ( is_admin() ) {
	WP_CLI::error( 'Run outside wp-admin.' );
}

ContentControl\override_query_context( 'posts' );

$slug = '';
add_filter( 'get_post_metadata', function ( $value, $object_id, $key ) use ( &$slug ) {
	return '_wp_page_template' === $key ? $slug : $value;
}, 10, 3 );

foreach ( [ 'page', 'post' ] as $fixture_type ) {
	$query = new WP_Query( [
		'post_type'      => $fixture_type,
		'posts_per_page' => 1,
	] );
	if ( ! $query->have_posts() ) {
		WP_CLI::error( "Missing published $fixture_type." );
	}
	$query->the_post();

	foreach ( [ '', 'default', 'custom.php' ] as $slug ) {
		foreach ( [ 'default', 'custom.php', 'other.php' ] as $template ) {
			$expected = 'page' === $fixture_type && ( $slug ?: 'default' ) === $template;
			$rule     = new Rule( [
				'name'    => 'content_is_page_with_template',
				'options' => [ 'selected' => [ $template ] ],
			] );
			if ( $rule->check_rule() !== $expected ) {
				WP_CLI::error( "Incorrect $template match for $fixture_type with template '$slug'.", false );
				$failed = true;
			}
		}
	}
}

if ( ! empty( $failed ) ) {
	WP_CLI::halt( 1 );
}
WP_CLI::success( 'Only pages using the selected default or custom template match.' );
