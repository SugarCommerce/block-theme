/**
 * assets/js/editor-canvas.js in a jsdom page: excerpts in a card ended on
 * a whole sentence within its characters, as Sentences ends them on the
 * site, and again as the editor redraws them; fitted text sized in the
 * canvas frame; and one load listener a frame, however often the editor
 * redraws.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { load, tick } from './support/load.js';

/** Takes the script's copy off the page again. */
let unload = () => {};

/**
 * Run the script, with the settings given.
 *
 * @param {Object} settings EditorCanvas's `trim` and `fit`.
 */
function run( settings ) {
	unload();
	window.sugarcommerceBlockTheme = { editorCanvas: settings };
	unload = load( 'editor-canvas' );
}

/**
 * An excerpt in a container, as the editor draws it, and what it shows
 * once the script has been at it.
 *
 * @param {string} text        The excerpt.
 * @param {number} limit       The container's limit.
 * @param {string} [container] The container's class.
 * @return {string} What it shows.
 */
function excerpt( text, limit, container = 'card' ) {
	document.body.innerHTML = `<div class="${ container }"><p class="wp-block-post-excerpt__excerpt"></p></div>`;
	document.querySelector( 'p' ).textContent = text;
	run( { trim: { '.card': limit } } );
	return document.querySelector( 'p' ).textContent;
}

afterEach( () => {
	unload();
	unload = () => {};
	vi.restoreAllMocks();
	delete window.sugarcommerceBlockTheme;
	document.body.innerHTML = '';
} );

describe( 'excerpts', () => {
	it( 'keeps the whole sentences that fit', () => {
		expect(
			excerpt(
				'Crisp drums. Warm bass lines for late nights. More to come.',
				50
			)
		).toBe( 'Crisp drums. Warm bass lines for late nights.' );
	} );

	it( 'keeps an excerpt that fits, uncut, as it is', () => {
		expect( excerpt( 'Free shipping on every order', 50 ) ).toBe(
			'Free shipping on every order'
		);
	} );

	it( 'never ends on the piece the block cut', () => {
		expect( excerpt( 'Crisp drums. Warm bass lines for late…', 50 ) ).toBe(
			'Crisp drums.'
		);
	} );

	it( 'keeps the block’s own cut when no whole sentence is left', () => {
		expect( excerpt( 'Warm bass lines for late…', 50 ) ).toBe(
			'Warm bass lines for late…'
		);
	} );

	it( 'cuts a first sentence too long at a whole word', () => {
		expect(
			excerpt(
				'Warm bass lines, for late nights and early mornings.',
				20
			)
		).toBe( 'Warm bass lines, for…' );
		expect(
			excerpt(
				'Warm bass lines, for late nights and early mornings.',
				16
			)
		).toBe( 'Warm bass lines…' );
	} );

	it( 'cuts a single word too long for the limit within it', () => {
		expect( excerpt( 'Supercalifragilistic and more.', 5 ) ).toBe(
			'Super…'
		);
	} );

	it( 'counts the text, not the editor’s line breaks and spaces', () => {
		expect(
			excerpt(
				'\n   Crisp   drums.\n  Warm bass lines for late nights.',
				20
			)
		).toBe( 'Crisp drums.' );
	} );

	it( 'does not end a sentence at an abbreviation', () => {
		expect( excerpt( 'Drums, e.g. kicks and snares. More.', 30 ) ).toBe(
			'Drums, e.g. kicks and snares.'
		);
	} );

	it( 'leaves an excerpt in no container it was given alone', () => {
		const text = 'Crisp drums. Warm bass lines for late nights.';

		expect( excerpt( text, 15, 'grid' ) ).toBe( text );
	} );

	it( 'takes the limit of the first container it was given', () => {
		document.body.innerHTML =
			'<div class="wide"><div class="card"><p class="wp-block-post-excerpt__excerpt">One. Two three. Four.</p></div></div>';
		run( { trim: { '.card': 4, '.wide': 100 } } );

		expect( document.querySelector( 'p' ).textContent ).toBe( 'One.' );
	} );

	it( 'leaves the excerpt being typed in, and one with markup', () => {
		document.body.innerHTML =
			'<div class="card"><p class="wp-block-post-excerpt__excerpt">One. Two three.</p>' +
			'<p class="wp-block-post-excerpt__excerpt">One. <em>Two</em> three.</p></div>';
		const [ typing, marked ] = document.querySelectorAll( 'p' );
		Object.defineProperty( typing, 'isContentEditable', { value: true } );
		run( { trim: { '.card': 4 } } );

		expect( typing.textContent ).toBe( 'One. Two three.' );
		expect( marked.innerHTML ).toBe( 'One. <em>Two</em> three.' );
	} );

	it( 'trims again when the editor draws new text, and not otherwise', async () => {
		excerpt( 'One. Two three.', 4 );
		const p = document.querySelector( 'p' );

		expect( p.getAttribute( 'data-sugarcommerce-trimmed' ) ).toBe( 'One.' );

		p.textContent = 'Uno. Dos tres.';
		await tick();

		expect( p.textContent ).toBe( 'Uno.' );

		const set = vi.spyOn( p.firstChild, 'nodeValue', 'set' );
		document.body.append( document.createElement( 'div' ) );
		await tick();

		expect( set ).not.toHaveBeenCalled();
	} );

	it( 'does nothing with no settings', () => {
		document.body.innerHTML =
			'<div class="card"><p class="wp-block-post-excerpt__excerpt">One. Two.</p></div>';

		expect( () => run( undefined ) ).not.toThrow();
		expect( document.querySelector( 'p' ).textContent ).toBe( 'One. Two.' );
	} );
} );

describe( 'the canvas frame', () => {
	/**
	 * The editor's canvas, with a fitted wordmark in a box of a width.
	 *
	 * @param {number} room   The box's width.
	 * @param {number} per100 The text's width at 100px.
	 * @return {HTMLIFrameElement} The frame.
	 */
	function canvas( room, per100 ) {
		const frame = document.createElement( 'iframe' );
		frame.name = 'editor-canvas';
		document.body.append( frame );

		const doc = frame.contentDocument;
		doc.body.innerHTML =
			'<div class="box"><p class="wordmark">Fresh Shop</p></div>' +
			'<div class="card"><p class="wp-block-post-excerpt__excerpt">One. Two three.</p></div>';
		Object.defineProperty( doc.querySelector( '.box' ), 'clientWidth', {
			configurable: true,
			get: () => room,
		} );
		doc.createRange = () => {
			let node = null;
			return {
				selectNodeContents( el ) {
					node = el;
				},
				getBoundingClientRect: () => ( {
					width: ( per100 * parseFloat( node.style.fontSize ) ) / 100,
				} ),
			};
		};

		return frame;
	}

	it( 'trims and fits inside it', () => {
		const frame = canvas( 500, 250 );
		run( { trim: { '.card': 4 }, fit: '.wordmark' } );

		const doc = frame.contentDocument;
		const mark = doc.querySelector( '.wordmark' );

		expect( doc.querySelector( '.card p' ).textContent ).toBe( 'One.' );
		expect( mark.style.fontSize ).toBe( '198.8px' );
		expect( mark.classList.contains( 'is-fitted' ) ).toBe( true );
		expect( mark.getAttribute( 'data-sugarcommerce-room' ) ).toBe( '500' );
	} );

	it( 'fits again only when the box’s width changes', async () => {
		let room = 500;
		const frame = canvas( 0, 250 );
		const box = frame.contentDocument.querySelector( '.box' );
		Object.defineProperty( box, 'clientWidth', { get: () => room } );
		run( { fit: '.wordmark' } );

		const mark = frame.contentDocument.querySelector( '.wordmark' );
		mark.style.fontSize = '12px';
		frame.contentDocument.body.append( 'x' );
		await tick();
		expect( mark.style.fontSize ).toBe( '12px' );

		room = 250;
		frame.contentDocument.body.append( 'y' );
		await tick();
		expect( mark.style.fontSize ).toBe( '99.4px' );
	} );

	it( 'leaves text it cannot measure yet as it was, to try again', async () => {
		let per100 = 0;
		const frame = canvas( 500, 0 );
		const doc = frame.contentDocument;
		doc.createRange = () => {
			let node = null;
			return {
				selectNodeContents( el ) {
					node = el;
				},
				getBoundingClientRect: () => ( {
					width: ( per100 * parseFloat( node.style.fontSize ) ) / 100,
				} ),
			};
		};
		const mark = doc.querySelector( '.wordmark' );
		mark.style.fontSize = '32px';
		run( { fit: '.wordmark' } );

		expect( mark.style.fontSize ).toBe( '32px' );
		expect( mark.classList.contains( 'is-fitted' ) ).toBe( false );

		per100 = 250;
		doc.body.append( 'z' );
		await tick();

		expect( mark.style.fontSize ).toBe( '198.8px' );
	} );

	it( 'listens for a frame’s load once, however often the editor redraws', async () => {
		const frame = canvas( 500, 250 );
		const listen = vi.spyOn( frame, 'addEventListener' );
		run( { trim: { '.card': 4 } } );

		for ( let n = 0; n < 5; n++ ) {
			document.body.append( document.createElement( 'span' ) );
			await tick();
		}

		expect(
			listen.mock.calls.filter( ( [ type ] ) => 'load' === type )
		).toHaveLength( 1 );
	} );

	it( 'watches a frame the editor adds later', async () => {
		run( { trim: { '.card': 4 } } );
		const frame = canvas( 500, 250 );
		await tick();

		expect(
			frame.contentDocument.querySelector( '.card p' ).textContent
		).toBe( 'One.' );
	} );
} );
