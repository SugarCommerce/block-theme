/**
 * assets/js/page-transitions.js in a jsdom page, which has no view
 * transitions: the browser's events and fades are stood in for. The fade
 * skipped on the way to a page the theme does not draw, and a click made
 * while a page fades in ending the fade and reaching what is under it.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { load, tick } from './support/load.js';

/** Takes the script's copy off the page again. */
let unload = () => {};

/**
 * A fade, as the browser hands one over.
 *
 * @param {Promise} [finished] When it ends.
 * @return {Object} The fade.
 */
const fade = ( finished = new Promise( () => {} ) ) => ( {
	skipTransition: vi.fn(),
	finished,
	ready: new Promise( () => {} ),
} );

/**
 * A fade the browser gave up, as Chrome does when the window is resized
 * while it runs: `ready` rejected, `finished` fulfilled.
 *
 * @return {Object} The fade, and `ready`'s catch spied on.
 */
const abandoned = () => {
	const ready = Promise.reject(
		new Error( 'Transition was aborted because of invalid state' )
	);
	const caught = vi.spyOn( ready, 'catch' );
	return {
		skipTransition: vi.fn(),
		finished: Promise.resolve(),
		ready,
		caught,
	};
};

/**
 * Leave this page for another, with a fade.
 *
 * @param {Object|null} transition The fade.
 * @param {string|null} url        Where to.
 */
function leave( transition, url ) {
	const event = new Event( 'pageswap' );
	event.viewTransition = transition;
	event.activation = url ? { entry: { url } } : null;
	window.dispatchEvent( event );
}

/**
 * Arrive on this page, with a fade.
 *
 * @param {Object} transition The fade.
 */
function arrive( transition ) {
	const event = new Event( 'pagereveal' );
	event.viewTransition = transition;
	window.dispatchEvent( event );
}

/**
 * A click as the browser sends one during a fade: trusted, and at the
 * page's root. jsdom's own events are never trusted, so it is handed to the
 * script's listener.
 *
 * @param {Object} [overrides] Anything to change.
 * @return {Object} The click.
 */
function click( overrides = {} ) {
	const event = {
		type: 'click',
		isTrusted: true,
		target: document.documentElement,
		clientX: 40,
		clientY: 60,
		bubbles: true,
		cancelable: true,
		stopImmediatePropagation: vi.fn(),
		preventDefault: vi.fn(),
		...overrides,
	};
	const [ , , listener ] = unload.listeners.find(
		( [ target, type ] ) => window === target && 'click' === type
	);
	listener( event );
	return event;
}

beforeEach( () => {
	document.body.innerHTML = '<a href="/shop/">Shop</a>';
	document.elementFromPoint = vi.fn( () => document.querySelector( 'a' ) );
	unload = load( 'page-transitions' );
} );

afterEach( () => {
	unload();
	vi.restoreAllMocks();
	delete document.elementFromPoint;
	delete document.activeViewTransition;
	document.body.innerHTML = '';
} );

describe( 'on the way out', () => {
	it.each( [
		'https://shop.test/wp-admin/edit.php',
		'https://shop.test/wp-login.php?action=logout',
		'https://shop.test/wp-json/wp/v2/posts',
		'https://shop.test/xmlrpc.php',
		'https://shop.test/feed/',
		'https://shop.test/category/news/feed',
		'https://shop.test/sitemap.xml',
		'https://shop.test/?feed=rss2',
	] )( 'skips the fade to a page the theme does not draw: %s', ( url ) => {
		const transition = fade();
		leave( transition, url );

		expect( transition.skipTransition ).toHaveBeenCalled();
	} );

	it.each( [
		'https://shop.test/',
		'https://shop.test/shop/feedback/',
		'https://shop.test/wp-admin-tips/',
	] )( 'keeps the fade to one of the theme’s pages: %s', ( url ) => {
		const transition = fade();
		leave( transition, url );

		expect( transition.skipTransition ).not.toHaveBeenCalled();
	} );

	it( 'ignores a swap with no fade or no address', () => {
		expect( () => {
			leave( null, 'https://shop.test/wp-admin/' );
			leave( fade(), null );
		} ).not.toThrow();
	} );
} );

describe( 'a fade the browser gives up', () => {
	it( 'is listened for on the way in, so it is no uncaught error', async () => {
		const transition = abandoned();
		arrive( transition );
		await tick();

		expect( transition.caught ).toHaveBeenCalled();
	} );

	it( 'is listened for on the way out, to any page', async () => {
		const themed = abandoned();
		const unthemed = abandoned();
		const nowhere = abandoned();
		leave( themed, 'https://shop.test/shop/' );
		leave( unthemed, 'https://shop.test/wp-admin/' );
		leave( nowhere, null );
		await tick();

		expect( themed.caught ).toHaveBeenCalled();
		expect( unthemed.caught ).toHaveBeenCalled();
		expect( nowhere.caught ).toHaveBeenCalled();
	} );
} );

describe( 'a click while the page fades in', () => {
	it( 'ends the fade and is passed on to what is under it', () => {
		const transition = fade();
		const link = document.querySelector( 'a' );
		const passed = vi.fn( ( event ) => event.preventDefault() );
		link.addEventListener( 'click', passed );
		arrive( transition );

		const event = click();

		expect( transition.skipTransition ).toHaveBeenCalled();
		expect( document.elementFromPoint ).toHaveBeenCalledWith( 40, 60 );
		expect( event.stopImmediatePropagation ).toHaveBeenCalled();
		expect( event.preventDefault ).toHaveBeenCalled();
		expect( passed ).toHaveBeenCalledTimes( 1 );
		expect( passed.mock.calls[ 0 ][ 0 ].clientX ).toBe( 40 );
	} );

	it( 'uses the fade the browser names, where it does', () => {
		const transition = fade();
		document.activeViewTransition = transition;

		click();

		expect( transition.skipTransition ).toHaveBeenCalled();
	} );

	it( 'ends the fade but passes nothing on when only the root is there', () => {
		const transition = fade();
		arrive( transition );
		document.elementFromPoint = vi.fn( () => document.documentElement );

		const event = click();

		expect( transition.skipTransition ).toHaveBeenCalled();
		expect( event.preventDefault ).not.toHaveBeenCalled();

		document.elementFromPoint = vi.fn( () => null );
		expect( click().preventDefault ).not.toHaveBeenCalled();
	} );

	it( 'leaves a click on an element, or one made by a script, alone', () => {
		const transition = fade();
		arrive( transition );

		click( { target: document.querySelector( 'a' ) } );
		click( { isTrusted: false } );

		expect( transition.skipTransition ).not.toHaveBeenCalled();
	} );

	it( 'leaves clicks alone once the fade is over, or skipped', async () => {
		let done;
		const ended = fade( new Promise( ( resolve ) => ( done = resolve ) ) );
		arrive( ended );
		done();
		await tick();
		click();
		expect( ended.skipTransition ).not.toHaveBeenCalled();

		const skipped = fade( Promise.reject( new Error( 'AbortError' ) ) );
		arrive( skipped );
		await tick();
		click();
		expect( skipped.skipTransition ).not.toHaveBeenCalled();
	} );

	it( 'keeps the newer fade when an older one ends after it began', async () => {
		let done;
		const older = fade( new Promise( ( resolve ) => ( done = resolve ) ) );
		const newer = fade();
		arrive( older );
		arrive( newer );
		done();
		await tick();

		click();

		expect( newer.skipTransition ).toHaveBeenCalled();
	} );

	it( 'does nothing with no fade', () => {
		expect( click().preventDefault ).not.toHaveBeenCalled();
	} );
} );
