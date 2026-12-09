/**
 * Fits text to the width of its box: each element the selector finds is
 * sized so its text spans its parent edge to edge (a footer wordmark with
 * any store name), then marked `is-fitted`. Without the script it keeps the
 * size the theme gave it. The selector comes from FitText::register().
 *
 * @param {Object} config What the page was given (sugarcommerceBlockTheme.fitText).
 * @since 1.0.0
 */
( function ( config ) {
	'use strict';

	const selector = ( config && config.selector ) || '.sugarcommerce-fit-text';

	/**
	 * Size one element's text to fill its parent's width. One that cannot
	 * be measured (hidden, or with no text) keeps the size it had.
	 *
	 * @param {Element} el The element.
	 */
	function fit( el ) {
		const box = el.parentElement;
		const room = box ? box.clientWidth : 0;
		if ( ! room ) {
			return;
		}
		const before = el.style.fontSize;
		el.style.fontSize = '100px';
		const range = document.createRange();
		range.selectNodeContents( el );
		const width = range.getBoundingClientRect().width;
		if ( ! ( width > 0 ) ) {
			el.style.fontSize = before;
			return;
		}
		el.style.fontSize =
			Math.floor( ( ( 99.4 * room ) / width ) * 100 ) / 100 + 'px';
		el.classList.add( 'is-fitted' );
	}

	/**
	 * Fit every element on the page.
	 */
	function all() {
		document.querySelectorAll( selector ).forEach( fit );
	}

	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( all );
	} else {
		all();
	}

	if ( 'ResizeObserver' in window ) {
		document.querySelectorAll( selector ).forEach( function ( el ) {
			if ( ! el.parentElement ) {
				return;
			}
			new ResizeObserver( function () {
				fit( el );
			} ).observe( el.parentElement );
		} );
	}
} )( ( window.sugarcommerceBlockTheme || {} ).fitText );
