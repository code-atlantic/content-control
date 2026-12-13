<?php
/**
 * Frontend query post restrictions.
 *
 * @copyright (c) 2023, Code Atlantic LLC.
 * @package ContentControl
 */

namespace ContentControl\Controllers\Frontend\Restrictions;

use ContentControl\Base\Controller;

use function ContentControl\query_can_be_ignored;
use function ContentControl\protection_is_disabled;
use function ContentControl\post_record_is_restricted;
use function ContentControl\get_restriction_matches_for_queried_posts;

defined( 'ABSPATH' ) || exit;

/**
 * Class for handling global restrictions of the query posts.
 *
 * @package ContentControl
 */
class QueryPosts extends Controller {

	/**
	 * Latest Posts query being rendered. Null means the query has not started.
	 *
	 * @var \WP_Query|false|null
	 */
	private $latest_posts_query = false;

	/**
	 * Initiate functionality.
	 *
	 * @return void
	 */
	public function init() {
		// We delay this until functions.php is loaded, so that users can use the content_control/query_filter_init_hook filter.
		// The assumption is that most code should be registered by init 999999, so we'll use that as the default.
		add_action( 'init', [ $this, 'register_hooks' ], 999999 );
		add_action( 'wp_loaded', [ $this, 'protect_latest_posts' ] );
	}

	/**
	 * Keep restricted records out of Latest Posts when it renders post previews.
	 *
	 * @return void
	 */
	public function protect_latest_posts() {
		$block = \WP_Block_Type_Registry::get_instance()->get_registered( 'core/latest-posts' );
		if ( ! $block || 'render_block_core_latest_posts' !== $block->render_callback ) {
			return;
		}

		$block->render_callback = [ $this, 'render_latest_posts' ];
		add_action( 'pre_get_posts', [ $this, 'capture_latest_posts_query' ], PHP_INT_MIN );
		add_filter( 'the_posts', [ $this, 'filter_latest_posts_query' ], PHP_INT_MAX, 2 );
	}

	/**
	 * Track only the query belonging to this block's content preview.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_latest_posts( $attributes ) {
		$previous_query = $this->latest_posts_query;
		$this->latest_posts_query = false;
		if ( ! empty( $attributes['displayPostContent'] ) && ! protection_is_disabled() ) {
			$this->latest_posts_query = null;
		}

		try {
			return render_block_core_latest_posts( $attributes );
		} finally {
			$this->latest_posts_query = $previous_query;
		}
	}

	/**
	 * Capture the first query started by the core Latest Posts renderer.
	 *
	 * @param \WP_Query $query Query being prepared.
	 * @return void
	 */
	public function capture_latest_posts_query( $query ) {
		if ( null === $this->latest_posts_query ) {
			$this->latest_posts_query = $query;
		}
	}

	/**
	 * Remove posts whose bodies the viewer cannot see before the block reads them.
	 *
	 * @param \WP_Post[] $posts Query results.
	 * @param \WP_Query  $query Query being filtered.
	 * @return \WP_Post[]
	 */
	public function filter_latest_posts_query( $posts, $query ) {
		if ( $query !== $this->latest_posts_query ) {
			return $posts;
		}

		$visible_posts = [];
		foreach ( $posts as $post ) {
			if ( ! post_record_is_restricted( $post->ID ) ) {
				$visible_posts[] = $post;
			}
		}

		return $visible_posts;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		/**
		 * Use this filter to change the hook used to add query post filtering.
		 *
		 * This only applies to alternate queries, not the main query, and is used for removing
		 * posts from the query that are restricted.
		 *
		 * - Register earlier for more restriction coverage.
		 * - Register later for more compatibility with other plugins that late register post types.
		 *
		 * @param null|string $init_hook The hook to use to add the query post filtering.
		 * @return null|string The hook to use, should be: wp_loaded, or maybe even parse_query or wp (if you know what you're doing).
		 */
		$init_hook = apply_filters( 'content_control/query_filter_init_hook', null );

		/**
		 * Use this filter to change the priority used to add query post filtering.
		 *
		 * @param int $init_priority The priority to use to add the query post filtering.
		 * @return int The priority to use. Default: 999.
		 */
		$init_priority = apply_filters( 'content_control/query_filter_init_priority', 999 );

		if ( is_null( $init_hook ) || ! did_action( $init_hook ) ) {
			// If the user has not specified a hook, we'll use the default (now).
			$this->enable_query_filtering();
			return;
		}

		add_action( (string) $init_hook, [ $this, 'enable_query_filtering' ], (int) $init_priority );
	}

	/**
	 * Late hooks.
	 *
	 * @return void
	 */
	public function enable_query_filtering() {
		add_filter( 'the_posts', [ $this, 'restrict_query_posts' ], 10, 2 );
	}

	/**
	 * Handle restricted content appropriately.
	 *
	 * NOTE. This is only for filtering posts, and should not
	 *       be used to redirect or replace the entire page.
	 *
	 * @param \WP_Post[] $posts Array of post objects.
	 * @param \WP_Query  $query The WP_Query instance (passed by reference).
	 *
	 * @return \WP_Post[]
	 */
	public function restrict_query_posts( $posts, $query ) {
		if ( query_can_be_ignored( $query ) ) {
			return $posts;
		}

		if ( protection_is_disabled() ) {
			return $posts;
		}

		$post_restrictions = get_restriction_matches_for_queried_posts( $query );

		if ( false === $post_restrictions ) {
			return $posts;
		}

		// If we have restrictions on the queried posts, handle them top down.
		foreach ( $post_restrictions as $match ) {
			$post_id     = $match['post_ids'];
			$restriction = $match['restriction'];

			/**
			 * Use this filter to prevent a post from being restricted, or to handle it yourself.
			 *
			 * @param null|mixed                              $pre         Whether to prevent the post from being restricted.
			 * @param null|\ContentControl\Models\Restriction $restriction Restriction object.
			 * @param int[]                                   $post_id     Post ID.
			 * @return null|mixed
			 */
			if ( null !== apply_filters( 'content_control/pre_restrict_archive_post', null, $restriction, $post_id ) ) {
				continue;
			}

			/**
			 * Fires when a post is restricted, but before the restriction is handled.
			 *
			 * @param \ContentControl\Models\Restriction $restriction Restriction object.
			 * @param int[]                          $post_id     Post ID.
			 */
			do_action( 'content_control/restrict_archive_post', $restriction, $post_id );

			$handling = $query->is_main_query() ? $restriction->get_setting( 'archiveHandling' ) : $restriction->get_setting( 'additionalQueryHandling' );

			// If this is a search query and showInSearch is false, hide the post.
			if ( $query->is_search() && false === $restriction->get_setting( 'showInSearch' ) ) {
				$handling = 'hide';
			}

			switch ( $handling ) {
				case 'filter_post_content':
					// Filter the title/excerpt/contents of the restricted items.
					break;
				case 'hide':
					foreach ( $posts as $key => $post ) {
						if ( in_array( $post->ID, $post_id, true ) ) {
							unset( $posts[ $key ] );
						}
					}

					// Update the query's post count.
					$query->post_count = count( $posts );
					// Reset post indexes.
					$posts = array_values( $posts );
					break;
			}
		}

		return $posts;
	}
}
