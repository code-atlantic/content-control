<?php
/**
 * Comment visibility in REST responses and feeds.
 *
 * @copyright (c) 2023, Code Atlantic LLC.
 * @package ContentControl
 */

namespace ContentControl\Controllers\Frontend\Restrictions;

use ContentControl\Base\Controller;

use function ContentControl\protection_is_disabled;
use function ContentControl\post_record_is_restricted;

defined( 'ABSPATH' ) || exit;

/**
 * Apply parent post restrictions to comments.
 *
 * @package ContentControl
 */
class Comments extends Controller {

	/**
	 * Initiate functionality.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'rest_request_before_callbacks', [ $this, 'restrict_comment_read' ], 10, 3 );
		add_filter( 'rest_comment_query', [ $this, 'mark_comment_query' ] );
		add_filter( 'the_comments', [ $this, 'restrict_comment_query' ], 10, 2 );
		add_action( 'wp', [ $this, 'restrict_comment_feed' ], 10, 0 );
	}

	/**
	 * Deny single REST comment reads when the parent post is restricted.
	 *
	 * @param mixed                                 $response Previous response.
	 * @param array<string,mixed>                   $handler  Route handler.
	 * @param \WP_REST_Request<array<string,mixed>> $request  Comment request.
	 * @return mixed
	 */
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

	/**
	 * Identify core REST comment collections without affecting other queries.
	 *
	 * @param array<string,mixed> $args Query arguments.
	 * @return array<string,mixed>
	 */
	public function mark_comment_query( $args ) {
		$args['content_control_rest_comments'] = true;
		return $args;
	}

	/**
	 * Filter posts' comments out of REST collections when the posts are restricted.
	 *
	 * @param \WP_Comment[]     $comments Comments to filter.
	 * @param \WP_Comment_Query $query    Comment query.
	 * @return \WP_Comment[]
	 */
	public function restrict_comment_query( $comments, $query ) {
		return empty( $query->query_vars['content_control_rest_comments'] ) ? $comments : $this->filter_visible_comments( $comments );
	}

	/**
	 * Apply the same rule to WordPress's main comment feed.
	 *
	 * @return void
	 */
	public function restrict_comment_feed() {
		$query = \ContentControl\get_main_wp_query();
		if ( $query && $query->is_comment_feed() && ! empty( $query->comments ) ) {
			$query->comments      = $this->filter_visible_comments( $query->comments );
			$query->comment_count = count( $query->comments );
		}
	}

	/**
	 * Keep comments whose parent posts the current viewer can see.
	 *
	 * @param \WP_Comment[] $comments Comments to filter.
	 * @return \WP_Comment[]
	 */
	private function filter_visible_comments( $comments ) {
		if ( protection_is_disabled() ) {
			return $comments;
		}

		$denied  = [];
		$visible = [];

		foreach ( $comments as $comment ) {
			$post_id = (int) $comment->comment_post_ID;
			if ( ! isset( $denied[ $post_id ] ) ) {
				$denied[ $post_id ] = $post_id > 0 && post_record_is_restricted( $post_id );
			}

			if ( ! $denied[ $post_id ] ) {
				$visible[] = $comment;
			}
		}

		return $visible;
	}
}
