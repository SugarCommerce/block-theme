# Block Theme

The machinery every block theme rebuilds -- stylesheets, light and dark, fonts, pattern folders, live text, tidy empty blocks -- switched on from one array in `functions.php`.

## What it does

A block theme's `functions.php` fills up with the same code each time: loading a stylesheet per template and per block, a light and dark switch that doesn't flash, fonts that follow Styles, patterns that need a plugin, text bindings, and fixes for core blocks that print an empty wrapper. This package holds all of it, so a theme keeps only its own decisions: how it looks, its patterns, its words and its `theme.json`.

## Features

* Load a base stylesheet everywhere, a template's own only where it shows, and each block's own only on a page with the block
* Give visitors a light and dark switch (a Button block style) that remembers their choice and applies it before the page paints
* Preview light or dark in the editor, or fix the whole site to one, from the Options menu and the Command Palette
* Keep CSS tokens in step with the fonts chosen in Styles, and preload them
* Register a folder of patterns only while the plugin they need is active
* Bind blog titles, author details and comment counts to blocks, so saved templates stay live
* Print nothing for empty excerpts and category lists, mark private posts with a padlock, and finish the comment form's wording
* Fit a wordmark to its column, keep tall sticky columns' bottoms in view, and smooth page cross-fades

It does not style anything: every class it prints (`sugarcommerce-color-scheme`, `sugarcommerce-status-mark`, `sugarcommerce-comment__tag` …) is for the theme to style.

## Installation

```bash
composer require sugarcommerce/block-theme
```

A theme bundles it with Strauss under a prefix of its own, as any plugin bundling a SugarCommerce package does.

## Quick start

In a shop theme's `functions.php`:

```php
use SugarCommerce\BlockTheme\BlockTheme;
use SugarCommerce\BlockTheme\Styles;

BlockTheme::register( [
	'styles'           => [
		'templates' => [
			'product'  => static fn() => is_singular( 'sugarcart_product' ),
			'comments' => [ Styles::class, 'has_comments' ],
		],
	],
	'fonts'            => true,
	'color_scheme'     => true,
	'bindings'         => true,
	'queries'          => [ 'blog' => 9, 'archives' => [ 'sugarcart_product' => 12 ] ],
	'empty_blocks'     => true,
	'status_marks'     => true,
	'comments'         => true,
	'page_transitions' => true,
	'patterns'         => [ [ 'folder' => 'patterns-shop', 'when' => 'sugarcart/product' ] ],
] );
```

Each key is `true` for its defaults or an array of options; one left out stays off. The options are listed on each part's `register()`: `Styles`, `Fonts`, `ColorScheme`, `Bindings`, `Queries`, `Sentences`, `FitText`, `StickyColumns`, `Breadcrumbs`, `EmptyBlocks`, `Comments`, `StatusMarks`, `PageTransitions`, and `Patterns::folder()`.

The switch is a Button block with the `scheme-toggle` style. The site's fixed mode is saved in Global Styles as `settings.custom.colorMode`; a theme's CSS turns `<html data-color-scheme="dark">` into `color-scheme: dark`.

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later

## License

GPL-2.0-or-later
