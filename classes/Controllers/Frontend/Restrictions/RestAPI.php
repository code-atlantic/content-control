<?php
/**
 * Frontend Rest API query restrictions.
 *
 * @copyright (c) 2023, Code Atlantic LLC.
 * @package ContentControl
 */

namespace ContentControl\Controllers\Frontend\Restrictions;

use ContentControl\Base\Controller;

use function ContentControl\content_is_restricted;
use function ContentControl\protection_is_disabled;
use function ContentControl\get_applicable_restriction;
use function ContentControl\post_record_is_restricted;

defined( 'ABSPATH' ) || exit;

/**
 * Class for handling global restrictions of the Rest API.
 *
 * @package ContentControl
 */
class RestAPI extends Controller {

	/**
	 * Initiate functionality.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'rest_pre_dispatch', [ $this, 'pre_dispatch' ], 1, 3 );
		add_filter( 'rest_request_before_callbacks', [ $this, 'restrict_comment_read' ], 10, 3 );
		add_filter( 'rest_comment_query', [ $this, 'mark_comment_query' ] );
		add_filter( 'the_comments', [ $this, 'restrict_comment_query' ], 10, 2 );
		add_action( 'wp', [ $this, 'restrict_comment_feed' ] );
	}

	/** Deny single REST comment reads when the parent post is restricted. */
	public function restrict_comment_read( $response, $handler, $request ) {
		if ( null !== $response || ! in_array( $request->get_method(), [ 'GET', 'HEAD' ], true ) || protection_is_disabled() ) {
			return $response;
		}

		if ( preg_match( '~^/wp/v2/comments/(\d+)/?$~i', $request->get_route(), $matches ) ) {
			$comment = get_comment( (int) $matches[1] );
			if ( $comment && post_record_is_restricted( (int) $comment->comment_post_ID ) ) {
				return new \WP_Error( 'rest_forbidden', __( 'You do not have permission to do this.', 'content-control' ), [ 'status' => 403 ] );
			}
		}

		return $response;
	}

	/** Identify core REST comment collections without affecting other queries. */
	public function mark_comment_query( $args ) {
		$args['content_control_rest_comments'] = true;
		return $args;
	}

	/** Filter posts' comments out of REST collections when the posts are restricted. */
	public function restrict_comment_query( $comments, $query ) {
		return empty( $query->query_vars['content_control_rest_comments'] ) ? $comments : $this->filter_visible_comments( $comments );
	}

	/** Apply the same rule to WordPress's main comment feed. */
	public function restrict_comment_feed( $wp ) {
		$query = \ContentControl\get_main_wp_query();
		if ( $query->is_comment_feed() && is_array( $query->comments ) ) {
			$query->comments = $this->filter_visible_comments( $query->comments );
			$query->comment_count = count( $query->comments );
		}
	}

	/** Keep comments whose parent posts the current viewer can see. */
	private function filter_visible_comments( $comments ) {
		if ( protection_is_disabled() ) {
			return $comments;
		}

		$denied = [];
		return array_values( array_filter( $comments, static function ( $comment ) use ( &$denied ) {
			$post_id = (int) $comment->comment_post_ID;
			$denied[ $post_id ] = $denied[ $post_id ] ?? ( $post_id > 0 && post_record_is_restricted( $post_id ) );
			return ! $denied[ $post_id ];
		} ) );
	}

	/**
	 * Handle a restriction on the rest api via pre_dispatch.
	 *
	 * @param mixed $result  Response to replace the requested resource with. Can be anything a normal endpoint can return, or null to not hijack the request.
	 * @param mixed $server  Server instance.
	 * @param mixed $request Request used to generate the response.
	 *
	 * @return mixed
	 */
	public function pre_dispatch( $result, $server, $request ) { // phpcs:ignore
		if ( protection_is_disabled() ) {
			return $result;
		}

		// REST embeds dispatch their own requests without changing the outer URL.
		$intent = $this->get_post_read_intent( $request );
		if ( null === $intent ) {
			return $this->restrict_request( $result );
		}

		$previous_intent  = get_global( 'rest_intent' );
		$previous_context = get_global( 'current_query_context' );
		set_global( 'rest_intent', $intent );
		\ContentControl\override_query_context( 'restapi' );
		try {
			return $this->restrict_request( $result, $intent['id'] );
		} finally {
			set_global( 'rest_intent', $previous_intent );
			set_global( 'current_query_context', $previous_context );
		}
	}

	/**
	 * Resolve a single WordPress post read from the request being dispatched.
	 *
	 * @param \WP_REST_Request $request Current REST request.
	 * @return array<string,mixed>|null
	 */
	private function get_post_read_intent( $request ) {
		if ( ! in_array( $request->get_method(), [ 'GET', 'HEAD' ], true ) || ! preg_match( '~^/wp/v2/([^/]+)/(\d+)/?$~i', $request->get_route(), $matches ) ) {
			return null;
		}

		$post_id = (int) $matches[2];
		if ( ! $post_id || 0 !== strcasecmp( untrailingslashit( $request->get_route() ), rest_get_route_for_post( $post_id ) ) ) {
			return null;
		}

		return [
			'type'   => 'post_type',
			'name'   => sanitize_key( strtolower( $matches[1] ) ),
			'id'     => $post_id,
			'index'  => false,
			'search' => false,
		];
	}

	/**
	 * Apply the configured REST restriction to the current request intent.
	 *
	 * @param mixed    $result  Previous dispatch result.
	 * @param int|null $post_id Embedded or directly requested post, if any.
	 * @return mixed
	 */
	private function restrict_request( $result, $post_id = null ) {
		if ( content_is_restricted( $post_id ) ) {
			$restriction = get_applicable_restriction( $post_id );
			if ( ! $restriction ) {
				return $result;
			}

			/**
			 * Fires when a post is restricted, but before the restriction is handled.
			 *
			 * @param \ContentControl\Models\Restriction $restriction Restriction object.
			 */
			do_action( 'content_control/restrict_rest_query', $restriction );

			$method = $restriction->get_setting( 'restApiQueryHandling', 'forbidden' );

			switch ( $method ) {
				// If we got here, the default is to return a rest_forbidden response.
				case 'forbidden':
					// Mimic a rest_forbidden response.
					return new \WP_Error(
						'rest_forbidden',
						$restriction->get_setting( 'restApiQueryMessage', __( 'You do not have permission to do this.', 'content-control' ) ),
						[ 'status' => 403 ]
					);
			}
		}

		return $result;
	}
}
