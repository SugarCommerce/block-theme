<?php
/**
 * Private and password-protected titles: a small mark, not a prefix.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Block;
use WP_Post;

/**
 * On the site WordPress writes "Private: " and "Protected: " in front of
 * such a title -- in a card, the page title, the breadcrumbs and the window
 * title alike. Here the words go (on the site only; the admin and the
 * editor keep them), and the Title block shows a small outline mark before
 * the title instead: a padlock for a private post, a key for one behind a
 * password, each with a tooltip and words for a screen reader
 * (`sugarcommerce-status-mark`, `--private` or `--protected`; the theme
 * sizes and colours it).
 *
 * @since 1.0.0
 */
final class StatusMarks {

	/**
	 * The icons' paths, by kind.
	 *
	 * @since 1.0.0
	 */
	public const array PATHS = [
		'private'   => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
		'protected' => 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z',
	];

	/**
	 * Drop the prefixes and add the marks.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_filter( 'private_title_format', [ self::class, 'plain_format' ] );
		add_filter( 'protected_title_format', [ self::class, 'plain_format' ] );
		add_filter( 'render_block_core/post-title', [ self::class, 'title' ], 10, 3 );
	}

	/**
	 * The title alone, on the site.
	 *
	 * @param string $format The title's format, such as "Private: %s".
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function plain_format( $format ) {
		return Blocks::is_site_request() ? '%s' : $format;
	}

	/**
	 * The mark for a post, or '' for one neither private nor protected.
	 *
	 * @param WP_Post|null $post The post.
	 *
	 * @return string HTML.
	 * @since 1.0.0
	 */
	public static function mark( $post ): string {
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		if ( 'private' === $post->post_status ) {
			$kind  = 'private';
			$label = __( 'Private', 'sugarcommerce' );
		} elseif ( '' !== $post->post_password ) {
			$kind  = 'protected';
			$label = __( 'Password protected', 'sugarcommerce' );
		} else {
			return '';
		}

		return sprintf(
			'<span class="sugarcommerce-status-mark sugarcommerce-status-mark--%1$s" title="%2$s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="%3$s"/></svg><span class="screen-reader-text">%4$s </span></span>',
			esc_attr( $kind ),
			esc_attr( $label ),
			esc_attr( self::PATHS[ $kind ] ),
			esc_html( $label )
		);
	}

	/**
	 * The Title block on the site: the mark inside the heading, before the
	 * title and its link.
	 *
	 * @param string               $content  The block's output.
	 * @param array<string, mixed> $block    The parsed block.
	 * @param WP_Block|null        $instance The block.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function title( $content, $block = [], $instance = null ) {
		if ( '' === $content || ! Blocks::is_site_request() ) {
			return $content;
		}

		$post_id = $instance instanceof WP_Block && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : (int) get_the_ID();
		$mark    = self::mark( get_post( $post_id ) );

		if ( '' === $mark ) {
			return $content;
		}

		return (string) preg_replace( '#^(\s*<h[1-6]\b[^>]*>|\s*<p\b[^>]*>|\s*<div\b[^>]*>)#', '$1' . str_replace( [ '\\', '$' ], [ '\\\\', '\\$' ], $mark ), (string) $content, 1 );
	}
}
