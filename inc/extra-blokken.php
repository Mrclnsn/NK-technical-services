<?php
/**
 * Gedeelde onderdelen voor de herbruikbare blokken (paginakop, tekst + beeld,
 * CTA en meer): knoppen met een vaste actie en de bijbehorende controls.
 *
 * Een knop heeft een actie:
 * - bellen:   tel:-link naar het nummer uit de bedrijfsgegevens
 * - aanvraag: knop met data-nk-aanvraag (opent het aanvraagpaneel)
 * - link:     gewone link uit een URL-control
 */

defined( 'ABSPATH' ) || exit;

// Tekst met {telefoon} vervangen door het telefoonnummer uit de bedrijfsgegevens.
function nk_blok_tekst( string $tekst ): string {
	return str_replace( '{telefoon}', nk_optie( 'telefoon' ), $tekst );
}

function nk_blok_acties(): array {
	return [
		'bellen'   => 'Bellen (nummer uit bedrijfsgegevens)',
		'aanvraag' => 'Aanvraagformulier openen',
		'link'     => 'Link',
	];
}

/**
 * Controls voor een knop of pijllink: tekst, actie en URL.
 * $standaard: tekst, actie, url.
 */
function nk_blok_actie_controls( \Elementor\Widget_Base $widget, string $prefix, string $label, array $standaard, array $conditie = [] ): void {
	$widget->add_control( "{$prefix}_kop", [
		'label'     => $label,
		'type'      => \Elementor\Controls_Manager::HEADING,
		'separator' => 'before',
		'condition' => $conditie,
	] );
	$widget->add_control( "{$prefix}_tekst", [
		'label'       => 'Tekst',
		'type'        => \Elementor\Controls_Manager::TEXT,
		'label_block' => true,
		'default'     => $standaard['tekst'] ?? '',
		'description' => '{telefoon} wordt het telefoonnummer uit de bedrijfsgegevens. Leeg = niet tonen.',
		'condition'   => $conditie,
	] );
	$widget->add_control( "{$prefix}_actie", [
		'label'     => 'Actie',
		'type'      => \Elementor\Controls_Manager::SELECT,
		'default'   => $standaard['actie'] ?? 'link',
		'options'   => nk_blok_acties(),
		'condition' => $conditie,
	] );
	$widget->add_control( "{$prefix}_url", [
		'label'       => 'Link',
		'type'        => \Elementor\Controls_Manager::URL,
		'default'     => [ 'url' => $standaard['url'] ?? '' ],
		'placeholder' => '/contact/',
		'condition'   => $conditie + [ "{$prefix}_actie" => 'link' ],
	] );
}

// Attributen van een actie (href of data-nk-aanvraag), voor <a> of <button>.
function nk_blok_actie_tag( array $s, string $prefix ): array {
	$actie = $s[ "{$prefix}_actie" ] ?? 'link';
	if ( $actie === 'bellen' ) {
		return [ 'a', ' href="' . esc_url( nk_tel_href() ) . '"' ];
	}
	if ( $actie === 'aanvraag' ) {
		return [ 'button', ' type="button" data-nk-aanvraag' ];
	}
	$attrs = nk_link_attrs( $s[ "{$prefix}_url" ] ?? [] );
	return $attrs === '' ? [ 'span', '' ] : [ 'a', $attrs ];
}

// Knop (nk-btn) volgens de actie-controls.
function nk_blok_knop( array $s, string $prefix, string $type = 'primair', string $klasse = '' ): string {
	$tekst = nk_blok_tekst( (string) ( $s[ "{$prefix}_tekst" ] ?? '' ) );
	if ( $tekst === '' ) {
		return '';
	}
	$types = [ 'primair', 'secundair', 'antraciet' ];
	$type  = in_array( $type, $types, true ) ? $type : 'primair';
	[ $tag, $attrs ] = nk_blok_actie_tag( $s, $prefix );
	if ( $tag === 'span' ) {
		return ''; // Link zonder URL: niet tonen.
	}
	return sprintf(
		'<%1$s class="%2$s"%3$s><span>%4$s</span></%1$s>',
		$tag,
		esc_attr( trim( "nk-btn nk-btn--{$type} {$klasse}" ) ),
		$attrs,
		esc_html( $tekst )
	);
}

// Link met pijl (component Tekstlink in de blokken: Barlow 17 semibold met pijl).
function nk_blok_pijllink( array $s, string $prefix, string $klasse = '' ): string {
	$tekst = nk_blok_tekst( (string) ( $s[ "{$prefix}_tekst" ] ?? '' ) );
	if ( $tekst === '' ) {
		return '';
	}
	[ $tag, $attrs ] = nk_blok_actie_tag( $s, $prefix );
	if ( $tag === 'span' ) {
		return '';
	}
	return sprintf(
		'<%1$s class="%2$s"%3$s><span>%4$s</span>%5$s</%1$s>',
		$tag,
		esc_attr( trim( 'nk-pijllink ' . $klasse ) ),
		$attrs,
		esc_html( $tekst ),
		nk_icoon( 'pijl', 20 )
	);
}
