<?php
/**
 * Vaste sitestructuur: hoofdnavigatie en diensten (on- en offshore).
 * Header, megamenu, mobiel menu en footer gebruiken deze lijsten,
 * zodat de structuur op één plek staat.
 */

defined( 'ABSPATH' ) || exit;

// URL van een pagina op pad (slug). Bestaat de pagina nog niet, dan de verwachte URL.
function nk_pagina_url( string $pad ): string {
	$pagina = get_page_by_path( $pad );
	return $pagina ? get_permalink( $pagina ) : home_url( '/' . trim( $pad, '/' ) . '/' );
}

function nk_hoofdnavigatie(): array {
	return [
		'diensten'        => [ 'titel' => 'Diensten', 'pad' => 'diensten', 'megamenu' => true ],
		'projecten'       => [ 'titel' => 'Projecten', 'pad' => 'projecten' ],
		'over-ons'        => [ 'titel' => 'Over ons', 'pad' => 'over-ons' ],
		'certificeringen' => [ 'titel' => 'Certificeringen', 'pad' => 'certificeringen' ],
		'contact'         => [ 'titel' => 'Contact', 'pad' => 'contact' ],
	];
}

/**
 * Diensten per groep. 'pad' is het pad van de dienstpagina (kind van Diensten).
 * 'kort' is de omschrijving in het megamenu.
 */
function nk_diensten(): array {
	return [
		'onshore'  => [
			'titel'    => 'Onshore',
			'icoon'    => 'onshore',
			'diensten' => [
				[ 'titel' => 'Voorman', 'pad' => 'diensten/voorman', 'seo' => 'Voorman inhuren voor onderhoud en stops', 'kort' => 'Ploeg aansturen, veilig en op tijd klaar' ],
				[ 'titel' => 'Projectleiding', 'pad' => 'diensten/projectleiding', 'seo' => 'Projectleider inhuren voor technische projecten', 'kort' => 'Planning, mensen, materiaal en budget' ],
				[ 'titel' => 'Coördinator techniek', 'pad' => 'diensten/coordinator-techniek', 'seo' => 'Coördinator techniek bij onderhoud en stops', 'kort' => 'De schakel bij onderhoud en stops' ],
			],
		],
		'offshore' => [
			'titel'    => 'Offshore',
			'icoon'    => 'offshore',
			'diensten' => [
				[ 'titel' => 'WTB- en rotating', 'pad' => 'diensten/wtb-en-rotating', 'seo' => 'WTB- en rotating-technicus offshore', 'kort' => 'Windturbines en roterende apparatuur' ],
				[ 'titel' => 'PE/NTA lassen', 'pad' => 'diensten/pe-nta-lassen', 'seo' => 'PE-lassen volgens NTA 8776', 'kort' => 'Gecertificeerd PE-laswerk, NTA 8776' ],
				[ 'titel' => 'Allround mechanisch werk', 'pad' => 'diensten/allround-mechanisch-werk', 'seo' => 'Allround monteur voor mechanisch werk', 'kort' => 'Montage, uitlijnen en reparatie' ],
			],
		],
	];
}

// Is dit het actieve menu-item? Ook actief op kindpagina's (dienstpagina's onder Diensten).
// Filter nk_is_actief: andere paginasoorten (zoals een projectpagina) aan een menu-item koppelen.
function nk_is_actief( string $pad ): bool {
	$actief = false;
	if ( is_page() ) {
		$huidig = trim( (string) get_page_uri( get_queried_object_id() ), '/' );
		$actief = $huidig === $pad || str_starts_with( $huidig, $pad . '/' );
	}
	return (bool) apply_filters( 'nk_is_actief', $actief, $pad );
}
