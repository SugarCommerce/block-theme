<?php
/**
 * The small checks the package shares.
 *
 * @package SugarCommerce\BlockTheme
 */

declare( strict_types=1 );

namespace SugarCommerce\BlockTheme\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\BlockTheme\Blocks;
use SugarCommerce\BlockTheme\EmptyBlocks;
use SugarCommerce\BlockTheme\Navigations;
use SugarCommerce\BlockTheme\Sentences;

/**
 * Classes are whole, text is text, sentences end where they end, empty
 * blocks are empty and menus name their pages.
 */
final class BlocksTest extends TestCase {

	protected function setUp(): void {
		block_theme_reset();
	}

	public function test_a_class_is_matched_whole(): void {
		$block = [ 'attrs' => [ 'className' => 'is-style-x  wordmark-alt wordmark' ] ];

		$this->assertTrue( Blocks::has_class( $block, 'wordmark' ) );
		$this->assertFalse( Blocks::has_class( [ 'attrs' => [ 'className' => 'wordmark-alt' ] ], 'wordmark' ) );
		$this->assertFalse( Blocks::has_class( [], 'wordmark' ) );
	}

	public function test_markup_with_only_spaces_has_no_text(): void {
		$this->assertFalse( Blocks::has_text( "<p> &nbsp; \u{00A0}</p>" ) );
		$this->assertTrue( Blocks::has_text( '<p>Hi</p>' ) );
		$this->assertSame( 'a b c', Blocks::reduce_whitespace( " a\u{00A0} b\n\tc " ) );
	}

	public function test_the_search_block_gets_an_aria_label(): void {
		$metadata = Blocks::search_label_support( [ 'name' => 'core/search', 'supports' => [ 'align' => true ] ] );

		$this->assertTrue( $metadata['supports']['ariaLabel'] );
		$this->assertTrue( $metadata['supports']['align'] );
		$this->assertSame( [ 'name' => 'core/group' ], Blocks::search_label_support( [ 'name' => 'core/group' ] ) );
	}

	public function test_an_excerpt_ends_on_whole_sentences_that_fit(): void {
		$text = 'One two three. Four five six. Seven eight nine.';

		$this->assertSame( 'One two three. Four five six.', Sentences::whole( $text, 7 ) );
		$this->assertSame( 'One two three.', Sentences::whole( $text, 4 ) );
		$this->assertSame( '', Sentences::whole( $text, 2 ) );
		$this->assertSame( '', Sentences::whole( 'No full stop here', 10 ) );
	}

	public function test_a_categories_list_with_no_terms_prints_nothing(): void {
		$this->assertSame( '', EmptyBlocks::categories( '<ul><li class="cat-item-none">No categories</li></ul>' ) );
		$this->assertSame( '<ul><li class="cat-item cat-item-4">A</li></ul>', EmptyBlocks::categories( '<ul><li class="cat-item cat-item-4">A</li></ul>' ) );
	}

	public function test_a_menu_names_its_pages_in_submenus_too(): void {
		$blocks = [
			[ 'attrs' => [ 'kind' => 'post-type', 'id' => 4 ] ],
			[ 'attrs' => [ 'kind' => 'custom', 'id' => 9 ] ],
			[
				'attrs'       => [],
				'innerBlocks' => [ [ 'attrs' => [ 'kind' => 'post-type', 'id' => 7 ] ] ],
			],
		];

		$this->assertSame( [ 4, 7 ], Navigations::page_ids( $blocks ) );
	}
}
