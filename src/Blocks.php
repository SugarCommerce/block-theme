<?php
/**
 * Small checks on blocks and requests that the rest of the package shares.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Block_Type_Registry;

/**
 * Whether a block carries a class, is registered, has text; whether the
 * request draws the site; and the Search block's missing ARIA label.
 *
 * @since 1.0.0
 */
final class Blocks {

	/**
	 * Whether a parsed block carries a class in its Additional CSS classes.
	 *
	 * A whole class, as the browser reads the list: `wordmark` is not in
	 * `wordmark-alt`.
	 *
	 * @param array<string, mixed> $block      A parsed block.
	 * @param string               $class_name The class.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function has_class( array $block, string $class_name ): bool {
		$classes = preg_split( '/\s+/', (string) ( $block['attrs']['className'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY );

		return in_array( $class_name, (array) $classes, true );
	}

	/**
	 * Whether a block is registered: a pattern places one an add-on brings
	 * only while it is there, so without it the page has nothing in its
	 * place rather than a broken block.
	 *
	 * @param string $name The block, such as `core/paragraph`.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function exists( string $name ): bool {
		return WP_Block_Type_Registry::get_instance()->is_registered( $name );
	}

	/**
	 * Whether some markup has any text in it, spaces aside (a no-break
	 * space is a space).
	 *
	 * @param string $html Markup.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function has_text( string $html ): bool {
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );

		return '' !== trim( $text, " \t\n\r\0\x0B\u{00A0}" );
	}

	/**
	 * Text with each run of whitespace one space, and none at either end.
	 * Whitespace is Unicode's.
	 *
	 * @param string $text The text.
	 *
	 * @return string An empty string for text that is not valid UTF-8.
	 * @since 1.0.0
	 */
	public static function reduce_whitespace( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Whether this request draws the site: not the admin, the editor or the
	 * REST API (which the editor reads titles through).
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is_site_request(): bool {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}

		return ! wp_is_serving_rest_request();
	}

	/**
	 * Let the Search block take an ARIA label, so a page with more than one
	 * search landmark can name each. The block has no ariaLabel support of
	 * its own; this turns on core's, and the patterns set the name.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register_search_label(): void {
		add_filter( 'block_type_metadata', [ self::class, 'search_label_support' ] );
	}

	/**
	 * The `block_type_metadata` filter behind register_search_label().
	 *
	 * @param array<string, mixed> $metadata A block type's metadata.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public static function search_label_support( $metadata ) {
		if ( is_array( $metadata ) && 'core/search' === ( $metadata['name'] ?? '' ) ) {
			$supports              = is_array( $metadata['supports'] ?? null ) ? $metadata['supports'] : [];
			$supports['ariaLabel'] = true;
			$metadata['supports']  = $supports;
		}

		return $metadata;
	}
}
