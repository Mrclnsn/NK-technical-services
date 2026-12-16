<?php
/**
 * Snelheid: minder bestanden die het tonen van de pagina ophouden.
 *
 * - CSS bundelen: opeenvolgende stylesheets van het thema en de kleine CSS-bestanden van
 *   Elementor (kit, pagina, base) worden samengevoegd tot één bestand per reeks. De volgorde
 *   blijft gelijk, dus de cascade ook. Bundels staan in uploads/nk-bundels en krijgen een
 *   naam met een hash van inhoud en wijzigingstijden: na een wijziging ontstaat vanzelf een
 *   nieuwe bundel. Niet in de editor, de Customizer of met SCRIPT_DEBUG.
 * - Google Fonts van Elementor uit: het thema gebruikt eigen lettertypes (AVG en snelheid).
 * - jQuery onderaan de pagina en zonder jquery-migrate: Elementor laadt zijn scripts ook
 *   onderaan, dus jQuery hoeft niet in de head te staan.
 *
 * Uitzetten: add_filter( 'nk_bundelen', '__return_false' );
 */

defined( 'ABSPATH' ) || exit;

// Google Fonts van Elementor (Roboto, Roboto Slab) niet laden.
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

function nk_snelheid_actief(): bool {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
		return false;
	}
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return (bool) apply_filters( 'nk_bundelen', true );
}

// jQuery naar de footer, zonder jquery-migrate (alleen op de site zelf).
add_action( 'wp_default_scripts', function ( WP_Scripts $scripts ) {
	if ( is_admin() || isset( $_GET['elementor-preview'] ) || ! apply_filters( 'nk_bundelen', true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( isset( $scripts->registered['jquery'] ) ) {
		$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, [ 'jquery-migrate' ] ) );
	}
	foreach ( [ 'jquery', 'jquery-core', 'jquery-migrate' ] as $handle ) {
		$scripts->add_data( $handle, 'group', 1 );
	}
} );

// Lokaal pad bij een URL onder wp-content, of '' als het geen lokaal bestand is.
function nk_bundel_pad( string $src ): string {
	$src = strtok( set_url_scheme( $src, 'https' ), '?#' );
	$basis = set_url_scheme( content_url(), 'https' );
	if ( ! str_starts_with( $src, $basis . '/' ) || ! str_ends_with( $src, '.css' ) ) {
		return '';
	}
	$pad = WP_CONTENT_DIR . substr( $src, strlen( $basis ) );
	return ( strpos( $pad, '..' ) === false && is_readable( $pad ) ) ? $pad : '';
}

// Relatieve url(...) in een CSS-bestand omzetten naar een volledige URL, zodat ze in de bundel kloppen.
function nk_bundel_urls( string $css, string $map_url ): string {
	return preg_replace_callback(
		'~url\(\s*([\'"]?)([^\'")]+)\1\s*\)~i',
		function ( $m ) use ( $map_url ) {
			$doel = trim( $m[2] );
			if ( preg_match( '~^(data:|https?:|//|/|#|%23)~i', $doel ) ) {
				return $m[0];
			}
			return 'url("' . $map_url . '/' . $doel . '")';
		},
		$css
	);
}

// Bundel maken of hergebruiken. Geeft de URL, of '' als schrijven niet lukt.
function nk_bundel_maak( array $delen ): string {
	$sleutel = '';
	foreach ( $delen as $deel ) {
		$sleutel .= $deel['pad'] . '|' . filemtime( $deel['pad'] ) . '|' . filesize( $deel['pad'] ) . '|' . $deel['media'] . "\n";
	}
	$naam = 'nk-' . substr( md5( $sleutel . '2' ), 0, 12 ) . '.css';
	$up   = wp_upload_dir( null, false );
	if ( ! empty( $up['error'] ) ) {
		return '';
	}
	$map     = $up['basedir'] . '/nk-bundels';
	$bestand = $map . '/' . $naam;
	$url     = $up['baseurl'] . '/nk-bundels/' . $naam;

	if ( file_exists( $bestand ) ) {
		// In gebruik: wijzigingstijd af en toe verversen, zodat de opruimer hem laat staan.
		if ( filemtime( $bestand ) < time() - DAY_IN_SECONDS ) {
			@touch( $bestand ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return $url;
	}
	if ( ! wp_mkdir_p( $map ) || ! wp_is_writable( $map ) ) {
		return '';
	}

	$css = '';
	foreach ( $delen as $deel ) {
		$inhoud = (string) file_get_contents( $deel['pad'] );
		$inhoud = preg_replace( '~@charset\s+[^;]+;~i', '', $inhoud );
		$map_url = set_url_scheme( content_url( dirname( substr( $deel['pad'], strlen( WP_CONTENT_DIR ) ) ) ) );
		$inhoud  = nk_bundel_urls( $inhoud, $map_url );
		if ( $deel['media'] !== 'all' && $deel['media'] !== '' ) {
			$inhoud = '@media ' . $deel['media'] . "{\n" . $inhoud . "\n}";
		}
		$css .= '/* ' . $deel['handle'] . " */\n" . $inhoud . "\n";
	}

	$tijdelijk = $bestand . '.' . wp_generate_password( 6, false ) . '.tmp';
	if ( file_put_contents( $tijdelijk, $css ) === false || ! rename( $tijdelijk, $bestand ) ) {
		@unlink( $tijdelijk ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return '';
	}

	// Opruimen: bundels die al 60 dagen niet meer gebruikt zijn (gecachte pagina's kunnen
	// nog naar oudere bundels verwijzen, daarom niet meteen weg).
	foreach ( glob( $map . '/nk-*.css' ) ?: [] as $oud ) {
		if ( filemtime( $oud ) < time() - 60 * DAY_IN_SECONDS ) {
			@unlink( $oud ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}
	return $url;
}

/*
 * De lijst met te printen stylesheets doorlopen. Opeenvolgende lokale stylesheets zonder
 * extra inline CSS of voorwaarden vormen een reeks; elke reeks van twee of meer wordt één
 * bundel op dezelfde plek. Een stylesheet met inline CSS (zoals die van Elementor zelf)
 * blijft los en sluit de reeks af, zodat de volgorde exact gelijk blijft.
 */
add_filter( 'print_styles_array', function ( array $todo ) {
	if ( ! nk_snelheid_actief() ) {
		return $todo;
	}
	$styles = wp_styles();
	$nieuw  = [];
	$reeks  = [];

	$sluit = function () use ( &$reeks, &$nieuw, $styles ) {
		if ( count( $reeks ) < 2 ) {
			foreach ( $reeks as $deel ) {
				$nieuw[] = $deel['handle'];
			}
		} else {
			$url = nk_bundel_maak( $reeks );
			if ( $url === '' ) {
				foreach ( $reeks as $deel ) {
					$nieuw[] = $deel['handle'];
				}
			} else {
				$handle = 'nk-bundel-' . substr( md5( $url ), 0, 8 );
				$styles->add( $handle, $url, [], null );
				$nieuw[] = $handle;
				foreach ( $reeks as $deel ) {
					$styles->done[] = $deel['handle']; // niet nog eens printen
				}
			}
		}
		$reeks = [];
	};

	foreach ( $todo as $handle ) {
		$item = $styles->registered[ $handle ] ?? null;
		$pad  = ( $item && is_string( $item->src ) && $item->src !== '' ) ? nk_bundel_pad( $item->src ) : '';
		$los  = ! $item || $pad === ''
			|| ! empty( $item->extra['after'] ) || ! empty( $item->extra['before'] )
			|| ! empty( $item->extra['conditional'] ) || ! empty( $item->extra['alt'] )
			|| ! empty( $item->extra['rtl'] ) && is_rtl();
		if ( $los ) {
			$sluit();
			$nieuw[] = $handle;
			continue;
		}
		$reeks[] = [ 'handle' => $handle, 'pad' => $pad, 'media' => $item->args ?: 'all' ];
	}
	$sluit();
	return $nieuw;
} );
