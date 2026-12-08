<?php
/**
 * No breadcrumb bar where it only leads away.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * A buyer on the cart or the thank-you page is mid-purchase, and "Home /
 * Cart" only leads away: the Breadcrumbs block prints nothing on the pages
 * given -- by default SugarCart's cart and thank-you pages, when SugarCart
 * is active. The `sugarcommerce_pages_without_breadcrumbs` filter changes
 * the list.
 *
 * @since 1.0.0
 */
final class Breadcrumbs {

	/**
	 * What gives the pages.
	 *
	 * @var callable|null
	 */
	private static $pages = null;

	/**
	 * Hide the bar on some pages.
	 *
	 * @param array<string, mixed> $args {
	 *     @type callable $pages Returns the pages' ids. Default SugarCart's cart and thank-you
	 *                           pages.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$pages = isset( $args['pages'] ) && is_callable( $args['pages'] ) ? $args['pages'] : [ self::class, 'shop_pages' ];

		add_filter( 'render_block_core/breadcrumbs', [ self::class, 'render' ] );
	}

	/**
	 * SugarCart's cart and thank-you pages (its Settings > Pages).
	 *
	 * @return int[]
	 * @since 1.0.0
	 */
	public static function shop_pages(): array {
		if ( ! function_exists( 'sugarcart_get_option' ) ) {
			return [];
		}

		return array_values( array_filter( array_map( 'intval', [ sugarcart_get_option( 'cart_page', 0 ), sugarcart_get_option( 'success_page', 0 ) ] ) ) );
	}

	/**
	 * Nothing for the Breadcrumbs block on one of the pages.
	 *
	 * @param string $content The block's output.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function render( $content ) {
		if ( ! is_page() || null === self::$pages ) {
			return $content;
		}

		/**
		 * Filters the pages that show no breadcrumb bar.
		 *
		 * @since 1.0.0
		 *
		 * @param int[] $pages The pages' ids.
		 */
		$pages = array_map( 'intval', (array) apply_filters( 'sugarcommerce_pages_without_breadcrumbs', (array) call_user_func( self::$pages ) ) );

		return in_array( (int) get_queried_object_id(), $pages, true ) ? '' : $content;
	}
}
