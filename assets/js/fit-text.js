/**
 * Fits text to the width of its box: each element the selector finds is
 * sized so its text spans its parent edge to edge (a footer wordmark with
 * any store name), then marked `is-fitted`. Without the script it keeps the
 * size the theme gave it. The selector comes from FitText::register().
 *
 * @package SugarCommerce\BlockTheme
 * @since 1.0.0
 */
( function ( config ) {
	'use strict';

	var selector = ( config && config.selector ) || '.sugarcommerce-fit-text';

	/**
	 * Size one element's text to fill its parent's width.
	 *
	 * @param {Element} el The element.
	 */
	function fit( el ) {
		var box = el.parentElement;
		if ( ! box ) {
			return;
		}
		el.style.fontSize = '100px';
		var range = document.createRange();
		range.selectNodeContents( el );
		var width = range.getBoundingClientRect().width;
		var room = box.clientWidth;
		if ( width > 0 && room > 0 ) {
			el.style.fontSize = Math.floor( ( 99.4 * room ) / width * 100 ) / 100 + 'px';
		}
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
			new ResizeObserver( function () {
				fit( el );
			} ).observe( el.parentElement );
		} );
	}
}( ( window.sugarcommerceBlockTheme || {} ).fitText ) );
