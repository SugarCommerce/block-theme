/**
 * assets/js/color-scheme-editor.js in a jsdom page, with WordPress's editor
 * packages stood in for: the preview put on every editor frame, kept for the
 * tab and put back when a frame is drawn again; the site's colour mode
 * written into the Global Styles being edited; and the Options menu item,
 * its dialog and the Command Palette's commands.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { load, tick } from './support/load.js';

const KEY = 'sugarcommerce-editor-preview-scheme';
const STYLES = 42;

/** Takes the script's copy off the page again. */
let unload = () => {};
let wp;
let record;
let open;

/**
 * WordPress's editor packages, as far as the script uses them. A
 * component's state is `open`: the dialog shows while it is true.
 *
 * @return {Object} window.wp.
 */
function packages() {
	const core = {
		getEditedEntityRecord: vi.fn( () => record ),
	};

	return {
		plugins: { registerPlugin: vi.fn() },
		editor: { PluginMoreMenuItem: 'PluginMoreMenuItem' },
		components: { Modal: 'Modal', RadioControl: 'RadioControl' },
		element: {
			createElement: ( type, props, ...children ) => ( {
				type,
				props: { ...props, children },
			} ),
			Fragment: 'Fragment',
			useState: ( initial ) => [
				false === initial ? open : initial,
				vi.fn(),
			],
		},
		data: {
			select: () => core,
			dispatch: vi.fn( () => ( {
				editEntityRecord: vi.fn(),
				registerCommand: vi.fn(),
			} ) ),
			resolveSelect: () => ( {
				getEntityRecord: () => Promise.resolve( record ),
			} ),
			useSelect: ( selector ) => selector( () => core ),
		},
		commands: { store: 'core/commands' },
	};
}

/**
 * Run the script, with the settings ColorScheme::enqueue_editor() gives.
 *
 * @param {Object} [settings] Changes to them.
 */
function run( settings = {} ) {
	window.sugarcommerceBlockTheme = {
		colorScheme: {
			globalStylesId: STYLES,
			canEditStyles: true,
			words: { title: 'Light and dark', preview: 'Preview' },
			...settings,
		},
	};
	unload = load( 'color-scheme-editor' );
}

/**
 * An editor frame on the page.
 *
 * @return {HTMLIFrameElement} The frame.
 */
function frame() {
	const el = document.createElement( 'iframe' );
	document.body.append( el );
	return el;
}

/**
 * The scheme a frame shows.
 *
 * @param {HTMLIFrameElement} el The frame.
 * @return {string|null} Its `data-color-scheme`.
 */
const shown = ( el ) =>
	el.contentDocument.documentElement.getAttribute( 'data-color-scheme' );

/**
 * The commands the script registered, by name.
 *
 * @return {Object<string, Object>} Each command.
 */
function commands() {
	const found = {};
	wp.data.dispatch.mock.results.forEach( ( { value } ) =>
		value.registerCommand.mock.calls.forEach( ( [ command ] ) => {
			found[ command.name ] = command;
		} )
	);
	return found;
}

/**
 * The elements in a tree, depth first.
 *
 * @param {Object} node A tree from createElement.
 * @return {Object[]} Every element in it.
 */
function flatten( node ) {
	if ( ! node || 'object' !== typeof node ) {
		return [];
	}
	return [ node, ...( node.props.children || [] ).flatMap( flatten ) ];
}

/**
 * The dialog, drawn open.
 *
 * @return {Object[]} Its radio controls.
 */
function dialog() {
	open = true;
	const { render } = wp.plugins.registerPlugin.mock.calls[ 0 ][ 1 ];
	const tree = render();
	const Dialog = flatten( tree ).find(
		( node ) => 'function' === typeof node.type
	);
	return flatten( Dialog.type( Dialog.props ) ).filter(
		( node ) => 'RadioControl' === node.type
	);
}

beforeEach( () => {
	open = false;
	record = { settings: { color: { palette: [] }, custom: { gap: '1rem' } } };
	wp = packages();
	window.wp = wp;
	sessionStorage.clear();
} );

afterEach( () => {
	unload();
	vi.restoreAllMocks();
	delete window.wp;
	delete window.sugarcommerceBlockTheme;
	document.body.innerHTML = '';
} );

describe( 'without the editor', () => {
	it( 'does nothing where the editor’s packages are not loaded', () => {
		window.wp = { plugins: wp.plugins };
		run();

		expect( wp.plugins.registerPlugin ).not.toHaveBeenCalled();
	} );
} );

describe( 'the preview', () => {
	it( 'puts the one kept for this tab on every frame', () => {
		sessionStorage.setItem( KEY, 'dark' );
		const el = frame();
		run();

		expect( shown( el ) ).toBe( 'dark' );
	} );

	it( 'ignores a kept value it does not know', () => {
		sessionStorage.setItem( KEY, 'sepia' );
		const el = frame();
		run();

		expect( shown( el ) ).toBe( null );
	} );

	it( 'is chosen from the Command Palette, kept, and taken off again', () => {
		const el = frame();
		run();
		const close = vi.fn();

		commands()[ 'sugarcommerce/preview-light' ].callback( { close } );

		expect( shown( el ) ).toBe( 'light' );
		expect( sessionStorage.getItem( KEY ) ).toBe( 'light' );
		expect( close ).toHaveBeenCalled();

		commands()[ 'sugarcommerce/preview-device' ].callback();

		expect( shown( el ) ).toBe( null );
		expect( sessionStorage.getItem( KEY ) ).toBe( null );
	} );

	it( 'reaches a frame the editor adds later', async () => {
		sessionStorage.setItem( KEY, 'light' );
		run();

		const el = frame();
		await tick();
		expect( shown( el ) ).toBe( 'light' );

		const wrapper = document.createElement( 'div' );
		wrapper.innerHTML = '<iframe></iframe>';
		document.body.append( wrapper );
		await tick();
		expect( shown( wrapper.firstChild ) ).toBe( 'light' );
	} );

	it( 'is put back when a frame is drawn again', () => {
		sessionStorage.setItem( KEY, 'dark' );
		const el = frame();
		run();

		el.contentDocument.documentElement.removeAttribute(
			'data-color-scheme'
		);
		el.dispatchEvent( new Event( 'load' ) );

		expect( shown( el ) ).toBe( 'dark' );
	} );

	it( 'still shows when the tab’s storage refuses', () => {
		vi.spyOn( Storage.prototype, 'getItem' ).mockImplementation( () => {
			throw new Error( 'SecurityError' );
		} );
		vi.spyOn( Storage.prototype, 'setItem' ).mockImplementation( () => {
			throw new Error( 'SecurityError' );
		} );
		const el = frame();
		run();

		expect( shown( el ) ).toBe( null );

		commands()[ 'sugarcommerce/preview-dark' ].callback();

		expect( shown( el ) ).toBe( 'dark' );
	} );

	it( 'skips a frame it may not reach', () => {
		const el = frame();
		Object.defineProperty( el, 'contentDocument', {
			get() {
				throw new Error( 'SecurityError' );
			},
		} );

		expect( () => run() ).not.toThrow();
	} );

	it( 'is chosen in the dialog', () => {
		const el = frame();
		run();

		const [ preview ] = dialog();
		preview.props.onChange( 'dark' );

		expect( shown( el ) ).toBe( 'dark' );
	} );
} );

describe( 'the colour mode', () => {
	it( 'shows the one in the Styles being edited', () => {
		record.settings.custom.colorMode = 'light';
		run();

		const [ , mode ] = dialog();

		expect( mode.props.selected ).toBe( 'light' );
	} );

	it( 'is written into the Styles, keeping the rest of them', async () => {
		run();
		const [ , mode ] = dialog();

		mode.props.onChange( 'dark' );
		await tick();

		const edit =
			wp.data.dispatch.mock.results.at( -1 ).value.editEntityRecord;
		expect( edit ).toHaveBeenCalledWith( 'root', 'globalStyles', STYLES, {
			settings: {
				color: { palette: [] },
				custom: { gap: '1rem', colorMode: 'dark' },
			},
		} );
	} );

	it( 'is taken out of the Styles to follow the device', async () => {
		record.settings.custom.colorMode = 'dark';
		run();
		const [ , mode ] = dialog();

		mode.props.onChange( '' );
		await tick();

		const edit =
			wp.data.dispatch.mock.results.at( -1 ).value.editEntityRecord;
		expect( edit.mock.calls[ 0 ][ 3 ].settings.custom ).toEqual( {
			gap: '1rem',
		} );
	} );

	it( 'is not offered to someone who cannot edit the Styles', () => {
		run( { canEditStyles: false } );

		expect( dialog() ).toHaveLength( 1 );
	} );
} );

describe( 'the Options menu and the Command Palette', () => {
	it( 'adds the menu item, and the commands', () => {
		run();

		expect( wp.plugins.registerPlugin ).toHaveBeenCalledWith(
			'sugarcommerce-light-and-dark',
			expect.objectContaining( { render: expect.any( Function ) } )
		);
		expect( Object.keys( commands() ) ).toEqual( [
			'sugarcommerce/preview-device',
			'sugarcommerce/preview-light',
			'sugarcommerce/preview-dark',
			'sugarcommerce/light-and-dark',
		] );
	} );

	it( 'opens the dialog from the menu item and the palette', () => {
		const setOpen = vi.fn();
		wp.element.useState = () => [ false, setOpen ];
		run();

		// Not drawn yet: the palette's command has nothing to open.
		expect( () =>
			commands()[ 'sugarcommerce/light-and-dark' ].callback()
		).not.toThrow();

		const { render } = wp.plugins.registerPlugin.mock.calls[ 0 ][ 1 ];
		const item = flatten( render() ).find(
			( node ) => 'PluginMoreMenuItem' === node.type
		);

		item.props.onClick();
		commands()[ 'sugarcommerce/light-and-dark' ].callback();

		expect( setOpen ).toHaveBeenCalledTimes( 2 );
		expect( setOpen ).toHaveBeenCalledWith( true );
	} );

	it( 'registers no commands where the palette is missing', () => {
		delete wp.commands;
		run();

		expect( commands() ).toEqual( {} );
	} );
} );
