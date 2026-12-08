<?php
/**
 * Sticky columns that never hide their bottom.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * For a Columns block whose columns the theme makes sticky: a column taller
 * than the screen gets a custom property (`--sugarcommerce-sticky-shift` by
 * default) holding how much taller it is, for the theme's `top` to use, so
 * its bottom comes into view before it sticks. The script
 * (`assets/js/sticky-columns.js`) loads only where such a block is drawn.
 *
 * @since 1.0.0
 */
final class StickyColumns {

	/**
	 * The settings register() was given.
	 *
	 * @var array{class: string, property: string, min_width: int, events: string[]}
	 */
	private static array $args = [
		'class'     => 'sugarcommerce-sticky-columns',
		'property'  => '--sugarcommerce-sticky-shift',
		'min_width' => 782,
		'events'    => [],
	];

	/**
	 * Watch Columns blocks with a class.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string   $class     The Columns block's class. Default `sugarcommerce-sticky-columns`.
	 *     @type string   $property  The custom property set on a column. Default
	 *                               `--sugarcommerce-sticky-shift`.
	 *     @type int      $min_width The narrowest screen, in pixels, where columns sit side by
	 *                               side. Default 782 (where core's Columns stack).
	 *     @type string[] $events    Document events after which the columns are found again
	 *                               (a page swapped in place). Default SugarCart's
	 *                               `sugarcart:navigated`.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$args = [
			'class'     => (string) ( $args['class'] ?? 'sugarcommerce-sticky-columns' ),
			'property'  => (string) ( $args['property'] ?? '--sugarcommerce-sticky-shift' ),
			'min_width' => (int) ( $args['min_width'] ?? 782 ),
			'events'    => array_values( (array) ( $args['events'] ?? [ 'sugarcart:navigated' ] ) ),
		];

		add_filter( 'render_block_core/columns', [ self::class, 'render' ], 10, 2 );
	}

	/**
	 * Load the script where a Columns block with the class is drawn.
	 *
	 * @param string               $content The block's output.
	 * @param array<string, mixed> $block   The parsed block.
	 *
	 * @return string The output, unchanged.
	 * @since 1.0.0
	 */
	public static function render( $content, $block ) {
		if ( is_array( $block ) && Blocks::has_class( $block, self::$args['class'] ) ) {
			$handle = Scripts::handle( 'sticky-columns' );

			if ( ! wp_script_is( $handle, 'registered' ) ) {
				Scripts::register( 'sticky-columns' );
				Scripts::settings(
					$handle,
					'stickyColumns',
					[
						'selector' => '.' . self::$args['class'],
						'property' => self::$args['property'],
						'minWidth' => self::$args['min_width'],
						'events'   => self::$args['events'],
					]
				);
			}

			wp_enqueue_script( $handle );
		}

		return $content;
	}
}
