/**
 * The editor only: what the package does to blocks on the site, done to
 * them in the editor's canvas too, and again whenever the editor redraws
 * them.
 *
 * - `trim`: excerpts inside each container selector end on a whole sentence
 *   within a number of characters (Sentences::register()'s `editor`), as
 *   Sentences ends them on the site.
 * - `fit`: text the selector finds is fitted to its box, as fit-text.js
 *   fits it (FitText::register()).
 *
 * @package SugarCommerce\BlockTheme
 * @since 1.0.0
 */
( function ( config ) {
	'use strict';

	config = config || {};

	var LIMITS = config.trim || {};
	var CONTAINERS = Object.keys( LIMITS );
	var SELECTOR = CONTAINERS.map( function ( container ) {
		return container + ' .wp-block-post-excerpt__excerpt';
	} ).join( ', ' );
	var FIT = config.fit || '';

	/**
	 * An excerpt cut to its whole sentences that fit; a first sentence
	 * longer than the limit is cut at a word, with an ellipsis.
	 *
	 * @param {string} text  The excerpt.
	 * @param {number} limit The most characters to keep.
	 * @return {string} What is shown.
	 */
	function trim( text, limit ) {
		var kept = '';
		var sentences = text.replace( /\s+/g, ' ' ).trim().replace( /…$/, '' ).split( /(?<=[.!?])\s+/ );

		for ( var i = 0; i < sentences.length; i++ ) {
			var next = '' === kept ? sentences[ i ] : kept + ' ' + sentences[ i ];

			if ( next.length > limit ) {
				break;
			}

			kept = next;
		}

		if ( '' === kept ) {
			kept = text.slice( 0, limit ).replace( /[\s,;:–—-]+\S*$/, '' ) + '…';
		}

		return kept;
	}

	/**
	 * The limit of the first container an excerpt is in.
	 *
	 * @param {Element} p The excerpt's paragraph.
	 * @return {number} The limit, or 0.
	 */
	function limitFor( p ) {
		for ( var i = 0; i < CONTAINERS.length; i++ ) {
			if ( p.closest( CONTAINERS[ i ] ) ) {
				return LIMITS[ CONTAINERS[ i ] ];
			}
		}

		return 0;
	}

	/**
	 * Trim every excerpt in a document, each once for the text it has (one
	 * being typed in is left alone).
	 *
	 * @param {Document} doc The editor's page or its canvas.
	 */
	function apply( doc ) {
		if ( '' === SELECTOR ) {
			return;
		}

		doc.querySelectorAll( SELECTOR ).forEach( function ( p ) {
			var node = p.firstChild;

			if ( p.isContentEditable || 1 !== p.childNodes.length || ! node || 3 !== node.nodeType ) {
				return;
			}

			if ( p.getAttribute( 'data-sugarcommerce-trimmed' ) === node.nodeValue ) {
				return;
			}

			var limit = limitFor( p );

			if ( ! limit ) {
				return;
			}

			var short = trim( node.nodeValue, limit );

			p.setAttribute( 'data-sugarcommerce-trimmed', short );

			if ( node.nodeValue !== short ) {
				node.nodeValue = short;
			}
		} );
	}

	/**
	 * Each fitted element at the size that fills its box; again only when
	 * its box's width changes.
	 *
	 * @param {Document} doc The editor's canvas.
	 */
	function fit( doc ) {
		if ( '' === FIT ) {
			return;
		}

		doc.querySelectorAll( FIT ).forEach( function ( el ) {
			var box = el.parentElement;
			var room = box ? box.clientWidth : 0;

			if ( ! room || ( String( room ) === el.getAttribute( 'data-sugarcommerce-room' ) && el.style.fontSize ) ) {
				return;
			}

			el.setAttribute( 'data-sugarcommerce-room', String( room ) );
			el.style.fontSize = '100px';

			var range = doc.createRange();
			range.selectNodeContents( el );

			var width = range.getBoundingClientRect().width;

			if ( width > 0 ) {
				el.style.fontSize = Math.floor( ( 99.4 * room / width ) * 100 ) / 100 + 'px';
			}

			el.classList.add( 'is-fitted' );
		} );
	}

	/**
	 * Trim and fit a canvas now, and whenever it changes. Once a root: the
	 * editor writes the canvas's document anew, which replaces its root
	 * element and whatever watched the old one.
	 *
	 * @param {Document} doc The canvas's document.
	 */
	function watch( doc ) {
		if ( ! doc || ! doc.documentElement || doc.sugarcommerceRoot === doc.documentElement ) {
			return;
		}

		doc.sugarcommerceRoot = doc.documentElement;
		apply( doc );
		fit( doc );

		// Measured again in the theme's own font, once it is in.
		if ( '' !== FIT && doc.fonts && doc.fonts.ready ) {
			doc.fonts.ready.then( function () {
				doc.querySelectorAll( FIT ).forEach( function ( el ) {
					el.removeAttribute( 'data-sugarcommerce-room' );
				} );
				fit( doc );
			} );
		}

		new doc.defaultView.MutationObserver( function () {
			apply( doc );
			fit( doc );
		} ).observe( doc.documentElement, { childList: true, subtree: true, characterData: true } );
	}

	/**
	 * Watch every editor canvas on the page, now and each time it loads.
	 */
	function frames() {
		document.querySelectorAll( 'iframe[name="editor-canvas"]' ).forEach( function ( frame ) {
			var ready = function () {
				try {
					watch( frame.contentDocument );
				} catch ( e ) {}
			};

			ready();
			frame.addEventListener( 'load', ready );
		} );
	}

	// The canvas is an iframe, made and remade as the editor goes; an
	// editor that draws it in the page itself is covered by the page's.
	new MutationObserver( function () {
		frames();
		apply( document );
	} ).observe( document.body, { childList: true, subtree: true } );
	frames();
	apply( document );
}( ( window.sugarcommerceBlockTheme || {} ).editorCanvas ) );
