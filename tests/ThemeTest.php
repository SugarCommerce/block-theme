<?php
/**
 * The parts a theme switches on.
 *
 * @package SugarCommerce\BlockTheme
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\BlockTheme\BlockTheme;
use SugarCommerce\BlockTheme\ColorScheme;
use SugarCommerce\BlockTheme\Fonts;
use SugarCommerce\BlockTheme\Scripts;
use SugarCommerce\BlockTheme\StatusMarks;
use SugarCommerce\BlockTheme\StickyColumns;
use SugarCommerce\BlockTheme\Styles;
use WP_Post;

/**
 * register() switches on only what it is given; the switch, the fonts, the
 * marks and the sticky columns do what the theme asked.
 */
final class ThemeTest extends TestCase {

	protected function setUp(): void {
		block_theme_reset();
	}

	public function test_only_the_parts_given_are_hooked_in(): void {
		BlockTheme::register(
			[
				'status_marks' => true,
				'fonts'        => [ 'preload' => false ],
				'comments'     => false,
				'search_label' => true,
			]
		);

		$this->assertCount( 1, block_theme_hooked( 'render_block_core/post-title' ) );
		$this->assertCount( 1, block_theme_hooked( 'wp_theme_json_data_user' ) );
		$this->assertSame( [], block_theme_hooked( 'wp_head' ), 'No preload asked for.' );
		$this->assertSame( [], block_theme_hooked( 'comment_form_defaults' ) );
		$this->assertCount( 1, block_theme_hooked( 'block_type_metadata' ) );
	}

	public function test_a_font_preset_is_read_in_either_form(): void {
		$this->assertSame( 'inter', Fonts::slug( 'var:preset|font-family|inter' ) );
		$this->assertSame( 'inter', Fonts::slug( 'var(--wp--preset--font-family--inter)' ) );
		$this->assertSame( '', Fonts::slug( 'Georgia, serif' ) );
		$this->assertSame( 'var(--wp--preset--font-family--dm-sans)', Fonts::value( 'var:preset|font-family|dm-sans' ) );
		$this->assertSame( 'Georgia, serif', Fonts::value( 'Georgia, serif' ) );
	}

	public function test_the_upright_latin_file_is_preloaded(): void {
		Fonts::register();

		$families = [
			'theme' => [
				[
					'slug'     => 'inter',
					'fontFace' => [
						[ 'fontStyle' => 'italic', 'src' => [ 'file:./fonts/inter-latin-wght-italic.woff2' ] ],
						[ 'fontStyle' => 'normal', 'src' => [ 'file:./fonts/inter-latin-ext-wght-normal.woff2' ] ],
						[ 'fontStyle' => 'normal', 'src' => [ 'file:./fonts/inter-latin-wght-normal.woff2' ] ],
					],
				],
			],
		];

		$this->assertSame( 'https://example.test/wp-content/themes/example/fonts/inter-latin-wght-normal.woff2', Fonts::preload_file( $families, 'inter' ) );
		$this->assertSame( '', Fonts::preload_file( $families, 'system-sans' ) );
	}

	public function test_a_button_with_the_style_is_drawn_as_the_switch(): void {
		ColorScheme::register(
			[
				'storage_key' => 'my-theme-scheme',
				'labels'      => [ 'auto' => 'Auto. Go light.' ],
			]
		);

		$html = ColorScheme::render( '<div class="wp-block-button is-style-scheme-toggle"><a class="wp-block-button__link">Theme</a></div>', [ 'attrs' => [ 'className' => 'is-style-scheme-toggle' ] ] );

		$this->assertStringStartsWith( '<div class="wp-block-button is-style-scheme-toggle"><button type="button" class="wp-block-button__link sugarcommerce-color-scheme" data-mode="auto" data-key="my-theme-scheme" aria-label="Auto. Go light."', $html );
		$this->assertStringContainsString( 'sugarcommerce-color-scheme__icon--dark', $html );
		$this->assertStringEndsWith( '<span class="screen-reader-text">Theme</span></button></div>', $html );
		$this->assertContains( Scripts::handle( 'color-scheme' ), $GLOBALS['block_theme_wp']['enqueued'] );

		$this->assertSame( '<p>x</p>', ColorScheme::render( '<p>x</p>', [ 'attrs' => [] ] ) );
	}

	public function test_a_site_fixed_to_one_mode_has_no_switch(): void {
		ColorScheme::register();
		$GLOBALS['block_theme_wp']['settings']['custom.colorMode'] = 'dark';

		$this->assertSame( 'dark', ColorScheme::mode() );
		$this->assertSame( '', ColorScheme::render( '<div><a>x</a></div>', [ 'attrs' => [ 'className' => 'is-style-scheme-toggle' ] ] ) );
	}

	public function test_a_private_post_has_a_padlock_and_a_public_one_nothing(): void {
		$post              = new WP_Post();
		$post->post_status = 'private';

		$this->assertStringStartsWith( '<span class="sugarcommerce-status-mark sugarcommerce-status-mark--private" title="Private">', StatusMarks::mark( $post ) );
		$this->assertSame( '', StatusMarks::mark( new WP_Post() ) );
		$this->assertSame( '%s', StatusMarks::plain_format( 'Private: %s' ) );
	}

	public function test_sticky_columns_load_their_script_with_the_theme_s_settings(): void {
		StickyColumns::register( [ 'class' => 'product', 'events' => [] ] );

		StickyColumns::render( '<div></div>', [ 'attrs' => [ 'className' => 'product' ] ] );

		$handle = Scripts::handle( 'sticky-columns' );

		$this->assertContains( $handle, $GLOBALS['block_theme_wp']['enqueued'] );
		$this->assertStringEndsWith( '/block-theme/assets/js/sticky-columns.js', $GLOBALS['block_theme_wp']['scripts'][ $handle ]['src'] );
		$this->assertStringContainsString( '"selector":".product"', $GLOBALS['block_theme_wp']['inline'][ $handle ][0] );
	}

	public function test_block_styles_are_found_one_folder_a_namespace(): void {
		$dir = sys_get_temp_dir() . '/block-theme-' . uniqid();
		mkdir( $dir . '/assets/css/blocks/core', 0777, true );
		touch( $dir . '/assets/css/blocks/core/table.css' );
		touch( $dir . '/assets/css/blocks/core/table.min.css' );
		$GLOBALS['block_theme_wp']['theme_dir'] = $dir;

		Styles::register( [ 'handle' => 'mine' ] );

		$this->assertSame( [ 'core/table' => 'core/table' ], Styles::block_files() );
		$this->assertSame( 'mine-core-table', Styles::block_handle( 'core/table' ) );

		unlink( $dir . '/assets/css/blocks/core/table.css' );
		unlink( $dir . '/assets/css/blocks/core/table.min.css' );
	}
}
