<?php
/**
 * Run with wp eval-file tests/block-metadata.php on a disposable site.
 *
 * @package ContentControl
 */

( defined( 'WP_CLI' ) && WP_CLI ) || exit;

$element = [
	'props'  => [ 'children' => 'Example' ],
	'key'    => null,
	'ref'    => null,
	'_owner' => null,
];
$blocks  = [
	[
		'name'        => 'example/block',
		'title'       => $element,
		'description' => $element,
		'category'    => null,
		'keywords'    => [ $element, 'search' ],
	],
	[
		'name'        => 'core/paragraph',
		'title'       => 'Paragraph',
		'description' => 'Text',
		'category'    => 'text',
		'keywords'    => [ 'text' ],
	],
];

add_filter( 'pre_option_content_control_known_blockTypes', function () use ( $blocks ) {
	return $blocks;
} );

$controller = new ContentControl\RestAPI\BlockTypes();
$results    = $controller->get_block_types()->get_data();
if ( 'example/block' !== $results[0]['title'] || '' !== $results[0]['description'] || '' !== $results[0]['category'] || [ 'search' ] !== $results[0]['keywords'] || $blocks[1] !== $results[1] ) {
	WP_CLI::error( 'Invalid block display or search metadata.' );
}
WP_CLI::success( 'Block metadata is safe for rendering and text searches.' );
