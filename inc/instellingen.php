<?php
/**
 * Bedrijfsgegevens in de Customizer (Weergave > Customizer > NK bedrijfsgegevens).
 * Header, footer, WhatsApp-knop en widgets lezen deze waarden via nk_optie().
 */

defined( 'ABSPATH' ) || exit;

function nk_opties_standaard(): array {
	return [
		'telefoon'       => '06 12 34 56 78',
		'whatsapp'       => '31612345678',
		'email'          => 'info@nktechnicalservices.nl',
		'plaats'         => 'Westerbork, Drenthe',
		'topbar_links'   => 'Technicus on- en offshore · NK Technical Services',
		'topbar_rechts'  => 'Reactie dezelfde werkdag · Westerbork, Drenthe',
		'slogan'         => 'Jouw partner in techniek. Persoonlijk geregeld.',
		'kvk'            => '00000000',
		'btw'            => 'NL000000000B01',
		'linkedin'       => '',
		'instagram'      => '',
		'facebook'       => '',
		'privacy_url'    => '',
		'voorwaarden_url'=> '',
	];
}

function nk_optie( string $sleutel ): string {
	$standaard = nk_opties_standaard();
	return (string) get_theme_mod( 'nk_' . $sleutel, $standaard[ $sleutel ] ?? '' );
}

// Telefoonnummer als tel:-link, bijvoorbeeld 06 12 34 56 78 => tel:+31612345678.
function nk_tel_href( ?string $nummer = null ): string {
	$cijfers = preg_replace( '/\D+/', '', $nummer ?? nk_optie( 'telefoon' ) );
	if ( str_starts_with( $cijfers, '0' ) ) {
		$cijfers = '31' . substr( $cijfers, 1 );
	}
	return 'tel:+' . $cijfers;
}

function nk_whatsapp_href( string $tekst = '' ): string {
	$url = 'https://wa.me/' . preg_replace( '/\D+/', '', nk_optie( 'whatsapp' ) );
	return $tekst ? $url . '?text=' . rawurlencode( $tekst ) : $url;
}

add_action( 'customize_register', function ( WP_Customize_Manager $wpc ) {
	$wpc->add_section( 'nk_bedrijf', [
		'title'    => 'NK bedrijfsgegevens',
		'priority' => 30,
	] );

	$velden = [
		'telefoon'        => [ 'Telefoonnummer', 'text' ],
		'whatsapp'        => [ 'WhatsApp-nummer (internationaal, alleen cijfers, bv. 31612345678)', 'text' ],
		'email'           => [ 'E-mailadres', 'email' ],
		'plaats'          => [ 'Vestigingsplaats', 'text' ],
		'topbar_links'    => [ 'Topbalk links', 'text' ],
		'topbar_rechts'   => [ 'Topbalk rechts', 'text' ],
		'slogan'          => [ 'Slogan in de footer', 'text' ],
		'kvk'             => [ 'KvK-nummer', 'text' ],
		'btw'             => [ 'Btw-nummer', 'text' ],
		'linkedin'        => [ 'LinkedIn-URL', 'url' ],
		'instagram'       => [ 'Instagram-URL', 'url' ],
		'facebook'        => [ 'Facebook-URL', 'url' ],
		'privacy_url'     => [ 'Link privacyverklaring', 'url' ],
		'voorwaarden_url' => [ 'Link algemene voorwaarden', 'url' ],
	];
	$standaard = nk_opties_standaard();

	foreach ( $velden as $sleutel => [ $label, $type ] ) {
		$wpc->add_setting( 'nk_' . $sleutel, [
			'default'           => $standaard[ $sleutel ],
			'sanitize_callback' => $type === 'url' ? 'esc_url_raw' : ( $type === 'email' ? 'sanitize_email' : 'sanitize_text_field' ),
		] );
		$wpc->add_control( 'nk_' . $sleutel, [
			'label'   => $label,
			'section' => 'nk_bedrijf',
			'type'    => $type,
		] );
	}
} );
