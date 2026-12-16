<?php
/**
 * Over Nick: foto naast kop, tekst, beloftes, knoppen en controleerbare certificaten.
 * Figma: 98:212, mobiel 101:539. Hoort in een container met de klasse "nk-sectie".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Over_Nick extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_over_nick'; }
	public function get_title()      { return 'NK Over Nick'; }
	public function get_icon()       { return 'eicon-person'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-over-nick' ]; }

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'sectie_beeld', [
			'label' => 'Foto',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'foto', [
			'label'       => 'Foto',
			'type'        => $cm::MEDIA,
			'description' => 'Nick op locatie in NK-werkkleding. Echt licht, geen stock. Staand formaat (ongeveer 520 x 620).',
		] );
		$this->add_control( 'foto_alt', [
			'label'   => 'Alt-tekst',
			'type'    => $cm::TEXT,
			'default' => 'Nick Kremer op locatie in NK-werkkleding',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Over Nick',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Geen callcenter. Gewoon Nick.',
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXTAREA,
			'default' => 'Ik ben Nick Kremer, technicus uit Westerbork. Met mijn eigen bedrijf werk ik voor ondernemers in de buurt, voor grote organisaties en offshore. Je belt mij, ik kom zelf, en ik blijf je aanspreekpunt tot het werk klaar is.',
		] );

		$rep = new \Elementor\Repeater();
		$rep->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXT,
			'default' => 'Belofte',
		] );
		$this->add_control( 'beloftes', [
			'label'       => 'Beloftes',
			'type'        => $cm::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ tekst }}}',
			'default'     => [
				[ 'tekst' => 'Duidelijke prijs vooraf, zonder verrassingen' ],
				[ 'tekst' => 'Eén vast aanspreekpunt, van offerte tot oplevering' ],
				[ 'tekst' => 'Reactie dezelfde werkdag' ],
			],
		] );
		$this->add_control( 'knop_tekst', [
			'label'     => 'Knop: tekst',
			'type'      => $cm::TEXT,
			'default'   => 'Meer over Nick',
			'separator' => 'before',
		] );
		$this->add_control( 'knop_link', [
			'label'   => 'Knop: link',
			'type'    => $cm::URL,
			'default' => [ 'url' => nk_pagina_url( 'over-ons' ) ],
		] );
		$this->add_control( 'link_tekst', [
			'label'   => 'Tekstlink: tekst',
			'type'    => $cm::TEXT,
			'default' => 'Download inhuurprofiel',
		] );
		$this->add_control( 'link_link', [
			'label'       => 'Tekstlink: link',
			'type'        => $cm::URL,
			'default'     => [ 'url' => '#' ],
			'description' => 'Link naar de pdf van het inhuurprofiel (Media > bestand > URL kopiëren).',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_certificaten', [
			'label' => 'Certificaten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'certbron', [
			'label'       => 'Certificaten',
			'type'        => $cm::SELECT,
			'default'     => 'cms',
			'options'     => [ 'cms' => 'Uit het CMS', 'handmatig' => 'Handmatig in dit blok' ],
			'description' => 'Uit het CMS: de certificaten met "Ook bij Over Nick" (menu Certificaten). Ze linken naar de pagina Certificeringen.',
		] );
		$this->add_control( 'cert_alle', [
			'label'       => 'Link naar alle certificaten',
			'type'        => $cm::TEXT,
			'default'     => 'Alle {aantal} certificaten',
			'description' => 'Staat onder de lijst als er meer certificaten zijn dan hier getoond. {aantal} wordt het totaal. Leeg = niet tonen.',
			'condition'   => [ 'certbron' => 'cms' ],
		] );
		$this->add_control( 'cert_kop', [
			'label'   => 'Kop',
			'type'    => $cm::TEXT,
			'default' => 'Certificaten',
		] );
		$cert = new \Elementor\Repeater();
		$cert->add_control( 'naam', [
			'label'   => 'Naam',
			'type'    => $cm::TEXT,
			'default' => 'Certificaat',
		] );
		$cert->add_control( 'meta', [
			'label'   => 'Nummer en geldigheid',
			'type'    => $cm::TEXT,
			'default' => 'Nr. 0000000 · geldig tot 01-2030',
		] );
		$cert->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );
		$certpagina = [ 'url' => nk_pagina_url( 'certificeringen' ) ];
		$this->add_control( 'certificaten', [
			'label'       => 'Certificaten',
			'type'        => $cm::REPEATER,
			'fields'      => $cert->get_controls(),
			'title_field' => '{{{ naam }}}',
			'default'     => [
				[ 'naam' => 'VCA-VOL', 'meta' => 'Nr. 0000000 · geldig tot 04-2029', 'link' => $certpagina ],
				[ 'naam' => 'GWO Basic Safety Training', 'meta' => 'Nr. 0000000 · geldig tot 09-2027', 'link' => $certpagina ],
				[ 'naam' => 'PE-lassen NTA 8776', 'meta' => 'Nr. 0000000 · geldig tot 01-2028', 'link' => $certpagina ],
			],
			'condition'   => [ 'certbron' => 'handmatig' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		if ( ( $s['certbron'] ?? 'cms' ) !== 'handmatig' ) {
			$certpagina        = [ 'url' => nk_pagina_url( 'certificeringen' ) ];
			$s['certificaten'] = array_map( fn( $c ) => [ 'naam' => $c['naam'], 'meta' => $c['meta'], 'link' => $certpagina ], nk_certificaten( true ) );
			// Meer certificaten dan op de homepage: verwijzing naar de pagina met alles.
			$totaal = count( nk_certificaten() );
			$alle   = trim( (string) ( $s['cert_alle'] ?? '' ) );
			if ( $alle !== '' && $totaal > count( $s['certificaten'] ) && $certpagina['url'] ) {
				$alle_link = '<a class="nk-pijllink nk-overnick__alle" href="' . esc_url( $certpagina['url'] ) . '"><span>' . esc_html( str_replace( '{aantal}', (string) $totaal, $alle ) ) . '</span>' . nk_icoon( 'pijl', 20 ) . '</a>';
			}
		}
		?>
		<div class="nk-overnick">
			<div class="nk-overnick__foto">
				<?php echo nk_beeld( $s['foto'], 'large', 'nk-overnick__beeld', (string) $s['foto_alt'] ); ?>
			</div>

			<div class="nk-overnick__tekst">
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'] ); ?>

				<?php if ( $s['tekst'] !== '' ) : ?>
					<p class="nk-overnick__alinea"><?php echo esc_html( $s['tekst'] ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $s['beloftes'] ) ) : ?>
					<ul class="nk-overnick__beloftes">
						<?php foreach ( $s['beloftes'] as $b ) : ?>
							<?php if ( $b['tekst'] === '' ) continue; ?>
							<li><?php echo nk_icoon( 'vink', 20 ); ?><span><?php echo esc_html( $b['tekst'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php
				$knop = ! empty( $s['knop_link']['url'] ) ? nk_knop( (string) $s['knop_tekst'], $s['knop_link']['url'], 'secundair' ) : '';
				$link = ( $s['link_tekst'] !== '' && ! empty( $s['link_link']['url'] ) )
					? '<a class="nk-pijllink nk-overnick__download"' . nk_link_attrs( $s['link_link'] ) . '><span>' . esc_html( $s['link_tekst'] ) . '</span>' . nk_icoon( 'pijl', 20 ) . '</a>'
					: '';
				if ( $knop . $link !== '' ) {
					echo '<div class="nk-overnick__knoppen">' . $knop . $link . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- onderdelen zijn ge-escaped.
				}
				?>

				<?php if ( ! empty( $s['certificaten'] ) || ! empty( $alle_link ) ) : ?>
					<div class="nk-overnick__certs">
						<?php if ( $s['cert_kop'] !== '' ) : ?>
							<h3 class="nk-overnick__certkop"><?php echo esc_html( $s['cert_kop'] ); ?></h3>
						<?php endif; ?>
						<ul>
							<?php foreach ( $s['certificaten'] as $c ) : ?>
								<?php $tag = ! empty( $c['link']['url'] ) ? 'a' : 'div'; ?>
								<li>
									<<?php echo $tag; ?> class="nk-overnick__cert"<?php echo $tag === 'a' ? nk_link_attrs( $c['link'] ) : ''; ?>>
										<?php echo nk_icoon( 'certificaat', 24 ); ?>
										<span class="nk-overnick__certnaam"><?php echo esc_html( $c['naam'] ); ?></span>
										<?php if ( $c['meta'] !== '' ) : ?>
											<span class="nk-overnick__certmeta"><?php echo esc_html( $c['meta'] ); ?></span>
										<?php endif; ?>
									</<?php echo $tag; ?>>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php echo $alle_link ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven ge-escaped. ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
