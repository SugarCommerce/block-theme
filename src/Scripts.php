<?php
/**
 * The package's scripts: registered from its own assets folder, with their
 * settings handed over in one global.
 *
 * @package     SugarCommerce\BlockTheme
 * @copyright   Copyright (c) 2026, ArrayPress Limited
 * @license     GPL-2.0-or-later
 * @since       1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme;

use SugarCommerce\Plugin\Assets;

/**
 * Registers `assets/js/<name>.js` under a handle of this copy's own, and
 * hands a script its settings as `window.sugarcommerceBlockTheme[key]`.
 *
 * @since 1.0.0
 */
final class Scripts {

	/**
	 * The global the scripts read their settings from.
	 *
	 * @since 1.0.0
	 */
	public const string GLOBAL = 'sugarcommerceBlockTheme';

	/**
	 * A script's handle for this copy: `sugarcommerce-<name>` unprefixed,
	 * another for a copy Strauss prefixed.
	 *
	 * @param string $name The file's name in assets/js, without `.js`.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function handle( string $name ): string {
		return Assets::handle( __NAMESPACE__, $name );
	}

	/**
	 * Register a script once, deferred in the footer unless `$args` says.
	 *
	 * @param string                    $name The file's name in assets/js, without `.js`.
	 * @param string[]                  $deps Dependencies.
	 * @param array<string, mixed>|bool $args `in_footer` and `strategy`.
	 *
	 * @return string The handle.
	 * @since 1.0.0
	 */
	public static function register( string $name, array $deps = [], array|bool $args = [] ): string {
		$handle = self::handle( $name );

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			$args = is_array( $args ) ? $args + [
				'in_footer' => true,
				'strategy'  => 'defer',
			] : $args;

			Assets::register_script( $handle, __FILE__, 'js/' . $name . '.js', $deps, false, $args );
		}

		return $handle;
	}

	/**
	 * Hand a script its settings, printed just before it.
	 *
	 * @param string               $handle The script's handle.
	 * @param string               $key    Its key in the global.
	 * @param array<string, mixed> $data   The settings.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function settings( string $handle, string $key, array $data ): void {
		wp_add_inline_script(
			$handle,
			sprintf( 'window.%1$s=window.%1$s||{};window.%1$s[%2$s]=%3$s;', self::GLOBAL, (string) wp_json_encode( $key ), (string) wp_json_encode( $data ) ),
			'before'
		);
	}
}
