/**
 * assets/js/fit-text.js in a jsdom page, which lays nothing out: widths
 * are stood in for. Text sized to span its box once the fonts are in and
 * again when the box changes, by the selector it is given, and text that
 * cannot be measured (hidden, or empty) left at the size it had.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { load, tick } from './support/load.js';

/** Takes the script's copy off the page again. */
let unload = () => {};
let observed = [];

/**
 * The width a text takes, at the element's font size: `per100` at 100px.
 *
 * @param {number} per100 Its width at 100px.
 */
function measures( per100 ) {
	document.createRange = () => {
		let node = null;
		return {
			selectNodeContents( el ) {
				node = el;
			},
			getBoundingClientRect() {
				const size = parseFloat( node.style.fontSize ) || 0;
				return { width: ( per100 * size ) / 100 };
			},
		};
	};
}

/**
 * A box of a width with the text in it.
 *
 * @param {number} width The box's width.
 * @param {string} [cls] The text's class.
 * @return {HTMLElement} The text.
 */
function wordmark( width, cls = 'sugarcommerce-fit-text' ) {
	document.body.innerHTML = `<div class="box"><p class="${ cls }">Fresh Shop</p></div>`;
	const box = document.querySelector( '.box' );
	Object.defineProperty( box, 'clientWidth', {
		configurable: true,
		value: width,
	} );
	return box.firstElementChild;
}

beforeEach( () => {
	observed = [];
	window.ResizeObserver = class {
		constructor( callback ) {
			this.callback = callback;
		}
		observe( el ) {
			observed.push( { el, run: this.callback } );
		}
	};
	measures( 250 );
} );

afterEach( () => {
	unload();
	vi.restoreAllMocks();
	delete window.ResizeObserver;
	delete window.sugarcommerceBlockTheme;
	delete document.fonts;
	delete document.createRange;
	document.body.innerHTML = '';
} );

describe( 'fit-text', () => {
	it( 'sizes the text to span its box, and marks it fitted', () => {
		const el = wordmark( 500 );
		unload = load( 'fit-text' );

		// 250px at 100px, in a 500px box: 99.4% of twice the size.
		expect( el.style.fontSize ).toBe( '198.8px' );
		expect( el.classList.contains( 'is-fitted' ) ).toBe( true );
	} );

	it( 'finds the text by the selector it is given', () => {
		window.sugarcommerceBlockTheme = { fitText: { selector: '.logo' } };
		const el = wordmark( 250, 'logo' );
		unload = load( 'fit-text' );

		expect( el.style.fontSize ).toBe( '99.4px' );
	} );

	it( 'waits for the fonts, so it measures the theme’s own', async () => {
		let ready;
		document.fonts = {
			ready: new Promise( ( done ) => ( ready = done ) ),
		};
		const el = wordmark( 500 );
		unload = load( 'fit-text' );

		// Nothing is measured until then.
		expect( el.classList.contains( 'is-fitted' ) ).toBe( false );

		ready();
		await tick();

		expect( el.style.fontSize ).toBe( '198.8px' );
	} );

	it( 'fits again when its box changes size', () => {
		const el = wordmark( 500 );
		unload = load( 'fit-text' );

		expect( observed ).toHaveLength( 1 );
		expect( observed[ 0 ].el ).toBe( el.parentElement );

		Object.defineProperty( el.parentElement, 'clientWidth', {
			configurable: true,
			value: 1000,
		} );
		observed[ 0 ].run();

		expect( el.style.fontSize ).toBe( '397.6px' );
	} );

	it( 'leaves hidden text at the size it had', () => {
		const el = wordmark( 0 );
		el.style.fontSize = '32px';
		unload = load( 'fit-text' );

		expect( el.style.fontSize ).toBe( '32px' );
		expect( el.classList.contains( 'is-fitted' ) ).toBe( false );
	} );

	it( 'leaves text it cannot measure at the size it had', () => {
		measures( 0 );
		const el = wordmark( 500 );
		el.style.fontSize = '32px';
		unload = load( 'fit-text' );

		expect( el.style.fontSize ).toBe( '32px' );
		expect( el.classList.contains( 'is-fitted' ) ).toBe( false );
	} );

	it( 'skips an element with no box to fit to', () => {
		window.sugarcommerceBlockTheme = { fitText: { selector: 'html' } };
		document.body.innerHTML = '';

		expect( () => ( unload = load( 'fit-text' ) ) ).not.toThrow();
		expect( observed ).toHaveLength( 0 );
	} );

	it( 'fits once, without watching, in a browser with no ResizeObserver', () => {
		delete window.ResizeObserver;
		const el = wordmark( 500 );
		unload = load( 'fit-text' );

		expect( el.style.fontSize ).toBe( '198.8px' );
	} );
} );
