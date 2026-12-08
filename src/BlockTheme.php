<?php
/**
 * A block theme's generic machinery, switched on from one array.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * Called once from a theme's functions.php. Each key switches one part on:
 * `true` for its defaults, an array for its options (each class's
 * register() lists them), left out or false to leave it off.
 *
 *     BlockTheme::register( [
 *         'styles'       => [ 'templates' => [ 'comments' => [ Styles::class, 'has_comments' ] ] ],
 *         'fonts'        => true,
 *         'color_scheme' => true,
 *         'patterns'     => [ [ 'folder' => 'patterns-shop', 'when' => 'sugarcart/product' ] ],
 *     ] );
 *
 * @since 1.0.0
 */
final class BlockTheme {

	/**
	 * Key => the class whose register() it calls with its options.
	 *
	 * @since 1.0.0
	 */
	public const array PARTS = [
		'styles'           => Styles::class,
		'fonts'            => Fonts::class,
		'color_scheme'     => ColorScheme::class,
		'bindings'         => Bindings::class,
		'queries'          => Queries::class,
		'sentences'        => Sentences::class,
		'fit_text'         => FitText::class,
		'sticky_columns'   => StickyColumns::class,
		'breadcrumbs'      => Breadcrumbs::class,
		'empty_blocks'     => EmptyBlocks::class,
		'comments'         => Comments::class,
		'status_marks'     => StatusMarks::class,
		'page_transitions' => PageTransitions::class,
	];

	/**
	 * Switch the parts on.
	 *
	 * @param array<string, mixed> $config {
	 *     The parts in PARTS, each `true` or its options, and:
	 *
	 *     @type array|callable                       $pattern_categories Name => label and description,
	 *                                                                    or a callable returning them on
	 *                                                                    `init`, when translations load.
	 *     @type array<int, array<string, mixed>>     $patterns           Folders for Patterns::folder().
	 *     @type array|callable                       $block_styles       Block => [ name => label ], or a
	 *                                                                    callable returning them.
	 *     @type bool                                 $search_label       An ARIA label on the Search block.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $config ): void {
		foreach ( self::PARTS as $key => $part ) {
			$options = $config[ $key ] ?? false;

			if ( false === $options || null === $options ) {
				continue;
			}

			if ( true === $options ) {
				$part::register();
			} else {
				$part::register( (array) $options );
			}
		}

		if ( ! empty( $config['pattern_categories'] ) ) {
			Patterns::categories( is_callable( $config['pattern_categories'] ) ? $config['pattern_categories'] : (array) $config['pattern_categories'] );
		}

		foreach ( (array) ( $config['patterns'] ?? [] ) as $folder ) {
			Patterns::folder( (array) $folder );
		}

		if ( ! empty( $config['block_styles'] ) ) {
			Patterns::block_styles( is_callable( $config['block_styles'] ) ? $config['block_styles'] : (array) $config['block_styles'] );
		}

		if ( ! empty( $config['search_label'] ) ) {
			Blocks::register_search_label();
		}
	}
}
