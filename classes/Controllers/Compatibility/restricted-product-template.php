<?php
/**
 * Denial page for WooCommerce products, whose templates render fields directly.
 *
 * @package ContentControl
 */

defined( 'ABSPATH' ) || exit;

$block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
if ( $block_theme ) {
	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	<?php
	wp_body_open();
	// The regular block template canvas adds this link; this template replaces it.
	remove_action( 'wp_footer', 'the_block_template_skip_link' );
	// phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Use WordPress core's translation for its skip link.
	printf( '<a class="skip-link screen-reader-text" id="wp-skip-link" href="#primary">%s</a>', esc_html__( 'Skip to content' ) );
	echo '<div class="wp-site-blocks">';
	block_template_part( 'header' );
} else {
	get_header();
}
?>
<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) {
		the_post();
		// The restriction filter renders the configured message and its shortcodes.
		the_content();
	}
	?>
</main>
<?php
if ( $block_theme ) {
	block_template_part( 'footer' );
	echo '</div>';
	wp_footer();
	?>
	</body></html>
	<?php
} else {
	get_footer();
}
