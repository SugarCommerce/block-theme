<?php
/**
 * Fonts chosen in Styles, followed everywhere, and preloaded.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use WP_Theme_JSON;
use WP_Theme_JSON_Data;

/**
 * A theme's CSS often sets things that are not headings in the heading face
 * (a card's title) through a custom token, `--wp--custom--typography--heading`.
 * A font chosen in Styles › Typography changes the preset, not the token, so
 * those parts kept the old face. This copies each chosen font into its token.
 *
 * It also preloads the fonts the body and headings use, so text paints in
 * them without a swap: the upright Latin file of each, bundled in the theme.
 *
 * @since 1.0.0
 */
final class Fonts {

	/**
	 * Token => where its font is set in the global styles.
	 *
	 * @since 1.0.0
	 */
	public const array TOKENS = [
		'body'    => [ 'typography', 'fontFamily' ],
		'heading' => [ 'elements', 'heading', 'typography', 'fontFamily' ],
	];

	/**
	 * Which of a font's files is preloaded: its variable or regular-weight
	 * upright Latin woff2.
	 *
	 * @since 1.0.0
	 */
	public const string PRELOAD = '/-latin-(?:wght|400)-normal\.woff2$/';

	/**
	 * The settings register() was given.
	 *
	 * @var array{tokens: array<string, string[]>, preload: string}
	 */
	private static array $args = [
		'tokens'  => self::TOKENS,
		'preload' => self::PRELOAD,
	];

	/**
	 * Follow the chosen fonts and preload them.
	 *
	 * @param array<string, mixed> $args {
	 *     @type array<string, string[]> $tokens  `settings.custom.typography` token => the path
	 *                                            of its font in the global styles. Default body
	 *                                            and heading.
	 *     @type string|false            $preload A pattern a font file's address matches to be
	 *                                            preloaded; false for none.
	 * }
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register( array $args = [] ): void {
		self::$args = [
			'tokens'  => (array) ( $args['tokens'] ?? self::TOKENS ),
			'preload' => false === ( $args['preload'] ?? null ) ? '' : (string) ( $args['preload'] ?? self::PRELOAD ),
		];

		add_filter( 'wp_theme_json_data_user', [ self::class, 'follow_chosen' ] );

		if ( '' !== self::$args['preload'] ) {
			add_action( 'wp_head', [ self::class, 'preload' ], 1 );
		}
	}

	/**
	 * A fontFamily style value as CSS: `var:preset|font-family|inter` is
	 * `var(--wp--preset--font-family--inter)`; anything else is kept.
	 *
	 * @param mixed $value A fontFamily style value.
	 *
	 * @return string '' when there is none.
	 * @since 1.0.0
	 */
	public static function value( mixed $value ): string {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}

		$slug = self::slug( $value );

		return '' !== $slug ? 'var(--wp--preset--font-family--' . $slug . ')' : $value;
	}

	/**
	 * The font family preset a fontFamily style value names, in either form:
	 * `var:preset|font-family|inter` and `var(--wp--preset--font-family--inter)`
	 * are both `inter`. A stack such as `Georgia, serif` names none.
	 *
	 * @param mixed $value A fontFamily style value.
	 *
	 * @return string The slug, or ''.
	 * @since 1.0.0
	 */
	public static function slug( mixed $value ): string {
		if ( ! is_string( $value ) || ! preg_match( '/^(?:var:preset\|font-family\|([a-z0-9-]+)|var\(--wp--preset--font-family--([a-z0-9-]+)\))$/', $value, $match ) ) {
			return '';
		}

		return '' !== $match[1] ? $match[1] : $match[2];
	}

	/**
	 * Copy the fonts chosen in Styles (the site's own global styles) into
	 * their tokens.
	 *
	 * @param WP_Theme_JSON_Data $theme_json The site's global styles.
	 *
	 * @return WP_Theme_JSON_Data
	 * @since 1.0.0
	 */
	public static function follow_chosen( $theme_json ) {
		$data   = $theme_json->get_data();
		$tokens = [];

		foreach ( self::$args['tokens'] as $token => $path ) {
			$value = self::value( _wp_array_get( $data, array_merge( [ 'styles' ], (array) $path ), '' ) );

			if ( '' !== $value ) {
				$tokens[ $token ] = $value;
			}
		}

		if ( [] === $tokens ) {
			return $theme_json;
		}

		return $theme_json->update_with(
			[
				'version'  => WP_Theme_JSON::LATEST_SCHEMA,
				'settings' => [ 'custom' => [ 'typography' => $tokens ] ],
			]
		);
	}

	/**
	 * Print a preload link for each token's font: its first file the
	 * pattern matches, upright. A family with no such file is left out.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function preload(): void {
		$slugs = [];

		foreach ( self::$args['tokens'] as $path ) {
			$slugs[] = self::slug( wp_get_global_styles( (array) $path ) );
		}

		$slugs = array_unique( array_filter( $slugs ) );

		if ( [] === $slugs ) {
			return;
		}

		$families = wp_get_global_settings( [ 'typography', 'fontFamilies' ] );

		foreach ( $slugs as $slug ) {
			$src = self::preload_file( (array) $families, $slug );

			if ( '' !== $src ) {
				printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $src ) );
			}
		}
	}

	/**
	 * The address of the file to preload for a family.
	 *
	 * @param array<string, mixed> $families The font families, by origin.
	 * @param string               $slug     The family.
	 *
	 * @return string '' for none.
	 * @since 1.0.0
	 */
	public static function preload_file( array $families, string $slug ): string {
		foreach ( $families as $origin ) {
			foreach ( (array) $origin as $font ) {
				if ( empty( $font['slug'] ) || $slug !== $font['slug'] || empty( $font['fontFace'] ) ) {
					continue;
				}

				foreach ( (array) $font['fontFace'] as $face ) {
					$src = is_array( $face['src'] ?? null ) ? (string) reset( $face['src'] ) : (string) ( $face['src'] ?? '' );

					if ( ( isset( $face['fontStyle'] ) && 'normal' !== $face['fontStyle'] ) || ! preg_match( self::$args['preload'], $src ) ) {
						continue;
					}

					return str_starts_with( $src, 'file:./' ) ? get_theme_file_uri( substr( $src, 7 ) ) : $src;
				}
			}
		}

		return '';
	}
}
