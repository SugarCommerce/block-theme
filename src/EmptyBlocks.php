<?php
/**
 * Blocks with nothing to show print nothing.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Block;

/**
 * A core block that finds nothing still prints its wrapper, or a line
 * saying so, and a section built around it is left with a heading over a
 * gap. These print nothing instead, so the theme can hide a section that
 * ends at its heading:
 *
 * - `core/post-excerpt`: an empty one, and on a post's own page one with no
 *   excerpt written, which would repeat the content's first words just
 *   above them. Cards of other posts on that page keep theirs.
 * - `core/categories`: a list with no terms ("No categories"); a dropdown
 *   is left as it is.
 *
 * @since 1.0.0
 */
final class EmptyBlocks {

	/**
	 * The blocks this can empty.
	 *
	 * @since 1.0.0
	 */
	public const array BLOCKS = [ 'core/post-excerpt', 'core/categories' ];

	/**
	 * Empty the blocks.
	 *
	 * @param string[] $blocks Which of BLOCKS. Default all.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $blocks = self::BLOCKS ): void {
		if ( in_array( 'core/post-excerpt', $blocks, true ) ) {
			add_filter( 'render_block_core/post-excerpt', [ self::class, 'excerpt' ], 20, 3 );
		}

		if ( in_array( 'core/categories', $blocks, true ) ) {
			add_filter( 'render_block_core/categories', [ self::class, 'categories' ] );
		}
	}

	/**
	 * Nothing for a Post Excerpt block with nothing of its own to say.
	 *
	 * @param string               $content The block's output.
	 * @param array<string, mixed> $parsed  The block.
	 * @param WP_Block|null        $block   The block instance, for its post.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function excerpt( $content, $parsed = [], $block = null ) {
		$post_id = $block instanceof WP_Block ? (int) ( $block->context['postId'] ?? 0 ) : 0;

		if ( $post_id > 0 && is_singular() && get_queried_object_id() === $post_id && ! has_excerpt( $post_id ) ) {
			return '';
		}

		return Blocks::has_text( (string) $content ) ? $content : '';
	}

	/**
	 * Nothing for a Categories list with no terms.
	 *
	 * @param string $content The block's output.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function categories( $content ) {
		if ( str_contains( (string) $content, 'cat-item-none' ) && ! preg_match( '/class="[^"]*\bcat-item-\d+\b/', (string) $content ) ) {
			return '';
		}

		return $content;
	}
}
