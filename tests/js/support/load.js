/**
 * Runs one of assets/js's plain scripts in the test's page, as a <script>
 * tag would, and gives back a way to take it off again: the listeners it
 * added to the window and the document, and the observers it started, so
 * the next test's copy is the only one there.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { vi } from 'vitest';

/**
 * Run a script and keep what it hooks up.
 *
 * @param {string} name The file's name in assets/js, without `.js`.
 * @return {Function} Removes its listeners and stops its observers; its
 *                    `listeners` are the [ target, type ] it added so far.
 */
export function load( name ) {
	const source = readFileSync(
		resolve( __dirname, `../../../assets/js/${ name }.js` ),
		'utf8'
	);
	const listeners = [];
	const observers = [];
	const Observer = window.MutationObserver;

	// The window has its own addEventListener in jsdom, so each is spied.
	const spies = [ window, document ].map( ( target ) => {
		const add = target.addEventListener;

		return vi
			.spyOn( target, 'addEventListener' )
			.mockImplementation( ( type, fn, options ) => {
				listeners.push( [ target, type, fn, options ] );
				return add.call( target, type, fn, options );
			} );
	} );

	window.MutationObserver = class extends Observer {
		constructor( callback ) {
			super( callback );
			observers.push( this );
		}
	};

	try {
		new Function( source )();
	} finally {
		window.MutationObserver = Observer;
	}

	const unload = () => {
		spies.forEach( ( spy ) => spy.mockRestore() );
		listeners.forEach( ( [ target, type, fn, options ] ) =>
			target.removeEventListener( type, fn, options )
		);
		observers.forEach( ( observer ) => observer.disconnect() );
	};
	unload.listeners = listeners;

	return unload;
}

/**
 * Let queued observers and promises run.
 *
 * @return {Promise<void>} Settled once they have.
 */
export const tick = () => new Promise( ( done ) => setTimeout( done, 0 ) );
