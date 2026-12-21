<?php
/**
 * Run with wp --require=tests/excerpt-order.php cc-test-excerpt on a disposable site.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

// Simulate a plugin loaded after core but before Content Control.
WP_CLI::add_wp_hook( 'muplugins_loaded', function () {
	add_filter( 'get_the_excerpt', function ( $excerpt ) {
		return $excerpt . ' [suffix]';
	} );
} );

WP_CLI::add_command( 'cc-test-excerpt', function () {
	$posts = get_posts( [ 'numberposts' => 1 ] );
	if ( ! $posts || ! class_exists( ContentControl\Controllers\Frontend\Blocks::class ) ) {
		WP_CLI::error( 'Activate Content Control and publish a post first.' );
	}

	$post               = clone $posts[0];
	$post->post_excerpt = '';
	$hidden             = '<!-- wp:group {"contentControls":{"enabled":true,"rules":{"user":{"userStatus":"logged_in"}}}} --><div><!-- wp:paragraph --><p>Hidden</p><!-- /wp:paragraph --></div><!-- /wp:group -->';

	foreach ( [
		'Visible' => 'Visible [suffix]',
		$hidden   => ' [suffix]',
	] as $content => $expected ) {
		$post->post_content = $content;
		$actual             = get_the_excerpt( $post );
		if ( $expected !== $actual ) {
			WP_CLI::error( "Expected '$expected', got '$actual'." );
		}
	}

	WP_CLI::success( 'The suffix runs once after visible and fully hidden excerpts.' );
} );
