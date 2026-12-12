<?php
/**
 * The site's menus, read once a request.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use SugarCommerce\Support\Arr;

/**
 * A header, a phone menu and a footer's columns each look up a Navigation
 * menu, and with none named WordPress's fallback asks again. This reads
 * every published menu once a request (again once any post is written),
 * newest first, by title, and primes the pages their links name.
 *
 * @since 1.0.0
 */
final class Navigations {

	/**
	 * The menus, and the posts cache stamp they were read at.
	 *
	 * @var array{stamp: string, ids: array<string, int>}|null
	 */
	private static ?array $kept = null;

	/**
	 * The published menus, newest first.
	 *
	 * @return array<string, int> Menu ids by title; the newest of two with one title.
	 * @since 1.0.0
	 */
	public static function all(): array {
		$stamp = (string) wp_cache_get_last_changed( 'posts' );

		if ( null === self::$kept || $stamp !== self::$kept['stamp'] ) {
			$menus = get_posts(
				[
					'post_type'              => 'wp_navigation',
					'post_status'            => 'publish',
					'posts_per_page'         => 100,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				]
			);
			$ids   = [];
			$pages = [];

			foreach ( $menus as $menu ) {
				$ids[ $menu->post_title ] ??= (int) $menu->ID;
				$pages                      = array_merge( $pages, self::page_ids( parse_blocks( $menu->post_content ) ) );
			}

			// The pages and posts their links name, which each menu would
			// otherwise read for itself as it is drawn.
			if ( [] !== $pages ) {
				_prime_post_caches( array_values( array_unique( $pages ) ), false, false );
			}

			self::$kept = [
				'stamp' => $stamp,
				'ids'   => $ids,
			];
		}

		return self::$kept['ids'];
	}

	/**
	 * A menu by its title.
	 *
	 * @param string $title The menu's title.
	 *
	 * @return int The menu, or 0.
	 * @since 1.0.0
	 */
	public static function id( string $title ): int {
		return self::all()[ $title ] ?? 0;
	}

	/**
	 * The site's main menu, as WordPress's fallback picks it (the newest
	 * published), passing over menus kept for somewhere else.
	 *
	 * @param string[] $except Titles of menus that are not it (the footer's).
	 *
	 * @return int The menu, or 0: WordPress's fallback then makes one from the pages.
	 * @since 1.0.0
	 */
	public static function main( array $except = [] ): int {
		$menus = Arr::except( self::all(), $except );

		return [] !== $menus ? (int) reset( $menus ) : 0;
	}

	/**
	 * The pages and posts a menu's links name, inside submenus too.
	 *
	 * @param array<int, array<string, mixed>> $blocks A menu's parsed blocks.
	 *
	 * @return int[]
	 * @since 1.0.0
	 */
	public static function page_ids( array $blocks ): array {
		$ids = [];

		foreach ( $blocks as $block ) {
			$attrs = (array) ( $block['attrs'] ?? [] );

			if ( 'post-type' === ( $attrs['kind'] ?? '' ) && ! empty( $attrs['id'] ) ) {
				$ids[] = (int) $attrs['id'];
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$ids = array_merge( $ids, self::page_ids( (array) $block['innerBlocks'] ) );
			}
		}

		return $ids;
	}
}
