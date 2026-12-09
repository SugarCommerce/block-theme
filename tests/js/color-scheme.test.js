/**
 * assets/js/color-scheme.js in a jsdom page: each toggle marked with the
 * scheme on show and given its label, a click moving every toggle on to the
 * next scheme and remembering it under the button's key, and a page whose
 * storage refuses or whose labels are broken still switching.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { load } from './support/load.js';

const LABELS = JSON.stringify( {
	auto: 'Colour: device',
	light: 'Colour: light',
	dark: 'Colour: dark',
} );

/** Takes the script's copy off the page again. */
let unload = () => {};

/**
 * A page with toggles, and the script run on it.
 *
 * @param {string} markup The toggles.
 * @return {NodeList} The toggles.
 */
function page( markup ) {
	document.body.innerHTML = markup;
	unload = load( 'color-scheme' );
	return document.querySelectorAll( '.sugarcommerce-color-scheme' );
}

/**
 * A toggle's markup.
 *
 * @param {string} [extra] More attributes.
 * @return {string} The button.
 */
const toggle = ( extra = '' ) =>
	`<button class="sugarcommerce-color-scheme" data-labels='${ LABELS }' ${ extra }>Theme</button>`;

const root = document.documentElement;

beforeEach( () => {
	root.removeAttribute( 'data-color-scheme' );
	localStorage.clear();
} );

afterEach( () => {
	unload();
	vi.restoreAllMocks();
	document.body.innerHTML = '';
} );

describe( 'on load', () => {
	it( 'marks a toggle Auto, with its label, when the page has no scheme', () => {
		const [ button ] = page( toggle() );

		expect( button.getAttribute( 'data-mode' ) ).toBe( 'auto' );
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Colour: device' );
	} );

	it( 'marks it with the scheme the page already has', () => {
		root.setAttribute( 'data-color-scheme', 'dark' );
		const [ button ] = page( toggle() );

		expect( button.getAttribute( 'data-mode' ) ).toBe( 'dark' );
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Colour: dark' );
	} );

	it( 'takes a scheme it does not know as Auto', () => {
		root.setAttribute( 'data-color-scheme', 'sepia' );
		const [ button ] = page( toggle() );

		expect( button.getAttribute( 'data-mode' ) ).toBe( 'auto' );
	} );

	it( 'keeps its own label when its labels are not JSON or are missing', () => {
		const [ broken, none ] = page(
			`<button class="sugarcommerce-color-scheme" data-labels="{nope" aria-label="Theme">x</button>` +
				`<button class="sugarcommerce-color-scheme" aria-label="Theme">x</button>`
		);

		expect( broken.getAttribute( 'data-mode' ) ).toBe( 'auto' );
		expect( broken.getAttribute( 'aria-label' ) ).toBe( 'Theme' );
		expect( none.getAttribute( 'aria-label' ) ).toBe( 'Theme' );
	} );

	it( 'does nothing on a page with no toggle', () => {
		expect( () => page( '<p>No toggle</p>' ) ).not.toThrow();
	} );

	it( 'waits for the page to be read when it loads in the head', () => {
		const state = vi
			.spyOn( document, 'readyState', 'get' )
			.mockReturnValue( 'loading' );
		const [ button ] = page( toggle() );

		expect( button.hasAttribute( 'data-mode' ) ).toBe( false );

		state.mockRestore();
		document.dispatchEvent( new Event( 'DOMContentLoaded' ) );

		expect( button.getAttribute( 'data-mode' ) ).toBe( 'auto' );
	} );
} );

describe( 'a click', () => {
	it( 'cycles Auto, Light, Dark and back, and remembers it', () => {
		const [ button ] = page( toggle() );

		button.click();
		expect( root.getAttribute( 'data-color-scheme' ) ).toBe( 'light' );
		expect( localStorage.getItem( 'sugarcommerce-color-scheme' ) ).toBe(
			'light'
		);
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Colour: light' );

		button.click();
		expect( root.getAttribute( 'data-color-scheme' ) ).toBe( 'dark' );
		expect( localStorage.getItem( 'sugarcommerce-color-scheme' ) ).toBe(
			'dark'
		);

		button.click();
		expect( root.hasAttribute( 'data-color-scheme' ) ).toBe( false );
		expect( localStorage.getItem( 'sugarcommerce-color-scheme' ) ).toBe(
			null
		);
		expect( button.getAttribute( 'data-mode' ) ).toBe( 'auto' );
	} );

	it( 'remembers it under the key the button names', () => {
		const [ button ] = page( toggle( 'data-key="my-shop-scheme"' ) );

		button.click();

		expect( localStorage.getItem( 'my-shop-scheme' ) ).toBe( 'light' );
		expect( localStorage.getItem( 'sugarcommerce-color-scheme' ) ).toBe(
			null
		);
	} );

	it( 'moves every toggle on the page on together', () => {
		const [ header, footer ] = page( toggle() + toggle() );

		header.click();

		expect( footer.getAttribute( 'data-mode' ) ).toBe( 'light' );
		expect( footer.getAttribute( 'aria-label' ) ).toBe( 'Colour: light' );

		footer.click();

		expect( header.getAttribute( 'data-mode' ) ).toBe( 'dark' );
	} );

	it( 'still switches when storage refuses', () => {
		vi.spyOn( Storage.prototype, 'setItem' ).mockImplementation( () => {
			throw new Error( 'QuotaExceededError' );
		} );
		vi.spyOn( Storage.prototype, 'removeItem' ).mockImplementation( () => {
			throw new Error( 'SecurityError' );
		} );
		const [ button ] = page( toggle() );

		button.click();
		expect( root.getAttribute( 'data-color-scheme' ) ).toBe( 'light' );

		button.click();
		button.click();
		expect( root.hasAttribute( 'data-color-scheme' ) ).toBe( false );
		expect( button.getAttribute( 'data-mode' ) ).toBe( 'auto' );
	} );
} );
