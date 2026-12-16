<?php
/**
 * Projecten (post type nk_project).
 *
 * Nick maakt projecten aan onder "Projecten" in het beheer. Ze verschijnen vanzelf in:
 * - NK Projectoverzicht (pagina Projecten): alle projecten, het uitgelichte project bovenaan;
 * - NK Werkgebied (homepage): projecten met "Op de homepage", en alle projecten met een plek als pin;
 *   de plek volgt vanzelf uit de plaats (OpenStreetMap), of Nick kiest hem zelf op de kaart;
 * - NK Uitgelichte case (homepage): het project met "Uitgelicht";
 * - een eigen detailpagina /projecten/{naam}/ (single-nk_project.php).
 *
 * Alle plekken werken met dezelfde gegevens uit nk_project(); de widgets zetten hun
 * handmatige invoer (bron "Handmatig") om naar dezelfde vorm.
 */

defined( 'ABSPATH' ) || exit;

const NK_PROJECT_VERSIE = '1';

function nk_project_werkgebieden(): array {
	return [ 'onshore' => 'Onshore', 'offshore' => 'Offshore' ];
}

/* --------------------------------------------------------------------------
   Post type
   -------------------------------------------------------------------------- */

add_action( 'init', function () {
	register_post_type( 'nk_project', [
		'labels'        => [
			'name'               => 'Projecten',
			'singular_name'      => 'Project',
			'menu_name'          => 'Projecten',
			'all_items'          => 'Alle projecten',
			'add_new'            => 'Nieuw project',
			'add_new_item'       => 'Nieuw project',
			'edit_item'          => 'Project bewerken',
			'new_item'           => 'Nieuw project',
			'view_item'          => 'Project bekijken',
			'search_items'       => 'Projecten zoeken',
			'not_found'          => 'Nog geen projecten',
			'not_found_in_trash' => 'Geen projecten in de prullenbak',
			'featured_image'     => 'Foto',
			'set_featured_image' => 'Foto kiezen',
		],
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => false, // Het overzicht is de Elementor-pagina Projecten.
		'rewrite'       => [ 'slug' => 'projecten', 'with_front' => false ],
		'menu_position' => 21,
		'menu_icon'     => 'dashicons-hammer',
		'supports'      => [ 'title', 'editor', 'thumbnail', 'page-attributes' ],
	] );

	// Nieuwe permalinks één keer laten opbouwen (ook na een deploy).
	if ( get_option( 'nk_project_versie' ) !== NK_PROJECT_VERSIE ) {
		flush_rewrite_rules( false );
		update_option( 'nk_project_versie', NK_PROJECT_VERSIE );
	}
}, 5 );

// Klassieke editor: de projectgegevens staan dan direct onder de tekst, niet ingeklapt onderaan.
add_filter( 'use_block_editor_for_post_type', fn( bool $blok, string $type ): bool => $type === 'nk_project' ? false : $blok, 10, 2 );

/* --------------------------------------------------------------------------
   Velden
   -------------------------------------------------------------------------- */

// Sleutel => [ label, type ]. Opgeslagen als _nk_{sleutel}.
function nk_project_velden(): array {
	return [
		'werkgebied' => [ 'Werkgebied', 'werkgebied' ],
		'dienst'     => [ 'Soort werk', 'tekst' ],
		'klant'      => [ 'Klant', 'tekst' ],
		'plaats'     => [ 'Plaats of locatie', 'tekst' ],
		'jaar'       => [ 'Jaar', 'tekst' ],
		'duur'       => [ 'Duur of omvang', 'tekst' ],
		'intro'      => [ 'Korte omschrijving', 'tekstvak' ],
		'voor'       => [ 'Foto voor', 'beeld' ],
		'na'         => [ 'Foto na', 'beeld' ],
		'fotos'      => [ 'Foto\'s van het werk', 'fotos' ],
		'quote'      => [ 'Quote van de klant', 'tekstvak' ],
		'quote_bron' => [ 'Van wie is de quote', 'tekst' ],
		'kaart_zelf' => [ 'Plek zelf kiezen', 'vinkje' ],
		'kaart_x'    => [ 'Kaart: van links (%)', 'getal' ],
		'kaart_y'    => [ 'Kaart: van boven (%)', 'getal' ],
		'kaart_naam' => [ 'Naam op de kaart', 'tekst' ],
		'op_home'    => [ 'Op de homepage', 'vinkje' ],
		'uitgelicht' => [ 'Uitgelicht', 'vinkje' ],
		'cijfers'    => [ 'Resultaten', 'cijfers' ],
	];
}

function nk_project_veld( int $id, string $sleutel ) {
	return get_post_meta( $id, '_nk_' . $sleutel, true );
}

/**
 * Alle gegevens van een project, in de vorm die de widgets en de detailpagina gebruiken.
 * nk_project_normaliseer() maakt dezelfde vorm van handmatige invoer.
 */
function nk_project( $post ): array {
	$post = get_post( $post );
	if ( ! $post ) {
		return [];
	}
	$id   = $post->ID;
	$v    = fn( string $k ) => nk_project_veld( $id, $k );
	$plek = nk_project_plek( $id );
	$voor = (int) $v( 'voor' );
	$na   = (int) $v( 'na' );
	$voor = $voor && wp_attachment_is_image( $voor ) ? $voor : 0;
	$na   = $na && wp_attachment_is_image( $na ) ? $na : 0;
	return nk_project_normaliseer( [
		'id'         => $id,
		'titel'      => get_the_title( $id ),
		'url'        => get_permalink( $id ),
		'werkgebied' => (string) $v( 'werkgebied' ),
		'dienst'     => (string) $v( 'dienst' ),
		'klant'      => (string) $v( 'klant' ),
		'plaats'     => (string) $v( 'plaats' ),
		'jaar'       => (string) $v( 'jaar' ),
		'duur'       => (string) $v( 'duur' ),
		'intro'      => (string) $v( 'intro' ),
		'foto'       => (int) get_post_thumbnail_id( $id ),
		'voor'       => $voor,
		'na'         => $na,
		'fotos'      => array_values( array_filter( array_map( 'intval', (array) ( $v( 'fotos' ) ?: [] ) ), 'wp_attachment_is_image' ) ),
		// Voor en na volgt uit de foto's: met een voor- én een na-foto krijgt het project het label en valt het onder het filter.
		'voor_na'    => $voor && $na,
		'quote'      => (string) $v( 'quote' ),
		'quote_bron' => (string) $v( 'quote_bron' ),
		'x'          => $plek[0],
		'y'          => $plek[1],
		'kaart_naam' => (string) $v( 'kaart_naam' ),
		'cijfers'    => is_array( $v( 'cijfers' ) ) ? $v( 'cijfers' ) : [],
	] );
}

// Vult ontbrekende sleutels aan en stelt de afgeleide teksten samen (tags, meta, case-regel).
function nk_project_normaliseer( array $p ): array {
	$p = array_merge( [
		'id' => 0, 'titel' => '', 'url' => '', 'link' => '', 'werkgebied' => 'onshore', 'dienst' => '',
		'klant' => '', 'plaats' => '', 'jaar' => '', 'duur' => '', 'intro' => '', 'foto' => 0,
		'voor' => 0, 'na' => 0, 'fotos' => [], 'voor_na' => false, 'quote' => '', 'quote_bron' => '',
		'voor_alt' => '', 'na_alt' => '', 'x' => '', 'y' => '', 'kaart_naam' => '', 'cijfers' => [], 'tags' => null, 'meta' => null, 'case_meta' => null,
	], $p );

	$gebieden        = nk_project_werkgebieden();
	$p['werkgebied'] = isset( $gebieden[ $p['werkgebied'] ] ) ? $p['werkgebied'] : 'onshore';
	$p['link']       = $p['link'] !== '' ? $p['link'] : ( $p['url'] !== '' ? ' href="' . esc_url( $p['url'] ) . '"' : '' );
	$p['op_kaart']   = is_numeric( $p['x'] ) && is_numeric( $p['y'] );
	$p['x']          = $p['op_kaart'] ? max( 0, min( 100, (float) $p['x'] ) ) : null;
	$p['y']          = $p['op_kaart'] ? max( 0, min( 100, (float) $p['y'] ) ) : null;
	$p['cijfers']    = array_values( array_filter( (array) $p['cijfers'], fn( $c ) => is_array( $c ) && trim( (string) ( $c['cijfer'] ?? '' ) ) !== '' ) );

	$p['tags'] ??= implode( ' · ', array_filter( [ $gebieden[ $p['werkgebied'] ], $p['dienst'] ] ) );
	$p['meta'] ??= implode( ' · ', array_filter( [ $p['plaats'], $p['jaar'], $p['duur'] ] ) );
	$p['case_meta'] ??= implode( '  ·  ', array_filter( [
		$p['klant'] !== '' ? 'Klant: ' . $p['klant'] : '',
		$p['dienst'] !== '' ? 'Werk: ' . $p['dienst'] : '',
		$p['jaar'] !== '' ? 'Jaar: ' . $p['jaar'] : '',
		$p['duur'] !== '' ? 'Duur: ' . $p['duur'] : '',
	] ) );
	return $p;
}

/**
 * Gepubliceerde projecten, op volgorde (veld Volgorde, daarna nieuwste eerst).
 * $args: op_home (bool), werkgebied, uitsluiten (int[]), aantal (int, -1 = alles).
 */
function nk_projecten( array $args = [] ): array {
	$meta = [];
	if ( ! empty( $args['op_home'] ) ) {
		$meta[] = [ 'key' => '_nk_op_home', 'value' => '1' ];
	}
	if ( ! empty( $args['werkgebied'] ) ) {
		$meta[] = [ 'key' => '_nk_werkgebied', 'value' => $args['werkgebied'] ];
	}
	$ids = get_posts( [
		'post_type'        => 'nk_project',
		'post_status'      => 'publish',
		'numberposts'      => (int) ( $args['aantal'] ?? -1 ),
		'orderby'          => [ 'menu_order' => 'ASC', 'date' => 'DESC' ],
		'post__not_in'     => array_map( 'intval', (array) ( $args['uitsluiten'] ?? [] ) ),
		'meta_query'       => $meta,
		'fields'           => 'ids',
		'suppress_filters' => false,
	] );
	return array_map( 'nk_project', $ids );
}

// Het uitgelichte project, of null als er geen is.
function nk_project_uitgelicht(): ?array {
	$ids = get_posts( [
		'post_type'   => 'nk_project',
		'post_status' => 'publish',
		'numberposts' => 1,
		'meta_key'    => '_nk_uitgelicht',
		'meta_value'  => '1',
		'fields'      => 'ids',
	] );
	return $ids ? nk_project( $ids[0] ) : null;
}

/* --------------------------------------------------------------------------
   Plek op de kaart
   De kaart (assets/img/home/werkgebied-kaart.svg, 680 x 520) is gestileerd: rechts land,
   links de zee. Daarom twee omrekeningen van breedte- en lengtegraad naar procenten:
   - land (onshore): Noord-Nederland, ongeveer op schaal, in het lichte deel;
   - zee (offshore): de Noordzee, in het grijze deel, onder het label "Noordzee".
   De pin van de thuisbasis gebruikt dezelfde omrekening, zodat alles ten opzichte van
   elkaar klopt.
   -------------------------------------------------------------------------- */

const NK_KAART_LAND = [ 'west' => 5.3, 'oost' => 7.3, 'noord' => 53.6, 'zuid' => 52.2, 'x' => [ 40, 95 ], 'y' => [ 10, 92 ], 'grens_x' => [ 38, 97 ], 'grens_y' => [ 5, 95 ] ];
const NK_KAART_ZEE  = [ 'west' => 2.0, 'oost' => 5.0, 'noord' => 55.0, 'zuid' => 52.0, 'x' => [ 5, 30 ], 'y' => [ 25, 75 ], 'grens_x' => [ 3, 32 ], 'grens_y' => [ 25, 75 ] ];
const NK_THUISBASIS = [ 52.8492, 6.6103 ]; // Westerbork
const NK_ZEE        = [ 53.6, 3.6 ];       // "Noordzee" zonder precieze plek

// Breedte- en lengtegraad naar een plek op de kaart, in procenten [ x, y ].
function nk_kaart_plek( float $lat, float $lon, bool $zee = false ): array {
	$g = $zee ? NK_KAART_ZEE : NK_KAART_LAND;
	$x = $g['x'][0] + ( $lon - $g['west'] ) / ( $g['oost'] - $g['west'] ) * ( $g['x'][1] - $g['x'][0] );
	$y = $g['y'][0] + ( $g['noord'] - $lat ) / ( $g['noord'] - $g['zuid'] ) * ( $g['y'][1] - $g['y'][0] );
	return [
		round( max( $g['grens_x'][0], min( $g['grens_x'][1], $x ) ), 1 ),
		round( max( $g['grens_y'][0], min( $g['grens_y'][1], $y ) ), 1 ),
	];
}

// Plek van een project: zelf gekozen, of uit de plaats. [ null, null ] als er geen plek is.
function nk_project_plek( int $id ): array {
	if ( nk_project_veld( $id, 'kaart_zelf' ) ) {
		$x = nk_project_veld( $id, 'kaart_x' );
		$y = nk_project_veld( $id, 'kaart_y' );
		return is_numeric( $x ) && is_numeric( $y ) ? [ (float) $x, (float) $y ] : [ null, null ];
	}
	$lat = nk_project_veld( $id, 'lat' );
	$lon = nk_project_veld( $id, 'lon' );
	$zee = nk_project_veld( $id, 'werkgebied' ) === 'offshore';
	return is_numeric( $lat ) && is_numeric( $lon ) ? nk_kaart_plek( (float) $lat, (float) $lon, $zee ) : [ null, null ];
}

/**
 * Coördinaten van een plaats via OpenStreetMap (Nominatim). Uitkomsten worden bewaard,
 * zodat elke plaats maar één keer wordt opgezocht. Een zee zonder precieze plek krijgt
 * NK_ZEE. Geeft [ lat, lon ], null (niet gevonden) of false (zoeken lukte niet).
 */
function nk_plaats_zoeken( string $plaats ) {
	$sleutel = mb_strtolower( trim( $plaats ) );
	if ( $sleutel === '' ) {
		return null;
	}
	$bewaard = (array) get_option( 'nk_plaatsen', [] );
	if ( isset( $bewaard[ $sleutel ] ) ) {
		return $bewaard[ $sleutel ];
	}
	$antwoord = wp_remote_get( add_query_arg( [
		'format'          => 'jsonv2',
		'limit'           => 1,
		'accept-language' => 'nl',
		'viewbox'         => '1,55.5,8,51', // voorkeur voor Nederland en de Noordzee
		'q'               => $plaats,
	], 'https://nominatim.openstreetmap.org/search' ), [
		'timeout'    => 6,
		'user-agent' => 'NK Technical Services website (' . home_url( '/' ) . ')',
	] );
	if ( is_wp_error( $antwoord ) || wp_remote_retrieve_response_code( $antwoord ) !== 200 ) {
		return false; // Niet bewaren: later opnieuw proberen.
	}
	$data  = json_decode( wp_remote_retrieve_body( $antwoord ), true );
	$eerst = is_array( $data ) ? ( $data[0] ?? null ) : null;
	$plek  = null;
	if ( $eerst && is_numeric( $eerst['lat'] ?? null ) && is_numeric( $eerst['lon'] ?? null ) ) {
		$plek = ( $eerst['addresstype'] ?? '' ) === 'sea' ? NK_ZEE : [ (float) $eerst['lat'], (float) $eerst['lon'] ];
	}
	$bewaard[ $sleutel ] = $plek; // Ook "niet gevonden" bewaren; een andere schrijfwijze wordt wel opnieuw gezocht.
	update_option( 'nk_plaatsen', $bewaard, false );
	return $plek;
}

// Zet lat/lon van een project uit zijn plaats. Geeft false als de plaats niet gevonden is.
function nk_project_plaats_bijwerken( int $id ): bool {
	$plaats = (string) nk_project_veld( $id, 'plaats' );
	$plek   = $plaats !== '' ? nk_plaats_zoeken( $plaats ) : null;
	if ( $plek === false ) {
		return false; // Zoeken lukte niet: de vorige plek blijft staan.
	}
	if ( $plek ) {
		update_post_meta( $id, '_nk_lat', (string) $plek[0] );
		update_post_meta( $id, '_nk_lon', (string) $plek[1] );
		return true;
	}
	delete_post_meta( $id, '_nk_lat' );
	delete_post_meta( $id, '_nk_lon' );
	return $plaats === '';
}

/* --------------------------------------------------------------------------
   Gedeelde weergave
   -------------------------------------------------------------------------- */

// Projectkaart zoals in het projectoverzicht (ook op de detailpagina bij "Meer projecten").
function nk_project_kaart( array $p, string $badge = 'Voor en na' ): string {
	$tag = $p['link'] !== '' ? 'a' : 'div';
	ob_start();
	?>
	<<?php echo $tag; ?> class="nk-projectkaart"<?php echo $p['link']; // phpcs:ignore ?>>
		<div class="nk-projectkaart__beeld">
			<?php echo nk_beeld( $p['foto'], 'large', '', (string) $p['titel'] ); // phpcs:ignore ?>
			<?php if ( $p['voor_na'] && $badge !== '' ) : ?>
				<span class="nk-projectkaart__badge"><?php echo esc_html( $badge ); ?></span>
			<?php endif; ?>
		</div>
		<div class="nk-projectkaart__inhoud">
			<?php if ( $p['tags'] !== '' ) : ?>
				<p class="nk-projectkaart__tags"><?php echo esc_html( $p['tags'] ); ?></p>
			<?php endif; ?>
			<h3 class="nk-kop-3"><?php echo esc_html( (string) $p['titel'] ); ?></h3>
			<?php if ( $p['meta'] !== '' ) : ?>
				<p class="nk-klein nk-projectkaart__meta"><?php echo esc_html( $p['meta'] ); ?></p>
			<?php endif; ?>
		</div>
	</<?php echo $tag; ?>>
	<?php
	return (string) ob_get_clean();
}

// Voor-en-na-schuif (zoals NK Uitgelichte case; uitgelichte-case.js maakt hem bedienbaar).
function nk_project_voorna( array $p, string $label_voor = 'Voor', string $label_na = 'Na' ): string {
	$voor = strtolower( $label_voor ?: 'voor' );
	ob_start();
	[ $beeld_voor, $beeld_na, $stijl ] = nk_voorna_paar(
		$p['voor'],
		$p['na'],
		$p['voor_alt'] ?: trim( $label_voor . ': ' . $p['titel'], ': ' ),
		$p['na_alt'] ?: trim( $label_na . ': ' . $p['titel'], ': ' )
	);
	?>
	<div class="nk-voorna" data-nk-voorna style="--nk-positie: 50%; <?php echo esc_attr( $stijl ); ?>">
		<div class="nk-voorna__laag nk-voorna__laag--na">
			<?php echo $beeld_na; // phpcs:ignore ?>
		</div>
		<div class="nk-voorna__laag nk-voorna__laag--voor">
			<?php echo $beeld_voor; // phpcs:ignore ?>
		</div>
		<?php if ( $label_voor !== '' ) : ?>
			<span class="nk-voorna__label nk-voorna__label--voor" aria-hidden="true"><?php echo esc_html( $label_voor ); ?></span>
		<?php endif; ?>
		<?php if ( $label_na !== '' ) : ?>
			<span class="nk-voorna__label nk-voorna__label--na" aria-hidden="true"><?php echo esc_html( $label_na ); ?></span>
		<?php endif; ?>
		<span class="nk-voorna__lijn" aria-hidden="true"></span>
		<span class="nk-voorna__greep" role="slider" tabindex="0"
			aria-label="<?php echo esc_attr( sprintf( 'Vergelijk %s en %s', $voor, strtolower( $label_na ?: 'na' ) ) ); ?>"
			aria-orientation="horizontal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50"
			aria-valuetext="<?php echo esc_attr( '50 procent ' . $voor ); ?>"
			data-label-voor="<?php echo esc_attr( $voor ); ?>">
			<?php echo nk_icoon( 'schuif', 24 ); // phpcs:ignore ?>
		</span>
	</div>
	<?php
	return (string) ob_get_clean();
}

// Resultaatcijfers en quote (zoals NK Uitgelichte case).
function nk_project_resultaat( array $p ): string {
	if ( ! $p['cijfers'] && $p['quote'] === '' ) {
		return '';
	}
	ob_start();
	?>
	<div class="nk-case__resultaat">
		<?php foreach ( $p['cijfers'] as $c ) : ?>
			<div class="nk-resultaat">
				<span class="nk-resultaat__accent" aria-hidden="true"></span>
				<p class="nk-resultaat__cijfer" data-nk-teller><?php echo esc_html( (string) $c['cijfer'] ); ?></p>
				<?php if ( ( $c['label'] ?? '' ) !== '' ) : ?>
					<p class="nk-resultaat__label"><?php echo esc_html( (string) $c['label'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( $p['quote'] !== '' ) : ?>
			<figure class="nk-case__quote">
				<blockquote><p><?php echo esc_html( $p['quote'] ); ?></p></blockquote>
				<?php if ( $p['quote_bron'] !== '' ) : ?>
					<figcaption><?php echo esc_html( $p['quote_bron'] ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

// Menu-item Projecten ook actief op een projectpagina.
add_filter( 'nk_is_actief', function ( bool $actief, string $pad ): bool {
	return $actief || ( $pad === 'projecten' && is_singular( 'nk_project' ) );
}, 10, 2 );

// Detailpagina: CSS en JS van de blokken die het sjabloon hergebruikt.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'nk_project' ) ) {
		return;
	}
	$uri = get_template_directory_uri();
	foreach ( [ 'paginakop', 'uitgelichte-case', 'projectoverzicht', 'cta' ] as $slug ) {
		$rel = "/elementor/css/{$slug}.css";
		if ( file_exists( get_template_directory() . $rel ) ) {
			wp_enqueue_style( "nk-{$slug}", $uri . $rel, [ 'nk-main' ], nk_asset_versie( $rel ) );
		}
	}
	wp_enqueue_style( 'nk-project', $uri . '/assets/css/project.css', [ 'nk-paginakop' ], nk_asset_versie( '/assets/css/project.css' ) );
	wp_enqueue_script( 'nk-uitgelichte-case', $uri . '/elementor/js/uitgelichte-case.js', [], nk_asset_versie( '/elementor/js/uitgelichte-case.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	wp_enqueue_script( 'nk-project-fotos', $uri . '/assets/js/project-fotos.js', [], nk_asset_versie( '/assets/js/project-fotos.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
}, 20 );

/**
 * Fotoblok voor de projectpagina. Rijen vullen precies de breedte en elke foto houdt
 * zijn eigen verhouding (niets bijgesneden): elk item groeit naar verhouding van zijn
 * breedte/hoogte. Klik opent de foto groot (assets/js/project-fotos.js).
 */
function nk_project_fotos( array $p ): string {
	$fotos = [];
	foreach ( $p['fotos'] as $id ) {
		$meta = wp_get_attachment_metadata( $id );
		$groot = wp_get_attachment_image_src( $id, '2048x2048' ) ?: wp_get_attachment_image_src( $id, 'full' );
		if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) || ! $groot ) {
			continue;
		}
		$fotos[] = [ $id, round( $meta['width'] / $meta['height'], 4 ), $groot[0] ];
	}
	if ( ! $fotos ) {
		return '';
	}
	ob_start();
	?>
	<ul class="nk-fotos" data-nk-fotos>
		<?php foreach ( $fotos as $i => [ $id, $r, $groot ] ) :
			$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ?: sprintf( '%s, foto %d', $p['titel'], $i + 1 );
			$bijschrift = trim( (string) wp_get_attachment_caption( $id ) );
			?>
			<li class="nk-fotos__item" style="--r: <?php echo esc_attr( (string) $r ); ?>">
				<a class="nk-fotos__link" href="<?php echo esc_url( $groot ); ?>" data-nk-foto data-bijschrift="<?php echo esc_attr( $bijschrift ); ?>">
					<?php echo wp_get_attachment_image( $id, 'medium_large', false, [ 'class' => 'nk-fotos__beeld', 'alt' => $alt, 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 100vw, 50vw' ] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<dialog class="nk-fotobox" aria-label="Foto's van het project" data-nk-fotobox>
		<figure class="nk-fotobox__figuur">
			<img class="nk-fotobox__beeld" src="" alt="" data-nk-fotobox-beeld>
			<figcaption class="nk-fotobox__onder"><span data-nk-fotobox-bijschrift></span><span class="nk-fotobox__teller" data-nk-fotobox-teller></span></figcaption>
		</figure>
		<button type="button" class="nk-fotobox__knop nk-fotobox__knop--sluit" aria-label="Sluiten" data-nk-fotobox-sluit><?php echo nk_icoon( 'sluiten', 24 ); // phpcs:ignore ?></button>
		<?php if ( count( $fotos ) > 1 ) : ?>
			<button type="button" class="nk-fotobox__knop nk-fotobox__knop--vorige" aria-label="Vorige foto" data-nk-fotobox-vorige><?php echo nk_icoon( 'chevron-links', 28 ); // phpcs:ignore ?></button>
			<button type="button" class="nk-fotobox__knop nk-fotobox__knop--volgende" aria-label="Volgende foto" data-nk-fotobox-volgende><?php echo nk_icoon( 'chevron-rechts', 28 ); // phpcs:ignore ?></button>
		<?php endif; ?>
	</dialog>
	<?php
	return (string) ob_get_clean();
}

/* --------------------------------------------------------------------------
   Beheer: velden, opslaan en kolommen
   -------------------------------------------------------------------------- */

add_action( 'add_meta_boxes_nk_project', function () {
	add_meta_box( 'nk_project_gegevens', 'Projectgegevens', 'nk_project_metabox', 'nk_project', 'normal', 'high' );
	add_meta_box( 'nk_project_tonen', 'Waar tonen', 'nk_project_metabox_tonen', 'nk_project', 'side', 'high' );
} );

function nk_project_metabox_tonen( WP_Post $post ): void {
	$v = fn( string $k ) => nk_project_veld( $post->ID, $k );
	?>
	<p><label><input type="checkbox" name="nk_project[op_home]" value="1" <?php checked( (bool) $v( 'op_home' ) ); ?>> Op de homepage (bij het werkgebied)</label></p>
	<p><label><input type="checkbox" name="nk_project[uitgelicht]" value="1" <?php checked( (bool) $v( 'uitgelicht' ) ); ?>> Uitgelicht (grote case op de homepage en bovenaan Projecten)</label></p>
	<p class="description">Er is altijd maar één uitgelicht project: vink je dit aan, dan gaat het vinkje bij de andere uit. Alle projecten staan op de pagina Projecten. De volgorde stel je in bij Volgorde (laag eerst).</p>
	<?php
}

function nk_project_metabox( WP_Post $post ): void {
	wp_nonce_field( 'nk_project_opslaan', 'nk_project_nonce' );
	$v       = fn( string $k ) => nk_project_veld( $post->ID, $k );
	$tekst   = function ( string $k, string $label, string $hint = '' ) use ( $v ) {
		printf(
			'<p><label for="nk-p-%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="nk-p-%1$s" name="nk_project[%1$s]" value="%3$s">%4$s</p>',
			esc_attr( $k ), esc_html( $label ), esc_attr( (string) $v( $k ) ),
			$hint ? '<span class="description">' . esc_html( $hint ) . '</span>' : ''
		);
	};
	$beeld   = function ( string $k, string $label ) use ( $v ) {
		$id  = (int) $v( $k );
		$img = $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '';
		?>
		<div class="nk-p-beeld" data-nk-beeld>
			<strong><?php echo esc_html( $label ); ?></strong>
			<div class="nk-p-beeld__voorbeeld" data-nk-beeld-voorbeeld><?php echo $img; // phpcs:ignore ?></div>
			<input type="hidden" name="nk_project[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $id ?: '' ); ?>" data-nk-beeld-id>
			<button type="button" class="button" data-nk-beeld-kies>Foto kiezen</button>
			<button type="button" class="button-link" data-nk-beeld-weg<?php echo $id ? '' : ' hidden'; ?>>Verwijderen</button>
		</div>
		<?php
	};
	$cijfers = is_array( $v( 'cijfers' ) ) ? $v( 'cijfers' ) : [];
	$zelf    = (bool) $v( 'kaart_zelf' );
	[ $x, $y ] = nk_project_plek( $post->ID );
	?>
	<style>
		.nk-p-rij { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0 24px; }
		.nk-p-rij[hidden] { display: none; }
		.nk-p-fotos__lijst { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0 12px; padding: 0; list-style: none; }
		.nk-p-fotos__lijst:empty { display: none; }
		.nk-p-fotos__lijst li { position: relative; width: 96px; height: 96px; margin: 0; cursor: move; background: #f0f0f1; }
		.nk-p-fotos__lijst img { display: block; width: 100%; height: 100%; object-fit: cover; }
		.nk-p-fotos__weg { position: absolute; top: 2px; right: 2px; width: 24px; height: 24px; padding: 0; border: 0; border-radius: 50%; background: rgba(0,0,0,.7); color: #fff; font-size: 16px; line-height: 24px; cursor: pointer; }
		.nk-p-fotos__plek { width: 96px; height: 96px; border: 2px dashed #8c8f94; box-sizing: border-box; }
		.nk-p-kop { margin: 24px 0 4px; padding-top: 16px; border-top: 1px solid #dcdcde; font-size: 14px; }
		.nk-p-kop:first-child { margin-top: 0; padding-top: 0; border-top: 0; }
		.nk-p-beeld { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; margin: 12px 0; }
		.nk-p-beeld__voorbeeld img { display: block; width: 150px; height: 150px; object-fit: cover; }
		.nk-p-kaart { position: relative; max-width: 480px; margin: 8px 0; cursor: crosshair; background: #eef1f4; }
		.nk-p-kaart img { display: block; width: 100%; height: auto; }
		.nk-p-kaart__pin { position: absolute; width: 16px; height: 16px; margin: -8px 0 0 -8px; border: 3px solid #fff; border-radius: 50%; background: #c8102e; box-shadow: 0 1px 3px rgba(0,0,0,.4); pointer-events: none; }
		.nk-p-kaart__pin[hidden] { display: none; }
		.nk-p-cijfers td { padding: 4px 8px 4px 0; }
	</style>

	<h3 class="nk-p-kop">Over het project</h3>
	<p><label for="nk-p-werkgebied"><strong>Werkgebied</strong></label><br>
		<select id="nk-p-werkgebied" name="nk_project[werkgebied]">
			<?php foreach ( nk_project_werkgebieden() as $waarde => $naam ) : ?>
				<option value="<?php echo esc_attr( $waarde ); ?>" <?php selected( $v( 'werkgebied' ) ?: 'onshore', $waarde ); ?>><?php echo esc_html( $naam ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<div class="nk-p-rij">
		<?php $tekst( 'dienst', 'Soort werk', 'Bijvoorbeeld "PE/NTA lassen" of "Voorman".' ); ?>
		<?php $tekst( 'klant', 'Klant', 'Bijvoorbeeld "voedingsmiddelenindustrie, Emmen". Geen namen zonder toestemming.' ); ?>
		<?php $tekst( 'plaats', 'Plaats of locatie', 'Bepaalt ook de plek op de kaart. Bijvoorbeeld "Emmen", "Eemshaven" of "Noordzee".' ); ?>
		<?php $tekst( 'jaar', 'Jaar' ); ?>
		<?php $tekst( 'duur', 'Duur of omvang', 'Bijvoorbeeld "2 weken" of "3 weken · 40 monteurs".' ); ?>
	</div>
	<p><label for="nk-p-intro"><strong>Korte omschrijving</strong></label><br>
		<textarea class="widefat" rows="3" id="nk-p-intro" name="nk_project[intro]"><?php echo esc_textarea( (string) $v( 'intro' ) ); ?></textarea>
		<span class="description">Eén of twee zinnen: bovenaan de projectpagina en bij de uitgelichte case. Het verhaal zelf schrijf je in het grote tekstvak hierboven. De foto voor de kaarten kies je rechts bij Foto.</span>
	</p>

	<h3 class="nk-p-kop">Voor en na</h3>
	<p class="description">Kies beide foto's. Dan krijgt het project vanzelf het label "Voor en na" en komt het onder het filter "Voor en na".</p>
	<div class="nk-p-rij">
		<?php $beeld( 'voor', 'Foto voor' ); ?>
		<?php $beeld( 'na', 'Foto na' ); ?>
	</div>
	<p class="description">Twee foto's vanaf hetzelfde standpunt. Met beide foto's krijgt de projectpagina een schuif om te vergelijken.</p>

	<h3 class="nk-p-kop">Foto's van het werk</h3>
	<?php $fotos = array_filter( array_map( 'intval', (array) ( $v( 'fotos' ) ?: [] ) ) ); ?>
	<div class="nk-p-fotos" data-nk-fotos>
		<ul class="nk-p-fotos__lijst" data-nk-fotos-lijst>
			<?php foreach ( $fotos as $foto ) : ?>
				<li data-id="<?php echo esc_attr( (string) $foto ); ?>"><?php echo wp_get_attachment_image( $foto, 'thumbnail' ); ?><button type="button" class="nk-p-fotos__weg" aria-label="Foto verwijderen" data-nk-fotos-weg>&times;</button></li>
			<?php endforeach; ?>
		</ul>
		<input type="hidden" name="nk_project[fotos]" value="<?php echo esc_attr( implode( ',', $fotos ) ); ?>" data-nk-fotos-ids>
		<button type="button" class="button" data-nk-fotos-kies>Foto's toevoegen</button>
		<p class="description">Kies er meerdere tegelijk. Sleep om de volgorde te veranderen. Ze komen als fotoblok op de projectpagina; staande en liggende foto's worden niet bijgesneden. Een bijschrift uit de mediabibliotheek komt onder de grote foto.</p>
	</div>

	<h3 class="nk-p-kop">Resultaten en quote</h3>
	<table class="nk-p-cijfers">
		<tr><th align="left">Cijfer</th><th align="left">Omschrijving</th></tr>
		<?php for ( $i = 0; $i < 3; $i++ ) : ?>
			<tr>
				<td><input type="text" name="nk_project[cijfers][<?php echo $i; ?>][cijfer]" value="<?php echo esc_attr( (string) ( $cijfers[ $i ]['cijfer'] ?? '' ) ); ?>" placeholder="2 dagen"></td>
				<td><input type="text" class="regular-text" name="nk_project[cijfers][<?php echo $i; ?>][label]" value="<?php echo esc_attr( (string) ( $cijfers[ $i ]['label'] ?? '' ) ); ?>" placeholder="binnen de geplande stop"></td>
			</tr>
		<?php endfor; ?>
	</table>
	<p><label for="nk-p-quote"><strong>Quote van de klant</strong></label><br>
		<textarea class="widefat" rows="2" id="nk-p-quote" name="nk_project[quote]"><?php echo esc_textarea( (string) $v( 'quote' ) ); ?></textarea>
	</p>
	<?php $tekst( 'quote_bron', 'Van wie is de quote', 'Bijvoorbeeld "Technisch manager, voedingsmiddelenproducent in Emmen".' ); ?>

	<h3 class="nk-p-kop">Plek op de kaart</h3>
	<p class="description">De plek volgt vanzelf uit <strong>Plaats of locatie</strong> en wordt bijgewerkt bij opslaan. Klopt hij niet, klik dan op de kaart: dan geldt jouw plek.</p>
	<p><label><input type="checkbox" name="nk_project[kaart_zelf]" value="1" <?php checked( $zelf ); ?> data-nk-kaart-zelf> Plek zelf kiezen (niet uit de plaats)</label></p>
	<div class="nk-p-kaart" data-nk-kaart>
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/home/werkgebied-kaart.svg' ); ?>" alt="Kaart van Noord-Nederland en de Noordzee" width="680" height="520">
		<span class="nk-p-kaart__pin" data-nk-kaart-pin<?php echo is_numeric( $x ) && is_numeric( $y ) ? ' style="left:' . esc_attr( (string) $x ) . '%;top:' . esc_attr( (string) $y ) . '%"' : ' hidden'; ?>></span>
	</div>
	<div class="nk-p-rij" data-nk-kaart-velden<?php echo $zelf ? '' : ' hidden'; ?>>
		<p><label><strong>Van links (%)</strong><br><input type="number" step="0.1" min="0" max="100" name="nk_project[kaart_x]" value="<?php echo esc_attr( (string) $x ); ?>" data-nk-kaart-x></label></p>
		<p><label><strong>Van boven (%)</strong><br><input type="number" step="0.1" min="0" max="100" name="nk_project[kaart_y]" value="<?php echo esc_attr( (string) $y ); ?>" data-nk-kaart-y></label></p>
	</div>
	<?php $tekst( 'kaart_naam', 'Naam op de kaart (optioneel)', 'Kort, bijvoorbeeld "Emmen · pompfundatie". Ingevuld: het label staat altijd naast de pin.' ); ?>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( string $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || get_post_type() !== 'nk_project' ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'nk-project-beheer', get_template_directory_uri() . '/assets/js/project-beheer.js', [ 'jquery-ui-sortable' ], nk_asset_versie( '/assets/js/project-beheer.js' ), true );
} );

add_action( 'save_post_nk_project', function ( int $id ) {
	if ( ! isset( $_POST['nk_project_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nk_project_nonce'] ), 'nk_project_opslaan' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = isset( $_POST['nk_project'] ) && is_array( $_POST['nk_project'] ) ? wp_unslash( $_POST['nk_project'] ) : []; // phpcs:ignore -- per veld opgeschoond.
	foreach ( nk_project_velden() as $k => [ , $type ] ) {
		$ruw = $in[ $k ] ?? '';
		switch ( $type ) {
			case 'werkgebied':
				$waarde = isset( nk_project_werkgebieden()[ $ruw ] ) ? $ruw : 'onshore';
				break;
			case 'tekstvak':
				$waarde = sanitize_textarea_field( (string) $ruw );
				break;
			case 'beeld':
				$waarde = absint( $ruw ) ?: '';
				break;
			case 'fotos':
				$waarde = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $ruw ) ) ) ) );
				break;
			case 'vinkje':
				$waarde = $ruw ? '1' : '';
				break;
			case 'getal':
				$waarde = is_numeric( $ruw ) ? (string) round( max( 0, min( 100, (float) $ruw ) ), 1 ) : '';
				break;
			case 'cijfers':
				$waarde = [];
				foreach ( (array) $ruw as $c ) {
					$cijfer = sanitize_text_field( (string) ( $c['cijfer'] ?? '' ) );
					if ( $cijfer !== '' ) {
						$waarde[] = [ 'cijfer' => $cijfer, 'label' => sanitize_text_field( (string) ( $c['label'] ?? '' ) ) ];
					}
				}
				break;
			default:
				$waarde = sanitize_text_field( (string) $ruw );
		}
		if ( $waarde === '' || $waarde === [] ) {
			delete_post_meta( $id, '_nk_' . $k );
		} else {
			update_post_meta( $id, '_nk_' . $k, $waarde );
		}
	}

	// Plek op de kaart uit de plaats (tenzij zelf gekozen).
	if ( empty( $in['kaart_zelf'] ) && ! nk_project_plaats_bijwerken( $id ) ) {
		set_transient( 'nk_project_melding_' . get_current_user_id(), sprintf( 'De plaats "%s" kon niet op de kaart worden gezet. Sla het project later nog eens op, probeer een andere schrijfwijze of klik zelf op de kaart.', (string) nk_project_veld( $id, 'plaats' ) ), 60 );
	}

	// Maar één uitgelicht project.
	if ( ! empty( $in['uitgelicht'] ) ) {
		foreach ( get_posts( [ 'post_type' => 'nk_project', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'post__not_in' => [ $id ], 'meta_key' => '_nk_uitgelicht', 'meta_value' => '1' ] ) as $ander ) {
			delete_post_meta( $ander, '_nk_uitgelicht' );
		}
	}
} );

add_action( 'admin_notices', function () {
	$sleutel = 'nk_project_melding_' . get_current_user_id();
	$melding = get_transient( $sleutel );
	if ( $melding ) {
		delete_transient( $sleutel );
		printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', esc_html( $melding ) );
	}
} );

add_filter( 'manage_nk_project_posts_columns', function ( array $kolommen ): array {
	$nieuw = [];
	foreach ( $kolommen as $k => $naam ) {
		$nieuw[ $k ] = $naam;
		if ( $k === 'title' ) {
			$nieuw['nk_werkgebied'] = 'Werkgebied';
			$nieuw['nk_tonen']      = 'Getoond';
		}
	}
	return $nieuw;
} );

add_action( 'manage_nk_project_posts_custom_column', function ( string $kolom, int $id ) {
	if ( $kolom === 'nk_werkgebied' ) {
		$p = nk_project( $id );
		echo esc_html( $p['tags'] );
	}
	if ( $kolom === 'nk_tonen' ) {
		$p = nk_project( $id );
		echo esc_html( implode( ', ', array_filter( [
			nk_project_veld( $id, 'uitgelicht' ) ? 'Uitgelicht' : '',
			nk_project_veld( $id, 'op_home' ) ? 'Homepage' : '',
			$p['op_kaart'] ? 'Kaart' : '',
			$p['voor_na'] ? 'Voor en na' : '',
		] ) ) ?: '–' );
	}
}, 10, 2 );

/* --------------------------------------------------------------------------
   Voorbeeldprojecten: één keer, als er nog geen projecten zijn
   (zelfde inhoud als de oude standaardwaarden van de widgets).
   -------------------------------------------------------------------------- */

add_action( 'admin_init', function () {
	if ( get_option( 'nk_projecten_gevuld' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'nk_projecten_gevuld', '1' );
	nk_plaatsen_voorbeelden();
	if ( get_posts( [ 'post_type' => 'nk_project', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] ) ) {
		return;
	}
	foreach ( nk_project_voorbeelden() as $volgorde => $p ) {
		$id = wp_insert_post( [
			'post_type'    => 'nk_project',
			'post_status'  => 'publish',
			'post_title'   => $p['titel'],
			'post_content' => $p['tekst'],
			'menu_order'   => $volgorde,
		] );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		unset( $p['titel'], $p['tekst'] );
		foreach ( $p as $k => $waarde ) {
			update_post_meta( $id, '_nk_' . $k, $waarde );
		}
		nk_project_plaats_bijwerken( $id );
	}
} );

// Plaatsen van de voorbeeldprojecten alvast bekend, zodat er niets opgezocht hoeft te worden.
function nk_plaatsen_voorbeelden(): void {
	update_option( 'nk_plaatsen', array_merge( [
		'emmen'      => [ 52.7528, 6.9525 ],
		'drenthe'    => [ 52.9067, 6.6368 ],
		'noordzee'   => NK_ZEE,
		'overijssel' => [ 52.4254, 6.4611 ],
		'groningen'  => [ 53.2190, 6.5680 ],
	], (array) get_option( 'nk_plaatsen', [] ) ), false );
}

// Eenmalig (na deze update): projecten zonder opgezochte plaats krijgen hun plek uit de plaats.
add_action( 'admin_init', function () {
	if ( get_option( 'nk_project_plek_versie' ) === '1' || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'nk_project_plek_versie', '1' );
	nk_plaatsen_voorbeelden();
	foreach ( get_posts( [ 'post_type' => 'nk_project', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
		if ( ! nk_project_veld( $id, 'kaart_zelf' ) && nk_project_veld( $id, 'lat' ) === '' ) {
			nk_project_plaats_bijwerken( $id );
		}
	}
}, 20 );

function nk_project_voorbeelden(): array {
	$tekst = fn( string ...$alineas ) => implode( "\n\n", $alineas );
	return [
		[
			'titel' => 'Pompfundatie vervangen in twee dagen', 'werkgebied' => 'onshore', 'dienst' => 'Allround mechanisch werk',
			'klant' => 'voedingsmiddelenindustrie, Emmen', 'plaats' => 'Emmen', 'jaar' => '2026', 'duur' => '2 dagen',
			'intro' => 'Een versleten pompfundatie bij een voedingsmiddelenproducent in Emmen, vervangen en opnieuw uitgelijnd tijdens de geplande stop.',
			'voor_na' => '1', 'uitgelicht' => '1', 'kaart_naam' => 'Emmen · pompfundatie',
			'cijfers' => [ [ 'cijfer' => '2 dagen', 'label' => 'binnen de geplande stop' ], [ 'cijfer' => '0', 'label' => 'incidenten of nawerk' ], [ 'cijfer' => '0,05 mm', 'label' => 'uitlijning binnen tolerantie' ] ],
			'quote' => '“Nick had het binnen de stop klaar, zonder gedoe. Precies wat je wilt.”', 'quote_bron' => 'Technisch manager, voedingsmiddelenproducent in Emmen',
			'tekst' => $tekst( 'De fundatie onder een van de procespompen was zo ver aangetast dat de pomp niet meer goed uitgelijnd bleef. Vervangen kon alleen tijdens de geplande stop van twee dagen.', 'Ik heb de oude fundatie verwijderd, een nieuwe geplaatst en de pomp opnieuw uitgelijnd. Op de tweede dag draaide de lijn weer, binnen de tolerantie.' ),
		],
		[
			'titel' => 'Onderhoudsstop zuivelfabriek', 'werkgebied' => 'onshore', 'dienst' => 'Coördinator techniek',
			'plaats' => 'Drenthe', 'jaar' => '2026', 'duur' => '3 weken · 40 monteurs',
			'intro' => 'Drie weken onderhoudsstop met veertig monteurs: planning, veiligheid en de dagelijkse aansturing in één hand.',
			'op_home' => '1', 'kaart_naam' => 'Zuivelfabriek, Drenthe',
			'tekst' => $tekst( 'Tijdens de jaarlijkse stop was ik de schakel tussen de fabriek en de ploegen op de vloer. Elke ochtend de planning door, elke middag de voortgang terug.' ),
		],
		[
			'titel' => 'Revisie gearbox windturbine', 'werkgebied' => 'offshore', 'dienst' => 'WTB en rotating',
			'plaats' => 'Noordzee', 'jaar' => '2026', 'duur' => '5 dagen',
			'intro' => 'Revisie van een gearbox op een offshore windturbine, binnen het weervenster.',
			'op_home' => '1', 'kaart_naam' => 'Windpark Noordzee · gearbox',
			'tekst' => $tekst( 'Vijf dagen op zee voor de revisie van een gearbox. Werken binnen het weervenster vraagt een strakke voorbereiding aan wal.' ),
		],
		[
			'titel' => 'Nieuw PE-leidingwerk koelwater', 'werkgebied' => 'onshore', 'dienst' => 'PE/NTA lassen',
			'plaats' => 'Emmen', 'jaar' => '2026', 'duur' => '2 weken',
			'intro' => 'Nieuw koelwatercircuit in PE, gelast volgens NTA 8776.',
			'voor_na' => '1', 'op_home' => '1', 'tekst' => $tekst( 'Het oude stalen koelwaterleidingwerk is vervangen door PE. Alle lassen zijn vastgelegd volgens NTA 8776.' ),
		],
		[
			'titel' => 'Ombouw productielijn verpakking', 'werkgebied' => 'onshore', 'dienst' => 'Voorman',
			'plaats' => 'Overijssel', 'duur' => '6 weken',
			'intro' => 'Zes weken ombouw van een verpakkingslijn, met een vaste ploeg.',
			'tekst' => $tekst( 'Als voorman stuurde ik de ploeg aan die de verpakkingslijn ombouwde, zonder de andere lijnen stil te leggen.' ),
		],
		[
			'titel' => 'Vervangen lieren op platform', 'werkgebied' => 'offshore', 'dienst' => 'Allround mechanisch werk',
			'plaats' => 'Noordzee', 'jaar' => '2025',
			'intro' => 'Lieren op een productieplatform vervangen en in bedrijf gesteld.',
			'voor_na' => '1', 'tekst' => $tekst( 'De oude lieren zijn gedemonteerd en vervangen door nieuwe, inclusief beproeving en oplevering.' ),
		],
		[
			'titel' => 'Verplaatsing complete machinepark', 'werkgebied' => 'onshore', 'dienst' => 'Projectleiding',
			'plaats' => 'Groningen', 'jaar' => '2025',
			'intro' => 'Een compleet machinepark verhuisd naar een nieuwe hal, van planning tot opstart.',
			'kaart_naam' => 'Groningen',
			'tekst' => $tekst( 'Van de eerste inventarisatie tot de opstart in de nieuwe hal: planning, transport en montage in één hand.' ),
		],
	];
}

/* --------------------------------------------------------------------------
   Foto's voor en na passend maken
   Voor en na krijgen samen één verhouding, gekozen uit de twee foto's zelf: twee
   staande foto's geven een staande schuif, twee liggende een liggende. Zo blijft
   zoveel mogelijk van beide foto's over. Beide worden uit het midden van de
   originele upload gesneden, op exact hetzelfde formaat (de kleinste van de twee,
   hooguit 2400 px breed), plus een halve maat voor telefoons. Nooit vergroten;
   JPEG en WebP met kwaliteit 92; telefoonfoto's rechtop.
   -------------------------------------------------------------------------- */

const NK_VOORNA = [ 'breed' => 2400, 'kwaliteit' => 92 ];
// Toegestane verhoudingen (breedte / hoogte), van staand tot breed.
const NK_VOORNA_VERHOUDINGEN = [ 0.75, 0.8, 1.0, 1.25, 4 / 3, 1.5, 16 / 9, 1.9 ];

// Breedte en hoogte van een foto zoals hij getoond wordt (WordPress draait bij upload al recht).
function nk_voorna_maat( int $id ): ?array {
	$meta = $id && wp_attachment_is_image( $id ) ? wp_get_attachment_metadata( $id ) : null;
	if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return null;
	}
	return [ (int) $meta['width'], (int) $meta['height'] ];
}

// Breedte van de grootste uitsnede met verhouding $r uit een foto van $w x $h.
function nk_voorna_uitsnede_breed( int $w, int $h, float $r ): int {
	return $w / $h > $r ? (int) floor( $h * $r ) : $w;
}

/**
 * Maakt (zo nodig) de uitsneden van één foto met verhouding $r en breedte $dw,
 * plus de halve maat. Geeft de naam van het beeldformaat, of '' als het niet lukt.
 */
function nk_voorna_maak( int $id, float $r, int $dw ): string {
	$naam = 'nk-voorna-' . (int) round( $r * 100 ) . '-' . $dw;
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) ) {
		return '';
	}
	if ( ! empty( $meta['sizes'][ $naam ]['file'] ) ) {
		return $naam;
	}
	$bron = function_exists( 'wp_get_original_image_path' ) ? wp_get_original_image_path( $id ) : get_attached_file( $id );
	if ( ! $bron || ! file_exists( $bron ) ) {
		return '';
	}
	$pad   = pathinfo( get_attached_file( $id ) );
	$ext   = pathinfo( $bron, PATHINFO_EXTENSION );
	$maten = [ $naam => $dw ];
	if ( $dw >= 1000 ) {
		$maten[ $naam . '-klein' ] = (int) round( $dw / 2 );
	}
	foreach ( $maten as $formaat => $breed ) {
		$editor = wp_get_image_editor( $bron ); // Elke maat rechtstreeks uit het origineel.
		if ( is_wp_error( $editor ) ) {
			return '';
		}
		if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
			$editor->maybe_exif_rotate();
		}
		$maat = $editor->get_size();
		$w    = (int) $maat['width'];
		$h    = (int) $maat['height'];
		if ( $w < 10 || $h < 10 ) {
			return '';
		}
		$uw    = nk_voorna_uitsnede_breed( $w, $h, $r );
		$uh    = (int) round( $uw / $r );
		$breed = min( $breed, $uw ); // Nooit vergroten.
		$hoog  = (int) round( $breed / $r );
		$editor->set_quality( NK_VOORNA['kwaliteit'] );
		if ( is_wp_error( $editor->crop( (int) floor( ( $w - $uw ) / 2 ), (int) floor( ( $h - $uh ) / 2 ), $uw, $uh, $breed, $hoog ) ) ) {
			return '';
		}
		$opslag = $editor->save( trailingslashit( $pad['dirname'] ) . $pad['filename'] . '-voorna-' . $breed . 'x' . $hoog . '.' . $ext );
		if ( is_wp_error( $opslag ) ) {
			return '';
		}
		$meta['sizes'][ $formaat ] = [
			'file'      => wp_basename( $opslag['path'] ),
			'width'     => (int) $opslag['width'],
			'height'    => (int) $opslag['height'],
			'mime-type' => $opslag['mime-type'],
			'filesize'  => (int) @filesize( $opslag['path'] ), // phpcs:ignore
		];
	}
	wp_update_attachment_metadata( $id, $meta );
	return $naam;
}

/**
 * Beelden voor de schuif. Geeft [ html voor, html na, inline stijl voor .nk-voorna ].
 * $voor en $na: bijlage-ID of [ 'id' => ..., 'url' => ... ] uit Elementor.
 */
function nk_voorna_paar( $voor, $na, string $alt_voor, string $alt_na ): array {
	$id_voor = is_array( $voor ) ? (int) ( $voor['id'] ?? 0 ) : (int) $voor;
	$id_na   = is_array( $na ) ? (int) ( $na['id'] ?? 0 ) : (int) $na;
	$maten   = array_filter( [ $id_voor => nk_voorna_maat( $id_voor ), $id_na => nk_voorna_maat( $id_na ) ] );
	$los     = [ nk_beeld( $voor, 'full', '', $alt_voor ), nk_beeld( $na, 'full', '', $alt_na ), '' ];
	if ( ! $maten ) {
		return $los;
	}

	// Verhouding die van beide foto's zo weinig mogelijk wegsnijdt, afgerond op een nette maat.
	$log = 0;
	foreach ( $maten as [ $w, $h ] ) {
		$log += log( $w / $h );
	}
	$ideaal = exp( $log / count( $maten ) );
	$r      = NK_VOORNA_VERHOUDINGEN[0];
	foreach ( NK_VOORNA_VERHOUDINGEN as $kandidaat ) {
		if ( abs( log( $kandidaat / $ideaal ) ) < abs( log( $r / $ideaal ) ) ) {
			$r = $kandidaat;
		}
	}

	// Beide op dezelfde breedte: de kleinste uitsnede, hooguit 2400.
	$dw = NK_VOORNA['breed'];
	foreach ( $maten as [ $w, $h ] ) {
		$dw = min( $dw, nk_voorna_uitsnede_breed( $w, $h, $r ) );
	}

	$html = [];
	foreach ( [ [ $voor, $id_voor, $alt_voor ], [ $na, $id_na, $alt_na ] ] as [ $media, $id, $alt ] ) {
		$formaat = isset( $maten[ $id ] ) ? nk_voorna_maak( $id, $r, $dw ) : '';
		$html[]  = $formaat ? nk_beeld( $id, $formaat, '', $alt ) : nk_beeld( $media, 'full', '', $alt );
	}
	$html[] = sprintf( 'aspect-ratio: %s; --nk-voorna-r: %s;', round( $r, 4 ), round( $r, 4 ) );
	return $html;
}

// Meteen bij het opslaan van een project, zodat de eerste bezoeker niet hoeft te wachten.
add_action( 'save_post_nk_project', function ( int $id ) {
	$voor = (int) nk_project_veld( $id, 'voor' );
	$na   = (int) nk_project_veld( $id, 'na' );
	if ( $voor || $na ) {
		nk_voorna_paar( $voor, $na, '', '' );
	}
}, 20 );
