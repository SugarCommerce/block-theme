/**
 * Light and dark in the editor.
 *
 * - Preview: Follow device, Light or Dark. Sets `data-color-scheme` on the
 *   <html> of the editor's frames (the canvas, block and style previews),
 *   which the theme's CSS turns into `color-scheme`, as the visitor toggle
 *   does on the site. Not saved: kept for this browser tab only, and put
 *   back whenever a frame is drawn again (a template opened, the device
 *   preview changed).
 * - Colour mode: Follow device (the default), Always light or Always dark,
 *   for the whole site. Written to the site's Global Styles as
 *   `settings.custom.colorMode`, so the canvas shows it at once and Save
 *   keeps it with the rest of the Styles. Always light or dark hides the
 *   visitors' switch on the site (ColorScheme::render()).
 *
 * Both are in the editor's Options menu ("Light and dark") and the Command
 * Palette. Public APIs only: wp.plugins, wp.editor's PluginMoreMenuItem,
 * wp.commands, and core-data's entity records.
 *
 * The words and the Global Styles record come from ColorScheme::enqueue_editor().
 *
 * @package SugarCommerce\BlockTheme
 * @since 1.0.0
 */
( function ( wp, config ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.editor || ! wp.element || ! wp.components || ! wp.data ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var words = ( config && config.words ) || {};
	var KEY = 'sugarcommerce-editor-preview-scheme';
	var stylesId = config && config.globalStylesId ? config.globalStylesId : 0;
	var canEditStyles = !! ( config && config.canEditStyles && stylesId );

	/* ---- Preview: not saved. ---------------------------------------- */

	/**
	 * The preview kept for this tab.
	 *
	 * @return {string} `light`, `dark`, or '' to follow the device.
	 */
	function getPreview() {
		try {
			var value = window.sessionStorage.getItem( KEY );
			return 'light' === value || 'dark' === value ? value : '';
		} catch ( e ) {
			return '';
		}
	}

	var preview = getPreview();

	/**
	 * Put the preview on one frame's <html>, or take it off.
	 *
	 * @param {HTMLIFrameElement} frame An editor frame.
	 */
	function applyTo( frame ) {
		var doc;

		try {
			doc = frame.contentDocument;
		} catch ( e ) {
			return;
		}

		if ( ! doc || ! doc.documentElement ) {
			return;
		}

		if ( preview ) {
			doc.documentElement.setAttribute( 'data-color-scheme', preview );
		} else {
			doc.documentElement.removeAttribute( 'data-color-scheme' );
		}
	}

	var watched = new WeakSet();

	/**
	 * Apply the preview to a frame now and each time it loads again.
	 *
	 * @param {HTMLIFrameElement} frame An editor frame.
	 */
	function watch( frame ) {
		if ( ! watched.has( frame ) ) {
			watched.add( frame );
			frame.addEventListener( 'load', function () {
				applyTo( frame );
			} );
		}

		applyTo( frame );
	}

	/**
	 * Apply the preview to every frame on the page.
	 */
	function applyAll() {
		document.querySelectorAll( 'iframe' ).forEach( watch );
	}

	/**
	 * Choose the preview, keep it for this tab and show it in every frame.
	 *
	 * @param {string} value `light`, `dark`, or '' to follow the device.
	 */
	function setPreview( value ) {
		preview = 'light' === value || 'dark' === value ? value : '';

		try {
			if ( preview ) {
				window.sessionStorage.setItem( KEY, preview );
			} else {
				window.sessionStorage.removeItem( KEY );
			}
		} catch ( e ) {}

		applyAll();
	}

	// Frames come and go as the editor draws: watch for new ones.
	new window.MutationObserver( function ( records ) {
		records.forEach( function ( record ) {
			record.addedNodes.forEach( function ( node ) {
				if ( 1 !== node.nodeType ) {
					return;
				}
				if ( 'IFRAME' === node.tagName ) {
					watch( node );
				} else if ( node.querySelectorAll ) {
					node.querySelectorAll( 'iframe' ).forEach( watch );
				}
			} );
		} );
	} ).observe( document.documentElement, { childList: true, subtree: true } );

	applyAll();

	/* ---- Colour mode: saved with the Styles. ------------------------- */

	/**
	 * The site's colour mode in Global Styles, as edited so far.
	 *
	 * @param {Function} select The data registry's select().
	 * @return {string} `light`, `dark`, or '' to follow the device.
	 */
	function currentMode( select ) {
		var record = stylesId ? select( 'core' ).getEditedEntityRecord( 'root', 'globalStyles', stylesId ) : null;
		var mode = record && record.settings && record.settings.custom ? record.settings.custom.colorMode : '';

		return 'light' === mode || 'dark' === mode ? mode : '';
	}

	/**
	 * Write the site's colour mode into the Global Styles being edited,
	 * for Save to keep. Does nothing for a user who can't edit Styles.
	 *
	 * @param {string} value `light`, `dark`, or '' to follow the device.
	 */
	function setMode( value ) {
		if ( ! canEditStyles ) {
			return;
		}

		var apply = function () {
			var record = wp.data.select( 'core' ).getEditedEntityRecord( 'root', 'globalStyles', stylesId ) || {};
			var settings = Object.assign( {}, record.settings || {} );
			var custom = Object.assign( {}, settings.custom || {} );

			if ( 'light' === value || 'dark' === value ) {
				custom.colorMode = value;
			} else {
				delete custom.colorMode;
			}

			settings.custom = custom;
			wp.data.dispatch( 'core' ).editEntityRecord( 'root', 'globalStyles', stylesId, { settings: settings } );
		};

		// The record may not be loaded yet in the post editor.
		wp.data.resolveSelect( 'core' ).getEntityRecord( 'root', 'globalStyles', stylesId ).then( apply, apply );
	}

	/* ---- The dialog in the Options menu. ------------------------------ */

	/**
	 * The "Light and dark" dialog: the preview, and the site's colour mode
	 * for those who can edit Styles.
	 *
	 * @param {Object}   props         The component's props.
	 * @param {Function} props.onClose Closes the dialog.
	 * @return {Element} The dialog.
	 */
	function Dialog( props ) {
		var state = useState( preview );
		var shown = state[ 0 ];
		var setShown = state[ 1 ];
		var mode = wp.data.useSelect( currentMode, [] );

		return el(
			wp.components.Modal,
			{
				title: words.title,
				onRequestClose: props.onClose,
				size: 'small',
			},
			el( wp.components.RadioControl, {
				label: words.preview,
				help: words.previewHelp,
				selected: shown,
				options: [
					{ label: words.device, value: '' },
					{ label: words.light, value: 'light' },
					{ label: words.dark, value: 'dark' },
				],
				onChange: function ( value ) {
					setPreview( value );
					setShown( value );
				},
			} ),
			canEditStyles &&
				el(
					'div',
					{ style: { marginTop: '24px' } },
					el( wp.components.RadioControl, {
						label: words.mode,
						help: words.modeHelp,
						selected: mode,
						options: [
							{ label: words.modeDevice, value: '' },
							{ label: words.modeLight, value: 'light' },
							{ label: words.modeDark, value: 'dark' },
						],
						onChange: setMode,
					} )
				)
		);
	}

	var openDialog = null;

	/**
	 * The Options menu's "Light and dark" item and the dialog it opens;
	 * also lends the Command Palette a way to open it.
	 *
	 * @return {Element} The menu item, and the dialog while open.
	 */
	function LightAndDark() {
		var state = useState( false );
		var isOpen = state[ 0 ];
		var setOpen = state[ 1 ];

		openDialog = function () {
			setOpen( true );
		};

		return el(
			Fragment,
			null,
			el(
				wp.editor.PluginMoreMenuItem,
				{
					onClick: function () {
						setOpen( true );
					},
				},
				words.title
			),
			isOpen &&
				el( Dialog, {
					onClose: function () {
						setOpen( false );
					},
				} )
		);
	}

	wp.plugins.registerPlugin( 'sugarcommerce-light-and-dark', { render: LightAndDark } );

	/* ---- The Command Palette. ------------------------------------------ */

	if ( wp.commands && wp.commands.store ) {
		var commands = [
			{ name: 'sugarcommerce/preview-device', label: words.commandDevice, run: function () { setPreview( '' ); } },
			{ name: 'sugarcommerce/preview-light', label: words.commandLight, run: function () { setPreview( 'light' ); } },
			{ name: 'sugarcommerce/preview-dark', label: words.commandDark, run: function () { setPreview( 'dark' ); } },
			{ name: 'sugarcommerce/light-and-dark', label: words.commandOpen, run: function () { if ( openDialog ) { openDialog(); } } },
		];

		commands.forEach( function ( command ) {
			wp.data.dispatch( wp.commands.store ).registerCommand( {
				name: command.name,
				label: command.label,
				callback: function ( args ) {
					command.run();
					if ( args && args.close ) {
						args.close();
					}
				},
			} );
		} );
	}
} )( window.wp, ( window.sugarcommerceBlockTheme || {} ).colorScheme );
