<?php
/**
 * Light and dark: a switch for visitors, a preview and a site-wide mode in
 * the editor.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Theme_JSON_Resolver;

/**
 * For a theme whose palette uses CSS `light-dark()` and turns
 * `<html data-color-scheme="light|dark">` into `color-scheme`:
 *
 * - **The switch.** A Button block with the toggle style is drawn as one
 *   `<button class="sugarcommerce-color-scheme">` that cycles Auto, Light
 *   and Dark, its text kept as the accessible name, with an icon for each
 *   (`sugarcommerce-color-scheme__icon--auto` and so on; the theme styles
 *   which shows from `data-mode`). The choice is saved in the browser and
 *   applied by a script first in the head, before the page paints.
 * - **The site's mode.** Follow the device (the default), always light or
 *   always dark, saved in the site's Global Styles as
 *   `settings.custom.colorMode`. Fixed to one, the switch is not drawn and
 *   a visitor's old choice is not applied.
 * - **The editor.** A "Light and dark" item in the editor's Options menu
 *   and the Command Palette: a preview that is not saved, and the site's
 *   mode for those who can edit Styles.
 *
 * @since 1.0.0
 */
final class ColorScheme {

	/**
	 * The settings register() was given.
	 *
	 * @var array<string, mixed>
	 */
	private static array $args = [];

	/**
	 * Add the switch, the early script and the editor's controls.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string                $style       The Button block style that is the switch.
	 *                                              Default `scheme-toggle`.
	 *     @type string                $label       The style's name in the editor.
	 *     @type string                $storage_key Where the browser keeps a visitor's choice.
	 *                                              Default `sugarcommerce-color-scheme`.
	 *     @type array<string, string> $labels      The switch's words: `auto`, `light`, `dark`
	 *                                              (what each state says it does) and `name`
	 *                                              (its text when the block has none).
	 *     @type array<string, string> $icons       `auto`, `light` and `dark` markup, printed as
	 *                                              given.
	 *     @type bool                  $editor      The editor's preview and mode. Default true.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$args = $args + [
			'style'       => 'scheme-toggle',
			'label'       => '',
			'storage_key' => 'sugarcommerce-color-scheme',
			'labels'      => [],
			'icons'       => [],
			'editor'      => true,
		];

		add_action( 'init', [ self::class, 'register_style' ] );
		add_filter( 'render_block_core/button', [ self::class, 'render' ], 10, 2 );
		add_action( 'wp_head', [ self::class, 'early_script' ], 0 );

		if ( self::$args['editor'] ) {
			add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue_editor' ] );
		}
	}

	/**
	 * The mode the owner fixed the site to, or '' when it follows the device.
	 *
	 * @return string `light`, `dark` or ''.
	 * @since 1.0.0
	 */
	public static function mode(): string {
		$mode = wp_get_global_settings( [ 'custom', 'colorMode' ] );

		return in_array( $mode, [ 'light', 'dark' ], true ) ? $mode : '';
	}

	/**
	 * The switch's words, the given ones over the defaults.
	 *
	 * @return array{auto: string, light: string, dark: string, name: string}
	 * @since 1.0.0
	 */
	public static function labels(): array {
		return (array) self::$args['labels'] + [
			'auto'  => __( 'Colour scheme: auto, follows your device. Switch to light.', 'sugarcommerce' ),
			'light' => __( 'Colour scheme: light. Switch to dark.', 'sugarcommerce' ),
			'dark'  => __( 'Colour scheme: dark. Switch to auto.', 'sugarcommerce' ),
			'name'  => __( 'Colour scheme', 'sugarcommerce' ),
		];
	}

	/**
	 * The switch's icons, the given ones over the defaults: a half-filled
	 * circle, a sun and a moon, in the text's colour.
	 *
	 * @return array{auto: string, light: string, dark: string}
	 * @since 1.0.0
	 */
	public static function icons(): array {
		$class = 'sugarcommerce-color-scheme__icon sugarcommerce-color-scheme__icon--';

		return (array) self::$args['icons'] + [
			'auto'  => '<svg class="' . $class . 'auto" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M12 4a8 8 0 0 1 0 16Z" fill="currentColor"/></svg>',
			'light' => '<svg class="' . $class . 'light" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.5 12h-2M21.5 12h-2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/></svg>',
			'dark'  => '<svg class="' . $class . 'dark" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10Z"/></svg>',
		];
	}

	/**
	 * Register the Button block style and the switch's script.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register_style(): void {
		register_block_style(
			'core/button',
			[
				'name'  => (string) self::$args['style'],
				'label' => '' !== self::$args['label'] ? (string) self::$args['label'] : __( 'Light/dark', 'sugarcommerce' ),
			]
		);

		Scripts::register( 'color-scheme' );
	}

	/**
	 * Draw a Button with the toggle style as the switch; nothing when the
	 * site is fixed to light or dark.
	 *
	 * @param string               $content The block's output.
	 * @param array<string, mixed> $block   The parsed block.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function render( $content, $block ) {
		if ( ! is_array( $block ) || ! Blocks::has_class( $block, 'is-style-' . self::$args['style'] ) ) {
			return $content;
		}

		if ( '' !== self::mode() ) {
			return '';
		}

		$labels = self::labels();
		$text   = trim( wp_strip_all_tags( (string) $content ) );

		if ( '' === $text ) {
			$text = $labels['name'];
		}

		$wrapper = preg_match( '#^\s*(<div\b[^>]*>)#', (string) $content, $match ) ? $match[1] : '<div class="wp-block-button is-style-' . esc_attr( self::$args['style'] ) . '">';
		$states  = [
			'auto'  => $labels['auto'],
			'light' => $labels['light'],
			'dark'  => $labels['dark'],
		];

		wp_enqueue_script( Scripts::handle( 'color-scheme' ) );

		return sprintf(
			'%1$s<button type="button" class="wp-block-button__link sugarcommerce-color-scheme" data-mode="auto" data-key="%6$s" aria-label="%2$s" data-labels="%3$s">%4$s<span class="screen-reader-text">%5$s</span></button></div>',
			$wrapper,
			esc_attr( $states['auto'] ),
			esc_attr( (string) wp_json_encode( $states ) ),
			implode( '', self::icons() ),
			esc_html( $text ),
			esc_attr( (string) self::$args['storage_key'] )
		);
	}

	/**
	 * Apply a visitor's saved choice before the page paints, as
	 * `data-color-scheme` on `<html>`. Not printed while the site is fixed
	 * to one mode.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function early_script(): void {
		if ( '' !== self::mode() ) {
			return;
		}

		wp_print_inline_script_tag(
			sprintf(
				"(function(){try{var m=localStorage.getItem(%s);if(m==='light'||m==='dark'){document.documentElement.setAttribute('data-color-scheme',m);}}catch(e){}})();",
				str_replace( '"', "'", (string) wp_json_encode( (string) self::$args['storage_key'] ) )
			)
		);
	}

	/**
	 * The editor's "Light and dark" dialog and commands, with their words.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue_editor(): void {
		$handle = Scripts::register( 'color-scheme-editor', [ 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-commands' ], true );

		Scripts::settings(
			$handle,
			'colorScheme',
			[
				'globalStylesId' => (int) WP_Theme_JSON_Resolver::get_user_global_styles_post_id(),
				'canEditStyles'  => current_user_can( 'edit_theme_options' ),
				'words'          => [
					'title'         => __( 'Light and dark', 'sugarcommerce' ),
					'preview'       => __( 'Preview in the editor', 'sugarcommerce' ),
					'previewHelp'   => __( 'Only changes what you see while editing. Not saved.', 'sugarcommerce' ),
					'device'        => __( 'Follow device', 'sugarcommerce' ),
					'light'         => __( 'Light', 'sugarcommerce' ),
					'dark'          => __( 'Dark', 'sugarcommerce' ),
					'mode'          => __( 'Colour mode for the site', 'sugarcommerce' ),
					'modeHelp'      => __( 'Saved with your Styles when you press Save. Always light or Always dark hides the light and dark switch for visitors.', 'sugarcommerce' ),
					'modeDevice'    => __( 'Follow device (default)', 'sugarcommerce' ),
					'modeLight'     => __( 'Always light', 'sugarcommerce' ),
					'modeDark'      => __( 'Always dark', 'sugarcommerce' ),
					'commandDevice' => __( 'Preview: follow device (light or dark)', 'sugarcommerce' ),
					'commandLight'  => __( 'Preview light mode', 'sugarcommerce' ),
					'commandDark'   => __( 'Preview dark mode', 'sugarcommerce' ),
					'commandOpen'   => __( 'Light and dark settings', 'sugarcommerce' ),
				],
			]
		);

		wp_enqueue_script( $handle );
	}
}
