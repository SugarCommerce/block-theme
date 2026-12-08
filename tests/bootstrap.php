<?php
/**
 * PHPUnit bootstrap.
 *
 * A library, not a theme: there is no WordPress to load. What it asks of
 * WordPress is stubbed and recorded in $GLOBALS['block_theme_wp'], and
 * block_theme_reset() forgets it between tests.
 *
 * @package SugarCommerce\BlockTheme
 */

declare( strict_types=1 );

define( 'WP_CONTENT_DIR', dirname( __DIR__, 5 ) );
define( 'ABSPATH', dirname( __DIR__, 6 ) . '/' );
define( 'DAY_IN_SECONDS', 86400 );

/**
 * Forget what a previous test asked WordPress for, and what it was told.
 *
 * @return void
 */
function block_theme_reset(): void {
	$GLOBALS['block_theme_wp'] = [
		'hooks'     => [],
		'scripts'   => [],
		'enqueued'  => [],
		'inline'    => [],
		'settings'  => [],
		'theme_dir' => sys_get_temp_dir(),
		'site'      => true,
	];
}

block_theme_reset();

/**
 * A recorded hook's callbacks.
 *
 * @param string $hook The hook.
 *
 * @return array<int, array{0: callable, 1: int}>
 */
function block_theme_hooked( string $hook ): array {
	return $GLOBALS['block_theme_wp']['hooks'][ $hook ] ?? [];
}

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['block_theme_wp']['hooks'][ $hook ][] = [ $callback, $priority ];

	return true;
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}

function apply_filters( $hook, $value, ...$args ) {
	return $value;
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function _n( $single, $plural, $number, $domain = 'default' ) {
	return 1 === $number ? $single : $plural;
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return (string) $url;
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function wp_json_encode( $data ) {
	return json_encode( $data );
}

function wp_normalize_path( $path ) {
	return (string) preg_replace( '#/+#', '/', str_replace( '\\', '/', (string) $path ) );
}

function content_url( $path = '' ) {
	return 'https://example.test/wp-content' . $path;
}

function site_url( $path = '' ) {
	return 'https://example.test' . $path;
}

function get_stylesheet() {
	return 'example';
}

function get_theme_file_path( $file = '' ) {
	return rtrim( $GLOBALS['block_theme_wp']['theme_dir'], '/' ) . '/' . ltrim( (string) $file, '/' );
}

function get_theme_file_uri( $file = '' ) {
	return 'https://example.test/wp-content/themes/example/' . ltrim( (string) $file, '/' );
}

function wp_get_global_settings( $path = [] ) {
	return $GLOBALS['block_theme_wp']['settings'][ implode( '.', (array) $path ) ] ?? null;
}

function wp_script_is( $handle, $status = 'enqueued' ) {
	return 'registered' === $status ? isset( $GLOBALS['block_theme_wp']['scripts'][ $handle ] ) : in_array( $handle, $GLOBALS['block_theme_wp']['enqueued'], true );
}

function wp_register_script( $handle, $src, $deps = [], $ver = false, $args = [] ) {
	$GLOBALS['block_theme_wp']['scripts'][ $handle ] = [
		'src'  => $src,
		'deps' => $deps,
		'args' => $args,
	];

	return true;
}

function wp_enqueue_script( $handle ) {
	$GLOBALS['block_theme_wp']['enqueued'][] = $handle;
}

function wp_add_inline_script( $handle, $data, $position = 'after' ) {
	$GLOBALS['block_theme_wp']['inline'][ $handle ][] = $data;

	return true;
}

function is_admin() {
	return ! $GLOBALS['block_theme_wp']['site'];
}

function wp_is_serving_rest_request() {
	return false;
}

/**
 * Just enough of a post for the marks.
 */
class WP_Post {
	public $post_status   = 'publish';
	public $post_password = '';
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
