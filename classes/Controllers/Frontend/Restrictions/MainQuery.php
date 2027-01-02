<?php
/**
 * Frontend main query restrictions.
 *
 * @copyright (c) 2023, Code Atlantic LLC.
 * @package ContentControl
 */

namespace ContentControl\Controllers\Frontend\Restrictions;

use ContentControl\Base\Controller;
use ContentControl\Models\Restriction;

use function ContentControl\redirect;
use function ContentControl\get_main_wp_query;
use function ContentControl\set_query_to_page;
use function ContentControl\reset_query_context;
use function ContentControl\query_can_be_ignored;
use function ContentControl\content_is_restricted;
use function ContentControl\override_query_context;
use function ContentControl\protection_is_disabled;
use function ContentControl\get_applicable_restriction;
use function ContentControl\get_restriction_matches_for_queried_posts;

defined( 'ABSPATH' ) || exit;

/**
 * Class for handling global restrictions of the Main Query.
 *
 * @package ContentControl
 */
class MainQuery extends Controller {
	/**
	 * Whether this request was checked as a WooCommerce product.
	 *
	 * @var bool
	 */
	private $product_query_checked = false;

	/**
	 * Initiate functionality.
	 */
	public function init() {
		// This can be done no later than template_redirect, and no sooner than send_headers (when conditional tags are available).
		// Can be done on send_headers, posts_selection, or wp as well.
		add_action( 'template_redirect', [ $this, 'restrict_product_query' ], 9 );
		add_action( 'template_redirect', [ $this, 'restrict_non_product_query' ], 10 );
	}

	/**
	 * Run product checks before WooCommerce prepares product metadata.
	 *
	 * @return void
	 */
	public function restrict_product_query() {
		if ( is_singular( 'product' ) && function_exists( 'WC' ) ) {
			$this->product_query_checked = true;
			$this->restrict_main_query();
		}
	}

	/**
	 * Preserve the normal timing for all other requests.
	 *
	 * @return void
	 */
	public function restrict_non_product_query() {
		if ( ! $this->product_query_checked ) {
			$this->restrict_main_query();
		}
	}

	/**
	 * Handle a restriction on the main query.
	 *
	 * NOTE: This is only for redirecting or replacing pages and
	 *       should not be used to filter or hide post contents.
	 *
	 * @return void
	 */
	public function restrict_main_query() {
		if ( ! \is_main_query() || protection_is_disabled() ) {
			return;
		}

		$this->check_main_query();
		$this->check_main_query_posts();
	}

	/**
	 * Handle restrictions on the main query.
	 *
	 * NOTE: This is only for redirecting or replacing archives and
	 *       should not be used to filter or hide post contents.
	 *
	 * @return void
	 */
	public function check_main_query() {
		// Bail if we didn't match any restrictions.
		if ( content_is_restricted() ) {
			$restriction = get_applicable_restriction();

			/**
			 * Use this filter to prevent a post from being restricted, or to handle it yourself.
			 *
			 * @param null|mixed                              $pre        Whether to prevent the post from being restricted.
			 * @param null|\ContentControl\Models\Restriction $restriction Restriction object.
			 * @return null|mixed
			 */
			if ( null !== apply_filters( 'content_control/pre_restrict_main_query', null, $restriction ) ) {
				return;
			}

			/**
			 * Fires when a post is restricted, but before the restriction is handled.
			 *
			 * @param \ContentControl\Models\Restriction $restriction Restriction object.
			 */
			do_action( 'content_control/restrict_main_query', $restriction );

			$method = $restriction->get_setting( 'protectionMethod' );

			switch ( $method ) {
				case 'redirect':
					$this->handle_redirect( $restriction, 'redirect' );
					return;

				case 'replace':
					if ( 'page' === $restriction->get_setting( 'replacementType' ) ) {
						set_query_to_page( $restriction->get_setting( 'replacementPage' ) );
						return;
					}

					if ( 'message' === $restriction->get_setting( 'replacementType' ) && is_singular( 'product' ) && function_exists( 'WC' ) ) {
						// Product templates render fields outside the_content. Use a simple
						// denial template and stop WooCommerce's footer schema fallback.
						$structured_data = WC()->structured_data;
						if ( $structured_data ) {
							remove_action( 'woocommerce_single_product_summary', [ $structured_data, 'generate_product_data' ], 60 );
						}
						add_filter( 'woocommerce_enable_open_graph', '__return_false' );
						// Recent WooCommerce versions preload the full product for block
						// templates at template_redirect, even when another template is used.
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
			}
		}
	}

	/**
	 * Use a content-only template for a denied WooCommerce product request.
	 *
	 * @param string $template Original theme template.
	 * @return string
	 */
	public function restricted_product_template( $template ) {
		return __DIR__ . '/restricted-product-template.php';
	}

	/**
	 * Handle restrictions on the main query posts.
	 *
	 * NOTE: This is only for redirecting or replacing archives and
	 *       should not be used to filter or hide post contents.
	 *
	 * @return void
	 */
	public function check_main_query_posts() {
		$query = get_main_wp_query();

		if ( query_can_be_ignored( $query ) ) {
			return;
		}

		// Ensure rules are checked in the correct context.
		override_query_context( 'main/posts' );

		// Get restrictions for the queried posts.
		$post_restrictions = get_restriction_matches_for_queried_posts( $query );

		// Reset query context.
		reset_query_context();

		if ( ! $post_restrictions ) {
			return;
		}

		// Only the highest priority restriction is needed with redirect or replace handling.
		$restriction_match = false;

		// Find the highest priority restriction with redirect or replace handling.
		foreach ( $post_restrictions as $post_restriction ) {
			/**
			 * Restriction object.
			 *
			 * @var \ContentControl\Models\Restriction
			 */
			$restriction = $post_restriction['restriction'];

			if ( 'redirect' === $restriction->get_setting( 'archiveHandling' ) || 'replace_archive_page' === $restriction->get_setting( 'archiveHandling' ) ) {
				$restriction_match = $post_restriction;
				break;
			}
		}

		if ( false === $restriction_match ) {
			return;
		}

		/**
		 * Restriction object.
		 *
		 * @var \ContentControl\Models\Restriction
		 */
		$restriction = $restriction_match['restriction'];
		$post_ids    = $restriction_match['post_ids'];

		/**
		 * Use this filter to prevent a post from being restricted, or to handle it yourself.
		 *
		 * @param null|mixed                              $pre         Whether to prevent the post from being restricted.
		 * @param null|\ContentControl\Models\Restriction $restriction Restriction object.
		 * @param int[]                                   $post_id     Post ID.
		 *
		 * @return null|mixed
		 */
		if ( null !== apply_filters( 'content_control/pre_restrict_main_query_post', null, $restriction, $post_ids ) ) {
			return;
		}

		/**
		 * Fires when a post is restricted, but before the restriction is handled.
		 *
		 * @param \ContentControl\Models\Restriction $restriction Restriction object.
		 * @param int[]                              $post_id     Post ID.
		 */
		do_action( 'content_control/restrict_main_query_post', $restriction, $post_ids );

		switch ( $restriction->get_setting( 'archiveHandling' ) ) {
			case 'replace_archive_page':
				set_query_to_page( $restriction->get_setting( 'archiveReplacementPage' ) );
				break;
			case 'redirect':
				$this->handle_redirect( $restriction, 'archiveRedirect' );
				break;
		}
	}

	/**
	 * Handle a denied request after the normal restriction checks.
	 *
	 * @param Restriction $restriction Matched restriction.
	 * @param string      $prefix      Single or archive redirect setting prefix.
	 * @return void
	 */
	protected function handle_redirect( Restriction $restriction, $prefix ) {
		$type = $restriction->get_setting( $prefix . 'Type' );
		$url  = $restriction->get_setting( $prefix . 'Url' );

		// Preserve the redirect helper's default handling for custom types.
		if ( ! in_array( $type, [ 'login', 'home', 'custom' ], true ) ) {
			redirect( $type, $url );
			return;
		}

		if ( 'login' === $type && is_user_logged_in() ) {
			$type = $restriction->get_setting( 'loginFallback', 'login' );
			$url  = $restriction->get_setting( 'loginFallbackUrl', '' );
		}

		if ( 'login' === $type ) {
			redirect( 'login' );
			return;
		}

		$current_url = \ContentControl\get_current_page_url();
		$target      = '';
		if ( 'home' === $type ) {
			$target = home_url( '/' );
		} elseif ( 'custom' === $type ) {
			// Resolve path-relative URLs before esc_url_raw can mistake them for hosts.
			if ( $url && ! preg_match( '#^(?:[a-z][a-z0-9+.-]*:|[/?\#])#i', $url ) ) {
				$url = \WP_Http::make_absolute_url( $url, $current_url );
			}
			$target = esc_url_raw( $url, [ 'http', 'https' ] );
		}

		// A missing or self-referencing destination must still deny the request.
		if ( 0 === strpos( $target, '?' ) ) {
			$target = explode( '?', $current_url, 2 )[0] . $target;
		} elseif ( 0 === strpos( $target, '//' ) ) {
			$target = set_url_scheme( $target, wp_parse_url( home_url(), PHP_URL_SCHEME ) );
		} elseif ( 0 === strpos( $target, '/' ) ) {
			$target = \WP_Http::make_absolute_url( $target, home_url() );
		}
		$current     = $this->redirect_location( $current_url );
		$destination = $this->redirect_location( $target );
		if ( $destination && $destination !== $current && ! $this->is_return_redirect( $current, $destination ) ) {
			redirect( $type, $target );
			return;
		}

		$message = $restriction->get_setting( 'overrideMessage' ) ? $restriction->get_message() : '';
		if ( ! $message ) {
			$message = \ContentControl\get_default_denial_message();
		}

		// Sanitize saved HTML before expanding shortcodes so their form controls survive.
		$message = do_shortcode( wp_kses_post( (string) $message ) );

		wp_die(
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Registered shortcodes render their own HTML.
			$message ?: esc_html__( 'This content is restricted.', 'content-control' ),
			esc_html__( 'Restricted content', 'content-control' ),
			[ 'response' => 403 ]
		);
	}

	/**
	 * Stop a second restriction from immediately redirecting back to the first.
	 * Only remember a fingerprint of the local hop. It can never grant access.
	 *
	 * @param string $current     Normalized request URL.
	 * @param string $destination Normalized redirect URL.
	 * @return bool
	 */
	private function is_return_redirect( $current, $destination ) {
		if ( wp_parse_url( $current, PHP_URL_HOST ) !== wp_parse_url( $destination, PHP_URL_HOST ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only loop guard.
		$previous = isset( $_COOKIE['cc_redirect'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['cc_redirect'] ) ) : '';
		if ( md5( $destination . '|' . $current ) === $previous ) {
			return true;
		}

		if ( ! headers_sent() ) {
			setcookie( 'cc_redirect', md5( $current . '|' . $destination ), time() + 10, '/', '', is_ssl(), true );
		}

		return false;
	}

	/**
	 * Ignore fragments and trailing path slashes while preserving query values.
	 *
	 * @param string $url URL to compare.
	 * @return string
	 */
	private function redirect_location( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		// Only the scheme and host are case-insensitive.
		$origin = strtolower( $parts['scheme'] . '://' . $parts['host'] );
		if ( isset( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}

		// Match get_current_page_url() without changing the actual redirect target.
		wp_parse_str( $parts['query'] ?? '', $query );
		$query = map_deep( $query, 'sanitize_text_field' );
		ksort( $query );

		return $origin . untrailingslashit( $parts['path'] ?? '' ) . ( $query ? '?' . http_build_query( $query, '', '&' ) : '' );
	}
}
