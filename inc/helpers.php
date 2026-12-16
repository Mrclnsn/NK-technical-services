<?php
/**
 * Gedeelde onderdelen voor templates en widgets: iconen, knoppen en sectiekoppen.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG-icoon uit assets/icons. De iconen gebruiken currentColor,
 * dus ze nemen de tekstkleur van hun ouder over.
 */
function nk_icoon( string $naam, int $maat = 24, string $klasse = '' ): string {
	static $cache = [];
	$naam = sanitize_file_name( $naam );
	if ( ! isset( $cache[ $naam ] ) ) {
		$pad            = get_template_directory() . "/assets/icons/{$naam}.svg";
		$cache[ $naam ] = file_exists( $pad ) ? trim( (string) file_get_contents( $pad ) ) : '';
	}
	if ( $cache[ $naam ] === '' ) {
		return '';
	}
	$klassen = trim( 'nk-icoon ' . $klasse );
	return str_replace(
		'<svg width="24" height="24"',
		sprintf( '<svg class="%s" width="%d" height="%d"', esc_attr( $klassen ), $maat, $maat ),
		$cache[ $naam ]
	);
}

/**
 * Knop uit het design system.
 * Types: primair (rood, max. één per scherm), secundair (rand), antraciet (rand op donkere achtergrond).
 */
function nk_knop( string $tekst, string $url, string $type = 'primair', array $extra = [] ): string {
	if ( $tekst === '' ) {
		return '';
	}
	$types  = [ 'primair', 'secundair', 'antraciet' ];
	$type   = in_array( $type, $types, true ) ? $type : 'primair';
	$klasse = trim( 'nk-btn nk-btn--' . $type . ' ' . ( $extra['klasse'] ?? '' ) );
	$attrs  = '';
	foreach ( $extra['attrs'] ?? [] as $naam => $waarde ) {
		$attrs .= sprintf( ' %s="%s"', esc_attr( $naam ), esc_attr( $waarde ) );
	}
	$icoon = ! empty( $extra['icoon'] ) ? nk_icoon( $extra['icoon'], 20 ) : '';
	$tag   = $url === '' ? 'button type="button"' : 'a href="' . esc_url( $url ) . '"';
	$sluit = $url === '' ? 'button' : 'a';
	return sprintf( '<%s class="%s"%s>%s<span>%s</span></%s>', $tag, esc_attr( $klasse ), $attrs, $icoon, esc_html( $tekst ), $sluit );
}

/**
 * Sectiekop: label (klein, rood, hoofdletters), titel en optionele intro.
 * $opties: tag (h1/h2/h3), stijl (kop-1/kop-2/display), uitlijning (links/midden), donker (bool).
 */
function nk_sectiekop( string $label, string $titel, string $intro = '', array $opties = [] ): string {
	if ( $label === '' && $titel === '' && $intro === '' ) {
		return '';
	}
	$tag       = in_array( $opties['tag'] ?? 'h2', [ 'h1', 'h2', 'h3' ], true ) ? ( $opties['tag'] ?? 'h2' ) : 'h2';
	$stijl     = in_array( $opties['stijl'] ?? 'kop-1', [ 'display', 'kop-1', 'kop-2' ], true ) ? ( $opties['stijl'] ?? 'kop-1' ) : 'kop-1';
	$klassen   = [ 'nk-sectiekop' ];
	$klassen[] = ( $opties['uitlijning'] ?? 'links' ) === 'midden' ? 'nk-sectiekop--midden' : '';
	$klassen[] = ! empty( $opties['donker'] ) ? 'nk-sectiekop--donker' : '';

	$html = '<div class="' . esc_attr( trim( implode( ' ', array_filter( $klassen ) ) ) ) . '">';
	if ( $label !== '' ) {
		$html .= '<p class="nk-label">' . esc_html( $label ) . '</p>';
	}
	if ( $titel !== '' ) {
		$html .= sprintf( '<%1$s class="nk-%2$s">%3$s</%1$s>', $tag, $stijl, esc_html( $titel ) );
	}
	if ( $intro !== '' ) {
		$html .= '<p class="nk-intro">' . esc_html( $intro ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * Beeld uit een Elementor MEDIA-control. Zonder gekozen afbeelding een
 * neutrale placeholder met foto-icoon, zoals in het ontwerp.
 */
function nk_beeld( $media, string $grootte = 'large', string $klasse = '', string $alt = '' ): string {
	$id = is_array( $media ) ? (int) ( $media['id'] ?? 0 ) : (int) $media;
	if ( $id ) {
		return wp_get_attachment_image( $id, $grootte, false, array_filter( [
			'class'   => trim( 'nk-beeld ' . $klasse ),
			'alt'     => $alt ?: null,
			'loading' => 'lazy',
		] ) );
	}
	$url = is_array( $media ) ? (string) ( $media['url'] ?? '' ) : '';
	if ( $url !== '' && ! str_contains( $url, 'placeholder.png' ) ) {
		return sprintf( '<img class="%s" src="%s" alt="%s" loading="lazy">', esc_attr( trim( 'nk-beeld ' . $klasse ) ), esc_url( $url ), esc_attr( $alt ) );
	}
	return '<div class="' . esc_attr( trim( 'nk-beeld nk-beeld--leeg ' . $klasse ) ) . '" aria-hidden="true">' . nk_icoon( 'foto', 32 ) . '</div>';
}

// Link-gegevens uit een Elementor URL-control als attributen.
function nk_link_attrs( $link ): string {
	if ( ! is_array( $link ) || empty( $link['url'] ) ) {
		return '';
	}
	$attrs = ' href="' . esc_url( $link['url'] ) . '"';
	if ( ! empty( $link['is_external'] ) ) {
		$attrs .= ' target="_blank"';
	}
	$rel = [];
	if ( ! empty( $link['is_external'] ) ) {
		$rel[] = 'noopener';
	}
	if ( ! empty( $link['nofollow'] ) ) {
		$rel[] = 'nofollow';
	}
	if ( $rel ) {
		$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
	}
	return $attrs;
}

/**
 * Embed-link voor een YouTube- of Vimeo-video, met autoplay (de bezoeker klikte zelf op afspelen).
 * YouTube via youtube-nocookie.com, Vimeo met dnt=1. Lege string als de link niet herkend wordt.
 * Gebruikt door NK Video en de videoknop in NK Hero.
 */
function nk_video_embed_url( string $url ): string {
	$url = trim( $url );
	if ( $url === '' ) {
		return '';
	}
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&modestbranding=1&cc_load_policy=1';
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)(?:/([A-Za-z0-9]+))?~', $url, $m ) ) {
		$h = ! empty( $m[2] ) ? '&h=' . $m[2] : '';
		return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . $h;
	}
	return '';
}
