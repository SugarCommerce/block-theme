/**
 * Sticky columns that never hide their bottom.
 *
 * The theme makes a Columns block's columns sticky, so the shorter one stays
 * in view while the taller one scrolls past. A column taller than the
 * screen, stuck at the top, would keep its bottom out of view until the row
 * ended. For such a column this sets a custom property (by default
 * --sugarcommerce-sticky-shift) to how much taller it is (a negative
 * number), for the theme's `top` to use: it scrolls with the page until its
 * bottom is in view, then sticks there.
 *
 * Without this script the columns stick at the top, as before. Settings
 * (selector, property, minWidth, events) come from StickyColumns::register().
 *
 * @param {Object} config What the page was given (sugarcommerceBlockTheme.stickyColumns).
 * @since 1.0.0
 */
( function ( config ) {
	'use strict';

	config = config || {};

	const selector = config.selector || '.sugarcommerce-sticky-columns';
	const property = config.property || '--sugarcommerce-sticky-shift';
	const wide = window.matchMedia(
		'(min-width: ' + ( config.minWidth || 782 ) + 'px)'
	);
	let columns = [];
	let frame = 0;

	/**
	 * Set or clear each column's shift: the amount it is taller than the
	 * screen, on a wide one.
	 */
	function measure() {
		frame = 0;

		columns.forEach( function ( column ) {
			column.style.removeProperty( property );

			if ( ! wide.matches ) {
				return;
			}

			// The gap above the column when stuck: the CSS top, in pixels.
			const top =
				parseFloat( window.getComputedStyle( column ).top ) || 0;
			const room = window.innerHeight - top * 2;
			const over = column.offsetHeight - room;

			if ( over > 0 ) {
				column.style.setProperty( property, -Math.ceil( over ) + 'px' );
			}
		} );
	}

	/**
	 * Measure on the next frame, once however many changes ask.
	 */
	function schedule() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( measure );
		}
	}

	const observer =
		'ResizeObserver' in window ? new ResizeObserver( schedule ) : null;
	let listening = false;

	/**
	 * Find the columns and watch their size. Run on load, and again on each
	 * of the events named (a page swapped in place), when the columns are
	 * new elements.
	 */
	function init() {
		if ( observer ) {
			observer.disconnect();
		}

		columns = Array.prototype.slice.call(
			document.querySelectorAll( selector + ' > .wp-block-column' )
		);

		if ( ! columns.length ) {
			return;
		}

		if ( observer ) {
			columns.forEach( function ( column ) {
				observer.observe( column );
			} );
		}

		if ( ! listening ) {
			listening = true;
			window.addEventListener( 'resize', schedule );
			if ( wide.addEventListener ) {
				wide.addEventListener( 'change', schedule );
			}
		}

		measure();
	}

	( config.events || [] ).forEach( function ( name ) {
		document.addEventListener( name, init );
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )( ( window.sugarcommerceBlockTheme || {} ).stickyColumns );
