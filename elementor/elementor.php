<?php
/**
 * Elementor: categorie, widgets en CSS per widget.
 */

defined( 'ABSPATH' ) || exit;

// Enige plek waar een widget wordt aangemeld: bestandsnaam => klasse.
// Hoort bij elementor/widgets/{slug}.php en elementor/css/{slug}.css.
function nk_widgets(): array {
	return [
		// Homepage
		'hero'              => 'NK_Widget_Hero',
		'spoedbalk'         => 'NK_Widget_Spoedbalk',
		'probleemtegels'    => 'NK_Widget_Probleemtegels',
		'over-nick'         => 'NK_Widget_Over_Nick',
		'uitgelichte-case'  => 'NK_Widget_Uitgelichte_Case',
		'werkgebied'        => 'NK_Widget_Werkgebied',
		'inhuurprofiel'     => 'NK_Widget_Inhuurprofiel',
		'aanvraag'          => 'NK_Widget_Aanvraag',
		// Gedeelde blokken
		'paginakop'         => 'NK_Widget_Paginakop',
		'tekst-beeld'       => 'NK_Widget_Tekst_Beeld',
		'video'             => 'NK_Widget_Video',
		'werkwijze'         => 'NK_Widget_Werkwijze',
		'reviews'           => 'NK_Widget_Reviews',
		'cta'               => 'NK_Widget_Cta',
		'socials'           => 'NK_Widget_Socials',
		// Diensten, projecten, certificeringen, contact
		'on-offshore'       => 'NK_Widget_On_Offshore',
		'dienstenoverzicht' => 'NK_Widget_Dienstenoverzicht',
		'losse-klus'        => 'NK_Widget_Losse_Klus',
		'projectoverzicht'  => 'NK_Widget_Projectoverzicht',
		'certificaten'      => 'NK_Widget_Certificaten',
		'diplomas'          => 'NK_Widget_Diplomas',
		'contactformulier'  => 'NK_Widget_Contactformulier',
		'kaart'             => 'NK_Widget_Kaart',
		// Dienstpagina's
		'wat-ik-doe'        => 'NK_Widget_Wat_Ik_Doe',
		'in-beeld'          => 'NK_Widget_In_Beeld',
		'vragen'            => 'NK_Widget_Vragen',
		'andere-diensten'   => 'NK_Widget_Andere_Diensten',
	];
}

add_action( 'elementor/elements/categories_registered', function ( $mgr ) {
	$mgr->add_category( 'nk', [ 'title' => 'NK Technical Services', 'icon' => 'eicon-star' ] );
} );

add_action( 'elementor/widgets/register', function ( $mgr ) {
	foreach ( nk_widgets() as $slug => $klasse ) {
		$pad = get_template_directory() . "/elementor/widgets/{$slug}.php";
		if ( ! file_exists( $pad ) ) continue;
		require_once $pad;
		if ( class_exists( $klasse ) ) $mgr->register( new $klasse() );
	}
} );

// Alleen registreren. Elementor laadt de CSS via get_style_depends()
// op pagina's waar de widget echt staat.
function nk_registreer_widget_css(): void {
	foreach ( array_keys( nk_widgets() ) as $slug ) {
		$rel = "/elementor/css/{$slug}.css";
		if ( ! file_exists( get_template_directory() . $rel ) ) continue;
		wp_register_style( "nk-{$slug}", get_template_directory_uri() . $rel, [ 'nk-main' ], nk_asset_versie( $rel ) );
	}
}
add_action( 'elementor/frontend/after_register_styles', 'nk_registreer_widget_css' );

// JavaScript per widget: elementor/js/{slug}.js, opgegeven in get_script_depends().
function nk_registreer_widget_js(): void {
	foreach ( array_keys( nk_widgets() ) as $slug ) {
		$rel = "/elementor/js/{$slug}.js";
		if ( ! file_exists( get_template_directory() . $rel ) ) continue;
		wp_register_script( "nk-{$slug}", get_template_directory_uri() . $rel, [], nk_asset_versie( $rel ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	}
}
add_action( 'elementor/frontend/after_register_scripts', 'nk_registreer_widget_js' );

// Globale overrides, na de CSS van Elementor zelf.
function nk_laad_overrides(): void {
	$rel = '/elementor/elementor.css';
	wp_enqueue_style( 'nk-elementor', get_template_directory_uri() . $rel, [], nk_asset_versie( $rel ) );
}
add_action( 'wp_enqueue_scripts', 'nk_laad_overrides', 9999 );

// In de preview van de editor alle widget-CSS laden, zodat een net
// toegevoegde widget meteen goed oogt.
add_action( 'elementor/preview/enqueue_styles', function () {
	nk_laad_overrides();
	nk_registreer_widget_css();
	foreach ( array_keys( nk_widgets() ) as $slug ) {
		wp_enqueue_style( "nk-{$slug}" );
	}
} );
