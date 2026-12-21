<?php
/**
 * Run with wp eval-file tests/visibility-smoke.php on a disposable site with two published posts.
 * All fixture changes are scoped to this CLI process.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

if ( wp_using_ext_object_cache() ) {
	WP_CLI::error( 'Use a site without persistent object caching.' );
}

use ContentControl\Models\Restriction;
use ContentControl\Controllers\Frontend\Restrictions\RestAPI;

function cc_check_visibility( $condition, $label ) {
	if ( ! $condition ) {
		WP_CLI::error( $label );
	}
	WP_CLI::success( $label );
}

$records = get_posts( [ 'numberposts' => 2 ] );
cc_check_visibility( 2 === count( $records ) && ! ContentControl\protection_is_disabled(), 'Two fixture posts and protection enabled' );
[ $denied, $allowed ]  = $records;
$service               = ContentControl\plugin( 'restrictions' );
$service->restrictions = [
	new class( $denied ) extends Restriction {
		public function check_rules() {
			return get_the_ID() === $this->id;
		}

		public function user_meets_requirements() {
			return false;
		}

		public function get_setting( $key, $default_value = false ) {
			return 'additionalQueryHandling' === $key ? 'filter_post_content' : $default_value;
		}
	},
];

$service->restrictions_by_id = [ $denied->ID => $service->restrictions[0] ];
$controller                  = new RestAPI( ContentControl\plugin() );
$outer_id                    = get_the_ID();
foreach ( [ $records, array_reverse( $records ) ] as $sequence ) {
	$service->restriction_matches_cache = [];
	foreach ( $sequence as $record ) {
		$request = new WP_REST_Request( 'GET', rest_get_route_for_post( $record ) );
		$result  = $controller->pre_dispatch( null, rest_get_server(), $request );
		$blocked = is_wp_error( $result ) && 403 === $result->get_error_data()['status'];
		cc_check_visibility( $record === $denied ? $blocked : null === $result, 'REST decision for ' . $record->ID );
		cc_check_visibility( get_the_ID() === $outer_id, 'Outer post restored' );
	}
}

$nested_ids = [];
add_action( 'pre_get_posts', static function ( $query ) use ( &$nested_ids ) {
	if ( ! $nested_ids && isset( $query->query['ignore_sticky_posts'] ) ) {
		$nested_ids = wp_list_pluck( ( new WP_Query( [ 'posts_per_page' => 2 ] ) )->posts, 'ID' );
	}
} );

foreach ( [ 'title', 'excerpt', 'full_post' ] as $display_mode ) {
	$nested_ids = [];
	$html       = render_block( [
		'blockName'    => 'core/latest-posts',
		'attrs'        => [
			'postsToShow'             => 2,
			'displayPostContent'      => 'title' !== $display_mode,
			'displayPostContentRadio' => $display_mode,
		],
		'innerBlocks'  => [],
		'innerContent' => [],
		'innerHTML'    => '',
	] );
	$listed     = false !== strpos( $html, esc_url( get_permalink( $denied ) ) );
	cc_check_visibility( ( 'title' === $display_mode ) === $listed && false !== strpos( $html, esc_url( get_permalink( $allowed ) ) ), 'Latest Posts ' . $display_mode );
	cc_check_visibility( in_array( $denied->ID, $nested_ids, true ), 'Nested query preserves normal handling' );
}

$sample_comments = [];
foreach ( [ $denied, $allowed, $denied ] as $record ) {
	$sample_comments[] = new WP_Comment( (object) [ 'comment_post_ID' => $record->ID ] );
}
$query = new WP_Comment_Query();
cc_check_visibility( apply_filters( 'the_comments', $sample_comments, $query ) === $sample_comments, 'Ordinary comments unchanged' );
$query->query_vars = apply_filters( 'rest_comment_query', [], new WP_REST_Request( 'GET', '/wp/v2/comments' ) );
cc_check_visibility( apply_filters( 'the_comments', $sample_comments, $query ) === [ $sample_comments[1] ], 'REST comments follow parent visibility' );
$feed                  = ContentControl\get_main_wp_query();
$feed->is_comment_feed = true;
$feed->comments        = $sample_comments;
$feed->comment_count   = count( $sample_comments );
( new ContentControl\Controllers\Frontend\Restrictions\Comments( ContentControl\plugin() ) )->restrict_comment_feed();
cc_check_visibility( [ $sample_comments[1] ] === $feed->comments && 1 === $feed->comment_count, 'Comment feed rows and count' );
$feed->is_comment_feed = false;

$sample               = clone $allowed;
$sample->post_excerpt = '';
$hidden               = '<!-- wp:group {"contentControls":{"enabled":true,"rules":{"user":{"userStatus":"logged_in"}}}} --><div><!-- wp:paragraph --><p>Hidden</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
$sample->post_content = $hidden;
cc_check_visibility( '' === trim( get_the_excerpt( $sample ) ), 'Entirely hidden excerpt stays empty' );
$sample->post_content = '<!-- wp:group --><div><!-- wp:paragraph --><p>Before</p><!-- /wp:paragraph -->' . $hidden . '<!-- wp:paragraph --><p>After</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
cc_check_visibility( 'Before After' === trim( get_the_excerpt( $sample ) ), 'Nested excerpt preserves siblings' );
$sample->post_excerpt = 'Manual';
cc_check_visibility( 'Manual' === get_the_excerpt( $sample ), 'Manual excerpt preserved' );

// Simulate preview routing without requiring a builder installation.
$editor_ids = get_users( [
	'role'   => 'editor',
	'fields' => 'ID',
	'number' => 1,
] );
if ( $editor_ids ) {
	$divi = new ContentControl\Controllers\Compatibility\Divi( ContentControl\plugin() );
	$divi->init();
	$_GET['et_fb'] = '1';
	cc_check_visibility( ! $divi->protection_is_disabled( false ), 'Anonymous preview remains masked' );
	wp_set_current_user( $editor_ids[0] );
	cc_check_visibility( ! ContentControl\protection_is_disabled(), 'Unresolved editor preview remains masked' );
	$feed->is_singular       = true;
	$feed->queried_object    = $allowed;
	$feed->queried_object_id = $allowed->ID;
	cc_check_visibility( ContentControl\protection_is_disabled(), 'Editor preview after query resolution' );
	wp_set_current_user( 0 );
	cc_check_visibility( ! ContentControl\protection_is_disabled(), 'Preview exemption cleared on user change' );
	unset( $_GET['et_fb'] );
} else {
	WP_CLI::warning( 'No editor available for preview checks.' );
}

add_filter( 'pre_option_show_on_front', static function () {
	return 'page';
} );
add_filter( 'pre_option_page_on_front', static function () {
	return 101;
} );
add_filter( 'pre_option_page_for_posts', static function () {
	return 102;
} );
ContentControl\override_query_context( 'restapi' );
foreach ( [ 101, 102, 103 ] as $page_id ) {
	set_global( 'rest_intent', [
		'type'   => 'post_type',
		'name'   => 'pages',
		'id'     => $page_id,
		'index'  => false,
		'search' => false,
	] );
	cc_check_visibility( ( 101 === $page_id ) === ContentControl\Rules\content_is_home_page(), 'Static homepage rule for ' . $page_id );
	cc_check_visibility( ( 102 === $page_id ) === ContentControl\Rules\content_is_blog_index(), 'Posts page rule for ' . $page_id );
}
