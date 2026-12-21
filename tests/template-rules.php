<?php
/**
 * Run with wp eval-file tests/template-rules.php on a disposable site with a page.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

use ContentControl\Models\RuleEngine\Rule;

$page_query = new WP_Query( [
	'post_type'      => 'page',
	'posts_per_page' => 1,
] );
if ( ! $page_query->have_posts() || is_admin() ) {
	WP_CLI::error( 'Run outside wp-admin with a published page.' );
}

$page_query->the_post();
ContentControl\override_query_context( 'posts' );

add_filter( 'get_post_metadata', function ( $value, $object_id, $key ) {
	return '_wp_page_template' === $key ? 'custom.php' : $value;
}, 10, 3 );

foreach ( [
	'custom.php' => true,
	'other.php'  => false,
] as $template => $expected ) {
	$rule = new Rule( [
		'name'    => 'content_is_page_with_template',
		'options' => [ 'selected' => [ $template ] ],
	] );
	if ( $rule->check_rule() !== $expected ) {
		WP_CLI::error( "Incorrect template rule result for $template." );
	}
}

WP_CLI::success( 'Page template rules match only the selected template outside wp-admin.' );
