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
 * A fade the browser gives up -- the window resized while it ran (Chrome:
 * "Transition was aborted because of invalid state. Viewport size
 * changed"), the tab hidden, a click ending it -- rejects its `ready`, and
 * with nothing listening Chrome reports that as an uncaught error. Giving
 * up is the browser's call and the page is drawn all the same, so both
 * ends of every fade listen. `pagereveal` comes at the page's first paint,
 * so this is loaded in the head, never deferred (PageTransitions).
 *
 * @since 1.0.0
 */
( function () {
	const UNTHEMED =
		/^\/(?:wp-admin\/|wp-login\.php|wp-json\/|xmlrpc\.php)|\/feed\/?$|\.xml$/;

	// The fade this page came in with, where the browser does not say
	// (`document.activeViewTransition`).
	let arriving = null;

	/**
	 * Listen for the fade's end either way, so one the browser gives up is
	 * not reported as an error.
	 *
	 * @param {ViewTransition} transition The fade.
	 */
	function settle( transition ) {
		if ( transition.ready ) {
			transition.ready.catch( function () {} );
		}
	}

	window.addEventListener( 'pageswap', function ( event ) {
		const transition = event.viewTransition;
		const entry = event.activation && event.activation.entry;

		if ( ! transition ) {
			return;
		}

		settle( transition );

		if ( ! entry || ! entry.url ) {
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

		settle( transition );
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
