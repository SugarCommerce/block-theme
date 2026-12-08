/**
 * Page transitions, for a theme whose stylesheet asks the browser to
 * cross-fade from one page to the next (`@view-transition { navigation: auto }`).
 *
 * A page the theme does not draw -- the login screen, the admin, a feed --
 * does not ask for the fade, and Chrome then reports the fade it gave up as
 * an uncaught error there. Nothing was wrong, but the console says so: on the
 * way to one of those the fade is skipped before it starts.
 *
 * While a page fades in, the browser sends every click to the page's root,
 * not to the link or button drawn under the pointer, so a click in that
 * moment did nothing and had to be made again. Such a click ends the fade
 * and is passed on to what is under it.
 *
 * @package SugarCommerce\BlockTheme
 * @since 1.0.0
 */
( function () {
	const UNTHEMED =
		/^\/(?:wp-admin\/|wp-login\.php|wp-json\/|xmlrpc\.php)|\/feed\/?$|\.xml$/;

	// The fade this page came in with, where the browser does not say
	// (`document.activeViewTransition`).
	let arriving = null;

	window.addEventListener( 'pageswap', function ( event ) {
		const transition = event.viewTransition;
		const entry = event.activation && event.activation.entry;

		if ( ! transition || ! entry || ! entry.url ) {
			return;
		}

		const url = new URL( entry.url );

		if ( UNTHEMED.test( url.pathname ) || url.searchParams.has( 'feed' ) ) {
			transition.skipTransition();
		}
	} );

	window.addEventListener( 'pagereveal', function ( event ) {
		const transition = event.viewTransition;

		if ( ! transition ) {
			return;
		}

		arriving = transition;
		transition.finished
			.catch( function () {} )
			.then( function () {
				if ( arriving === transition ) {
					arriving = null;
				}
			} );
	} );

	window.addEventListener(
		'click',
		function ( event ) {
			const transition = document.activeViewTransition || arriving;

			if (
				! transition ||
				! event.isTrusted ||
				event.target !== document.documentElement
			) {
				return;
			}

			transition.skipTransition();

			const under = document.elementFromPoint(
				event.clientX,
				event.clientY
			);

			if ( ! under || under === document.documentElement ) {
				return;
			}

			event.stopImmediatePropagation();
			event.preventDefault();
			under.dispatchEvent( new MouseEvent( 'click', event ) );
		},
		true
	);
} )();
