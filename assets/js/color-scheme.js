/**
 * The light and dark switch: cycles Auto, Light, Dark on
 * <html data-color-scheme> and remembers the choice in localStorage, under
 * the key the button names (`data-key`). No attribute means Auto.
 * Drawn by ColorScheme::render().
 *
 * @since 1.0.0
 */
( function () {
	const NEXT = { auto: 'light', light: 'dark', dark: 'auto' };
	const root = document.documentElement;

	/**
	 * The scheme the page shows now.
	 *
	 * @return {string} `light`, `dark` or `auto`.
	 */
	function current() {
		const mode = root.getAttribute( 'data-color-scheme' );
		return mode === 'light' || mode === 'dark' ? mode : 'auto';
	}

	/**
	 * Mark a toggle with the current scheme, and give it that scheme's
	 * label from its `data-labels`.
	 *
	 * @param {Element} button A `.sugarcommerce-color-scheme` button.
	 */
	function sync( button ) {
		const mode = current();
		let labels = {};
		try {
			labels = JSON.parse( button.getAttribute( 'data-labels' ) ) || {};
		} catch {}
		button.setAttribute( 'data-mode', mode );
		if ( labels[ mode ] ) {
			button.setAttribute( 'aria-label', labels[ mode ] );
		}
	}

	/**
	 * Set every toggle on the page to the current scheme, and make each
	 * click move all of them to the next one and remember it.
	 */
	function init() {
		const buttons = document.querySelectorAll(
			'.sugarcommerce-color-scheme'
		);
		Array.prototype.forEach.call( buttons, function ( button ) {
			const key =
				button.getAttribute( 'data-key' ) ||
				'sugarcommerce-color-scheme';
			sync( button );
			button.addEventListener( 'click', function () {
				const mode = NEXT[ current() ];
				if ( mode === 'auto' ) {
					root.removeAttribute( 'data-color-scheme' );
				} else {
					root.setAttribute( 'data-color-scheme', mode );
				}
				try {
					if ( mode === 'auto' ) {
						localStorage.removeItem( key );
					} else {
						localStorage.setItem( key, mode );
					}
				} catch {}
				Array.prototype.forEach.call( buttons, sync );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
