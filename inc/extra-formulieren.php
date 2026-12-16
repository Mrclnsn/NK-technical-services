<?php
/**
 * Formulieren: de aanvraag in 3 stappen (paneel en homepageblok) en het contactformulier.
 *
 * - Markup van de aanvraag: nk_aanvraag_formulier() (gedeeld door paneel en widget).
 * - Verwerking: admin-post.php (zonder JavaScript, redirect terug met melding) en
 *   admin-ajax.php (fetch, JSON-antwoord). Beide met action "nk_formulier".
 * - Opslag als post type nk_aanvraag (niet publiek, wel in het beheer) en e-mail naar nk_optie('email').
 * - Bijlagen staan in een afgeschermde map (uploads/nk-aanvragen) met willekeurige namen,
 *   buiten de mediabibliotheek. Openen kan alleen ingelogd, via admin-post.php?action=nk_bijlage.
 */

defined( 'ABSPATH' ) || exit;

/* --------------------------------------------------------------------------
   Keuzes
   -------------------------------------------------------------------------- */

// Stap 1: waar loop je tegenaan? sleutel => [titel, omschrijving].
function nk_aanvraag_keuzes(): array {
	return [
		'storing'           => [ 'Storing', 'Er staat iets stil' ],
		'gepland-onderhoud' => [ 'Gepland onderhoud', 'Mechanisch, rotating' ],
		'onderhoudsstop'    => [ 'Onderhoudsstop', 'Voorman of coördinatie' ],
		'laswerk'           => [ 'Laswerk', 'PE volgens NTA 8776' ],
		// Afvangoptie: met een eigen omschrijving (veld "anders").
		'anders'            => [ 'Anders, namelijk…', 'Iets wat er niet tussen staat' ],
	];
}

function nk_aanvraag_wanneer(): array {
	return [ 'Zo snel mogelijk', 'Deze week', 'Binnen een maand', 'Gepland, datum volgt' ];
}

function nk_aanvraag_waar(): array {
	return [ 'Onshore', 'Offshore' ];
}

function nk_aanvraag_contactvia(): array {
	return [ 'Bellen', 'WhatsApp', 'E-mail' ];
}

// Onderwerpen van het contactformulier: alle diensten plus "Iets anders".
function nk_contact_onderwerpen(): array {
	$lijst = [];
	foreach ( nk_diensten() as $groep ) {
		foreach ( $groep['diensten'] as $dienst ) {
			$lijst[] = $dienst['titel'];
		}
	}
	$lijst[] = 'Iets anders';
	return $lijst;
}

/**
 * Zet een vrije keuzewaarde (sleutel of titel, bijv. uit data-nk-aanvraag) om naar een sleutel.
 */
function nk_aanvraag_keuze_sleutel( string $waarde ): string {
	$waarde = sanitize_title( $waarde );
	foreach ( nk_aanvraag_keuzes() as $sleutel => [ $titel ] ) {
		if ( $waarde === $sleutel || $waarde === sanitize_title( $titel ) ) {
			return $sleutel;
		}
	}
	return '';
}

/* --------------------------------------------------------------------------
   Meldingen voor bezoekers zonder JavaScript
   -------------------------------------------------------------------------- */

// Melding na een redirect: alleen voor het formulier met dit id.
function nk_formulier_melding( string $formulier_id ): array {
	static $melding = null;
	if ( $melding === null ) {
		$melding = [];
		$token   = isset( $_GET['nk_melding'] ) ? sanitize_key( wp_unslash( $_GET['nk_melding'] ) ) : '';
		if ( $token !== '' ) {
			$opgeslagen = get_transient( 'nk_melding_' . $token );
			$melding    = is_array( $opgeslagen ) ? $opgeslagen : [];
			// Eén keer tonen: de link met het token geeft daarna niets meer prijs.
			delete_transient( 'nk_melding_' . $token );
		}
	}
	return ( $melding['formulier_id'] ?? '' ) === $formulier_id ? $melding : [];
}

// Foutmelding onder een veld (leeg en verborgen als er geen fout is).
function nk_veld_fout( string $id, array $fouten, string $naam ): string {
	$tekst = $fouten[ $naam ] ?? '';
	return sprintf(
		'<p class="nk-veld__fout" id="%s-fout"%s>%s</p>',
		esc_attr( $id ),
		$tekst === '' ? ' hidden' : '',
		esc_html( $tekst )
	);
}

// Attributen voor een veld met (mogelijke) fout.
function nk_veld_attrs( string $id, array $fouten, string $naam ): string {
	$attrs = sprintf( ' id="%1$s" aria-describedby="%1$s-fout"', esc_attr( $id ) );
	if ( ! empty( $fouten[ $naam ] ) ) {
		$attrs .= ' aria-invalid="true"';
	}
	return $attrs;
}

// Adres waar het formulier naartoe gaat. Action, formulier en id staan in de query,
// zodat ze er ook zijn als PHP de body weggooit (groter dan post_max_size).
function nk_formulier_actie_url( string $formulier, string $formulier_id ): string {
	return add_query_arg( [
		'action'          => 'nk_formulier',
		'nk_formulier'    => $formulier,
		'nk_formulier_id' => $formulier_id,
	], admin_url( 'admin-post.php' ) );
}

// Verborgen velden die elk formulier nodig heeft.
function nk_formulier_verborgen( string $formulier, string $formulier_id ): string {
	$html  = '<input type="hidden" name="action" value="nk_formulier">';
	$html .= '<input type="hidden" name="nk_formulier" value="' . esc_attr( $formulier ) . '">';
	$html .= '<input type="hidden" name="nk_formulier_id" value="' . esc_attr( $formulier_id ) . '">';
	$html .= '<input type="hidden" name="nk_start" value="' . esc_attr( (string) time() ) . '">';
	$html .= wp_nonce_field( 'nk_formulier', 'nk_nonce', true, false );
	// Honeypot: echte bezoekers zien en vullen dit veld niet.
	$html .= '<div class="nk-honing" aria-hidden="true"><label>Website<input type="text" name="nk_website" value="" tabindex="-1" autocomplete="off"></label></div>';
	return $html;
}

/* --------------------------------------------------------------------------
   Markup: aanvraag in 3 stappen
   -------------------------------------------------------------------------- */

/**
 * Het stappenformulier.
 * $opties: id (uniek per pagina), context (paneel of blok), kop_tag (h2/h3).
 */
function nk_aanvraag_formulier( array $opties = [] ): string {
	$id      = sanitize_html_class( $opties['id'] ?? 'nk-aanvraag' );
	$context = ( $opties['context'] ?? 'blok' ) === 'paneel' ? 'paneel' : 'blok';
	$kop     = in_array( $opties['kop_tag'] ?? 'h3', [ 'h2', 'h3' ], true ) ? $opties['kop_tag'] : 'h3';

	$melding = nk_formulier_melding( $id );
	$fouten  = $melding['fouten'] ?? [];
	$oud     = $melding['waarden'] ?? [];
	$klaar   = ( $melding['status'] ?? '' ) === 'ok';

	$keuzes   = nk_aanvraag_keuzes();
	$gekozen  = $oud['keuze'] ?? '';
	$tel      = nk_optie( 'telefoon' );
	$voornaam = nk_voornaam();

	$waarde = fn( string $naam, string $standaard = '' ) => (string) ( $oud[ $naam ] ?? $standaard );

	$chips = function ( string $naam, array $opties_lijst, string $standaard, string $label ) use ( $id, $waarde ) {
		$groep = $id . '-' . $naam;
		$html  = '<div class="nk-chips" role="radiogroup" aria-labelledby="' . esc_attr( $groep ) . '-label">';
		$html .= '<p class="nk-veld__label" id="' . esc_attr( $groep ) . '-label">' . esc_html( $label ) . '</p>';
		$html .= '<div class="nk-chips__lijst">';
		foreach ( $opties_lijst as $optie ) {
			$html .= sprintf(
				'<label class="nk-chip"><input type="radio" name="%s" value="%s"%s><span class="nk-chip__vlak">%s<span>%s</span></span></label>',
				esc_attr( $naam ),
				esc_attr( $optie ),
				checked( $waarde( $naam, $standaard ), $optie, false ),
				nk_icoon( 'vink', 16, 'nk-chip__vink' ),
				esc_html( $optie )
			);
		}
		return $html . '</div></div>';
	};

	$samenvatting = function () use ( $keuzes, $gekozen ) {
		$titel = $keuzes[ $gekozen ][0] ?? '';
		return '<div class="nk-aanvraag__samenvatting">'
			. '<p>' . nk_icoon( 'vink', 16 ) . '<span data-nk-samenvatting>' . esc_html( $titel ) . '</span></p>'
			. '<button type="button" class="nk-aanvraag__wijzig" data-nk-wijzig>Wijzig<span class="nk-sr-only"> keuze</span></button>'
			. '</div>';
	};

	$terug = '<button type="button" class="nk-aanvraag__terug" data-nk-terug><span aria-hidden="true">←</span> Terug</button>';

	ob_start();
	?>
	<form class="nk-aanvraag nk-aanvraag--<?php echo esc_attr( $context ); ?><?php echo $klaar ? ' is-verstuurd' : ''; ?>" id="<?php echo esc_attr( $id ); ?>" action="<?php echo esc_url( nk_formulier_actie_url( 'aanvraag', $id ) ); ?>" method="post" enctype="multipart/form-data" novalidate data-nk-formulier="aanvraag" data-nk-stappen>
		<?php echo nk_formulier_verborgen( 'aanvraag', $id ); ?>

		<div class="nk-aanvraag__voortgang">
			<p class="nk-aanvraag__stapnaam" data-nk-stapnaam aria-live="polite"><?php echo $klaar ? 'Aanvraag verstuurd' : 'Stap 1 van 3 · Wat speelt er?'; ?></p>
			<div class="nk-aanvraag__balk" aria-hidden="true"><span class="is-actief"></span><span></span><span></span></div>
		</div>

		<p class="nk-formulier__melding" role="alert" data-nk-melding<?php echo empty( $fouten['algemeen'] ) ? ' hidden' : ''; ?>><?php echo esc_html( $fouten['algemeen'] ?? '' ); ?></p>

		<div class="nk-aanvraag__stap is-actief" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-kop-1" data-nk-stap="1" data-titel="Wat speelt er?">
			<<?php echo $kop; ?> class="nk-aanvraag__kop" id="<?php echo esc_attr( $id ); ?>-kop-1" tabindex="-1">Waar loop je tegenaan?</<?php echo $kop; ?>>
			<div class="nk-keuzes" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id ); ?>-kop-1" aria-describedby="<?php echo esc_attr( $id ); ?>-keuze-fout">
				<?php foreach ( $keuzes as $sleutel => [ $titel, $sub ] ) : ?>
					<label class="nk-keuze<?php echo $sleutel === 'anders' ? ' nk-keuze--anders' : ''; ?>">
						<input type="radio" name="keuze" value="<?php echo esc_attr( $sleutel ); ?>" data-titel="<?php echo esc_attr( $titel ); ?>"<?php checked( $gekozen, $sleutel ); ?> required>
						<span class="nk-keuze__radio" aria-hidden="true"></span>
						<span class="nk-keuze__tekst">
							<span class="nk-keuze__titel"><?php echo esc_html( $titel ); ?></span>
							<span class="nk-keuze__sub"><?php echo esc_html( $sub ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php echo nk_veld_fout( $id . '-keuze', $fouten, 'keuze' ); ?>

			<div class="nk-veld nk-aanvraag__anders" data-nk-anders>
				<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-anders">Wat speelt er?</label>
				<input class="nk-veld__invoer" type="text" name="anders" maxlength="120" value="<?php echo esc_attr( $waarde( 'anders' ) ); ?>" placeholder="Bijv. hydrauliek lekt of montage nieuwe machine"<?php echo nk_veld_attrs( $id . '-anders', $fouten, 'anders' ); ?>>
				<?php echo nk_veld_fout( $id . '-anders', $fouten, 'anders' ); ?>
			</div>

			<div class="nk-veld">
				<label class="nk-upload">
					<input class="nk-upload__invoer" type="file" name="foto" accept="image/*,application/pdf" data-nk-upload<?php echo nk_veld_attrs( $id . '-foto', $fouten, 'foto' ); ?>>
					<?php echo nk_icoon( 'upload', 28 ); ?>
					<span class="nk-upload__tekst">
						<span class="nk-upload__titel" data-nk-upload-naam data-standaard="Voeg een foto toe">Voeg een foto toe</span>
						<span class="nk-upload__sub">Optioneel. Een foto zegt vaak meer dan een uitleg.</span>
					</span>
				</label>
				<?php echo nk_veld_fout( $id . '-foto', $fouten, 'foto' ); ?>
			</div>

			<div class="nk-aanvraag__acties">
				<p class="nk-aanvraag__bel">Liever bellen? <a href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo esc_html( $tel ); ?></a></p>
				<button type="button" class="nk-btn nk-btn--primair" data-nk-volgende>Volgende stap</button>
			</div>
		</div>

		<div class="nk-aanvraag__stap" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-kop-2" data-nk-stap="2" data-titel="Waar en wanneer">
			<?php echo $samenvatting(); ?>
			<<?php echo $kop; ?> class="nk-aanvraag__kop" id="<?php echo esc_attr( $id ); ?>-kop-2" tabindex="-1">Waar en wanneer?</<?php echo $kop; ?>>

			<div class="nk-veld">
				<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-locatie">Locatie</label>
				<input class="nk-veld__invoer" type="text" name="locatie" autocomplete="address-level2" required value="<?php echo esc_attr( $waarde( 'locatie' ) ); ?>" placeholder="Plaats of locatie, bijv. Emmen of windpark Gemini" data-placeholder-mobiel="Bijv. Emmen of windpark Gemini"<?php echo nk_veld_attrs( $id . '-locatie', $fouten, 'locatie' ); ?>>
				<?php echo nk_veld_fout( $id . '-locatie', $fouten, 'locatie' ); ?>
			</div>

			<?php echo $chips( 'wanneer', nk_aanvraag_wanneer(), 'Zo snel mogelijk', 'Wanneer?' ); ?>
			<?php echo $chips( 'waar', nk_aanvraag_waar(), 'Onshore', 'Waar is het werk?' ); ?>

			<div class="nk-veld">
				<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-omschrijving">Wat speelt er? (optioneel)</label>
				<textarea class="nk-veld__invoer nk-veld__invoer--tekstvak" name="omschrijving" rows="5" placeholder="Bijv. pomp maakt lawaai en lekt sinds vanochtend"<?php echo nk_veld_attrs( $id . '-omschrijving', $fouten, 'omschrijving' ); ?>><?php echo esc_textarea( $waarde( 'omschrijving' ) ); ?></textarea>
				<?php echo nk_veld_fout( $id . '-omschrijving', $fouten, 'omschrijving' ); ?>
			</div>

			<div class="nk-aanvraag__acties">
				<?php echo $terug; ?>
				<button type="button" class="nk-btn nk-btn--primair" data-nk-volgende>Volgende stap</button>
			</div>
		</div>

		<div class="nk-aanvraag__stap" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-kop-3" data-nk-stap="3" data-titel="Contact">
			<?php echo $samenvatting(); ?>
			<<?php echo $kop; ?> class="nk-aanvraag__kop" id="<?php echo esc_attr( $id ); ?>-kop-3" tabindex="-1">Hoe bereik ik je?</<?php echo $kop; ?>>

			<div class="nk-velden-rij">
				<div class="nk-veld">
					<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-naam">Naam</label>
					<input class="nk-veld__invoer" type="text" name="naam" autocomplete="name" value="<?php echo esc_attr( $waarde( 'naam' ) ); ?>" placeholder="Voor- en achternaam"<?php echo nk_veld_attrs( $id . '-naam', $fouten, 'naam' ); ?>>
					<?php echo nk_veld_fout( $id . '-naam', $fouten, 'naam' ); ?>
				</div>
				<div class="nk-veld">
					<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-bedrijf">Bedrijf</label>
					<input class="nk-veld__invoer" type="text" name="bedrijf" autocomplete="organization" value="<?php echo esc_attr( $waarde( 'bedrijf' ) ); ?>" placeholder="Bedrijfsnaam"<?php echo nk_veld_attrs( $id . '-bedrijf', $fouten, 'bedrijf' ); ?>>
					<?php echo nk_veld_fout( $id . '-bedrijf', $fouten, 'bedrijf' ); ?>
				</div>
			</div>

			<div class="nk-veld">
				<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-telefoon">Telefoonnummer</label>
				<input class="nk-veld__invoer" type="tel" name="telefoon" autocomplete="tel" inputmode="tel" required value="<?php echo esc_attr( $waarde( 'telefoon' ) ); ?>" placeholder="06 12 34 56 78"<?php echo nk_veld_attrs( $id . '-telefoon', $fouten, 'telefoon' ); ?>>
				<?php echo nk_veld_fout( $id . '-telefoon', $fouten, 'telefoon' ); ?>
			</div>

			<div class="nk-veld">
				<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-email">E-mail (optioneel)</label>
				<input class="nk-veld__invoer" type="email" name="email" autocomplete="email" value="<?php echo esc_attr( $waarde( 'email' ) ); ?>" placeholder="naam@bedrijf.nl"<?php echo nk_veld_attrs( $id . '-email', $fouten, 'email' ); ?>>
				<?php echo nk_veld_fout( $id . '-email', $fouten, 'email' ); ?>
			</div>

			<?php echo $chips( 'contactvia', nk_aanvraag_contactvia(), 'Bellen', 'Liefst contact via' ); ?>

			<?php if ( nk_globaal_optie( 'google_score' ) !== '' ) : ?>
				<div class="nk-aanvraag__bewijs">
					<p class="nk-aanvraag__score"><?php echo esc_html( nk_globaal_optie( 'google_score' ) ); ?></p>
					<div>
						<p class="nk-aanvraag__sterren"><span aria-hidden="true">★★★★★</span> <?php echo esc_html( nk_globaal_optie( 'google_aantal' ) ); ?> Google-reviews</p>
						<p class="nk-aanvraag__belofte">Spoed: reactie binnen het uur. Overig: dezelfde werkdag.</p>
					</div>
				</div>
			<?php endif; ?>

			<p class="nk-aanvraag__privacy">
				Ik gebruik je gegevens alleen voor deze aanvraag.
				<?php if ( nk_optie( 'privacy_url' ) ) : ?>
					Lees de <a href="<?php echo esc_url( nk_optie( 'privacy_url' ) ); ?>">privacyverklaring</a>.
				<?php else : ?>
					Lees de privacyverklaring.
				<?php endif; ?>
			</p>

			<div class="nk-aanvraag__acties">
				<?php echo $terug; ?>
				<button type="submit" class="nk-btn nk-btn--primair" data-nk-verstuur>Verstuur aanvraag</button>
			</div>
		</div>

		<div class="nk-aanvraag__bedankt" data-nk-bedankt tabindex="-1"<?php echo $klaar ? '' : ' hidden'; ?>>
			<span class="nk-aanvraag__vink" aria-hidden="true"><?php echo nk_icoon( 'vink', 32 ); ?></span>
			<<?php echo $kop; ?> class="nk-aanvraag__kop" data-nk-bedankt-titel><?php echo esc_html( $melding['titel'] ?? 'Bedankt. Je aanvraag is binnen.' ); ?></<?php echo $kop; ?>>
			<p class="nk-aanvraag__bedankt-tekst">Je aanvraag is binnen. Is het spoed? Bel direct <a href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo esc_html( $tel ); ?></a>.</p>
			<div class="nk-aanvraag__overzicht">
				<p class="nk-aanvraag__overzicht-label">Je aanvraag</p>
				<p class="nk-aanvraag__overzicht-keuze" data-nk-overzicht-keuze><?php echo esc_html( $melding['keuze'] ?? '' ); ?></p>
				<p class="nk-aanvraag__overzicht-contact" data-nk-overzicht-contact><?php echo esc_html( $melding['contact'] ?? '' ); ?></p>
			</div>
			<div class="nk-aanvraag__intussen">
				<p class="nk-aanvraag__overzicht-label">Intussen</p>
				<a class="nk-aanvraag__link" href="<?php echo esc_url( nk_pagina_url( 'projecten' ) ); ?>">Bekijk recente projecten<?php echo nk_icoon( 'pijl', 20 ); ?></a>
				<?php if ( nk_globaal_optie( 'inhuurprofiel' ) ) : ?>
					<a class="nk-aanvraag__link" href="<?php echo esc_url( nk_globaal_optie( 'inhuurprofiel' ) ); ?>" download>Download inhuurprofiel (pdf)<?php echo nk_icoon( 'pijl', 20 ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</form>
	<?php
	return (string) ob_get_clean();
}

/* --------------------------------------------------------------------------
   Post type nk_aanvraag
   -------------------------------------------------------------------------- */

add_action( 'init', function () {
	register_post_type( 'nk_aanvraag', [
		'labels'          => [
			'name'               => 'Aanvragen',
			'singular_name'      => 'Aanvraag',
			'menu_name'          => 'Aanvragen',
			'all_items'          => 'Alle aanvragen',
			'edit_item'          => 'Aanvraag bekijken',
			'search_items'       => 'Aanvragen zoeken',
			'not_found'          => 'Nog geen aanvragen',
			'not_found_in_trash' => 'Geen aanvragen in de prullenbak',
		],
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'menu_position'       => 26,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => [ 'title' ],
		'capability_type'     => 'post',
		'capabilities'        => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap'        => true,
	] );
} );

add_filter( 'manage_nk_aanvraag_posts_columns', function ( array $kolommen ): array {
	return [
		'cb'          => $kolommen['cb'] ?? '',
		'title'       => 'Aanvraag',
		'nk_type'     => 'Formulier',
		'nk_naam'     => 'Naam',
		'nk_telefoon' => 'Telefoon',
		'nk_email'    => 'E-mail',
		'date'        => 'Datum',
	];
} );

add_action( 'manage_nk_aanvraag_posts_custom_column', function ( string $kolom, int $post_id ) {
	switch ( $kolom ) {
		case 'nk_type':
			echo esc_html( get_post_meta( $post_id, '_nk_type', true ) === 'contact' ? 'Contactformulier' : 'Aanvraag in 3 stappen' );
			break;
		case 'nk_naam':
			echo esc_html( (string) get_post_meta( $post_id, '_nk_naam', true ) );
			break;
		case 'nk_telefoon':
			$tel = (string) get_post_meta( $post_id, '_nk_telefoon', true );
			if ( $tel !== '' ) {
				printf( '<a href="%s">%s</a>', esc_url( nk_tel_href( $tel ) ), esc_html( $tel ) );
			}
			break;
		case 'nk_email':
			$mail = (string) get_post_meta( $post_id, '_nk_email', true );
			if ( $mail !== '' ) {
				printf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $mail ) );
			}
			break;
	}
}, 10, 2 );

add_action( 'add_meta_boxes_nk_aanvraag', function () {
	add_meta_box( 'nk_aanvraag_gegevens', 'Gegevens', 'nk_aanvraag_metabox', 'nk_aanvraag', 'normal', 'high' );
	remove_meta_box( 'submitdiv', 'nk_aanvraag', 'side' );
	add_meta_box( 'nk_aanvraag_acties', 'Acties', function ( WP_Post $post ) {
		printf( '<p>Ontvangen op %s</p>', esc_html( get_the_date( 'j F Y, H:i', $post ) ) );
		if ( current_user_can( 'delete_post', $post->ID ) ) {
			printf( '<p><a class="submitdelete" href="%s">Naar de prullenbak</a></p>', esc_url( get_delete_post_link( $post->ID ) ) );
		}
	}, 'nk_aanvraag', 'side' );
} );

function nk_aanvraag_metabox( WP_Post $post ): void {
	$velden   = (array) get_post_meta( $post->ID, '_nk_velden', true );
	$bijlagen = (array) get_post_meta( $post->ID, '_nk_bijlagen', true );
	echo '<table class="widefat striped"><tbody>';
	foreach ( $velden as $label => $waarde ) {
		if ( $waarde === '' ) {
			continue;
		}
		printf( '<tr><th style="width:200px">%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( (string) $waarde ) ) );
	}
	foreach ( $bijlagen as $i => $bijlage ) {
		if ( ! is_array( $bijlage ) || empty( $bijlage['bestand'] ) ) {
			continue;
		}
		$url       = nk_bijlage_url( $post->ID, (int) $i );
		$voorbeeld = str_starts_with( (string) ( $bijlage['type'] ?? '' ), 'image/' ) && $bijlage['type'] !== 'image/heic'
			? sprintf( '<img src="%s" alt="" style="display:block;max-width:300px;height:auto;margin-bottom:4px">%s', esc_url( $url ), esc_html( $bijlage['naam'] ) )
			: esc_html( $bijlage['naam'] );
		printf( '<tr><th>Bijlage</th><td><a href="%s" target="_blank" rel="noopener">%s</a></td></tr>', esc_url( $url ), $voorbeeld );
	}
	echo '</tbody></table>';
}

/* --------------------------------------------------------------------------
   Verwerking
   -------------------------------------------------------------------------- */

add_action( 'admin_post_nk_formulier', 'nk_verwerk_formulier' );
add_action( 'admin_post_nopriv_nk_formulier', 'nk_verwerk_formulier' );
add_action( 'wp_ajax_nk_formulier', 'nk_verwerk_formulier' );
add_action( 'wp_ajax_nopriv_nk_formulier', 'nk_verwerk_formulier' );

// Toegestane bestanden: afbeeldingen en pdf, max. 10 MB.
function nk_upload_mimes(): array {
	return [
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'gif'          => 'image/gif',
		'webp'         => 'image/webp',
		'heic'         => 'image/heic',
		'pdf'          => 'application/pdf',
	];
}

/**
 * Grenzen voor uploads: per bestand, samen en aantal (contactformulier).
 * Houdt rekening met de PHP-instellingen van de server.
 */
function nk_upload_limieten(): array {
	$ini_bestand = wp_convert_hr_to_bytes( (string) ini_get( 'upload_max_filesize' ) );
	$ini_post    = wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
	$bestand     = 10 * MB_IN_BYTES;
	$totaal      = 25 * MB_IN_BYTES;
	if ( $ini_bestand > 0 ) {
		$bestand = min( $bestand, $ini_bestand );
	}
	if ( $ini_post > 0 ) {
		// Ruimte laten voor de tekstvelden.
		$totaal = min( $totaal, max( MB_IN_BYTES, $ini_post - 512 * KB_IN_BYTES ) );
	}
	return [ 'bestand' => $bestand, 'totaal' => $totaal, 'aantal' => 5 ];
}

function nk_mb( int $bytes ): string {
	return rtrim( rtrim( number_format( $bytes / MB_IN_BYTES, 1, ',', '' ), '0' ), ',' ) . ' MB';
}

// Afgeschermde map voor bijlagen. Maakt de map en de afscherming aan als dat nodig is.
function nk_bijlagen_map(): string {
	$uploads = wp_upload_dir( null, false );
	$map     = trailingslashit( $uploads['basedir'] ) . 'nk-aanvragen';
	if ( ! is_dir( $map ) ) {
		wp_mkdir_p( $map );
	}
	if ( ! file_exists( $map . '/.htaccess' ) ) {
		file_put_contents( $map . '/.htaccess', "# Bijlagen van aanvragen: niet rechtstreeks op te vragen.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n" );
	}
	if ( ! file_exists( $map . '/index.php' ) ) {
		file_put_contents( $map . '/index.php', "<?php\n// Stilte.\n" );
	}
	return $map;
}

/**
 * Bewaar een (al gecontroleerd) geüpload bestand in de afgeschermde map, onder een
 * willekeurige naam. Geeft de gegevens voor _nk_bijlagen of een WP_Error.
 */
function nk_bewaar_bijlage( array $bestand ) {
	$check = wp_check_filetype_and_ext( $bestand['tmp_name'], $bestand['name'], nk_upload_mimes() );
	$ext   = $check['ext'] ?: strtolower( pathinfo( $bestand['name'], PATHINFO_EXTENSION ) );
	if ( ! $ext || ! is_uploaded_file( $bestand['tmp_name'] ) ) {
		return new WP_Error( 'nk_bijlage', 'Geen geldig bestand.' );
	}
	$naam = strtolower( wp_generate_password( 32, false, false ) ) . '.' . $ext;
	$pad  = nk_bijlagen_map() . '/' . $naam;
	if ( ! @move_uploaded_file( $bestand['tmp_name'], $pad ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return new WP_Error( 'nk_bijlage', 'Opslaan lukte niet.' );
	}
	@chmod( $pad, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return [
		'bestand' => $naam,
		'naam'    => sanitize_file_name( $bestand['name'] ),
		'type'    => $check['type'] ?: 'application/octet-stream',
		'grootte' => (int) $bestand['size'],
	];
}

function nk_bijlage_pad( array $bijlage ): string {
	$naam = basename( (string) ( $bijlage['bestand'] ?? '' ) );
	return $naam === '' ? '' : nk_bijlagen_map() . '/' . $naam;
}

// Link naar een bijlage; werkt alleen voor ingelogde gebruikers die de aanvraag mogen zien.
function nk_bijlage_url( int $post_id, int $index ): string {
	return add_query_arg( [ 'action' => 'nk_bijlage', 'post' => $post_id, 'i' => $index ], admin_url( 'admin-post.php' ) );
}

add_action( 'admin_post_nk_bijlage', function () {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$index   = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : 0;
	if ( ! $post_id || get_post_type( $post_id ) !== 'nk_aanvraag' || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( 'Geen toegang.', 403 );
	}
	$bijlagen = (array) get_post_meta( $post_id, '_nk_bijlagen', true );
	$bijlage  = $bijlagen[ $index ] ?? null;
	$pad      = is_array( $bijlage ) ? nk_bijlage_pad( $bijlage ) : '';
	if ( $pad === '' || ! is_file( $pad ) ) {
		wp_die( 'Bijlage niet gevonden.', 404 );
	}
	$type   = in_array( $bijlage['type'], nk_upload_mimes(), true ) ? $bijlage['type'] : 'application/octet-stream';
	$inline = in_array( $type, [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf' ], true );
	nocache_headers();
	header( 'Content-Type: ' . $type );
	header( 'Content-Length: ' . filesize( $pad ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( sprintf( 'Content-Disposition: %s; filename="%s"', $inline ? 'inline' : 'attachment', str_replace( '"', '', $bijlage['naam'] ) ) );
	readfile( $pad );
	exit;
} );

// Aanvraag definitief verwijderd: bijlagen mee weg.
add_action( 'before_delete_post', function ( int $post_id ) {
	if ( get_post_type( $post_id ) !== 'nk_aanvraag' ) {
		return;
	}
	foreach ( (array) get_post_meta( $post_id, '_nk_bijlagen', true ) as $bijlage ) {
		$pad = is_array( $bijlage ) ? nk_bijlage_pad( $bijlage ) : '';
		if ( $pad !== '' && is_file( $pad ) ) {
			wp_delete_file( $pad );
		}
	}
} );

/**
 * Losse bestanden uit $_FILES[$veld], ook bij name="veld[]" (meerdere bestanden).
 * Geeft een lijst met bestandsarrays in het formaat van $_FILES.
 */
function nk_upload_bestanden( string $veld ): array {
	if ( empty( $_FILES[ $veld ] ) || ! is_array( $_FILES[ $veld ] ) ) {
		return [];
	}
	$f = $_FILES[ $veld ];
	if ( ! is_array( $f['name'] ) ) {
		return ( $f['error'] ?? UPLOAD_ERR_NO_FILE ) === UPLOAD_ERR_NO_FILE ? [] : [ $f ];
	}
	$lijst = [];
	foreach ( array_keys( $f['name'] ) as $i ) {
		if ( ( $f['error'][ $i ] ?? UPLOAD_ERR_NO_FILE ) === UPLOAD_ERR_NO_FILE ) {
			continue;
		}
		$lijst[] = [
			'name'     => $f['name'][ $i ],
			'type'     => $f['type'][ $i ],
			'tmp_name' => $f['tmp_name'][ $i ],
			'error'    => $f['error'][ $i ],
			'size'     => $f['size'][ $i ],
		];
	}
	return $lijst;
}

// Controle van één bestand. Geeft een foutmelding of een lege string.
function nk_upload_controle( array $bestand ): string {
	$max = nk_upload_limieten()['bestand'];
	if ( (int) $bestand['error'] !== UPLOAD_ERR_OK ) {
		return in_array( (int) $bestand['error'], [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true )
			? 'Dit bestand is te groot. Maximaal ' . nk_mb( $max ) . '.'
			: 'Het uploaden lukte niet. Probeer het opnieuw.';
	}
	if ( (int) $bestand['size'] > $max ) {
		return 'Dit bestand is te groot. Maximaal ' . nk_mb( $max ) . '.';
	}
	$check = wp_check_filetype_and_ext( $bestand['tmp_name'], $bestand['name'], nk_upload_mimes() );
	if ( empty( $check['type'] ) || ! in_array( $check['type'], nk_upload_mimes(), true ) ) {
		return 'Alleen een foto (jpg, png, gif, webp, heic) of pdf is toegestaan.';
	}
	return '';
}

function nk_veld( string $naam ): string {
	return isset( $_POST[ $naam ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $naam ] ) ) : '';
}

function nk_veld_tekst( string $naam ): string {
	return isset( $_POST[ $naam ] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST[ $naam ] ) ) : '';
}

// Telefoonnummer: minimaal 8 cijfers, alleen cijfers, spaties en + - ( ).
function nk_telefoon_geldig( string $tel ): bool {
	return (bool) preg_match( '/^[0-9+\-\s().]{8,20}$/', $tel ) && strlen( preg_replace( '/\D+/', '', $tel ) ) >= 8;
}

/**
 * Wanneer reageert de contactpersoon? Op werkdagen voor 16:00 "vandaag vóór 17:00",
 * anders de volgende werkdag.
 */
function nk_reactie_moment(): string {
	$nu  = current_datetime();
	$dag = (int) $nu->format( 'N' );
	if ( $dag <= 5 && (int) $nu->format( 'G' ) < 16 ) {
		return 'vandaag vóór 17:00';
	}
	if ( $dag <= 4 || $dag === 7 ) {
		return 'morgen';
	}
	return 'maandag';
}

function nk_verwerk_formulier(): void {
	$ajax         = wp_doing_ajax();
	$uit_query    = function ( string $naam ): string {
		return isset( $_REQUEST[ $naam ] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST[ $naam ] ) ) : '';
	};
	$formulier    = $uit_query( 'nk_formulier' ) === 'contact' ? 'contact' : 'aanvraag';
	$formulier_id = sanitize_html_class( $uit_query( 'nk_formulier_id' ) );
	$limieten     = nk_upload_limieten();
	$terug        = wp_get_referer() ?: home_url( '/' );

	$antwoord = function ( bool $gelukt, array $data ) use ( $ajax, $formulier_id, $terug ) {
		if ( $ajax ) {
			$gelukt ? wp_send_json_success( $data ) : wp_send_json_error( $data, 422 );
		}
		// Zonder JavaScript: melding bewaren en terug naar de pagina.
		$token = strtolower( wp_generate_password( 12, false ) );
		set_transient( 'nk_melding_' . $token, array_merge( $data, [
			'formulier_id' => $formulier_id,
			'status'       => $gelukt ? 'ok' : 'fout',
		] ), 10 * MINUTE_IN_SECONDS );
		$url = remove_query_arg( 'nk_melding', $terug );
		wp_safe_redirect( add_query_arg( 'nk_melding', $token, $url ) . ( $formulier_id ? '#' . $formulier_id : '' ) );
		exit;
	};

	// Groter dan post_max_size: PHP heeft de hele body weggegooid.
	if ( empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) {
		$antwoord( false, [ 'fouten' => [
			$formulier === 'contact' ? 'fotos' : 'foto' => 'De bestanden zijn samen te groot. Maximaal ' . nk_mb( $limieten['totaal'] ) . ' in totaal.',
		] ] );
	}

	// Nonce alleen voor ingelogde gebruikers. Voor bezoekers zou een pagina uit de cache
	// een verlopen nonce bevatten en elke aanvraag weigeren; daar beschermen honeypot,
	// invultijd en de limiet per IP.
	if ( is_user_logged_in() && ( ! isset( $_POST['nk_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nk_nonce'] ) ), 'nk_formulier' ) ) ) {
		$antwoord( false, [ 'fouten' => [ 'algemeen' => 'Je sessie is verlopen. Ververs de pagina en probeer het opnieuw.' ] ] );
	}

	// Honeypot en te snel ingevuld: doe alsof het gelukt is, maar sla niets op.
	$start = (int) nk_veld( 'nk_start' );
	if ( nk_veld( 'nk_website' ) !== '' || ( $start && time() - $start < 3 ) ) {
		$antwoord( true, [ 'titel' => 'Bedankt.', 'keuze' => '', 'contact' => '' ] );
	}

	// Eenvoudige rem: maximaal 10 inzendingen per kwartier per IP.
	$ip_sleutel = 'nk_teller_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$teller     = (int) get_transient( $ip_sleutel );
	if ( $teller >= 10 ) {
		$antwoord( false, [ 'fouten' => [ 'algemeen' => 'Te veel inzendingen achter elkaar. Bel ons gerust: ' . nk_optie( 'telefoon' ) . '.' ] ] );
	}

	$fouten  = [];
	$waarden = [];

	if ( $formulier === 'aanvraag' ) {
		$keuzes  = nk_aanvraag_keuzes();
		$waarden = [
			'keuze'        => nk_aanvraag_keuze_sleutel( nk_veld( 'keuze' ) ),
			'anders'       => mb_substr( nk_veld( 'anders' ), 0, 120 ),
			'locatie'      => nk_veld( 'locatie' ),
			'wanneer'      => nk_veld( 'wanneer' ),
			'waar'         => nk_veld( 'waar' ),
			'omschrijving' => nk_veld_tekst( 'omschrijving' ),
			'naam'         => nk_veld( 'naam' ),
			'bedrijf'      => nk_veld( 'bedrijf' ),
			'telefoon'     => nk_veld( 'telefoon' ),
			'email'        => sanitize_email( nk_veld( 'email' ) ),
			'contactvia'   => nk_veld( 'contactvia' ),
		];
		if ( ! in_array( $waarden['wanneer'], nk_aanvraag_wanneer(), true ) ) {
			$waarden['wanneer'] = nk_aanvraag_wanneer()[0];
		}
		if ( ! in_array( $waarden['waar'], nk_aanvraag_waar(), true ) ) {
			$waarden['waar'] = nk_aanvraag_waar()[0];
		}
		if ( ! in_array( $waarden['contactvia'], nk_aanvraag_contactvia(), true ) ) {
			$waarden['contactvia'] = nk_aanvraag_contactvia()[0];
		}

		if ( $waarden['keuze'] === '' ) {
			$fouten['keuze'] = 'Kies wat er speelt.';
		} elseif ( $waarden['keuze'] === 'anders' && $waarden['anders'] === '' ) {
			$fouten['anders'] = 'Vertel kort wat er speelt.';
		}
		if ( $waarden['keuze'] !== 'anders' ) {
			$waarden['anders'] = '';
		}
		if ( $waarden['locatie'] === '' ) {
			$fouten['locatie'] = 'Vul de plaats of locatie in.';
		}
		if ( ! nk_telefoon_geldig( $waarden['telefoon'] ) ) {
			$fouten['telefoon'] = $waarden['telefoon'] === '' ? 'Vul je telefoonnummer in, dan kan ik je bellen.' : 'Dit telefoonnummer klopt niet. Controleer het even.';
		}
		if ( nk_veld( 'email' ) !== '' && ! is_email( $waarden['email'] ) ) {
			$fouten['email'] = 'Dit e-mailadres klopt niet.';
		} elseif ( $waarden['contactvia'] === 'E-mail' && $waarden['email'] === '' ) {
			$fouten['email'] = 'Vul je e-mailadres in als je contact via e-mail wilt.';
		}
		$uploads     = nk_upload_bestanden( 'foto' );
		$upload_veld = 'foto';
		$max_aantal  = 1;
	} else {
		$waarden = [
			'naam'      => nk_veld( 'naam' ),
			'bedrijf'   => nk_veld( 'bedrijf' ),
			'telefoon'  => nk_veld( 'telefoon' ),
			'email'     => sanitize_email( nk_veld( 'email' ) ),
			'onderwerp' => nk_veld( 'onderwerp' ),
			'vraag'     => nk_veld_tekst( 'vraag' ),
		];
		if ( ! in_array( $waarden['onderwerp'], nk_contact_onderwerpen(), true ) ) {
			$waarden['onderwerp'] = '';
		}
		if ( $waarden['naam'] === '' ) {
			$fouten['naam'] = 'Vul je naam in.';
		}
		if ( $waarden['telefoon'] === '' && $waarden['email'] === '' && nk_veld( 'email' ) === '' ) {
			$fouten['telefoon'] = 'Vul je telefoonnummer of e-mailadres in.';
		} elseif ( $waarden['telefoon'] !== '' && ! nk_telefoon_geldig( $waarden['telefoon'] ) ) {
			$fouten['telefoon'] = 'Dit telefoonnummer klopt niet. Controleer het even.';
		}
		if ( nk_veld( 'email' ) !== '' && ! is_email( $waarden['email'] ) ) {
			$fouten['email'] = 'Dit e-mailadres klopt niet.';
		}
		if ( $waarden['vraag'] === '' ) {
			$fouten['vraag'] = 'Vertel kort wat er speelt.';
		}
		$uploads     = nk_upload_bestanden( 'fotos' );
		$upload_veld = 'fotos';
		$max_aantal  = $limieten['aantal'];
	}

	if ( count( $uploads ) > $max_aantal ) {
		$fouten[ $upload_veld ] = $max_aantal === 1 ? 'Kies één bestand.' : 'Maximaal ' . $max_aantal . ' bestanden. Kies er minder.';
	} elseif ( array_sum( array_map( 'intval', array_column( $uploads, 'size' ) ) ) > $limieten['totaal'] ) {
		$fouten[ $upload_veld ] = 'De bestanden zijn samen te groot. Maximaal ' . nk_mb( $limieten['totaal'] ) . ' in totaal.';
	} else {
		foreach ( $uploads as $bestand ) {
			$melding = nk_upload_controle( $bestand );
			if ( $melding !== '' ) {
				$fouten[ $upload_veld ] = $melding;
				break;
			}
		}
	}

	if ( $fouten ) {
		$antwoord( false, [ 'fouten' => $fouten, 'waarden' => $waarden ] );
	}

	// Opslaan.
	if ( $formulier === 'aanvraag' ) {
		$keuze_titel = $waarden['keuze'] === 'anders' ? 'Anders: ' . $waarden['anders'] : $keuzes[ $waarden['keuze'] ][0];
		$titel       = $keuze_titel . ' · ' . ( $waarden['naam'] ?: $waarden['telefoon'] );
		$velden      = [
			'Wat speelt er'     => $keuze_titel,
			'Locatie'           => $waarden['locatie'],
			'Wanneer'           => $waarden['wanneer'],
			'Waar'              => $waarden['waar'],
			'Omschrijving'      => $waarden['omschrijving'],
			'Naam'              => $waarden['naam'],
			'Bedrijf'           => $waarden['bedrijf'],
			'Telefoon'          => $waarden['telefoon'],
			'E-mail'            => $waarden['email'],
			'Liefst contact via'=> $waarden['contactvia'],
		];
	} else {
		$titel  = 'Contact · ' . $waarden['naam'];
		$velden = [
			'Naam'              => $waarden['naam'],
			'Bedrijf'           => $waarden['bedrijf'],
			'Telefoon'          => $waarden['telefoon'],
			'E-mail'            => $waarden['email'],
			'Waar gaat het om'  => $waarden['onderwerp'],
			'Vraag'             => $waarden['vraag'],
		];
	}
	$bron              = esc_url_raw( $terug );
	$velden['Pagina']  = $bron;

	$post_id = wp_insert_post( [
		'post_type'   => 'nk_aanvraag',
		'post_status' => 'private',
		'post_title'  => $titel,
	], true );

	if ( is_wp_error( $post_id ) ) {
		$antwoord( false, [ 'fouten' => [ 'algemeen' => 'Opslaan lukte niet. Bel ons gerust: ' . nk_optie( 'telefoon' ) . '.' ], 'waarden' => $waarden ] );
	}

	update_post_meta( $post_id, '_nk_type', $formulier );
	update_post_meta( $post_id, '_nk_naam', $waarden['naam'] );
	update_post_meta( $post_id, '_nk_telefoon', $waarden['telefoon'] );
	update_post_meta( $post_id, '_nk_email', $waarden['email'] );
	// Bestanden in de afgeschermde map. Mislukt er een, dan staat dat bij de aanvraag
	// en in de mail, zodat de contactpersoon erom kan vragen.
	$bijlagen = [];
	$mislukt  = [];
	foreach ( $uploads as $bestand ) {
		$bijlage = nk_bewaar_bijlage( $bestand );
		if ( is_wp_error( $bijlage ) ) {
			$mislukt[] = sanitize_file_name( $bestand['name'] );
		} else {
			$bijlagen[] = $bijlage;
		}
	}
	if ( $mislukt ) {
		$velden['Let op'] = 'Niet opgeslagen bijlage(n): ' . implode( ', ', $mislukt ) . '. Vraag de klant om ze opnieuw te sturen.';
	}
	update_post_meta( $post_id, '_nk_velden', $velden );
	if ( $bijlagen ) {
		update_post_meta( $post_id, '_nk_bijlagen', $bijlagen );
	}

	// E-mail.
	$regels = [];
	foreach ( $velden as $label => $waarde ) {
		if ( $waarde !== '' ) {
			$regels[] = $label . ': ' . $waarde;
		}
	}
	// Bijlagen meesturen tot 15 MB samen; grotere alleen via het beheer (inloggen nodig).
	$bestanden = [];
	if ( $bijlagen ) {
		$samen = array_sum( array_column( $bijlagen, 'grootte' ) );
		if ( $samen <= 15 * MB_IN_BYTES ) {
			$bestanden = array_filter( array_map( 'nk_bijlage_pad', $bijlagen ), 'is_file' );
			$regels[]  = 'Bijlagen: ' . count( $bijlagen ) . ' (meegestuurd)';
		} else {
			$regels[] = 'Bijlagen: ' . count( $bijlagen ) . ' (te groot voor de mail, bekijk ze in het beheer)';
		}
	}
	$regels[] = '';
	$regels[] = 'Bekijk in het beheer: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' );

	$onderwerp = $formulier === 'aanvraag'
		? sprintf( 'Nieuwe aanvraag: %s (%s)', $velden['Wat speelt er'], $waarden['locatie'] )
		: sprintf( 'Nieuw bericht via het contactformulier: %s', $waarden['naam'] );
	$headers   = [];
	if ( $waarden['email'] !== '' ) {
		$headers[] = 'Reply-To: ' . str_replace( [ "\r", "\n", '<', '>' ], '', $waarden['naam'] ?: $waarden['email'] ) . ' <' . $waarden['email'] . '>';
	}
	wp_mail( nk_optie( 'email' ), $onderwerp, implode( "\n", $regels ), $headers, $bestanden );

	set_transient( $ip_sleutel, $teller + 1, 15 * MINUTE_IN_SECONDS );

	// Bevestiging.
	if ( $formulier === 'aanvraag' ) {
		$werkwoorden = [ 'Bellen' => 'belt je', 'WhatsApp' => 'appt je', 'E-mail' => 'mailt je' ];
		$voornaam    = $waarden['naam'] !== '' ? strtok( $waarden['naam'], ' ' ) : '';
		$wie         = nk_voornaam() ?: 'Ik';
		$bedankt     = $voornaam !== '' ? 'Bedankt, ' . $voornaam . '.' : 'Bedankt.';
		$contact     = 'Contact via ' . strtolower( $waarden['contactvia'] ) . ' · ' . ( $waarden['contactvia'] === 'E-mail' ? $waarden['email'] : $waarden['telefoon'] );
		$antwoord( true, [
			'titel'   => sprintf( '%s %s %s %s.', $bedankt, $wie, $werkwoorden[ $waarden['contactvia'] ], nk_reactie_moment() ),
			'keuze'   => $velden['Wat speelt er'],
			'contact' => $contact,
		] );
	}
	$antwoord( true, [ 'titel' => '' ] );
}
