<?php
/**
 * On a disposable site with a published page and post, run each case separately:
 * wp --require=tests/rest-search.php cc-test-rest-search hide
 * wp --require=tests/rest-search.php cc-test-rest-search hide mixed
 * wp --require=tests/rest-search.php cc-test-rest-search show
 * wp --require=tests/rest-search.php cc-test-rest-search hide --user=member
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

use ContentControl\Models\Restriction;

WP_CLI::add_wp_hook( 'setup_theme', function () {
	$_SERVER['REQUEST_URI'] = wp_parse_url( rest_url( 'wp/v2/search' ), PHP_URL_PATH );
}, 0 );

WP_CLI::add_command( 'cc-test-rest-search', function ( $args ) {
	global $wp;
	$route                        = 'mixed' === ( $args[1] ?? '' ) ? '/WP/v2/Search' : '/wp/v2/search';
	$wp->query_vars['rest_route'] = $route;
	if ( ! ContentControl\is_wp_core_rest_namespace() || 'search' !== ContentControl\get_rest_api_intent()['type'] ) {
		WP_CLI::error( 'Expected the core search route to be recognized.' );
	}

	$pages = get_posts( [
		'post_type'   => 'page',
		'numberposts' => 1,
	] );
	$posts = get_posts( [ 'numberposts' => 1 ] );
	if ( ! $pages || ! $posts || ! ContentControl\is_rest() || ContentControl\protection_is_disabled() ) {
		WP_CLI::error( 'Expected a published page and post with REST protection active.' );
	}

	$page      = $pages[0];
	$public_id = $posts[0]->ID;
	$show      = 'show' === $args[0];
	$rule      = [
		'target'   => 'content_is_selected_page',
		'settings' => [ 'selected' => [ $page->ID ] ],
	];

	$restriction                           = new Restriction( [
		'who'        => 'logged_in',
		'conditions' => [ [ $rule ] ],
	] );
	$restriction->settings['showInSearch'] = $show;

	$service                     = ContentControl\plugin( 'restrictions' );
	$service->restrictions       = [ $restriction ];
	$service->restrictions_by_id = [ $restriction->id => $restriction ];

	foreach ( [ '', $page->post_title ] as $term ) {
		$request = new WP_REST_Request( 'GET', $route );
		$request->set_param( 'include', [ $page->ID, $public_id ] );
		$request->set_param( 'search', $term );
		$response = rest_do_request( $request );
		$ids      = wp_list_pluck( $response->get_data(), 'id' );
		if ( 200 !== $response->get_status() || ( $show || is_user_logged_in() ) !== in_array( $page->ID, $ids, true ) ) {
			WP_CLI::error( 'Unexpected page visibility for search term "' . $term . '".' );
		}
		if ( '' === $term && ! in_array( $public_id, $ids, true ) ) {
			WP_CLI::error( 'Public post missing from mixed results.' );
		}
	}
	WP_CLI::success( 'REST search respected page visibility.' );
} );
