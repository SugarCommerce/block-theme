<?php
/**
 * The words around the core comment blocks.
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
 * What core's comment blocks leave out:
 *
 * - after a comment's author name, an "Author" tag on the post author's
 *   comments (`sugarcommerce-comment__tag`), "Pingback" or "Trackback"
 *   before a link from elsewhere (`sugarcommerce-comment__kind`), and on a
 *   reply, whose comment it answers (`sugarcommerce-comment__to`, for the
 *   theme to show where the indent stops growing);
 * - "Comments are closed." where the form would be, under comments already
 *   left (`sugarcommerce-comments-closed`);
 * - the form: "Leave a comment", "Reply to Sam" with a quiet "Cancel reply"
 *   (`sugarcommerce-cancel-reply`), a five-line box, and a "Logged in as …
 *   · Edit profile · Log out" line with no required-fields note, each item
 *   kept whole (`sugarcommerce-meta-item`, `sugarcommerce-sep`).
 *
 * @since 1.0.0
 */
final class Comments {

	/**
	 * Add the tags, the closed note and the form's defaults.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_filter( 'render_block_core/comment-author-name', [ self::class, 'author_name' ], 10, 3 );
		add_filter( 'render_block_core/post-comments-form', [ self::class, 'closed' ], 10, 3 );
		add_filter( 'comment_form_defaults', [ self::class, 'form_defaults' ] );
	}

	/**
	 * The tags around a comment's author name.
	 *
	 * @param string               $content The block's HTML.
	 * @param array<string, mixed> $parsed  The parsed block.
	 * @param WP_Block|null        $block   The block.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function author_name( $content, $parsed = [], $block = null ) {
		if ( '' === $content || ! $block instanceof WP_Block || empty( $block->context['commentId'] ) ) {
			return $content;
		}

		$comment = get_comment( $block->context['commentId'] );

		if ( ! $comment ) {
			return $content;
		}

		$before = '';
		$after  = '';

		if ( in_array( $comment->comment_type, [ 'pingback', 'trackback' ], true ) ) {
			$before = sprintf(
				'<span class="sugarcommerce-comment__kind">%s</span> ',
				'pingback' === $comment->comment_type ? esc_html__( 'Pingback', 'sugarcommerce' ) : esc_html__( 'Trackback', 'sugarcommerce' )
			);
		} else {
			$post = get_post( (int) $comment->comment_post_ID );

			if ( $post && $comment->user_id && (int) $comment->user_id === (int) $post->post_author ) {
				$after .= sprintf( ' <span class="sugarcommerce-comment__tag">%s</span>', esc_html__( 'Author', 'sugarcommerce' ) );
			}

			$parent = $comment->comment_parent ? get_comment( $comment->comment_parent ) : null;

			if ( $parent ) {
				$after .= sprintf(
					' <span class="sugarcommerce-comment__to">%s</span>',
					/* translators: %s: the name of the person whose comment this replies to. */
					esc_html( sprintf( __( 'to %s', 'sugarcommerce' ), get_comment_author( $parent ) ) )
				);
			}
		}

		if ( '' === $before && '' === $after ) {
			return $content;
		}

		// Inside the block's own wrapper, around the name.
		return (string) preg_replace_callback(
			'#^(\s*<div[^>]*>)(.*)(</div>\s*)$#s',
			static fn( array $m ): string => $m[1] . $before . $m[2] . $after . $m[3],
			$content,
			1
		);
	}

	/**
	 * "Comments are closed." where the form would be, when there are
	 * comments to read above it.
	 *
	 * @param string               $content The block's HTML.
	 * @param array<string, mixed> $parsed  The parsed block.
	 * @param WP_Block|null        $block   The block.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function closed( $content, $parsed = [], $block = null ) {
		$post_id = $block instanceof WP_Block && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;

		if ( '' !== trim( (string) $content ) || ! $post_id || comments_open( $post_id ) || post_password_required( $post_id ) ) {
			return $content;
		}

		if ( ! (int) get_comments_number( $post_id ) ) {
			return $content;
		}

		return sprintf( '<p class="sugarcommerce-comments-closed">%s</p>', esc_html__( 'Comments are closed.', 'sugarcommerce' ) );
	}

	/**
	 * The comment form's words and its "Logged in as" line.
	 *
	 * @param array<string, mixed> $defaults The form's defaults.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	public static function form_defaults( $defaults ) {
		$defaults                   = (array) $defaults;
		$defaults['title_reply']    = __( 'Leave a comment', 'sugarcommerce' );
		/* translators: %s: the name of the person being replied to. */
		$defaults['title_reply_to']      = __( 'Reply to %s', 'sugarcommerce' );
		$defaults['title_reply_before']  = '<h2 id="reply-title" class="comment-reply-title">';
		$defaults['title_reply_after']   = '</h2>';
		$defaults['cancel_reply_before'] = ' <span class="sugarcommerce-cancel-reply">';
		$defaults['cancel_reply_after']  = '</span>';
		$defaults['label_submit']        = __( 'Post comment', 'sugarcommerce' );
		$defaults['comment_field']       = str_replace( 'rows="8"', 'rows="5"', (string) ( $defaults['comment_field'] ?? '' ) );

		if ( is_user_logged_in() ) {
			$user      = wp_get_current_user();
			$permalink = get_permalink();
			$separator = '<span class="sugarcommerce-sep" aria-hidden="true">·</span>';
			$links     = [
				sprintf(
					/* translators: %s: the logged-in user's display name. */
					esc_html__( 'Logged in as %s', 'sugarcommerce' ),
					'<strong>' . esc_html( $user->display_name ) . '</strong>'
				),
			];

			$edit = get_edit_user_link();

			if ( $edit ) {
				$links[] = sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Edit profile', 'sugarcommerce' ) );
			}

			$links[] = sprintf( '<a href="%s">%s</a>', esc_url( wp_logout_url( $permalink ? $permalink : home_url( '/' ) ) ), esc_html__( 'Log out', 'sugarcommerce' ) );

			// Each item kept whole, its separator in front: a narrow line
			// breaks before "· Log out", never after a dangling dot.
			foreach ( $links as $i => $link ) {
				$links[ $i ] = '<span class="sugarcommerce-meta-item">' . ( $i ? $separator . ' ' : '' ) . $link . '</span>';
			}

			// Only the comment itself is asked for: no note about required fields.
			$defaults['logged_in_as'] = sprintf( '<p class="logged-in-as">%s</p>', implode( ' ', $links ) );
		}

		return $defaults;
	}
}
