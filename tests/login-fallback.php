<?php
/**
 * Run with wp eval-file tests/login-fallback.php on a disposable site.
 *
 * @package ContentControl
 */

use ContentControl\Controllers\Frontend\Restrictions\MainQuery;
use ContentControl\Models\Restriction;

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

// Use a non-home request so redirecting to the homepage is a distinct action.
global $wp;
$wp->request = 'restricted';

$controller = new class( ContentControl\plugin() ) extends MainQuery {
	public function check_redirect( $restriction, $prefix ) {
		$this->handle_redirect( $restriction, $prefix );
	}
};
$rule       = new Restriction( get_post( 1 ) );

add_filter( 'wp_redirect', function ( $url ) {
	throw new RuntimeException( esc_url_raw( $url ), 302 );
}, 1 );
add_filter( 'wp_die_handler', function () {
	return function ( $message, $title, $args ) {
		if ( false === strpos( $message, '<form><input name="upgrade"></form>' ) ) {
			throw new RuntimeException( 'Shortcode form was stripped.' );
		}
		if ( false !== strpos( $message, '<input name="raw">' ) ) {
			throw new RuntimeException( 'Unfiltered input in saved denial message.' );
		}
		throw new RuntimeException( esc_html( $message ), absint( $args['response'] ) );
	};
} );

add_shortcode( 'cc_test_members', function () {
	return 'Members only<form><input name="upgrade"></form>';
} );

add_filter( 'content_control/get_option', function ( $value, $key ) {
	return 'defaultDenialMessage' === $key ? 'Default [cc_test_members]<input name="raw">' : $value;
}, 10, 2 );

foreach ( [ 'redirect', 'archiveRedirect' ] as $prefix ) {
	$rule->settings = ContentControl\get_default_restriction_settings();
	$check          = function ( $code, $expected ) use ( $controller, $rule, $prefix ) {
		try {
			$controller->check_redirect( $rule, $prefix );
		} catch ( RuntimeException $result ) {
			if ( $code === $result->getCode() && false !== strpos( $result->getMessage(), $expected ) ) {
				return;
			}
			throw $result;
		}
		throw new RuntimeException( 'Denied request continued.' );
	};

	wp_set_current_user( 1 );
	$check( 302, 'wp-login.php' );
	$rule->settings['loginFallback'] = 'message';
	$check( 403, 'Default Members only' );
	$rule->settings['overrideMessage'] = true;
	$rule->message                     = 'Override [cc_test_members]<input name="raw">';
	wp_set_current_user( 0 );
	$check( 302, 'wp-login.php' );
	wp_set_current_user( 1 );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallback'] = 'custom';
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = ContentControl\get_current_page_url();
	$check( 403, 'Override Members only' );
	$_SERVER['QUERY_STRING']            = 'foo=bar';
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?foo=bar#section' );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?foo=bar#section', 'relative' );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = preg_replace( '#^https?:#', '', home_url( '/restricted?foo=bar#section' ) );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = preg_replace( '#^https?:#', '', home_url( '/upgrade/' ) );
	$check( 302, home_url( '/upgrade/' ) );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?foo=other' );
	$check( 302, 'foo=other' );

	// Query-only destinations replace the query on the current path.
	$rule->settings['loginFallbackUrl'] = '?foo=bar';
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = '?view=upgrade#plans';
	$check( 302, home_url( '/restricted/?view=upgrade#plans' ) );
	$_SERVER['QUERY_STRING'] = 'view=upgrade';
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = '#plans';
	$check( 403, 'Override Members only' );

	// Path-relative destinations stay local and resolve against the request path.
	$wp->request                        = 'folder/restricted';
	$_SERVER['QUERY_STRING']            = '';
	$rule->settings['loginFallbackUrl'] = 'destination';
	$check( 302, home_url( '/folder/restricted/destination' ) );
	$rule->settings['loginFallbackUrl'] = '../destination';
	$check( 302, home_url( '/folder/destination' ) );
	$rule->settings['loginFallbackUrl'] = '../restricted/';
	$check( 403, 'Override Members only' );
	$_COOKIE['cc_redirect']             = md5( home_url( '/folder/destination' ) . '|' . home_url( '/folder/restricted' ) );
	$rule->settings['loginFallbackUrl'] = '../destination';
	$check( 403, 'Override Members only' );
	unset( $_COOKIE['cc_redirect'] );
	$wp->request = 'restricted';

	// Compare the same decoded whitespace that WordPress sees on the next request.
	foreach ( [ 'hello++world', 'hello%09world', '+hello+', 'hello%20%20world' ] as $value ) {
		$_SERVER['QUERY_STRING']            = 's=' . $value;
		$rule->settings['loginFallbackUrl'] = home_url( '/restricted?s=' . $value );
		$check( 403, 'Override Members only' );
	}

	// Hostnames are case-insensitive. Paths and query values are not.
	$_SERVER['QUERY_STRING']            = 's=Hello';
	$rule->settings['loginFallbackUrl'] = strtoupper( home_url() ) . '/restricted?s=Hello';
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = home_url( '/Restricted?s=Hello' );
	$check( 302, '/Restricted?s=Hello' );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?s=hello' );
	$check( 302, '/restricted?s=hello' );

	// A space can be encoded two ways. An encoded plus is a distinct value.
	$_SERVER['QUERY_STRING']            = 's=hello+world';
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?s=hello+world' );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?s=hello%20world' );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?s=hello%2Bworld' );
	$check( 302, 's=hello%2Bworld' );
	$_SERVER['QUERY_STRING'] = 's=hello%2bworld';
	$check( 403, 'Override Members only' );

	$_SERVER['QUERY_STRING']            = 's=one%26two&view=list';
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?view=list&s=one%26two' );
	$check( 403, 'Override Members only' );
	$rule->settings['loginFallbackUrl'] = home_url( '/restricted?view=list&s=one&two' );
	$check( 302, 's=one&two' );

	$rule->settings['loginFallbackUrl'] = '/upgrade/';
	$check( 302, '/upgrade/' );
	$rule->settings['loginFallbackUrl'] = home_url( '/upgrade/' );
	$check( 302, '/upgrade/' );
	$rule->settings['loginFallback'] = 'home';
	$check( 302, home_url() );
	$rule->settings[ $prefix . 'Type' ] = 'custom';
	$rule->settings[ $prefix . 'Url' ]  = home_url( '/original/' );
	$check( 302, '/original/' );
	$rule->settings[ $prefix . 'Type' ] = 'extension-type';
	$check( 302, '/original/' );
	$rule->settings[ $prefix . 'Type' ] = 'custom';

	$_SERVER['QUERY_STRING'] = '';
	wp_set_current_user( 0 );
	$rule->settings[ $prefix . 'Url' ] = home_url( '/restricted/' );
	$check( 403, 'Override Members only' );
	$rule->settings[ $prefix . 'Url' ] = home_url( '/other/' );
	$_COOKIE['cc_redirect']            = md5( home_url( '/other' ) . '|' . home_url( '/restricted' ) );
	$check( 403, 'Override Members only' );
	unset( $_COOKIE['cc_redirect'] );
	$check( 302, '/other/' );
	$wp->request                        = '';
	$rule->settings[ $prefix . 'Type' ] = 'home';
	$check( 403, 'Override Members only' );
	$wp->request = 'restricted';
}
WP_CLI::success( 'Single and archive login fallbacks passed.' );
