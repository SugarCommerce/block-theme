<?php
/**
 * A block theme's stylesheets, each loaded only where it is needed.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

/**
 * Loads a theme's built CSS from one folder (assets/css by default):
 *
 * - the base stylesheet, on every page;
 * - a template's own stylesheet (`templates/<name>.css`), only where its
 *   condition holds;
 * - a block's own stylesheet (`blocks/<namespace>/<block>.css`), which
 *   WordPress prints only on a page that shows the block, inline when
 *   small, and which is moved after the base so it can build on it;
 * - in the editor, every file expanded in the same order, then the
 *   editor's own adjustments.
 *
 * The front end loads `<name>.min.css` unless SCRIPT_DEBUG is on.
 *
 * @since 1.0.0
 */
final class Styles {

	/**
	 * The settings register() was given.
	 *
	 * @var array{handle: string, dir: string, base: string, templates: array<string, callable>, blocks: string, editor: string, minified: bool}
	 */
	private static array $args = [
		'handle'    => '',
		'dir'       => 'assets/css',
		'base'      => '',
		'templates' => [],
		'blocks'    => 'blocks',
		'editor'    => 'editor',
		'minified'  => true,
	];

	/**
	 * The blocks' files, found once a request.
	 *
	 * @var array<string, string>|null
	 */
	private static ?array $block_files = null;

	/**
	 * Load the theme's stylesheets.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string                  $handle    The handle of the base, and the start of the
	 *                                              others'. Default the theme's folder name.
	 *     @type string                  $dir       The folder, in the theme. Default `assets/css`.
	 *     @type string                  $base      The base file, without `.css`; '' for none.
	 *                                              Default the handle.
	 *     @type array<string, callable> $templates File in `templates/` => when it loads.
	 *     @type string                  $blocks    The folder of block styles; '' for none.
	 *                                              Default `blocks`.
	 *     @type string                  $editor    The editor's own file, loaded last there;
	 *                                              '' for none. Default `editor`.
	 *     @type bool                    $minified  Load `.min.css` on the front end unless
	 *                                              SCRIPT_DEBUG is on. Default true.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		$handle = (string) ( $args['handle'] ?? get_stylesheet() );

		self::$args        = [
			'handle'    => $handle,
			'dir'       => trim( (string) ( $args['dir'] ?? 'assets/css' ), '/' ),
			'base'      => (string) ( $args['base'] ?? $handle ),
			'templates' => array_filter( (array) ( $args['templates'] ?? [] ), 'is_callable' ),
			'blocks'    => trim( (string) ( $args['blocks'] ?? 'blocks' ), '/' ),
			'editor'    => (string) ( $args['editor'] ?? 'editor' ),
			'minified'  => (bool) ( $args['minified'] ?? true ),
		];
		self::$block_files = null;

		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue' ] );
		add_action( 'init', [ self::class, 'enqueue_block_styles' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'print_block_styles_last' ], 100 );
		add_action( 'after_setup_theme', [ self::class, 'editor_styles' ] );
	}

	/**
	 * Whether a singular page shows comments: they are open, or there are
	 * some. A condition for a comments stylesheet.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function has_comments(): bool {
		$id = get_queried_object_id();

		return is_singular() && ( comments_open( $id ) || get_comments_number( $id ) > 0 );
	}

	/**
	 * The suffix of the files the front end loads.
	 *
	 * @return string `.min`, or '' with SCRIPT_DEBUG on or minifying off.
	 * @since 1.0.0
	 */
	public static function suffix(): string {
		return self::$args['minified'] && ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '.min' : '';
	}

	/**
	 * The base stylesheet, then the current template's own.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue(): void {
		if ( '' !== self::$args['base'] ) {
			self::enqueue_file( self::$args['handle'], self::$args['base'] );
		}

		foreach ( self::$args['templates'] as $template => $needed ) {
			if ( $needed() ) {
				self::enqueue_file( self::$args['handle'] . '-template-' . $template, 'templates/' . $template );
			}
		}
	}

	/**
	 * Enqueue one file, with its path, so WordPress can print a small one
	 * inline instead of making a request for it.
	 *
	 * @param string $handle The handle.
	 * @param string $file   The file inside the folder, without `.css`.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue_file( string $handle, string $file ): void {
		$relative = self::$args['dir'] . '/' . $file . self::suffix() . '.css';
		$path     = get_theme_file_path( $relative );

		wp_enqueue_style( $handle, get_theme_file_uri( $relative ), [], self::version( $path ) );
		wp_style_add_data( $handle, 'path', $path );
	}

	/**
	 * The blocks with styles of their own, from the files in the blocks
	 * folder, one folder a namespace: `core/table.css` is core/table.
	 *
	 * @return array<string, string> Block name => file, inside the blocks folder, without `.css`.
	 * @since 1.0.0
	 */
	public static function block_files(): array {
		if ( null !== self::$block_files ) {
			return self::$block_files;
		}

		self::$block_files = [];

		if ( '' === self::$args['blocks'] ) {
			return self::$block_files;
		}

		foreach ( (array) glob( get_theme_file_path( self::$args['dir'] . '/' . self::$args['blocks'] . '/*/*.css' ) ) as $path ) {
			$name = basename( (string) $path, '.css' );

			if ( str_ends_with( $name, '.min' ) ) {
				continue;
			}

			$file                       = basename( dirname( (string) $path ) ) . '/' . $name;
			self::$block_files[ $file ] = $file;
		}

		return self::$block_files;
	}

	/**
	 * A block stylesheet's handle: `<handle>-core-table` for core/table.css.
	 *
	 * @param string $file A file from block_files().
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function block_handle( string $file ): string {
		return self::$args['handle'] . '-' . str_replace( '/', '-', $file );
	}

	/**
	 * Ask WordPress to load each block's stylesheet where the block shows.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function enqueue_block_styles(): void {
		foreach ( self::block_files() as $block => $file ) {
			$relative = self::$args['dir'] . '/' . self::$args['blocks'] . '/' . $file . self::suffix() . '.css';
			$path     = get_theme_file_path( $relative );

			wp_enqueue_block_style(
				$block,
				[
					'handle' => self::block_handle( $file ),
					'src'    => get_theme_file_uri( $relative ),
					'path'   => $path,
					'ver'    => self::version( $path ),
				]
			);
		}
	}

	/**
	 * Print the blocks' stylesheets after the base. A block theme draws its
	 * blocks, queueing their styles, before the base is queued.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function print_block_styles_last(): void {
		foreach ( self::block_files() as $file ) {
			$handle = self::block_handle( $file );

			if ( wp_style_is( $handle, 'enqueued' ) ) {
				wp_dequeue_style( $handle );
				wp_enqueue_style( $handle );
			}
		}
	}

	/**
	 * The editor's styles: every file, expanded, in the front end's order
	 * (base, blocks, templates), then the editor's own.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function editor_styles(): void {
		$dir   = self::$args['dir'];
		$files = '' !== self::$args['base'] ? [ $dir . '/' . self::$args['base'] . '.css' ] : [];

		foreach ( self::block_files() as $file ) {
			$files[] = $dir . '/' . self::$args['blocks'] . '/' . $file . '.css';
		}

		foreach ( array_keys( self::$args['templates'] ) as $template ) {
			$files[] = $dir . '/templates/' . $template . '.css';
		}

		if ( '' !== self::$args['editor'] ) {
			$files[] = $dir . '/' . self::$args['editor'] . '.css';
		}

		add_editor_style( $files );
	}

	/**
	 * A file's version: when it last changed, or the theme's version.
	 *
	 * @param string $path The file.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	private static function version( string $path ): string {
		return file_exists( $path ) ? (string) filemtime( $path ) : (string) wp_get_theme()->get( 'Version' );
	}
}
