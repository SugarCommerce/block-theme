<?php
/**
 * How many posts the main query shows, and whether sticky posts lead.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Query;

/**
 * A grid of three columns ends on a full row only when the page holds a
 * multiple of three, whatever Settings > Reading says. This sets the main
 * query's page size on the blog and its archives, and on post type and
 * taxonomy archives, and can leave sticky posts out of the blog's list when
 * a featured-post section shows them above it.
 *
 * @since 1.0.0
 */
final class Queries {

	/**
	 * The settings register() was given.
	 *
	 * @var array{blog: int, archives: array<string, int>, taxonomies: array<string, int>, without_sticky: bool}
	 */
	private static array $args = [
		'blog'           => 0,
		'archives'       => [],
		'taxonomies'     => [],
		'without_sticky' => false,
	];

	/**
	 * Set the main query's sizes.
	 *
	 * @param array<string, mixed> $args {
	 *     @type int                $blog           Posts a page on the blog, its categories, tags,
	 *                                              authors and dates; 0 leaves the setting.
	 *     @type array<string, int> $archives       Post type => items a page on its archive.
	 *     @type array<string, int> $taxonomies     Taxonomy => items a page on its terms' archives.
	 *     @type bool               $without_sticky Leave sticky posts out of the blog's list.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$args = [
			'blog'           => (int) ( $args['blog'] ?? 0 ),
			'archives'       => array_map( 'intval', (array) ( $args['archives'] ?? [] ) ),
			'taxonomies'     => array_map( 'intval', (array) ( $args['taxonomies'] ?? [] ) ),
			'without_sticky' => (bool) ( $args['without_sticky'] ?? false ),
		];

		add_action( 'pre_get_posts', [ self::class, 'adjust' ] );
	}

	/**
	 * Adjust the main query on the site.
	 *
	 * @param WP_Query $query The query about to run.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function adjust( $query ): void {
		if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		foreach ( self::$args['archives'] as $post_type => $count ) {
			if ( $count > 0 && $query->is_post_type_archive( $post_type ) ) {
				$query->set( 'posts_per_page', $count );
			}
		}

		foreach ( self::$args['taxonomies'] as $taxonomy => $count ) {
			if ( $count > 0 && $query->is_tax( $taxonomy ) ) {
				$query->set( 'posts_per_page', $count );
			}
		}

		if ( self::$args['blog'] > 0 && ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() ) ) {
			$query->set( 'posts_per_page', self::$args['blog'] );
		}

		if ( self::$args['without_sticky'] && $query->is_home() ) {
			$sticky = get_option( 'sticky_posts' );

			if ( ! empty( $sticky ) ) {
				$query->set( 'ignore_sticky_posts', true );
				$query->set( 'post__not_in', array_map( 'intval', (array) $sticky ) );
			}
		}
	}
}
