<?php
/**
 * Vindbaarheid: titels, meta description, Open Graph, structured data (JSON-LD),
 * favicon en /llms.txt.
 *
 * - Per pagina en per project een vak "Zoekmachines en delen" met titel en omschrijving.
 *   Leeg = automatisch: titel per paginasoort, omschrijving uit de intro van de pagina.
 * - Structured data: WebSite, het bedrijf (ProfessionalService) met Nick als Person,
 *   de pagina zelf, kruimelpad, en op dienstpagina's een Service. Alles uit de
 *   bedrijfsgegevens in de Customizer; geen reviews of scores (die staan nog als voorbeeld).
 * - Favicon uit assets/img/favicon, tenzij er in WordPress een sitepictogram is gekozen.
 * - /llms.txt: korte gids in Markdown voor AI-systemen, gemaakt uit pagina's en projecten.
 */

defined( 'ABSPATH' ) || exit;

const NK_SEO_LENGTE = 155;

/* -------------------------------------------------------------------------
 * Hulpfuncties
 * ---------------------------------------------------------------------- */

function nk_seo_naam(): string {
	return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ?: 'NK Technical Services';
}

// Tekst inkorten tot een nette omschrijving: zonder opmaak, op een woordgrens.
function nk_seo_kort( string $tekst, int $max = NK_SEO_LENGTE ): string {
	$tekst = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( $tekst, ENT_QUOTES, 'UTF-8' ) ) ) );
	if ( mb_strlen( $tekst ) <= $max ) {
		return $tekst;
	}
	$kort = mb_substr( $tekst, 0, $max - 1 );
	$kort = preg_replace( '/\s+\S*$/u', '', $kort );
	return rtrim( $kort, ' ,.;:' ) . '…';
}

// Vestigingsplaats uit de Customizer, bijvoorbeeld "Westerbork, Drenthe" => [Westerbork, Drenthe].
function nk_seo_plaats(): array {
	$delen = array_map( 'trim', explode( ',', nk_optie( 'plaats' ) ) );
	return [ $delen[0] ?? '', $delen[1] ?? '' ];
}

// Dienst uit nk_diensten() bij een paginapad, met de groep (onshore/offshore) erbij.
function nk_seo_dienst( string $pad ): array {
	foreach ( nk_diensten() as $groep => $info ) {
		foreach ( $info['diensten'] as $dienst ) {
			if ( $dienst['pad'] === $pad ) {
				return $dienst + [ 'groep' => $groep ];
			}
		}
	}
	return [];
}

function nk_seo_pad( $post = null ): string {
	$post = get_post( $post );
	return $post && $post->post_type === 'page' ? trim( (string) get_page_uri( $post ), '/' ) : '';
}

// Echte waarde of nog een voorbeeld (alleen nullen)?
function nk_seo_ingevuld( string $waarde ): bool {
	return $waarde !== '' && preg_match( '/[1-9]/', $waarde );
}

/* -------------------------------------------------------------------------
 * Velden per pagina en project
 * ---------------------------------------------------------------------- */

function nk_seo_posttypes(): array {
	return [ 'page', 'nk_project' ];
}

add_action( 'init', function () {
	foreach ( nk_seo_posttypes() as $type ) {
		foreach ( [ 'nk_seo_titel', 'nk_seo_beschrijving' ] as $sleutel ) {
			register_post_meta( $type, $sleutel, [
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			] );
		}
	}
} );

add_action( 'add_meta_boxes', function ( string $type ) {
	if ( in_array( $type, nk_seo_posttypes(), true ) ) {
		add_meta_box( 'nk_seo', 'Zoekmachines en delen', 'nk_seo_metabox', $type, 'normal', 'low' );
	}
} );

function nk_seo_metabox( WP_Post $post ): void {
	wp_nonce_field( 'nk_seo_' . $post->ID, 'nk_seo_nonce' );
	$titel = (string) get_post_meta( $post->ID, 'nk_seo_titel', true );
	$besch = (string) get_post_meta( $post->ID, 'nk_seo_beschrijving', true );
	$auto_titel = nk_seo_titel_auto( $post );
	$auto_besch = nk_seo_beschrijving_auto( $post );
	?>
	<p>
		<label for="nk_seo_titel"><strong>Titel in Google</strong></label><br>
		<input type="text" id="nk_seo_titel" name="nk_seo_titel" class="widefat" maxlength="90" value="<?php echo esc_attr( $titel ); ?>" placeholder="<?php echo esc_attr( $auto_titel ); ?>">
		<span class="description">De hele titel, zoals in de zoekresultaten en het tabblad. Liefst rond de 55 tekens. Leeg laten: de grijze tekst wordt gebruikt.</span>
	</p>
	<p>
		<label for="nk_seo_beschrijving"><strong>Omschrijving</strong></label><br>
		<textarea id="nk_seo_beschrijving" name="nk_seo_beschrijving" class="widefat" rows="3" maxlength="300" placeholder="<?php echo esc_attr( $auto_besch ); ?>"><?php echo esc_textarea( $besch ); ?></textarea>
		<span class="description">Twee zinnen onder de titel in Google, en de tekst bij een gedeelde link in WhatsApp of LinkedIn. Liefst 120 tot 155 tekens. Leeg laten: de intro van de pagina (grijze tekst).</span>
	</p>
	<p class="description">Afbeelding bij delen: de uitgelichte afbeelding. Bij een project de projectfoto. Anders de standaard deelafbeelding uit Weergave &gt; Customizer &gt; NK bedrijfsgegevens, en zonder die het logo.</p>
	<?php
}

add_action( 'save_post', function ( int $id, WP_Post $post ) {
	if ( ! in_array( $post->post_type, nk_seo_posttypes(), true ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	if ( ! isset( $_POST['nk_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nk_seo_nonce'] ), 'nk_seo_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( [ 'nk_seo_titel', 'nk_seo_beschrijving' ] as $sleutel ) {
		$waarde = isset( $_POST[ $sleutel ] ) ? sanitize_text_field( wp_unslash( $_POST[ $sleutel ] ) ) : '';
		$waarde === '' ? delete_post_meta( $id, $sleutel ) : update_post_meta( $id, $sleutel, $waarde );
	}
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Titel
 * ---------------------------------------------------------------------- */

add_filter( 'document_title_separator', fn() => '|' );

// Automatische titel per paginasoort.
function nk_seo_titel_auto( $post = null ): string {
	$naam = nk_seo_naam();
	$post = get_post( $post );
	if ( ! $post ) {
		return $naam;
	}
	if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
		[ $plaats ] = nk_seo_plaats();
		return $naam . ' | Technicus on- en offshore' . ( $plaats !== '' ? ' in ' . $plaats : '' );
	}
	$titel = wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES );
	if ( $post->post_type === 'nk_project' ) {
		$plaats = (string) nk_project_veld( $post->ID, 'plaats' );
		$plek   = $plaats !== '' && stripos( $titel, $plaats ) === false ? ' in ' . $plaats : '';
		return $titel . $plek . ' | ' . $naam;
	}
	$pad    = nk_seo_pad( $post );
	$dienst = nk_seo_dienst( $pad );
	$vast   = [
		'over-ons'        => 'Over ' . nk_globaal_optie( 'contactpersoon' ) . ', technicus on- en offshore',
		'diensten'        => 'Diensten on- en offshore',
		'projecten'       => 'Projecten on- en offshore',
		'certificeringen' => 'Certificaten en diploma\'s',
		'contact'         => 'Contact: bel, app of mail ' . strtok( nk_globaal_optie( 'contactpersoon' ), ' ' ),
	];
	$kern = $dienst['seo'] ?? ( $vast[ $pad ] ?? $titel );
	return $kern . ' | ' . $naam;
}

function nk_seo_titel( $post = null ): string {
	$post = get_post( $post );
	$eigen = $post ? trim( (string) get_post_meta( $post->ID, 'nk_seo_titel', true ) ) : '';
	return $eigen !== '' ? $eigen : nk_seo_titel_auto( $post );
}

add_filter( 'pre_get_document_title', function ( $titel ) {
	if ( is_singular( nk_seo_posttypes() ) ) {
		return nk_seo_titel( get_queried_object_id() );
	}
	return $titel;
}, 20 );

/* -------------------------------------------------------------------------
 * Omschrijving
 * ---------------------------------------------------------------------- */

// Eerste intro uit de Elementor-widgets van een pagina, met de standaardwaarden van de widget.
function nk_seo_elementor_intro( int $id ): string {
	if ( ! class_exists( '\Elementor\Plugin' ) || ! get_post_meta( $id, '_elementor_edit_mode', true ) ) {
		return '';
	}
	$sleutel = 'nk_seo_intro_' . $id . '_' . md5( (string) get_post_field( 'post_modified_gmt', $id ) );
	$bewaard = get_transient( $sleutel );
	if ( is_string( $bewaard ) ) {
		return $bewaard;
	}
	$tekst = '';
	$doc   = \Elementor\Plugin::$instance->documents->get( $id );
	$data  = $doc ? $doc->get_elements_data() : [];
	$zoek  = function ( array $elementen ) use ( &$zoek, &$tekst ) {
		foreach ( $elementen as $el ) {
			if ( $tekst !== '' ) {
				return;
			}
			if ( ( $el['elType'] ?? '' ) === 'widget' && str_starts_with( (string) ( $el['widgetType'] ?? '' ), 'nk_' ) ) {
				$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $el );
				if ( $widget ) {
					foreach ( [ 'intro', 'tekst' ] as $veld ) {
						$waarde = $widget->get_settings( $veld );
						if ( is_string( $waarde ) && mb_strlen( wp_strip_all_tags( $waarde ) ) >= 40 ) {
							$tekst = $waarde;
							return;
						}
					}
				}
			}
			if ( ! empty( $el['elements'] ) ) {
				$zoek( $el['elements'] );
			}
		}
	};
	$zoek( $data );
	$tekst = nk_seo_kort( $tekst );
	set_transient( $sleutel, $tekst, WEEK_IN_SECONDS );
	return $tekst;
}

function nk_seo_beschrijving_auto( $post = null ): string {
	$post = get_post( $post );
	if ( ! $post ) {
		return nk_seo_kort( get_bloginfo( 'description' ) );
	}
	if ( $post->post_type === 'nk_project' ) {
		$p = nk_project( $post );
		if ( $p['intro'] !== '' ) {
			return nk_seo_kort( $p['intro'] );
		}
		$wat = implode( ', ', array_filter( [ $p['dienst'], $p['plaats'], $p['jaar'] ] ) );
		return nk_seo_kort( 'Project van ' . nk_seo_naam() . ': ' . $p['titel'] . ( $wat !== '' ? ' (' . $wat . ')' : '' ) . '.' );
	}
	if ( has_excerpt( $post ) ) {
		return nk_seo_kort( get_the_excerpt( $post ) );
	}
	$intro = nk_seo_elementor_intro( $post->ID );
	if ( $intro !== '' ) {
		return $intro;
	}
	$dienst = nk_seo_dienst( nk_seo_pad( $post ) );
	if ( $dienst ) {
		return nk_seo_kort( $dienst['titel'] . ': ' . lcfirst( $dienst['kort'] ) . '. ' . nk_seo_naam() . ', ' . nk_optie( 'plaats' ) . '.' );
	}
	$inhoud = nk_seo_kort( (string) $post->post_content );
	return $inhoud !== '' ? $inhoud : nk_seo_kort( get_bloginfo( 'description' ) );
}

function nk_seo_beschrijving( $post = null ): string {
	$post  = get_post( $post );
	$eigen = $post ? trim( (string) get_post_meta( $post->ID, 'nk_seo_beschrijving', true ) ) : '';
	return $eigen !== '' ? $eigen : nk_seo_beschrijving_auto( $post );
}

/* -------------------------------------------------------------------------
 * Deelafbeelding
 * ---------------------------------------------------------------------- */

add_action( 'customize_register', function ( WP_Customize_Manager $wpc ) {
	$wpc->add_setting( 'nk_deelbeeld', [ 'default' => 0, 'sanitize_callback' => 'absint' ] );
	$wpc->add_control( new WP_Customize_Media_Control( $wpc, 'nk_deelbeeld', [
		'label'       => 'Standaard deelafbeelding',
		'description' => 'Beeld bij een gedeelde link (WhatsApp, LinkedIn) als een pagina geen eigen beeld heeft. Liefst 1200 x 630 pixels, liggend.',
		'section'     => 'nk_bedrijf',
		'mime_type'   => 'image',
	] ) );
}, 30 );

// [url, breedte, hoogte, alt] of [].
function nk_seo_beeld( $post = null ): array {
	$post = get_post( $post );
	$id   = $post ? (int) get_post_thumbnail_id( $post ) : 0;
	if ( ! $id && $post && $post->post_type === 'nk_project' ) {
		$p  = nk_project( $post );
		$id = $p['na'] ?: ( $p['fotos'][0] ?? 0 );
	}
	if ( ! $id ) {
		$id = (int) get_theme_mod( 'nk_deelbeeld', 0 );
	}
	if ( $id && ( $bron = wp_get_attachment_image_src( $id, 'large' ) ) ) {
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		return [ $bron[0], (int) $bron[1], (int) $bron[2], $alt ];
	}
	return [ get_template_directory_uri() . '/assets/img/deelbeeld.jpg', 1200, 630, nk_seo_naam() ];
}

/* -------------------------------------------------------------------------
 * Head: description, Open Graph, favicon, JSON-LD
 * ---------------------------------------------------------------------- */

// Zet een SEO-plugin (Yoast, Rank Math, SEOPress, AIOSEO) dit al neer, dan niet dubbel.
function nk_seo_plugin_actief(): bool {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

add_action( 'wp_head', function () {
	if ( nk_seo_plugin_actief() ) {
		return;
	}
	$post   = is_singular() ? get_queried_object() : null;
	$url    = $post ? get_permalink( $post ) : home_url( '/' );
	$titel  = $post && in_array( $post->post_type, nk_seo_posttypes(), true ) ? nk_seo_titel( $post ) : wp_get_document_title();
	$besch  = $post ? nk_seo_beschrijving( $post ) : nk_seo_kort( get_bloginfo( 'description' ) );
	$beeld  = nk_seo_beeld( $post );
	$type   = $post && $post->post_type === 'nk_project' ? 'article' : 'website';

	echo "\n<!-- NK vindbaarheid -->\n";
	if ( $besch !== '' ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $besch ) );
	}
	$og = [
		'og:locale'      => 'nl_NL',
		'og:site_name'   => nk_seo_naam(),
		'og:type'        => $type,
		'og:title'       => $titel,
		'og:description' => $besch,
		'og:url'         => $url,
		'og:image'       => $beeld[0],
		'og:image:width' => (string) $beeld[1],
		'og:image:height'=> (string) $beeld[2],
		'og:image:alt'   => $beeld[3],
	];
	foreach ( array_filter( $og, 'strlen' ) as $eigenschap => $waarde ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $eigenschap ), esc_attr( $waarde ) );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $beeld[1] >= 600 && $beeld[1] > $beeld[2] ? 'summary_large_image' : 'summary' );

	if ( ! has_site_icon() ) {
		$map = get_template_directory_uri() . '/assets/img/favicon/';
		printf( '<link rel="icon" href="%s" sizes="any">' . "\n", esc_url( $map . 'favicon.ico' ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="192x192">' . "\n", esc_url( $map . 'icon-192.png' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $map . 'apple-touch-icon.png' ) );
	}

	echo '<script type="application/ld+json">' . wp_json_encode( nk_seo_schema( $post ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 2 );

// Structured data als één @graph.
function nk_seo_schema( $post = null ): array {
	$home    = home_url( '/' );
	$naam    = nk_seo_naam();
	$persoon = nk_globaal_optie( 'contactpersoon' );
	[ $plaats, $regio ] = nk_seo_plaats();

	$diensten = [];
	foreach ( nk_diensten() as $info ) {
		foreach ( $info['diensten'] as $d ) {
			$diensten[] = [
				'@type'       => 'Offer',
				'itemOffered' => [ '@type' => 'Service', 'name' => $d['titel'], 'description' => $d['kort'], 'url' => nk_pagina_url( $d['pad'] ) ],
			];
		}
	}
	$same_as = array_values( array_filter( [ nk_optie( 'linkedin' ), nk_optie( 'instagram' ), nk_optie( 'facebook' ) ] ) );

	$bedrijf = [
		'@type'           => 'ProfessionalService',
		'@id'             => $home . '#bedrijf',
		'name'            => $naam,
		'url'             => $home,
		'slogan'          => nk_optie( 'slogan' ),
		'description'     => nk_seo_beschrijving( (int) get_option( 'page_on_front' ) ?: null ),
		'logo'            => [ '@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/assets/img/logo.png', 'width' => 360, 'height' => 323 ],
		'telephone'       => substr( nk_tel_href(), 4 ),
		'email'           => nk_optie( 'email' ),
		'address'         => array_filter( [ '@type' => 'PostalAddress', 'addressLocality' => $plaats, 'addressRegion' => $regio, 'addressCountry' => 'NL' ] ),
		'areaServed'      => [ [ '@type' => 'Country', 'name' => 'Nederland' ], [ '@type' => 'Place', 'name' => 'Noordzee (offshore)' ] ],
		'founder'         => [ '@id' => $home . '#persoon' ],
		'knowsAbout'      => array_map( fn( $o ) => $o['itemOffered']['name'], $diensten ),
		'hasOfferCatalog' => [ '@type' => 'OfferCatalog', 'name' => 'Diensten', 'itemListElement' => $diensten ],
	];
	$portret = (int) nk_globaal_optie( 'portret' );
	$beeld   = $portret ? wp_get_attachment_image_url( $portret, 'large' ) : '';
	if ( $beeld ) {
		$bedrijf['image'] = $beeld;
	}
	if ( $same_as ) {
		$bedrijf['sameAs'] = $same_as;
	}
	if ( nk_seo_ingevuld( nk_optie( 'kvk' ) ) ) {
		$bedrijf['identifier'] = [ '@type' => 'PropertyValue', 'propertyID' => 'KvK', 'value' => nk_optie( 'kvk' ) ];
	}
	if ( nk_seo_ingevuld( nk_optie( 'btw' ) ) ) {
		$bedrijf['vatID'] = nk_optie( 'btw' );
	}

	$graph = [
		[ '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => $naam, 'inLanguage' => 'nl-NL', 'publisher' => [ '@id' => $home . '#bedrijf' ] ],
		$bedrijf,
		array_filter( [
			'@type'    => 'Person',
			'@id'      => $home . '#persoon',
			'name'     => $persoon,
			'jobTitle' => 'Technicus on- en offshore',
			'worksFor' => [ '@id' => $home . '#bedrijf' ],
			'image'    => $beeld ?: null,
			'url'      => nk_pagina_url( 'over-ons' ),
		] ),
	];

	$post = get_post( $post );
	if ( ! $post ) {
		return [ '@context' => 'https://schema.org', '@graph' => $graph ];
	}

	$url  = get_permalink( $post );
	$pad  = nk_seo_pad( $post );
	$soort = [ 'contact' => 'ContactPage', 'over-ons' => 'AboutPage', 'projecten' => 'CollectionPage', 'diensten' => 'CollectionPage' ][ $pad ] ?? 'WebPage';
	$pagina = [
		'@type'       => $soort,
		'@id'         => $url . '#pagina',
		'url'         => $url,
		'name'        => nk_seo_titel( $post ),
		'description' => nk_seo_beschrijving( $post ),
		'inLanguage'  => 'nl-NL',
		'isPartOf'    => [ '@id' => $home . '#website' ],
		'about'       => [ '@id' => $home . '#bedrijf' ],
	];

	// Kruimelpad: home, bovenliggende pagina's of Projecten, de pagina zelf.
	$is_home = (int) get_option( 'page_on_front' ) === $post->ID;
	if ( ! $is_home ) {
		$stappen = [ [ 'Home', $home ] ];
		if ( $post->post_type === 'nk_project' ) {
			$stappen[] = [ 'Projecten', nk_pagina_url( 'projecten' ) ];
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ouder ) {
			$stappen[] = [ wp_specialchars_decode( get_the_title( $ouder ), ENT_QUOTES ), get_permalink( $ouder ) ];
		}
		$stappen[] = [ wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ), $url ];
		$graph[]   = [
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#kruimelpad',
			'itemListElement' => array_map( fn( $s, $i ) => [ '@type' => 'ListItem', 'position' => $i + 1, 'name' => $s[0], 'item' => $s[1] ], $stappen, array_keys( $stappen ) ),
		];
		$pagina['breadcrumb'] = [ '@id' => $url . '#kruimelpad' ];
	}

	$dienst = nk_seo_dienst( $pad );
	if ( $dienst ) {
		$graph[] = [
			'@type'       => 'Service',
			'@id'         => $url . '#dienst',
			'name'        => $dienst['titel'],
			'serviceType' => $dienst['titel'],
			'description' => nk_seo_beschrijving( $post ),
			'url'         => $url,
			'provider'    => [ '@id' => $home . '#bedrijf' ],
			'areaServed'  => $dienst['groep'] === 'offshore'
				? [ [ '@type' => 'Place', 'name' => 'Noordzee (offshore)' ], [ '@type' => 'Country', 'name' => 'Nederland' ] ]
				: [ '@type' => 'Country', 'name' => 'Nederland' ],
		];
		$pagina['mainEntity'] = [ '@id' => $url . '#dienst' ];
	}

	$beeld_pagina = nk_seo_beeld( $post );
	if ( ! str_contains( $beeld_pagina[0], '/assets/img/deelbeeld.jpg' ) ) {
		$pagina['primaryImageOfPage'] = [ '@type' => 'ImageObject', 'url' => $beeld_pagina[0], 'width' => $beeld_pagina[1], 'height' => $beeld_pagina[2] ];
	}
	$graph[] = $pagina;

	return [ '@context' => 'https://schema.org', '@graph' => $graph ];
}

/* -------------------------------------------------------------------------
 * /llms.txt
 * ---------------------------------------------------------------------- */

// Na init: dan zijn projecten en permalinks geregistreerd.
add_action( 'wp_loaded', function () {
	$pad  = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$basis = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $pad !== $basis . '/llms.txt' ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	echo nk_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput -- platte tekst
	exit;
} );

function nk_llms_txt(): string {
	$naam    = nk_seo_naam();
	$persoon = nk_globaal_optie( 'contactpersoon' );
	$regel   = fn( string $titel, string $url, string $tekst = '' ) => '- [' . $titel . '](' . $url . ')' . ( $tekst !== '' ? ': ' . $tekst : '' );

	$uit   = [];
	$uit[] = '# ' . $naam;
	$uit[] = '';
	$uit[] = '> ' . $naam . ' is het bedrijf van ' . $persoon . ', technicus on- en offshore uit ' . nk_optie( 'plaats' ) . '. '
		. 'Voor onderhoud, storingen, stops en projecten in heel Nederland en offshore op de Noordzee. Eén vast aanspreekpunt.';
	$uit[] = '';
	$uit[] = 'Deze site is in het Nederlands. Hieronder staan de belangrijkste pagina\'s met een korte omschrijving.';
	$uit[] = '';

	$uit[] = '## Contact';
	$uit[] = '';
	$uit[] = '- Contactpersoon: ' . $persoon;
	$uit[] = '- Telefoon: ' . nk_optie( 'telefoon' );
	$uit[] = '- WhatsApp: ' . nk_whatsapp_href();
	$uit[] = '- E-mail: ' . nk_optie( 'email' );
	$uit[] = '- Vestiging: ' . nk_optie( 'plaats' );
	if ( nk_globaal_optie( 'bereikbaar' ) !== '' ) {
		$uit[] = '- ' . nk_globaal_optie( 'bereikbaar' );
	}
	if ( nk_seo_ingevuld( nk_optie( 'kvk' ) ) ) {
		$uit[] = '- KvK: ' . nk_optie( 'kvk' );
	}
	$uit[] = $regel( 'Contactpagina', nk_pagina_url( 'contact' ) );
	$uit[] = '';

	$uit[] = '## Diensten';
	$uit[] = '';
	foreach ( nk_diensten() as $info ) {
		foreach ( $info['diensten'] as $d ) {
			$pagina = get_page_by_path( $d['pad'] );
			$tekst  = $pagina ? nk_seo_beschrijving( $pagina ) : $d['kort'];
			$uit[]  = $regel( $d['titel'] . ' (' . strtolower( $info['titel'] ) . ')', nk_pagina_url( $d['pad'] ), $tekst );
		}
	}
	$uit[] = '';

	$uit[] = '## Over het bedrijf';
	$uit[] = '';
	foreach ( [ 'over-ons', 'certificeringen', 'diensten', 'projecten' ] as $pad ) {
		$pagina = get_page_by_path( $pad );
		if ( $pagina && $pagina->post_status === 'publish' ) {
			$uit[] = $regel( wp_specialchars_decode( get_the_title( $pagina ), ENT_QUOTES ), get_permalink( $pagina ), nk_seo_beschrijving( $pagina ) );
		}
	}
	$uit[] = '';

	$projecten = get_posts( [ 'post_type' => 'nk_project', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order date', 'order' => 'DESC' ] );
	if ( $projecten ) {
		$uit[] = '## Projecten';
		$uit[] = '';
		foreach ( $projecten as $project ) {
			$p     = nk_project( $project );
			$wat   = implode( ', ', array_filter( [ $p['dienst'], $p['plaats'], $p['jaar'] ] ) );
			$tekst = trim( ( $wat !== '' ? $wat . '. ' : '' ) . nk_seo_kort( $p['intro'], 200 ) );
			$uit[] = $regel( $p['titel'], $p['url'], $tekst );
		}
		$uit[] = '';
	}

	return implode( "\n", $uit );
}
