<?php
/**
 * Excerpts that end at the end of a sentence.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * A Post Excerpt block with the class ends at the end of a sentence: its
 * first one or two sentences, as many as fit in its excerpt length (in
 * words). Only when the first sentence alone is longer does it keep the
 * block's own cut, mid-sentence with "…". The editor's canvas can be given
 * limits, in characters, for excerpts inside containers (cards), so they
 * end there the same way while editing.
 *
 * @since 1.0.0
 */
final class Sentences {

	/**
	 * The class that opts a Post Excerpt block in.
	 *
	 * @var string
	 */
	private static string $class = 'sugarcommerce-sentences';

	/**
	 * The excerpt length of the block being drawn with the class, or null.
	 *
	 * @var int|null
	 */
	private static ?int $length = null;

	/**
	 * End excerpts with the class on a sentence.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string             $class  The class. Default `sugarcommerce-sentences`.
	 *     @type array<string, int> $editor Container selector => the most characters, for
	 *                                      the editor's canvas.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$class = (string) ( $args['class'] ?? 'sugarcommerce-sentences' );

		add_filter( 'render_block_data', [ self::class, 'start' ] );
		add_filter( 'render_block_core/post-excerpt', [ self::class, 'end' ] );
		add_filter( 'wp_trim_words', [ self::class, 'trim' ], 10, 4 );

		if ( ! empty( $args['editor'] ) ) {
			EditorCanvas::trim( (array) $args['editor'] );
		}
	}

	/**
	 * Note the length while a Post Excerpt block with the class is drawn.
	 *
	 * @param array<string, mixed> $parsed_block The block about to be drawn.
	 *
	 * @return array<string, mixed> The block, unchanged.
	 * @since 1.0.0
	 */
	public static function start( $parsed_block ) {
		if ( is_array( $parsed_block ) && 'core/post-excerpt' === ( $parsed_block['blockName'] ?? '' ) && Blocks::has_class( $parsed_block, self::$class ) ) {
			self::$length = (int) ( $parsed_block['attrs']['excerptLength'] ?? 55 );
		}

		return $parsed_block;
	}

	/**
	 * Forget the length once a Post Excerpt block is drawn.
	 *
	 * @param string $content The block's output.
	 *
	 * @return string The output, unchanged.
	 * @since 1.0.0
	 */
	public static function end( $content ) {
		self::$length = null;

		return $content;
	}

	/**
	 * The first one or two whole sentences of a text that fit in a number
	 * of words, or '' when the first alone does not.
	 *
	 * @param string $text  The text.
	 * @param int    $limit How many words at most.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function whole( string $text, int $limit ): string {
		$text      = Blocks::reduce_whitespace( wp_strip_all_tags( $text ) );
		$sentences = preg_split( '/(?<=[.!?])\s+(?=[\p{Lu}"“‘(])/u', $text );
		$kept      = [];
		$words     = 0;

		foreach ( array_slice( (array) $sentences, 0, 2 ) as $sentence ) {
			$count = count( (array) preg_split( '/\s+/u', (string) $sentence, -1, PREG_SPLIT_NO_EMPTY ) );

			if ( $words + $count > $limit ) {
				break;
			}

			$kept[] = $sentence;
			$words += $count;
		}

		// A last piece that is not a sentence (no full stop) is not one to end on.
		if ( [] !== $kept && ! preg_match( '/[.!?]["”’)]?$/u', (string) end( $kept ) ) ) {
			return '';
		}

		return implode( ' ', $kept );
	}

	/**
	 * End the block's excerpt at a sentence while the class is in play.
	 *
	 * @param string $text          The text as wp_trim_words() cut it.
	 * @param int    $num_words     How many words it was cut to.
	 * @param string $more          What it ends with when cut.
	 * @param string $original_text The text before it was cut.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function trim( $text, $num_words = 0, $more = '', $original_text = '' ) {
		if ( null === self::$length ) {
			return $text;
		}

		$whole = self::whole( (string) $original_text, self::$length );

		return '' !== $whole ? $whole : $text;
	}
}
