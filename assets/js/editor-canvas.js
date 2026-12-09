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
 * @param {Object} config What the page was given (sugarcommerceBlockTheme.editorCanvas).
 * @since 1.0.0
 */
( function ( config ) {
	'use strict';

	config = config || {};

	const LIMITS = config.trim || {};
	const CONTAINERS = Object.keys( LIMITS );
	const SELECTOR = CONTAINERS.map( function ( container ) {
		return container + ' .wp-block-post-excerpt__excerpt';
	} ).join( ', ' );
	const FIT = config.fit || '';

	/**
	 * An excerpt cut to its whole sentences that fit, as Sentences ends them
	 * on the site: an excerpt that already fits, uncut, is kept as it is, and
	 * a cut one never ends on the piece the block cut. With no whole sentence
	 * that fits, it keeps the block's own cut, or is cut at a word within the
	 * limit, with an ellipsis.
	 *
	 * @param {string} text  The excerpt.
	 * @param {number} limit The most characters to keep.
	 * @return {string} What is shown.
	 */
	function trim( text, limit ) {
		const clean = text.replace( /\s+/g, ' ' ).trim();
		const body = clean.replace( /\s*…$/, '' );
		const cut = body !== clean;

		if ( ! cut && body.length <= limit ) {
			return body;
		}

		const sentences = body.split( /(?<=[.!?])\s+(?=[\p{Lu}"“‘(])/u );
		let kept = '';

		for ( let i = 0; i < sentences.length; i++ ) {
			const next =
				'' === kept ? sentences[ i ] : kept + ' ' + sentences[ i ];

			if (
				next.length > limit ||
				! /[.!?]["”’)]?$/.test( sentences[ i ] )
			) {
				break;
			}

			kept = next;
		}

		if ( '' !== kept ) {
			return kept;
		}

		if ( body.length <= limit ) {
			return body + '…';
		}

		// At the last whole word within the limit, without what joined it on.
		let short = body.slice( 0, limit );

		if ( /\S/.test( body.charAt( limit ) ) ) {
			short = short.replace( /\S*$/, '' );
		}

		short = short.replace( /[\s,;:–—-]+$/, '' ) || body.slice( 0, limit );

		return short + '…';
	}

	/**
	 * The limit of the first container an excerpt is in.
	 *
	 * @param {Element} p The excerpt's paragraph.
	 * @return {number} The limit, or 0.
	 */
	function limitFor( p ) {
		for ( let i = 0; i < CONTAINERS.length; i++ ) {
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
			const node = p.firstChild;

			if (
				p.isContentEditable ||
				1 !== p.childNodes.length ||
				! node ||
				3 !== node.nodeType
			) {
				return;
			}

			if (
				p.getAttribute( 'data-sugarcommerce-trimmed' ) ===
				node.nodeValue
			) {
				return;
			}

			const limit = limitFor( p );

			if ( ! limit ) {
				return;
			}

			const short = trim( node.nodeValue, limit );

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
			const box = el.parentElement;
			const room = box ? box.clientWidth : 0;

			if (
				! room ||
				( String( room ) ===
					el.getAttribute( 'data-sugarcommerce-room' ) &&
					el.style.fontSize )
			) {
				return;
			}

			const before = el.style.fontSize;

			el.style.fontSize = '100px';

			const range = doc.createRange();
			range.selectNodeContents( el );

			const width = range.getBoundingClientRect().width;

			// No text to measure yet: the size it had, and tried again.
			if ( ! ( width > 0 ) ) {
				el.style.fontSize = before;
				return;
			}

			el.setAttribute( 'data-sugarcommerce-room', String( room ) );
			el.style.fontSize =
				Math.floor( ( ( 99.4 * room ) / width ) * 100 ) / 100 + 'px';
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
		if (
			! doc ||
			! doc.documentElement ||
			doc.sugarcommerceRoot === doc.documentElement
		) {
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
		} ).observe( doc.documentElement, {
			childList: true,
			subtree: true,
			characterData: true,
		} );
	}

	const seen = new WeakSet();

	/**
	 * Watch every editor canvas on the page, now and each time it loads
	 * (one load listener a frame, however often the page changes).
	 */
	function frames() {
		document
			.querySelectorAll( 'iframe[name="editor-canvas"]' )
			.forEach( function ( frame ) {
				const ready = function () {
					try {
						watch( frame.contentDocument );
					} catch {}
				};

				ready();

				if ( ! seen.has( frame ) ) {
					seen.add( frame );
					frame.addEventListener( 'load', ready );
				}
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
} )( ( window.sugarcommerceBlockTheme || {} ).editorCanvas );
