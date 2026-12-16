<?php
/**
 * NK Technical Services: thema-instellingen, assets en includes.
 */

defined( 'ABSPATH' ) || exit;

// Versie van een themabestand: de wijzigingstijd, zodat de cache meteen ververst.
function nk_asset_versie( string $pad ): string {
	$bestand = get_template_directory() . $pad;
	return file_exists( $bestand ) ? (string) filemtime( $bestand ) : (string) wp_get_theme()->get( 'Version' );
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus( [
		'hoofdmenu' => 'Hoofdmenu',
	] );
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'nk-fonts', $uri . '/assets/css/fonts.css', [], nk_asset_versie( '/assets/css/fonts.css' ) );
	wp_enqueue_style( 'nk-main', $uri . '/assets/css/main.css', [ 'nk-fonts' ], nk_asset_versie( '/assets/css/main.css' ) );
	wp_enqueue_style( 'nk-layout', $uri . '/assets/css/layout.css', [ 'nk-main' ], nk_asset_versie( '/assets/css/layout.css' ) );

	wp_enqueue_script( 'nk-main', $uri . '/assets/js/main.js', [], nk_asset_versie( '/assets/js/main.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
} );

// Lettertypes vooraf laden: alleen de latin-varianten die boven de vouw nodig zijn.
add_action( 'wp_head', function () {
	$uri = get_template_directory_uri() . '/assets/fonts/';
	foreach ( [ 'barlow-400-latin.woff2', 'barlow-condensed-700-latin.woff2', 'barlow-condensed-600-latin.woff2' ] as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $uri . $font ) );
	}
}, 1 );

require_once get_template_directory() . '/inc/instellingen.php';
require_once get_template_directory() . '/inc/helpers.php';
require_once get_template_directory() . '/inc/navigatie.php';

foreach ( glob( get_template_directory() . '/inc/extra-*.php' ) ?: [] as $extra ) {
	require_once $extra;
}

add_action( 'elementor/init', function () {
	require_once get_template_directory() . '/elementor/elementor.php';
} );
