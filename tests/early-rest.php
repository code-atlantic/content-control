<?php
/**
 * Run with wp --require=tests/early-rest.php cc-test-early-rest using pretty permalinks.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

WP_CLI::add_wp_hook( 'plugins_loaded', function () {
	if ( isset( $GLOBALS['wp_rewrite'] ) || ContentControl\is_rest() ) {
		WP_CLI::error( 'Expected an early request without rewrite rules.' );
	}

	$widgets = [ 'sidebar' => [ 'text-1' ] ];
	if ( apply_filters( 'sidebars_widgets', $widgets ) !== $widgets ) {
		WP_CLI::error( 'Early widget discovery changed the sidebar.' );
	}

	$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/posts';
}, 999 );

WP_CLI::add_command( 'cc-test-early-rest', function () {
	if ( ! ContentControl\is_rest() ) {
		WP_CLI::error( 'Early detection cached a false result.' );
	}
	WP_CLI::success( 'REST detection recovered after early widget discovery.' );
} );
