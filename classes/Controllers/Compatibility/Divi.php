<?php
/**
 * Divi compatibility controller.
 *
 * @package ContentControl\Admin
 * @copyright (c) 2023 Code Atlantic LLC
 */

namespace ContentControl\Controllers\Compatibility;

use ContentControl\Base\Controller;

/**
 * Divi controller class.
 */
class Divi extends Controller {

	/**
	 * Initialize widget editor UX.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'content_control/protection_is_disabled', [ $this, 'protection_is_disabled' ] );
	}

	/**
	 * Check if controller is enabled.
	 *
	 * @return bool
	 */
	public function controller_enabled() {
		return defined( 'ET_CORE_VERSION' );
	}

	/**
	 * Conditionally disable Content Control for Divi builder.
	 *
	 * @param boolean $protection_is_disabled Whether protection is disabled.
	 * @return boolean
	 */
	public function protection_is_disabled( $protection_is_disabled ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only builder-state check.
		if (
			$protection_is_disabled ||
			! is_user_logged_in() ||
			! isset( $_GET['et_fb'] ) ||
			! is_string( $_GET['et_fb'] ) ||
			'' === sanitize_text_field( wp_unslash( $_GET['et_fb'] ) )
		) {
			return $protection_is_disabled;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Only an editor of the post being previewed may use the builder exemption.
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_singular() ) {
			return false;
		}

		$post_id = get_queried_object_id();
		return $post_id > 0 && current_user_can( 'edit_post', $post_id );
	}
}
