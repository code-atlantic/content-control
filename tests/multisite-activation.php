<?php
/**
 * Cold multisite activation regression. Run with: php tests/multisite-activation.php
 *
 * @package ContentControl
 */

namespace ContentControl {
	function plugin() {
		return new class {
			public function get( $key ) {
				return 'test-version';
			}
		};
	}
	function current_data_versions() {
		return [];
	}
}

namespace {
	define( 'ABSPATH', __DIR__ );
	$GLOBALS['wpdb'] = new class {
		public $blogs = 'wp_blogs';
		public function get_col( $query ) {
			return [ '1', '2', '3' ];
		}
	};
	$GLOBALS['current_site'] = 0;
	$GLOBALS['site_stack']   = [];
	$GLOBALS['options']      = [];
	$GLOBALS['network']      = [ 'content_control_activated' => [ 'stale' ] ];

	function is_multisite() { return true; }
	function switch_to_blog( $id ) {
		$GLOBALS['site_stack'][] = $GLOBALS['current_site'];
		$GLOBALS['current_site'] = $id;
	}
	function restore_current_blog() { $GLOBALS['current_site'] = array_pop( $GLOBALS['site_stack'] ); }
	function set_transient( $key, $value, $expiration ) { $GLOBALS['options'][ $GLOBALS['current_site'] ][ $key ] = $value; }
	function add_option( $key, $value ) { $GLOBALS['options'][ $GLOBALS['current_site'] ][ $key ] = $value; }
	function update_site_option( $key, $value ) { $GLOBALS['network'][ $key ] = $value; }
	function check( $condition, $message ) {
		if ( ! $condition ) {
			fwrite( STDERR, $message . "\n" );
			exit( 1 );
		}
	}

	require dirname( __DIR__ ) . '/classes/Plugin/Install.php';
	check( ! function_exists( 'ContentControl\\is_func_disabled' ), 'Expected a cold helper state.' );
	\ContentControl\Plugin\Install::activate_plugin( true );
	check( function_exists( 'ContentControl\\is_func_disabled' ), 'Compatibility helper was not loaded.' );
	check( [ '1', '2', '3' ] === $GLOBALS['network']['content_control_activated'], 'Activation tracking did not contain exactly the three sites.' );
	foreach ( [ '1', '2', '3' ] as $id ) {
		check( ! empty( $GLOBALS['options'][ $id ]['_content_control_installed'] ) && isset( $GLOBALS['options'][ $id ]['content_control_version'], $GLOBALS['options'][ $id ]['content_control_data_versioning'] ), 'Site ' . $id . ' was not activated.' );
	}
	check( 0 === $GLOBALS['current_site'] && [] === $GLOBALS['site_stack'], 'Site context was not restored.' );
	\ContentControl\Plugin\Install::deactivate_plugin( true );
	check( [] === $GLOBALS['network']['content_control_activated'], 'Deactivation did not clear tracking.' );
	\ContentControl\Plugin\Install::activate_plugin( true );
	check( [ '1', '2', '3' ] === $GLOBALS['network']['content_control_activated'], 'Reactivation duplicated or omitted sites.' );
	echo "Cold network activation and tracking passed for three sites.\n";
}
