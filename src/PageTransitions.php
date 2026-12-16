<?php
/**
 * Cross-fades between pages that stay out of the way.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * For a theme that asks for cross-document view transitions
 * (`@view-transition { navigation: auto }` in its CSS):
 * `assets/js/page-transitions.js` skips the fade on the way to a page the
 * theme does not draw (the login screen, the admin, a feed), which Chrome
 * would otherwise report as an aborted transition, listens for a fade the
 * browser gives up (a window resized mid-fade), and passes on a click made
 * while a page fades in to the link under it.
 *
 * @since 1.0.0
 */
final class PageTransitions {

	/**
	 * Load the script on every page of the site.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue' ] );
	}

	/**
	 * Enqueue the script in the head, neither deferred nor async: the
	 * browser hands the fade over in `pagereveal`, at the page's first
	 * paint, and a deferred script can run after that and never hear of
	 * it -- so a fade the browser gave up went unheard and Chrome reported
	 * it. It only adds listeners, so it holds nothing up.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue(): void {
		wp_enqueue_script( Scripts::register( 'page-transitions', [], false ) );
	}
}
