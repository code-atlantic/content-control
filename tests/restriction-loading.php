<?php
/**
 * On a disposable site with a published page:
 * wp --exec='define("DOING_AJAX", true);' --require=tests/restriction-loading.php cc-test-restriction-loading
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

use ContentControl\Models\Restriction;
use ContentControl\Services\Restrictions;

WP_CLI::add_command( 'cc-test-restriction-loading', function () {
	$args = [
		'post_type'      => 'page',
		'posts_per_page' => 1,
	];
	$page = get_posts( $args )[0] ?? null;
	if ( ! $page || ContentControl\protection_is_disabled() ) {
		WP_CLI::error( 'Expected a published page with protection active.' );
	}

	// A failed load must not disable filtering for subsequent queries.
	$interrupt = function ( $query ) {
		if ( 'cc_restriction' === $query->get( 'post_type' ) ) {
			throw new RuntimeException( 'Interrupted test load' );
		}
	};
	add_action( 'pre_get_posts', $interrupt );
	try {
		new Restrictions();
		WP_CLI::error( 'Expected a restriction query.' );
	} catch ( RuntimeException $error ) {
		if ( 'Interrupted test load' !== $error->getMessage() ) {
			throw $error;
		}
	} finally {
		remove_action( 'pre_get_posts', $interrupt );
	}

	$loads = 0;
	// Simulate a filtering plugin issuing a secondary query while rules load.
	add_action( 'pre_get_posts', function ( $query ) use ( &$loads, $args ) {
		if ( 'cc_restriction' !== $query->get( 'post_type' ) ) {
			return;
		}
		if ( ++$loads > 1 ) {
			WP_CLI::error( 'Recursive restriction query detected.' );
		}
		new WP_Query( $args );
	} );

	add_action( 'content_control/services/restrictions/init', function ( $service ) use ( $page ) {
		$rule = [
			'target'   => 'content_is_selected_page',
			'settings' => [ 'selected' => [ $page->ID ] ],
		];

		$restriction                                      = new Restriction( [
			'who'        => 'logged_in',
			'conditions' => [ [ $rule ] ],
		] );
		$restriction->settings['additionalQueryHandling'] = 'hide';
		$service->restrictions                            = [ $restriction ];
		$service->restrictions_by_id                      = [ $restriction->id => $restriction ];
	} );

	$first  = new WP_Query( $args );
	$second = new WP_Query( $args );
	if ( 1 !== $loads || $first->posts || $second->posts ) {
		WP_CLI::error( 'Expected one rule load and both queries filtered.' );
	}
	WP_CLI::success( 'Nested query completed and restrictions remain active.' );
} );
