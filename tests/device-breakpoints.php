<?php
/**
 * Run with wp eval-file tests/device-breakpoints.php after building the plugin.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

use ContentControl\Controllers\Frontend\Blocks;

$css = file_get_contents( WP_PLUGIN_DIR . '/content-control/dist/style-block-editor.css' );
if ( false === $css || false !== strpos( $css, '.cc-hide-on-' ) ) {
	WP_CLI::error( 'The built stylesheet must leave device visibility to the configured rules.' );
}

$container  = new class() {
	/**
	 * Device settings.
	 *
	 * @var array|false
	 */
	public $queries;

	public function get_option( $key ) {
		return 'mediaQueries' === $key ? $this->queries : false;
	}
};
$controller = new class( $container ) extends Blocks {
	/**
	 * Generated CSS.
	 *
	 * @var string
	 */
	public $styles;

	protected function enqueue_block_styles( $styles ) {
		$this->styles = $styles;
	}
};

$check = function ( $queries, $mobile, $tablet, $maximum = '' ) use ( $container, $controller ) {
	$container->queries = $queries;
	$controller->print_block_styles();
	$expected = [
		"(max-width: {$mobile}px) { .cc-hide-on-mobile",
		"(width > {$mobile}px) and (max-width: {$tablet}px) { .cc-hide-on-tablet",
		"(width > {$tablet}px){$maximum} { .cc-hide-on-desktop",
	];
	foreach ( $expected as $rule ) {
		if ( false === strpos( $controller->styles, $rule ) ) {
			WP_CLI::error( "Missing device rule {$rule}" );
		}
	}
};

$check( false, 480, 991 );
$queries = ContentControl\get_default_media_queries();
$check( $queries, 640, 920 );
$queries['mobile']['breakpoint'] = 500;
$check( $queries, 640, 920 );
$queries['mobile']['override'] = true;
$queries['tablet']             = [ 'breakpoint' => 1000 ];
$check( $queries, 500, 1000 );
$queries['desktop']['override'] = true;
$check( $queries, 500, 1000, ' and (max-width: 1440px)' );
$queries['tablet']['breakpoint'] = 400;
$check( $queries, 640, 920, ' and (max-width: 1440px)' );
WP_CLI::success( 'Device styles respect defaults, overrides and legacy settings.' );

$block = [
	'blockName' => 'core/post-featured-image',
	'attrs'     => [
		'contentControls' => [
			'enabled' => true,
			'rules'   => [ 'device' => [ 'hideOn' => [ 'mobile' => true ] ] ],
		],
	],
];
foreach ( [ '', 'Plain text', '<!-- No featured image -->' ] as $output ) {
	if ( $controller->render_block( $output, $block ) !== $output ) {
		WP_CLI::error( 'Device classes must not appear as text when there is no element.' );
	}
}
$figure = '<figure class="wp-block-post-featured-image"><img src="photo.jpg"></figure>';
if ( '<figure class="wp-block-post-featured-image cc-hide-on-mobile"><img src="photo.jpg"></figure>' !== $controller->render_block( $figure, $block ) ) {
	WP_CLI::error( 'Expected the device class on the featured image wrapper.' );
}
WP_CLI::success( 'Device classes only apply to rendered elements.' );
