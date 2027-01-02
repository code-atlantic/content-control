<?php
/**
 * Seed the disposable WooCommerce issue 86 fixture.
 *
 * @package ContentControl
 */

$denied = wp_insert_post( [
	'post_type'    => 'product',
	'post_status'  => 'publish',
	'post_title'   => 'Fixture restricted product',
	'post_name'    => 'fixture-restricted',
	'post_content' => 'SECRET_LONG_86',
	'post_excerpt' => 'SECRET_SUMMARY_86',
] );
$public = wp_insert_post( [
	'post_type'    => 'product',
	'post_status'  => 'publish',
	'post_title'   => 'Fixture public product',
	'post_name'    => 'fixture-public',
	'post_content' => 'PUBLIC_LONG_86',
	'post_excerpt' => 'PUBLIC_SUMMARY_86',
] );
foreach ( [ $denied, $public ] as $product_id ) {
	update_post_meta( $product_id, '_regular_price', '12' );
	update_post_meta( $product_id, '_price', '12' );
	wp_set_object_terms( $product_id, 'simple', 'product_type' );
}
$rule        = [
	'target'   => 'content_is_selected_product',
	'settings' => [ 'selected' => [ $denied ] ],
];
$legacy      = new \ContentControl\Models\Restriction( [
	'who'                      => 'logged_in',
	'protection_method'        => 'custom_message',
	'override_default_message' => true,
	'custom_message'           => 'CUSTOM_DENIAL_86',
	'conditions'               => [ [ $rule ] ],
] );
$restriction = wp_insert_post( [
	'post_type'   => 'cc_restriction',
	'post_status' => 'publish',
	'post_title'  => 'Fixture restriction',
] );
update_post_meta( $restriction, 'restriction_settings', $legacy->settings );
update_post_meta( $restriction, 'data_version', 3 );
update_post_meta( $restriction, 'restriction_message', 'CUSTOM_DENIAL_86' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
if ( ! username_exists( 'fixture-subscriber' ) ) {
	wp_insert_user( [
		'user_login' => 'fixture-subscriber',
		'user_pass'  => 'fixture-only',
		'user_email' => 'subscriber@example.test',
		'role'       => 'subscriber',
	] );
}

WP_CLI::success( "denied=$denied public=$public restriction=$restriction" );
