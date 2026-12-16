<?php
/**
 * Certificaten als eigen berichttype (nk_certificaat).
 *
 * Nick beheert zijn certificaten op één plek: "Certificaten" in het beheer. Ze verschijnen vanzelf in:
 * - NK Certificaten (pagina Certificeringen): alle certificaten, per groep, met scan;
 * - NK Over Nick (homepage): de certificaten met "Bij Over Nick tonen".
 * Verlopen certificaten (geldig tot is voorbij) staan niet op de site; het beheer waarschuwt.
 * Volgorde: het veld Volgorde (laag eerst), daarna op naam. Een groep staat op de plek
 * van zijn eerste certificaat.
 * Beide widgets hebben nog de keuze "Handmatig invullen" voor een afwijkende lijst.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'nk_certificaat', [
		'labels'        => [
			'name'               => 'Certificaten',
			'singular_name'      => 'Certificaat',
			'menu_name'          => 'Certificaten',
			'all_items'          => 'Alle certificaten',
			'add_new'            => 'Nieuw certificaat',
			'add_new_item'       => 'Nieuw certificaat',
			'edit_item'          => 'Certificaat bewerken',
			'new_item'           => 'Nieuw certificaat',
			'search_items'       => 'Certificaten zoeken',
			'not_found'          => 'Nog geen certificaten',
			'not_found_in_trash' => 'Geen certificaten in de prullenbak',
		],
		'public'        => false, // Geen eigen pagina: ze staan op Certificeringen.
		'show_ui'       => true,
		'show_in_menu'  => true,
		'menu_position' => 22,
		'menu_icon'     => 'dashicons-awards',
		'supports'      => [ 'title', 'page-attributes' ],
	] );
} );

add_filter( 'enter_title_here', fn( string $tekst, WP_Post $post ): string => $post->post_type === 'nk_certificaat' ? 'Naam, bijvoorbeeld VCA-VOL' : $tekst, 10, 2 );

function nk_cert_veld( int $id, string $sleutel ) {
	return get_post_meta( $id, '_nk_' . $sleutel, true );
}

/**
 * Geldig tot als [ jaar, maand ] uit "04-2029", "2029-04" of "2029". Null als onbekend.
 * Alleen een jaar telt als geldig tot en met december.
 */
function nk_cert_geldig_tot( string $tekst ): ?array {
	$tekst = trim( $tekst );
	if ( preg_match( '/^(\d{1,2})[-\/.](\d{4})$/', $tekst, $m ) ) {
		return [ (int) $m[2], max( 1, min( 12, (int) $m[1] ) ) ];
	}
	if ( preg_match( '/^(\d{4})[-\/.](\d{1,2})$/', $tekst, $m ) ) {
		return [ (int) $m[1], max( 1, min( 12, (int) $m[2] ) ) ];
	}
	if ( preg_match( '/^(\d{4})$/', $tekst, $m ) ) {
		return [ (int) $m[1], 12 ];
	}
	return null;
}

// Verlopen: de maand van "geldig tot" is voorbij.
function nk_cert_verlopen( string $geldig ): bool {
	$g = nk_cert_geldig_tot( $geldig );
	if ( ! $g ) {
		return false;
	}
	$nu = [ (int) wp_date( 'Y' ), (int) wp_date( 'n' ) ];
	return $g[0] < $nu[0] || ( $g[0] === $nu[0] && $g[1] < $nu[1] );
}

// Eén certificaat in de vorm die de widgets gebruiken.
function nk_certificaat( WP_Post $post ): array {
	$id     = $post->ID;
	$nummer = trim( (string) nk_cert_veld( $id, 'nummer' ) );
	$geldig = trim( (string) nk_cert_veld( $id, 'geldig' ) );
	$scan   = (int) nk_cert_veld( $id, 'scan' );
	$meta   = array_filter( [
		$nummer !== '' ? 'Nr. ' . $nummer : '',
		$geldig !== '' ? 'geldig tot ' . $geldig : '',
	] );
	return [
		'id'       => $id,
		'naam'     => get_the_title( $post ),
		'groep'    => trim( (string) nk_cert_veld( $id, 'groep' ) ),
		'details'  => trim( (string) nk_cert_veld( $id, 'details' ) ),
		'nummer'   => $nummer,
		'geldig'   => $geldig,
		'meta'     => implode( ' · ', $meta ), // "Nr. 123 · geldig tot 04-2029"
		'scan'     => $scan ? (string) wp_get_attachment_url( $scan ) : '',
		'op_home'  => (bool) nk_cert_veld( $id, 'op_home' ),
		'verlopen' => nk_cert_verlopen( $geldig ),
	];
}

// Gepubliceerde certificaten, of alleen die bij Over Nick ($op_home). Verlopen certificaten
// staan niet op de site ($ook_verlopen alleen voor het beheer).
function nk_certificaten( bool $op_home = false, bool $ook_verlopen = false ): array {
	$args = [
		'post_type'      => 'nk_certificaat',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
		'no_found_rows'  => true,
	];
	if ( $op_home ) {
		$args['meta_query'] = [ [ 'key' => '_nk_op_home', 'value' => '1' ] ]; // phpcs:ignore
	}
	$lijst = array_map( 'nk_certificaat', get_posts( $args ) );
	return $ook_verlopen ? $lijst : array_values( array_filter( $lijst, fn( $c ) => ! $c['verlopen'] ) );
}

/* --------------------------------------------------------------------------
   Beheer
   -------------------------------------------------------------------------- */

add_action( 'add_meta_boxes_nk_certificaat', function () {
	add_meta_box( 'nk_certificaat_gegevens', 'Gegevens', 'nk_cert_metabox', 'nk_certificaat', 'normal', 'high' );
} );

function nk_cert_metabox( WP_Post $post ): void {
	wp_nonce_field( 'nk_cert_opslaan', 'nk_cert_nonce' );
	$v      = fn( string $k ) => (string) nk_cert_veld( $post->ID, $k );
	$scan   = (int) $v( 'scan' );
	$groepen = array_unique( array_filter( array_merge(
		[ 'Veiligheid', 'Offshore', 'Lassen en techniek' ],
		array_map( fn( $c ) => $c['groep'], nk_certificaten( false, true ) )
	) ) );
	$tekst = function ( string $k, string $label, string $hint = '', string $extra = '' ) use ( $v ) {
		?>
		<p>
			<label for="nk-c-<?php echo esc_attr( $k ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<input type="text" class="widefat" id="nk-c-<?php echo esc_attr( $k ); ?>" name="nk_cert[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $v( $k ) ); ?>"<?php echo $extra; // phpcs:ignore ?>>
			<?php if ( $hint ) : ?><span class="description"><?php echo esc_html( $hint ); ?></span><?php endif; ?>
		</p>
		<?php
	};
	?>
	<style>
		.nk-c-rij { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0 24px; }
		.nk-c-scan__voorbeeld img { display: block; max-width: 160px; height: auto; margin: 8px 0; border: 1px solid #dcdcde; }
		.nk-c-scan__voorbeeld a { display: inline-block; margin: 8px 0; }
	</style>
	<?php $tekst( 'groep', 'Groep', 'Kop waaronder het certificaat staat op de pagina Certificeringen.', ' list="nk-c-groepen"' ); ?>
	<datalist id="nk-c-groepen">
		<?php foreach ( $groepen as $g ) : ?><option value="<?php echo esc_attr( $g ); ?>"><?php endforeach; ?>
	</datalist>
	<p>
		<label for="nk-c-details"><strong>Omschrijving</strong></label><br>
		<textarea class="widefat" rows="2" id="nk-c-details" name="nk_cert[details]"><?php echo esc_textarea( $v( 'details' ) ); ?></textarea>
		<span class="description">Kort, bijvoorbeeld "Veiligheid voor operationeel leidinggevenden".</span>
	</p>
	<div class="nk-c-rij">
		<?php $tekst( 'nummer', 'Certificaatnummer', 'Optioneel. Zo kan een opdrachtgever het controleren.' ); ?>
		<?php $tekst( 'geldig', 'Geldig tot', 'Bijvoorbeeld "04-2029" of "2029". Leeg als het niet verloopt.' ); ?>
	</div>
	<div class="nk-c-scan" data-nk-scan>
		<strong>Scan van het certificaat</strong>
		<div class="nk-c-scan__voorbeeld" data-nk-scan-voorbeeld>
			<?php
			if ( $scan ) {
				echo wp_attachment_is_image( $scan )
					? wp_get_attachment_image( $scan, 'medium' )
					: '<a href="' . esc_url( (string) wp_get_attachment_url( $scan ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_basename( (string) get_attached_file( $scan ) ) ) . '</a>';
			}
			?>
		</div>
		<input type="hidden" name="nk_cert[scan]" value="<?php echo esc_attr( $scan ?: '' ); ?>" data-nk-scan-id>
		<button type="button" class="button" data-nk-scan-kies>Scan kiezen (foto of PDF)</button>
		<button type="button" class="button-link" data-nk-scan-weg<?php echo $scan ? '' : ' hidden'; ?>>Verwijderen</button>
		<p class="description">Met een scan staat bij het certificaat de link "Bekijk certificaat".</p>
	</div>
	<?php
}

add_action( 'add_meta_boxes_nk_certificaat', function () {
	add_meta_box( 'nk_certificaat_tonen', 'Waar tonen', function ( WP_Post $post ) {
		?>
		<p>Staat altijd op de pagina Certificeringen.</p>
		<label><input type="checkbox" name="nk_cert[op_home]" value="1" <?php checked( (bool) nk_cert_veld( $post->ID, 'op_home' ) ); ?>> Ook bij Over Nick op de homepage</label>
		<p class="description">Kies er twee à drie: de belangrijkste.</p>
		<?php
	}, 'nk_certificaat', 'side', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( string $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || get_post_type() !== 'nk_certificaat' ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'nk-certificaat-beheer', get_template_directory_uri() . '/assets/js/certificaat-beheer.js', [], nk_asset_versie( '/assets/js/certificaat-beheer.js' ), true );
} );

add_action( 'save_post_nk_certificaat', function ( int $id ) {
	if ( ! isset( $_POST['nk_cert_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nk_cert_nonce'] ), 'nk_cert_opslaan' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = isset( $_POST['nk_cert'] ) && is_array( $_POST['nk_cert'] ) ? wp_unslash( $_POST['nk_cert'] ) : []; // phpcs:ignore -- per veld opgeschoond.
	foreach ( [ 'groep', 'nummer', 'geldig' ] as $k ) {
		update_post_meta( $id, '_nk_' . $k, sanitize_text_field( (string) ( $in[ $k ] ?? '' ) ) );
	}
	update_post_meta( $id, '_nk_details', sanitize_textarea_field( (string) ( $in['details'] ?? '' ) ) );
	$scan = absint( $in['scan'] ?? 0 );
	$scan ? update_post_meta( $id, '_nk_scan', $scan ) : delete_post_meta( $id, '_nk_scan' );
	! empty( $in['op_home'] ) ? update_post_meta( $id, '_nk_op_home', '1' ) : delete_post_meta( $id, '_nk_op_home' );
} );

// Overzicht in het beheer: groep, geldigheid (verlopen in rood) en of hij bij Over Nick staat.
add_filter( 'manage_nk_certificaat_posts_columns', function ( array $kolommen ): array {
	$nieuw = [];
	foreach ( $kolommen as $k => $label ) {
		if ( $k === 'date' ) {
			continue;
		}
		$nieuw[ $k ] = $label;
		if ( $k === 'title' ) {
			$nieuw['nk_groep']  = 'Groep';
			$nieuw['nk_geldig'] = 'Geldig tot';
			$nieuw['nk_home']   = 'Bij Over Nick';
		}
	}
	return $nieuw;
} );

add_action( 'manage_nk_certificaat_posts_custom_column', function ( string $kolom, int $id ) {
	if ( $kolom === 'nk_groep' ) {
		echo esc_html( (string) nk_cert_veld( $id, 'groep' ) );
	} elseif ( $kolom === 'nk_geldig' ) {
		$geldig = (string) nk_cert_veld( $id, 'geldig' );
		echo nk_cert_verlopen( $geldig )
			? '<strong style="color:#b32d2e">' . esc_html( $geldig ) . ' · verlopen</strong>'
			: esc_html( $geldig ?: '–' );
	} elseif ( $kolom === 'nk_home' ) {
		echo nk_cert_veld( $id, 'op_home' ) ? 'Ja' : '';
	}
}, 10, 2 );

// In het overzicht standaard op volgorde.
add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() && $q->is_main_query() && $q->get( 'post_type' ) === 'nk_certificaat' && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', [ 'menu_order' => 'ASC', 'title' => 'ASC' ] );
	}
} );

// Melding in het beheer als er certificaten verlopen zijn.
add_action( 'admin_notices', function () {
	$scherm = get_current_screen();
	if ( ! $scherm || ! in_array( $scherm->id, [ 'dashboard', 'edit-nk_certificaat' ], true ) ) {
		return;
	}
	$verlopen = array_filter( nk_certificaten( false, true ), fn( $c ) => $c['verlopen'] );
	if ( $verlopen ) {
		printf(
			'<div class="notice notice-warning"><p>Verlopen certificaten: %s. Die staan niet meer op de site. Werk de geldigheid bij of zet ze in de prullenbak.</p></div>',
			esc_html( implode( ', ', array_map( fn( $c ) => $c['naam'], $verlopen ) ) )
		);
	}
} );

/* --------------------------------------------------------------------------
   Eerste vulling: de lijst die tot nu toe in de widgets stond
   -------------------------------------------------------------------------- */

add_action( 'admin_init', function () {
	if ( get_option( 'nk_certificaten_gevuld' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	update_option( 'nk_certificaten_gevuld', '1' );
	if ( get_posts( [ 'post_type' => 'nk_certificaat', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] ) ) {
		return;
	}
	$lijst = [
		// naam, groep, omschrijving, geldig tot, bij Over Nick
		[ 'VCA-VOL', 'Veiligheid', 'Veiligheid voor operationeel leidinggevenden', '04-2029', true ],
		[ 'BHV', 'Veiligheid', 'Bedrijfshulpverlening · jaarlijkse herhaling', '', false ],
		[ 'Werken op hoogte', 'Veiligheid', 'Valbeveiliging en redding', '2027', false ],
		[ 'Besloten ruimten', 'Veiligheid', 'Werken in besloten ruimten', '2027', false ],
		[ 'GWO Basic Safety Training', 'Offshore', 'First Aid, Manual Handling, Fire Awareness, Working at Heights, Sea Survival', '09-2027', true ],
		[ 'GWO Basic Technical Training', 'Offshore', 'Mechanisch, elektrisch en hydraulisch · windturbines', '', false ],
		[ 'Offshore medische keuring', 'Offshore', '', '2027', false ],
		[ 'HUET / helikopteronderdompeling', 'Offshore', 'Onderdeel van Sea Survival', '', false ],
		[ 'PE-lassen NTA 8776', 'Lassen en techniek', 'Polyethyleen lassen, elektrofusie en stuiklassen', '01-2028', true ],
		[ 'NEN 3140 VOP', 'Lassen en techniek', 'Voldoende onderricht persoon elektrotechniek', '', false ],
		[ 'Hoogwerker en heftruck', 'Lassen en techniek', 'IPAF 3a/3b en heftruckcertificaat', '', false ],
		[ 'Hijsen en aanslaan', 'Lassen en techniek', 'Rigging & slinging', '2028', false ],
	];
	foreach ( $lijst as $volgorde => [ $naam, $groep, $details, $geldig, $home ] ) {
		$id = wp_insert_post( [
			'post_type'   => 'nk_certificaat',
			'post_status' => 'publish',
			'post_title'  => $naam,
			'menu_order'  => $volgorde,
		] );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_nk_groep', $groep );
		update_post_meta( $id, '_nk_details', $details );
		update_post_meta( $id, '_nk_geldig', $geldig );
		if ( $home ) {
			update_post_meta( $id, '_nk_op_home', '1' );
		}
	}
} );
