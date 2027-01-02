<?php
/**
 * WooCommerce compatibility.
 *
 * @package ContentControl
 */

namespace ContentControl\Controllers\Compatibility;

use ContentControl\Base\Controller;
use ContentControl\Controllers\Frontend\Restrictions\MainQuery;
use ContentControl\Models\Restriction;

defined( 'ABSPATH' ) || exit;

/**
 * Protect product fields rendered outside the post content.
 */
class WooCommerce extends Controller {
	/**
	 * Register compatibility hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp', [ $this, 'reschedule_main_query' ] );
		add_action( 'content_control/restrict_main_query', [ $this, 'restrict_main_query' ] );
	}

	/**
	 * Enable only when WooCommerce is loaded.
	 *
	 * @return bool
	 */
	public function controller_enabled() {
		return function_exists( 'WC' );
	}

	/**
	 * Check products before WooCommerce prepares product metadata.
	 *
	 * @return void
	 */
	public function reschedule_main_query() {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$controller = $this->container->get_controller( 'Frontend\\Restrictions\\MainQuery' );
		if ( $controller instanceof MainQuery && 10 === has_action( 'template_redirect', [ $controller, 'restrict_main_query' ] ) ) {
			remove_action( 'template_redirect', [ $controller, 'restrict_main_query' ], 10 );
			add_action( 'template_redirect', [ $controller, 'restrict_main_query' ], 9 );
		}
	}

	/**
	 * Use a content-only template for a denied product with a replacement message.
	 *
	 * @param Restriction $restriction Matched restriction.
	 * @return void
	 */
	public function restrict_main_query( $restriction ) {
		if ( ! is_singular( 'product' ) || 'replace' !== $restriction->get_setting( 'protectionMethod' ) || 'message' !== $restriction->get_setting( 'replacementType' ) ) {
			return;
		}

		// WooCommerce is optional and is checked in controller_enabled().
		// @phpstan-ignore-next-line WooCommerce is an optional dependency.
		$structured_data = WC()->structured_data;
		if ( $structured_data ) {
			remove_action( 'woocommerce_single_product_summary', [ $structured_data, 'generate_product_data' ], 60 );
		}
		add_filter( 'woocommerce_enable_open_graph', '__return_false' );

		// The block template controller preloads the product at priority 10.
		global $wp_filter;
		$callbacks = $wp_filter['template_redirect']->callbacks[10] ?? [];
		foreach ( $callbacks as $callback ) {
			$handler = $callback['function'];
			if ( is_array( $handler ) && is_object( $handler[0] ) && is_a( $handler[0], 'Automattic\\WooCommerce\\Blocks\\Templates\\SingleProductTemplate' ) && 'render_block_template' === $handler[1] ) {
				remove_action( 'template_redirect', $handler );
			}
		}
		add_filter( 'template_include', [ $this, 'restricted_product_template' ], PHP_INT_MAX );
	}

	/**
	 * Select the denial template.
	 *
	 * @param string $template Original template.
	 * @return string
	 */
	public function restricted_product_template( $template ) {
		return __DIR__ . '/restricted-product-template.php';
	}
}
