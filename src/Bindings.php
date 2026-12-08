<?php
/**
 * Block binding sources for text that follows the site.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Block;
use WP_User;

/**
 * Text a pattern shows that follows the site, kept live as a binding
 * rather than printed into the pattern, so a template saved in the Site
 * Editor keeps it live too. Under the theme's namespace (`<ns>/blog-title`):
 *
 * - `blog-title`: the posts page's title, or "Blog".
 * - `blog-description`: the posts page's excerpt, or nothing (pages get an
 *   excerpt box for it, and a paragraph bound to it with nothing to say is
 *   left out).
 * - `author-bio`: the bio of the person an author page is about.
 * - `author`: the rest of them, by `key`: `name`, `articles` ("12 articles")
 *   or `id` (for the Avatar block's `userId`, which bindings may then set).
 * - `comments-title`: "3 comments", or "No comments yet" while a first one
 *   can still be left; empty when there are none and none can be.
 *
 * @since 1.0.0
 */
final class Bindings {

	/**
	 * The sources there are.
	 *
	 * @since 1.0.0
	 */
	public const array SOURCES = [ 'blog-title', 'blog-description', 'author-bio', 'author', 'comments-title' ];

	/**
	 * The namespace the sources are registered under.
	 *
	 * @var string
	 */
	private static string $namespace = 'sugarcommerce';

	/**
	 * Register the sources.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string   $namespace The sources' namespace. Default the theme's folder name.
	 *     @type string[] $sources   Which of SOURCES. Default all.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$namespace = (string) ( $args['namespace'] ?? get_stylesheet() );
		$sources         = array_intersect( (array) ( $args['sources'] ?? self::SOURCES ), self::SOURCES );

		add_action(
			'init',
			static function () use ( $sources ): void {
				foreach ( $sources as $source ) {
					self::register_source( $source );
				}
			}
		);

		if ( in_array( 'author', $sources, true ) ) {
			add_filter( 'block_bindings_supported_attributes_core/avatar', [ self::class, 'avatar_user' ] );
		}

		if ( in_array( 'blog-description', $sources, true ) ) {
			add_action( 'init', [ self::class, 'page_excerpts' ] );
			add_filter( 'render_block_core/paragraph', [ self::class, 'empty_description' ], 10, 2 );
		}
	}

	/**
	 * A source's full name: `<namespace>/<source>`.
	 *
	 * @param string $source One of SOURCES.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function name( string $source ): string {
		return self::$namespace . '/' . $source;
	}

	/**
	 * Register one source.
	 *
	 * @param string $source One of SOURCES.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function register_source( string $source ): void {
		$sources = [
			'blog-title'       => [ __( 'Blog title', 'sugarcommerce' ), [ self::class, 'blog_title_value' ], [] ],
			'blog-description' => [ __( 'Blog description', 'sugarcommerce' ), [ self::class, 'blog_description_value' ], [] ],
			'author-bio'       => [ __( 'Author bio', 'sugarcommerce' ), [ self::class, 'author_bio_value' ], [] ],
			'author'           => [ __( 'Author', 'sugarcommerce' ), [ self::class, 'author_value' ], [] ],
			'comments-title'   => [ __( 'Comments title', 'sugarcommerce' ), [ self::class, 'comments_title_value' ], [ 'postId' ] ],
		];

		[ $label, $callback, $context ] = $sources[ $source ];

		$args = [
			'label'              => $label,
			'get_value_callback' => $callback,
		];

		if ( [] !== $context ) {
			$args['uses_context'] = $context;
		}

		register_block_bindings_source( self::name( $source ), $args );
	}

	/**
	 * The blog's heading: the posts page's own title, or "Blog".
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function blog_title(): string {
		$page  = (int) get_option( 'page_for_posts' );
		$title = $page ? get_the_title( $page ) : '';

		return '' !== $title ? $title : __( 'Blog', 'sugarcommerce' );
	}

	/**
	 * The line under the blog's heading: the posts page's excerpt, or ''.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function blog_description(): string {
		$page = (int) get_option( 'page_for_posts' );

		return $page ? trim( (string) get_post_field( 'post_excerpt', $page ) ) : '';
	}

	/**
	 * The `blog-title` source.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function blog_title_value(): string {
		return esc_html( self::blog_title() );
	}

	/**
	 * The `blog-description` source.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function blog_description_value(): string {
		return esc_html( self::blog_description() );
	}

	/**
	 * Give pages an excerpt box, so the posts page can carry its line.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function page_excerpts(): void {
		add_post_type_support( 'page', 'excerpt' );
	}

	/**
	 * Leave out a paragraph bound to the blog's description when there is
	 * none, so it takes no room under the heading.
	 *
	 * @param string               $content The paragraph's markup.
	 * @param array<string, mixed> $block   The block.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function empty_description( $content, $block ) {
		$source = is_array( $block ) ? ( $block['attrs']['metadata']['bindings']['content']['source'] ?? '' ) : '';

		if ( self::name( 'blog-description' ) === $source && '' === self::blog_description() ) {
			return '';
		}

		return $content;
	}

	/**
	 * Let a binding set the Avatar block's user.
	 *
	 * @param string[] $attributes The Avatar block's bindable attributes.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	public static function avatar_user( $attributes ) {
		$attributes   = (array) $attributes;
		$attributes[] = 'userId';

		return array_values( array_unique( $attributes ) );
	}

	/**
	 * The person an author page is about.
	 *
	 * @return WP_User|null Null anywhere but an author page.
	 * @since 1.0.0
	 */
	public static function author(): ?WP_User {
		$author = is_author() ? get_queried_object() : null;

		return $author instanceof WP_User ? $author : null;
	}

	/**
	 * The `author-bio` source: empty when they have none (the paragraph
	 * then hides), the block's own text anywhere but an author page.
	 *
	 * @return string|null
	 * @since 1.0.0
	 */
	public static function author_bio_value(): ?string {
		$author = self::author();

		return $author ? esc_html( trim( (string) get_the_author_meta( 'description', $author->ID ) ) ) : null;
	}

	/**
	 * The `author` source, by its `key`: `name`, `articles` or `id`.
	 *
	 * @param array<string, mixed> $source_args The binding's arguments.
	 *
	 * @return string|int|null Null anywhere but an author page.
	 * @since 1.0.0
	 */
	public static function author_value( $source_args ) {
		$author = self::author();
		$key    = is_array( $source_args ) && isset( $source_args['key'] ) ? (string) $source_args['key'] : '';

		if ( ! $author ) {
			return null;
		}

		switch ( $key ) {
			case 'id':
				return (int) $author->ID;

			case 'name':
				return esc_html( $author->display_name );

			case 'articles':
				$count = (int) count_user_posts( $author->ID, 'post', true );

				/* translators: %s: how many articles. */
				return esc_html( sprintf( _n( '%s article', '%s articles', $count, 'sugarcommerce' ), number_format_i18n( $count ) ) );
		}

		return null;
	}

	/**
	 * The `comments-title` source.
	 *
	 * @param array<string, mixed> $source_args    The binding's arguments. Unused.
	 * @param WP_Block             $block_instance The block.
	 *
	 * @return string|null Null to keep the block's own text when there is no post.
	 * @since 1.0.0
	 */
	public static function comments_title_value( $source_args, $block_instance ): ?string {
		unset( $source_args );

		$post_id = $block_instance instanceof WP_Block && isset( $block_instance->context['postId'] ) ? (int) $block_instance->context['postId'] : (int) get_the_ID();

		if ( ! $post_id ) {
			return null;
		}

		if ( post_password_required( $post_id ) ) {
			return '';
		}

		$count = (int) get_comments_number( $post_id );

		if ( 0 === $count ) {
			return comments_open( $post_id ) ? esc_html__( 'No comments yet', 'sugarcommerce' ) : '';
		}

		/* translators: %s: the number of comments. */
		return esc_html( sprintf( _n( '%s comment', '%s comments', $count, 'sugarcommerce' ), number_format_i18n( $count ) ) );
	}
}
