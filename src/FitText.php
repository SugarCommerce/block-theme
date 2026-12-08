<?php
/**
 * Text fitted to the width of its box.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * Blocks with a class have their text sized to span their box edge to edge,
 * on the site (`assets/js/fit-text.js`, loaded only where such a block is
 * drawn) and in the editor's canvas. A footer wordmark that fits any store
 * name is the usual one. The theme styles `.is-fitted`, set once fitted.
 *
 * @since 1.0.0
 */
final class FitText {

	/**
	 * The settings register() was given.
	 *
	 * @var array{class: string, block: string}
	 */
	private static array $args = [
		'class' => 'sugarcommerce-fit-text',
		'block' => 'core/site-title',
	];

	/**
	 * Fit a block's text when it has the class.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $class The class. Default `sugarcommerce-fit-text`.
	 *     @type string $block The block. Default `core/site-title`.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$args = [
			'class' => (string) ( $args['class'] ?? 'sugarcommerce-fit-text' ),
			'block' => (string) ( $args['block'] ?? 'core/site-title' ),
		];

		add_filter( 'render_block_' . self::$args['block'], [ self::class, 'render' ], 10, 2 );
		EditorCanvas::fit( '.' . self::$args['class'] );
	}

	/**
	 * Load the script where the block with the class is drawn.
	 *
	 * @param string               $content The block's output.
	 * @param array<string, mixed> $block   The parsed block.
	 *
	 * @return string The output, unchanged.
	 * @since 1.0.0
	 */
	public static function render( $content, $block ) {
		if ( is_array( $block ) && Blocks::has_class( $block, self::$args['class'] ) ) {
			$handle = Scripts::handle( 'fit-text' );

			if ( ! wp_script_is( $handle, 'registered' ) ) {
				Scripts::register( 'fit-text' );
				Scripts::settings( $handle, 'fitText', [ 'selector' => '.' . self::$args['class'] ] );
			}

			wp_enqueue_script( $handle );
		}

		return $content;
	}
}
