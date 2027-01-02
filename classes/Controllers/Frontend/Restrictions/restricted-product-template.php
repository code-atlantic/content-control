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
	wp_footer();
	?>
	</body></html>
	<?php
} else {
	get_footer();
}
