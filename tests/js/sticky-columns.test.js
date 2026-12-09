/**
 * assets/js/sticky-columns.js in a jsdom page, which lays nothing out:
 * heights, the screen and its width are stood in for. A column taller than
 * the screen gets the shift that brings its bottom into view, on a wide
 * screen only; changes are measured once a frame; and a page swapped in
 * place is measured anew on the events named.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { load } from './support/load.js';

const SHIFT = '--sugarcommerce-sticky-shift';

/** Takes the script's copy off the page again. */
let unload = () => {};
let media;
let frames;
let observers;

/**
 * Columns of the heights given, in the theme's sticky Columns block.
 *
 * @param {number[]} heights Each column's height.
 * @param {string}   [cls]   The Columns block's class.
 * @return {HTMLElement[]} The columns.
 */
function columns( heights, cls = 'sugarcommerce-sticky-columns' ) {
	document.body.innerHTML =
		`<div class="wp-block-columns ${ cls }">` +
		heights.map( () => '<div class="wp-block-column"></div>' ).join( '' ) +
		'</div>';

	return [ ...document.querySelectorAll( '.wp-block-column' ) ].map(
		( column, n ) => {
			Object.defineProperty( column, 'offsetHeight', {
				configurable: true,
				get: () => heights[ n ],
			} );
			column.style.top = '20px';
			return column;
		}
	);
}

/**
 * Run the script, with the settings given.
 *
 * @param {Object} [settings] StickyColumns::register()'s.
 */
function run( settings ) {
	window.sugarcommerceBlockTheme = { stickyColumns: settings };
	unload = load( 'sticky-columns' );
}

/**
 * The resize listeners the script put on the window.
 *
 * @return {Array} Each one's [ target, type ].
 */
const resizes = () =>
	unload.listeners.filter(
		( [ target, type ] ) => window === target && 'resize' === type
	);

beforeEach( () => {
	window.innerHeight = 800;
	media = {
		matches: true,
		listeners: [],
		addEventListener( type, fn ) {
			this.listeners.push( fn );
		},
	};
	window.matchMedia = vi.fn( () => media );
	frames = [];
	window.requestAnimationFrame = vi.fn( ( fn ) => frames.push( fn ) );
	observers = [];
	window.ResizeObserver = class {
		constructor( callback ) {
			this.callback = callback;
			this.watched = [];
			observers.push( this );
		}
		observe( el ) {
			this.watched.push( el );
		}
		disconnect() {
			this.watched = [];
		}
	};
} );

afterEach( () => {
	unload();
	vi.restoreAllMocks();
	delete window.matchMedia;
	delete window.ResizeObserver;
	delete window.sugarcommerceBlockTheme;
	document.body.innerHTML = '';
} );

describe( 'sticky-columns', () => {
	it( 'shifts a column taller than the screen by how much taller', () => {
		const [ tall, short ] = columns( [ 1000, 300 ] );
		run();

		// 800 high, 20px above and below when stuck: 760 of room.
		expect( tall.style.getPropertyValue( SHIFT ) ).toBe( '-240px' );
		expect( short.style.getPropertyValue( SHIFT ) ).toBe( '' );
	} );

	it( 'leaves the columns alone on a narrow screen', () => {
		media.matches = false;
		const [ tall ] = columns( [ 1000 ] );
		run();

		expect( tall.style.getPropertyValue( SHIFT ) ).toBe( '' );
		expect( window.matchMedia ).toHaveBeenCalledWith(
			'(min-width: 782px)'
		);
	} );

	it( 'takes its class, property and width from the settings', () => {
		const [ tall ] = columns( [ 900 ], 'my-columns' );
		run( {
			selector: '.my-columns',
			property: '--shift',
			minWidth: 1024,
		} );

		expect( tall.style.getPropertyValue( '--shift' ) ).toBe( '-140px' );
		expect( window.matchMedia ).toHaveBeenCalledWith(
			'(min-width: 1024px)'
		);
	} );

	it( 'measures again, once a frame, as the window or a column changes', () => {
		const heights = [ 1000 ];
		const [ column ] = columns( heights );
		run();

		heights[ 0 ] = 1200;
		window.dispatchEvent( new Event( 'resize' ) );
		observers[ 0 ].callback();
		media.listeners.forEach( ( fn ) => fn() );

		expect( frames ).toHaveLength( 1 );
		frames[ 0 ]();
		expect( column.style.getPropertyValue( SHIFT ) ).toBe( '-440px' );

		// The next change asks for a new frame.
		window.dispatchEvent( new Event( 'resize' ) );
		expect( frames ).toHaveLength( 2 );
	} );

	it( 'clears the shift once the screen narrows', () => {
		const [ tall ] = columns( [ 1000 ] );
		run();

		media.matches = false;
		media.listeners.forEach( ( fn ) => fn() );
		frames[ 0 ]();

		expect( tall.style.getPropertyValue( SHIFT ) ).toBe( '' );
	} );

	it( 'watches each column’s size', () => {
		const found = columns( [ 1000, 300 ] );
		run();

		expect( observers[ 0 ].watched ).toEqual( found );
	} );

	it( 'finds the new columns on a page swapped in place', () => {
		columns( [ 300 ] );
		run( { events: [ 'my-theme:swapped' ] } );

		const [ tall ] = columns( [ 1100 ] );
		document.dispatchEvent( new Event( 'my-theme:swapped' ) );

		expect( tall.style.getPropertyValue( SHIFT ) ).toBe( '-340px' );
		expect( observers[ 0 ].watched ).toEqual( [ tall ] );
	} );

	it( 'listens for resizing once, however often it looks again', () => {
		columns( [ 1000 ] );
		run( { events: [ 'my-theme:swapped' ] } );

		document.dispatchEvent( new Event( 'my-theme:swapped' ) );
		document.dispatchEvent( new Event( 'my-theme:swapped' ) );

		expect( resizes() ).toHaveLength( 1 );
		expect( media.listeners ).toHaveLength( 1 );
	} );

	it( 'does nothing on a page with no sticky columns', () => {
		document.body.innerHTML = '<p>None</p>';
		run();

		expect( resizes() ).toHaveLength( 0 );
		expect( media.listeners ).toHaveLength( 0 );
	} );

	it( 'measures without watching in a browser with no ResizeObserver', () => {
		delete window.ResizeObserver;
		const [ tall ] = columns( [ 1000 ] );
		run();

		expect( tall.style.getPropertyValue( SHIFT ) ).toBe( '-240px' );
	} );
} );
