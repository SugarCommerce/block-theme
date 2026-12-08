<?php
/**
 * What the editor's canvas needs to look like the site.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * One editor script (`assets/js/editor-canvas.js`) that does to blocks in
 * the editor's canvas what the package does to them on the site: fits text
 * (FitText) and ends excerpts on a sentence (Sentences). Each adds what it
 * needs; the script loads only when something did.
 *
 * @since 1.0.0
 */
final class EditorCanvas {

	/**
	 * What the script is asked to do.
	 *
	 * @var array{fit: string[], trim: array<string, int>}
	 */
	private static array $work = [
		'fit'  => [],
		'trim' => [],
	];

	/**
	 * Whether the script is hooked in.
	 *
	 * @var bool
	 */
	private static bool $hooked = false;

	/**
	 * Fit the text a selector finds to its box.
	 *
	 * @param string $selector A CSS selector.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function fit( string $selector ): void {
		self::$work['fit'][] = $selector;
		self::hook();
	}

	/**
	 * End the excerpts inside containers on a whole sentence.
	 *
	 * @param array<string, int> $limits Container selector => the most characters.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function trim( array $limits ): void {
		self::$work['trim'] = array_map( 'intval', $limits ) + self::$work['trim'];
		self::hook();
	}

	/**
	 * Load the script in the editor.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue(): void {
		$handle = Scripts::register( 'editor-canvas', [], true );

		Scripts::settings(
			$handle,
			'editorCanvas',
			[
				'fit'  => implode( ', ', array_unique( self::$work['fit'] ) ),
				'trim' => (object) self::$work['trim'],
			]
		);

		wp_enqueue_script( $handle );
	}

	/**
	 * Hook the script in, once.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function hook(): void {
		if ( ! self::$hooked ) {
			self::$hooked = true;
			add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue' ] );
		}
	}
}
