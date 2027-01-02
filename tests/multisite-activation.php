<?php
/**
 * Cold multisite activation regression. Run with: php tests/multisite-activation.php
 *
 * @package ContentControl
 */

// This standalone test needs both plugin-namespace helpers and global WordPress stubs.
// phpcs:disable Universal.Namespaces.DisallowCurlyBraceSyntax, Universal.Namespaces.OneDeclarationPerFile, Universal.Namespaces.DisallowDeclarationWithoutName
namespace ContentControl {
	function plugin() {
		return new class() {
			// The stub keeps the plugin container method signature.
			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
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
	// The installer requires WordPress's database global.
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$GLOBALS['wpdb']              = new class() {
		/**
		 * Blogs table name.
		 *
		 * @var string
		 */
		public $blogs = 'wp_blogs';
		// The stub accepts the SQL query used by the installer.
		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		public function get_col( $query ) {
			return [ '1', '2', '3' ];
		}
	};
	$GLOBALS['test_current_site'] = 0;
	$GLOBALS['site_stack']        = [];
	$GLOBALS['options']           = [];
	$GLOBALS['network']           = [ 'content_control_activated' => [ 'stale' ] ];

	function is_multisite() {
		return true;
	}
	function switch_to_blog( $id ) {
		$GLOBALS['site_stack'][]      = $GLOBALS['test_current_site'];
		$GLOBALS['test_current_site'] = $id;
	}
	function restore_current_blog() {
		$GLOBALS['test_current_site'] = array_pop( $GLOBALS['site_stack'] );
	}
	// The expiration is irrelevant to this in-memory stub.
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	function set_transient( $key, $value, $expiration ) {
		$GLOBALS['options'][ $GLOBALS['test_current_site'] ][ $key ] = $value;
	}
	function add_option( $key, $value ) {
		$GLOBALS['options'][ $GLOBALS['test_current_site'] ][ $key ] = $value;
	}
	function get_site_option( $key, $fallback = false ) {
		return $GLOBALS['network'][ $key ] ?? $fallback;
	}
	function update_site_option( $key, $value ) {
		$GLOBALS['network'][ $key ] = $value;
	}
	function check( $condition, $message ) {
		if ( ! $condition ) {
			// Report failures to the invoking CLI.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
			fwrite( STDERR, $message . "\n" );
			exit( 1 );
		}
	}

	require dirname( __DIR__ ) . '/classes/Plugin/Install.php';
	check( ! function_exists( 'ContentControl\\is_func_disabled' ), 'Expected a cold helper state.' );
	\ContentControl\Plugin\Install::activate_plugin( true );
	check( function_exists( 'ContentControl\\is_func_disabled' ), 'Compatibility helper was not loaded.' );
	check( [ '1', '2', '3' ] === $GLOBALS['network']['content_control_activated'], 'Activation tracking did not contain exactly the three sites.' );
	foreach ( [ '1', '2', '3' ] as $site_id ) {
		check( ! empty( $GLOBALS['options'][ $site_id ]['_content_control_installed'] ) && isset( $GLOBALS['options'][ $site_id ]['content_control_version'], $GLOBALS['options'][ $site_id ]['content_control_data_versioning'] ), 'Site ' . $site_id . ' was not activated.' );
	}
	check( 0 === $GLOBALS['test_current_site'] && [] === $GLOBALS['site_stack'], 'Site context was not restored.' );
	\ContentControl\Plugin\Install::deactivate_plugin( true );
	check( [] === $GLOBALS['network']['content_control_activated'], 'Deactivation did not clear tracking.' );
	\ContentControl\Plugin\Install::activate_plugin( true );
	check( [ '1', '2', '3' ] === $GLOBALS['network']['content_control_activated'], 'Reactivation duplicated or omitted sites.' );
	echo "Cold network activation and tracking passed for three sites.\n";
}
