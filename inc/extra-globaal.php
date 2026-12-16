<?php
/**
 * Globale onderdelen: megamenu, mobiel menu, zwevende knoppen en het aanvraagpaneel.
 * Laadt assets/css/globaal.css en assets/js/globaal.js op elke pagina en zet het
 * aanvraagpaneel onderaan de pagina (wp_footer).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Extra instellingen voor de globale onderdelen (Customizer > NK bedrijfsgegevens).
 * Staan los van nk_opties_standaard(), zodat instellingen.php ongewijzigd blijft.
 */
function nk_globaal_standaard(): array {
	return [
		'contactpersoon'  => 'Nick Kremer',
		'beschikbaarheid' => '', // Leeg = geen label in het mobiele menu (wens van de klant).
		'portret'         => 0,
		'whatsapp_tekst'  => 'Hoi Nick, ik heb een vraag over een klus.',
		'whatsapp_sub'    => 'Meestal binnen een uur antwoord',
		'whatsapp_bericht'=> 'Hoi, ik ben Nick. Stuur me een appje met wat er speelt, een foto erbij helpt. Ik reageer zo snel mogelijk.',
		'bereikbaar'      => 'Bereikbaar ma t/m vr 07.30 – 17.30 uur. Bij spoed ook daarbuiten.',
		'google_score'    => '4,9',
		'google_aantal'   => '23',
		'inhuurprofiel'   => '',
	];
}

function nk_globaal_optie( string $sleutel ): string {
	$standaard = nk_globaal_standaard();
	return (string) get_theme_mod( 'nk_' . $sleutel, $standaard[ $sleutel ] ?? '' );
}

// Voornaam van de contactpersoon, voor teksten als "Bel Nick".
function nk_voornaam(): string {
	$naam = trim( nk_globaal_optie( 'contactpersoon' ) );
	return $naam === '' ? '' : strtok( $naam, ' ' );
}

// Portret van de contactpersoon. Een eigen foto uit een widget ($media) gaat voor; is die leeg,
// dan het portret uit Bedrijfsgegevens (Customizer), anders een lege placeholder.
function nk_portret( string $klasse = '', string $grootte = 'thumbnail', $media = null, string $alt = '' ): string {
	$alt = $alt !== '' ? $alt : nk_globaal_optie( 'contactpersoon' );
	if ( nk_heeft_beeld( $media ) ) {
		return nk_beeld( $media, $grootte, $klasse, $alt );
	}
	return nk_beeld( (int) nk_globaal_optie( 'portret' ), $grootte, $klasse, $alt );
}

// Of een Elementor-mediaveld (of id) echt een afbeelding bevat (niet de standaard placeholder).
function nk_heeft_beeld( $media ): bool {
	if ( is_array( $media ) ) {
		if ( ! empty( $media['id'] ) ) return true;
		$url = (string) ( $media['url'] ?? '' );
		return $url !== '' && ! str_contains( $url, 'placeholder.png' );
	}
	return (int) $media > 0;
}

// Beschikbaarheidslabel met groene stip. $thema: donker of licht.
function nk_beschikbaarheid( string $thema = 'donker' ): string {
	$tekst = nk_globaal_optie( 'beschikbaarheid' );
	if ( $tekst === '' ) {
		return '';
	}
	return sprintf(
		'<p class="nk-beschikbaar nk-beschikbaar--%s"><span class="nk-beschikbaar__stip" aria-hidden="true"></span>%s</p>',
		$thema === 'licht' ? 'licht' : 'donker',
		esc_html( $tekst )
	);
}

add_action( 'customize_register', function ( WP_Customize_Manager $wpc ) {
	$velden = [
		'contactpersoon'   => [ 'Naam contactpersoon', 'text' ],
		'beschikbaarheid'  => [ 'Beschikbaarheid (mobiel menu)', 'text' ],
		'whatsapp_tekst'   => [ 'WhatsApp: voorgevuld bericht', 'text' ],
		'whatsapp_sub'     => [ 'WhatsApp-kaart: regel onder de naam', 'text' ],
		'whatsapp_bericht' => [ 'WhatsApp-kaart: begroeting', 'textarea' ],
		'bereikbaar'       => [ 'Bereikbaarheid (contactkaart)', 'text' ],
		'google_score'     => [ 'Google-score (bijv. 4,9)', 'text' ],
		'google_aantal'    => [ 'Aantal Google-reviews', 'text' ],
		'inhuurprofiel'    => [ 'Link naar inhuurprofiel (pdf)', 'url' ],
	];
	$standaard = nk_globaal_standaard();
	foreach ( $velden as $sleutel => [ $label, $type ] ) {
		$wpc->add_setting( 'nk_' . $sleutel, [
			'default'           => $standaard[ $sleutel ],
			'sanitize_callback' => $type === 'url' ? 'esc_url_raw' : ( $type === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
		] );
		$wpc->add_control( 'nk_' . $sleutel, [
			'label'   => $label,
			'section' => 'nk_bedrijf',
			'type'    => $type,
		] );
	}

	$wpc->add_setting( 'nk_portret', [ 'default' => 0, 'sanitize_callback' => 'absint' ] );
	$wpc->add_control( new WP_Customize_Media_Control( $wpc, 'nk_portret', [
		'label'     => 'Portret contactpersoon',
		'section'   => 'nk_bedrijf',
		'mime_type' => 'image',
	] ) );

	$wpc->add_setting( 'nk_vloeiend_scrollen', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
	$wpc->add_control( 'nk_vloeiend_scrollen', [
		'label'       => 'Vloeiend scrollen',
		'description' => 'De pagina glijdt zacht na bij scrollen met muis of trackpad. Niet op telefoons en niet voor bezoekers die minder beweging hebben ingesteld.',
		'section'     => 'nk_bedrijf',
		'type'        => 'checkbox',
	] );
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'nk-globaal', $uri . '/assets/css/globaal.css', [ 'nk-layout' ], nk_asset_versie( '/assets/css/globaal.css' ) );
	wp_enqueue_script( 'nk-globaal', $uri . '/assets/js/globaal.js', [], nk_asset_versie( '/assets/js/globaal.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	wp_localize_script( 'nk-globaal', 'nkGlobaal', [
		// action in de query: blijft staan als de body te groot is voor PHP.
		'ajaxUrl'    => add_query_arg( 'action', 'nk_formulier', admin_url( 'admin-ajax.php' ) ),
		'maxBestand' => function_exists( 'nk_upload_limieten' ) ? nk_upload_limieten()['bestand'] : 10 * MB_IN_BYTES,
		'maxTotaal'  => function_exists( 'nk_upload_limieten' ) ? nk_upload_limieten()['totaal'] : 25 * MB_IN_BYTES,
		'maxAantal'  => function_exists( 'nk_upload_limieten' ) ? nk_upload_limieten()['aantal'] : 5,
		'fout'       => 'Versturen lukte niet. Probeer het opnieuw of bel ' . nk_optie( 'telefoon' ) . '.',
	] );

	// Vloeiend scrollen (Lenis 1.3.31, MIT, assets/vendor/lenis). Niet in de Elementor-editor.
	$in_editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->preview && \Elementor\Plugin::$instance->preview->is_preview_mode();
	if ( get_theme_mod( 'nk_vloeiend_scrollen', true ) && ! $in_editor ) {
		wp_enqueue_style( 'nk-lenis', $uri . '/assets/vendor/lenis/lenis.css', [], '1.3.31' );
		wp_enqueue_script( 'nk-lenis', $uri . '/assets/vendor/lenis/lenis.min.js', [], '1.3.31', [ 'strategy' => 'defer', 'in_footer' => true ] );
		wp_enqueue_script( 'nk-vloeiend', $uri . '/assets/js/vloeiend.js', [ 'nk-lenis' ], nk_asset_versie( '/assets/js/vloeiend.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	}
} );

// Aanvraagpaneel onderaan elke pagina (niet in de Elementor-editor zelf).
add_action( 'wp_footer', function () {
	get_template_part( 'template-parts/aanvraagpaneel' );
}, 5 );

// Klasse nk-js zo vroeg mogelijk, zodat het stappenformulier niet eerst helemaal openklapt.
add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('nk-js');</script>\n";
}, 2 );
