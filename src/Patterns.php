<?php
/**
 * Patterns, pattern categories and block styles.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * WordPress registers a theme's `patterns/` folder itself. A theme with
 * patterns that need a plugin (its blocks, bindings or post types) keeps
 * them in a folder of their own, registered only while the plugin is
 * there: folder() reads it, recursively, with the same file headers as
 * `patterns/`, and keeps what it read for the theme's version (read afresh
 * in development mode `theme`). categories() and block_styles() register
 * lists of either from one array.
 *
 * @since 1.0.0
 */
final class Patterns {

	/**
	 * The headers a pattern file is read for, by key.
	 *
	 * @since 1.0.0
	 */
	public const array HEADERS = [
		'title'         => 'Title',
		'slug'          => 'Slug',
		'description'   => 'Description',
		'viewportWidth' => 'Viewport Width',
		'inserter'      => 'Inserter',
		'categories'    => 'Categories',
		'keywords'      => 'Keywords',
		'blockTypes'    => 'Block Types',
		'postTypes'     => 'Post Types',
		'templateTypes' => 'Template Types',
	];

	/**
	 * The transient a folder's headers are kept in starts with this.
	 *
	 * @since 1.0.0
	 */
	public const string CACHE_PREFIX = 'sugarcommerce_patterns_';

	/**
	 * Register pattern categories on `init`.
	 *
	 * @param array<string, array{label: string, description?: string}>|callable $categories Name => its label and
	 *                                                                                       description, or a callable
	 *                                                                                       returning them on `init`
	 *                                                                                       (when translations load).
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function categories( array|callable $categories ): void {
		add_action(
			'init',
			static function () use ( $categories ): void {
				foreach ( self::resolve( $categories ) as $name => $args ) {
					register_block_pattern_category( (string) $name, $args );
				}
			}
		);
	}

	/**
	 * Register block styles on `init`.
	 *
	 * @param array<string, array<string, string>>|callable $styles Block => [ style name => label ], or a
	 *                                                              callable returning them on `init`.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function block_styles( array|callable $styles ): void {
		add_action(
			'init',
			static function () use ( $styles ): void {
				foreach ( self::resolve( $styles ) as $block => $names ) {
					foreach ( (array) $names as $name => $label ) {
						register_block_style(
							(string) $block,
							[
								'name'  => (string) $name,
								'label' => (string) $label,
							]
						);
					}
				}
			}
		);
	}

	/**
	 * A list, or what a callable returns.
	 *
	 * @param mixed $items An array, or a callable returning one.
	 *
	 * @return array<string, mixed>
	 * @since 1.0.0
	 */
	private static function resolve( mixed $items ): array {
		return (array) ( is_callable( $items ) ? $items() : $items );
	}

	/**
	 * Register a folder of patterns, and the categories they use, when a
	 * condition holds.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string                                $folder      The folder, in the theme. Required.
	 *     @type string|callable                       $when        A block that must be registered
	 *                                                              (`sugarcart/product`), or a callable.
	 *                                                              Default always.
	 *     @type array|callable                        $categories  Categories to register with them,
	 *                                                              or a callable returning them.
	 *     @type string                                $text_domain The domain their titles and
	 *                                                              descriptions are translated in.
	 *                                                              Default the theme's.
	 *     @type int                                   $priority    The `init` priority: after the
	 *                                                              plugin's blocks. Default 20.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function folder( array $args ): void {
		$folder = trim( (string) ( $args['folder'] ?? '' ), '/' );

		if ( '' === $folder ) {
			return;
		}

		$when       = $args['when'] ?? null;
		$categories = $args['categories'] ?? [];
		$domain     = isset( $args['text_domain'] ) ? (string) $args['text_domain'] : '';

		add_action(
			'init',
			static function () use ( $folder, $when, $categories, $domain ): void {
				if ( is_string( $when ) && '' !== $when && ! Blocks::exists( $when ) ) {
					return;
				}

				if ( is_callable( $when ) && ! $when() ) {
					return;
				}

				foreach ( self::resolve( $categories ) as $name => $category ) {
					register_block_pattern_category( (string) $name, $category );
				}

				self::register_folder( $folder, '' !== $domain ? $domain : (string) wp_get_theme()->get( 'TextDomain' ) );
			},
			(int) ( $args['priority'] ?? 20 )
		);
	}

	/**
	 * Register every pattern in a folder.
	 *
	 * @param string $folder The folder, in the theme.
	 * @param string $domain The text domain.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register_folder( string $folder, string $domain ): void {
		foreach ( self::files( $folder ) as $relative => $data ) {
			if ( empty( $data['slug'] ) || empty( $data['title'] ) ) {
				continue;
			}

			// phpcs:disable WordPress.WP.I18n -- the theme's own strings, in its domain.
			$pattern = [
				'title'       => translate_with_gettext_context( $data['title'], 'Pattern title', $domain ),
				'description' => '' !== $data['description'] ? translate_with_gettext_context( $data['description'], 'Pattern description', $domain ) : '',
				'filePath'    => get_theme_file_path( $folder . '/' . $relative ),
			];
			// phpcs:enable WordPress.WP.I18n

			foreach ( [ 'categories', 'keywords', 'blockTypes', 'postTypes', 'templateTypes' ] as $key ) {
				if ( '' !== $data[ $key ] ) {
					$pattern[ $key ] = array_values( array_filter( array_map( 'trim', explode( ',', $data[ $key ] ) ) ) );
				}
			}

			if ( '' !== $data['viewportWidth'] ) {
				$pattern['viewportWidth'] = (int) $data['viewportWidth'];
			}

			if ( '' !== $data['inserter'] ) {
				$pattern['inserter'] = in_array( strtolower( $data['inserter'] ), [ 'yes', 'true' ], true );
			}

			register_block_pattern( $data['slug'], $pattern );
		}
	}

	/**
	 * Every pattern file in a folder and the folders inside it, in a steady
	 * order, with its header: kept for the theme's version, and read afresh
	 * in development mode `theme`.
	 *
	 * @param string $folder The folder, in the theme.
	 *
	 * @return array<string, array<string, string>> Each file's header, by its path inside the folder.
	 * @since 1.0.0
	 */
	public static function files( string $folder ): array {
		$key  = self::cache_key( $folder );
		$keep = ! wp_is_development_mode( 'theme' );

		if ( $keep ) {
			$kept = get_site_transient( $key );

			if ( is_array( $kept ) ) {
				return $kept;
			}
		}

		$files = [];
		$root  = get_theme_file_path( $folder );

		if ( is_dir( $root ) ) {
			$base  = wp_normalize_path( $root );
			$found = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

			foreach ( $found as $file ) {
				if ( $file->isFile() && 'php' === $file->getExtension() ) {
					$path = wp_normalize_path( $file->getPathname() );

					$files[ ltrim( substr( $path, strlen( $base ) ), '/' ) ] = get_file_data( $path, self::HEADERS );
				}
			}

			ksort( $files );
		}

		if ( $keep ) {
			set_site_transient( $key, $files, DAY_IN_SECONDS );
		}

		return $files;
	}

	/**
	 * The transient a folder's headers are kept in: the folder, the theme
	 * and its version.
	 *
	 * @param string $folder The folder, in the theme.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function cache_key( string $folder ): string {
		$theme = wp_get_theme( get_template() );

		return self::CACHE_PREFIX . md5( $theme->get( 'Version' ) . '|' . get_template_directory() . '|' . $folder );
	}
}
