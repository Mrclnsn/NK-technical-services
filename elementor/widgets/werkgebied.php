<?php
/**
 * Werkgebied: kop met legenda, kaart van Noord-Nederland en de Noordzee met pins, en projectkaarten.
 * Figma: 99:228, mobiel 101:626, component Projectkaart (38:199).
 * Hoort in een container met de klasse "nk-sectie".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Werkgebied extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_werkgebied'; }
	public function get_title()      { return 'NK Werkgebied'; }
	public function get_icon()       { return 'eicon-google-maps'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-werkgebied' ]; }

	protected function register_controls(): void {
		$cm        = \Elementor\Controls_Manager::class;
		$projecten = [ 'url' => nk_pagina_url( 'projecten' ) ];

		// Kop en legenda
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Werkgebied',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Aan land en op zee',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Vanuit Westerbork werk ik door heel Noord-Nederland en offshore op de Noordzee. Elke pin is een afgeronde klus.',
		] );
		$this->add_control( 'legenda_onshore', [
			'label'   => 'Legenda onshore',
			'type'    => $cm::TEXT,
			'default' => 'Onshore · 24 projecten',
		] );
		$this->add_control( 'legenda_offshore', [
			'label'   => 'Legenda offshore',
			'type'    => $cm::TEXT,
			'default' => 'Offshore · 9 projecten',
		] );
		$this->add_control( 'link_tekst', [
			'label'   => 'Linktekst',
			'type'    => $cm::TEXT,
			'default' => 'Bekijk alle projecten',
		] );
		$this->add_control( 'link', [
			'label'   => 'Link',
			'type'    => $cm::URL,
			'default' => $projecten,
		] );
		$this->end_controls_section();

		// Kaart
		$this->start_controls_section( 'sectie_kaart', [
			'label' => 'Kaart',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'zee_label', [
			'label'   => 'Label zee',
			'type'    => $cm::TEXT,
			'default' => 'Noordzee',
		] );
		$pin = new \Elementor\Repeater();
		$pin->add_control( 'naam', [
			'label'       => 'Naam',
			'type'        => $cm::TEXT,
			'default'     => 'Project',
			'description' => 'Ook voor schermlezers als er geen label getoond wordt.',
		] );
		$pin->add_control( 'type', [
			'label'   => 'Soort',
			'type'    => $cm::SELECT,
			'default' => 'onshore',
			'options' => [
				'thuisbasis' => 'Thuisbasis',
				'onshore'    => 'Onshore',
				'offshore'   => 'Offshore',
			],
		] );
		$pin->add_control( 'x', [
			'label'       => 'Positie van links (%)',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'step'        => 0.1,
			'default'     => 50,
		] );
		$pin->add_control( 'y', [
			'label'   => 'Positie van boven (%)',
			'type'    => $cm::NUMBER,
			'min'     => 0,
			'max'     => 100,
			'step'    => 0.1,
			'default' => 50,
		] );
		$pin->add_control( 'label_tonen', [
			'label'        => 'Label tonen',
			'type'         => $cm::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		] );
		$pin->add_control( 'label_kant', [
			'label'     => 'Label aan de',
			'type'      => $cm::SELECT,
			'default'   => 'rechts',
			'options'   => [ 'rechts' => 'Rechterkant', 'links' => 'Linkerkant' ],
			'condition' => [ 'label_tonen' => 'yes' ],
		] );
		$pin->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );

		// Posities gemeten in Figma (kaart 680 x 520), als percentage van het middelpunt van de pin.
		$p = function ( string $naam, string $type, float $x, float $y, string $kant = '' ) use ( $projecten ): array {
			return [
				'naam'        => $naam,
				'type'        => $type,
				'x'           => round( $x / 680 * 100, 1 ),
				'y'           => round( $y / 520 * 100, 1 ),
				'label_tonen' => $kant ? 'yes' : '',
				'label_kant'  => $kant ?: 'rechts',
				'link'        => $projecten,
			];
		};
		$this->add_control( 'pins', [
			'label'       => 'Pins',
			'type'        => $cm::REPEATER,
			'fields'      => $pin->get_controls(),
			'title_field' => '{{{ naam }}}',
			'default'     => [
				$p( 'Westerbork · thuisbasis', 'thuisbasis', 510, 246.5, 'links' ),
				$p( 'Emmen · pompfundatie', 'onshore', 567, 364.5, 'links' ),
				$p( 'Groningen', 'onshore', 477, 154.5, 'rechts' ),
				$p( 'Zuivelfabriek, Drenthe', 'onshore', 407, 314.5, 'rechts' ),
				$p( 'Onshore project', 'onshore', 567, 197 ),
				$p( 'Onshore project', 'onshore', 437, 387 ),
				$p( 'Onshore project', 'onshore', 607, 407 ),
				$p( 'Onshore project', 'onshore', 527, 87 ),
				$p( 'Windpark Noordzee · gearbox', 'offshore', 47, 154.5, 'rechts' ),
				$p( 'Offshore project', 'offshore', 97, 307 ),
				$p( 'Offshore project', 'offshore', 237, 67 ),
				$p( 'Offshore project', 'offshore', 67, 427 ),
			],
		] );
		$this->end_controls_section();

		// Projecten
		$this->start_controls_section( 'sectie_projecten', [
			'label' => 'Projecten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$kaart = new \Elementor\Repeater();
		$kaart->add_control( 'foto', [
			'label' => 'Foto',
			'type'  => $cm::MEDIA,
		] );
		$kaart->add_control( 'tags', [
			'label'   => 'Tags',
			'type'    => $cm::TEXT,
			'default' => 'Onshore · PE/NTA lassen',
		] );
		$kaart->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'PE-leidingwerk koelwatercircuit',
		] );
		$kaart->add_control( 'meta', [
			'label'   => 'Gegevens',
			'type'    => $cm::TEXT,
			'default' => 'Voedingsmiddelenindustrie, Emmen · 2026',
		] );
		$kaart->add_control( 'voor_en_na', [
			'label'        => 'Badge "Voor en na"',
			'type'         => $cm::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		] );
		$kaart->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );
		$this->add_control( 'projecten', [
			'label'       => 'Projectkaarten',
			'type'        => $cm::REPEATER,
			'fields'      => $kaart->get_controls(),
			'title_field' => '{{{ titel }}}',
			'default'     => [
				[ 'tags' => 'Onshore · Onderhoudsstop', 'titel' => 'Onderhoudsstop zuivelfabriek', 'meta' => 'Drenthe · 2026 · 3 weken · 40 monteurs', 'link' => $projecten ],
				[ 'tags' => 'Offshore · WTB en rotating', 'titel' => 'Revisie gearbox windturbine', 'meta' => 'Noordzee · 2026 · 5 dagen', 'link' => $projecten ],
				[ 'tags' => 'Onshore · PE/NTA lassen', 'titel' => 'Nieuw PE-leidingwerk koelwater', 'meta' => 'Emmen · 2026 · 2 weken', 'link' => $projecten ],
			],
		] );
		$this->end_controls_section();
	}

	private function link( array $s ): string {
		if ( $s['link_tekst'] === '' || empty( $s['link']['url'] ) ) {
			return '';
		}
		return '<span>' . esc_html( $s['link_tekst'] ) . '</span>' . nk_icoon( 'pijl', 20 );
	}

	protected function render(): void {
		$s    = $this->get_settings_for_display();
		$link = $this->link( $s );
		?>
		<div class="nk-werkgebied">
			<div class="nk-werkgebied__boven">
				<div class="nk-werkgebied__kop">
					<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], (string) $s['intro'] ); ?>
					<ul class="nk-werkgebied__legenda">
						<?php if ( $s['legenda_onshore'] !== '' ) : ?>
							<li><span class="nk-werkgebied__bol nk-werkgebied__bol--onshore" aria-hidden="true"></span><?php echo nk_icoon( 'onshore', 20 ); ?><span><?php echo esc_html( $s['legenda_onshore'] ); ?></span></li>
						<?php endif; ?>
						<?php if ( $s['legenda_offshore'] !== '' ) : ?>
							<li><span class="nk-werkgebied__bol nk-werkgebied__bol--offshore" aria-hidden="true"></span><?php echo nk_icoon( 'offshore', 20 ); ?><span><?php echo esc_html( $s['legenda_offshore'] ); ?></span></li>
						<?php endif; ?>
					</ul>
					<?php if ( $link ) : ?>
						<a class="nk-pijllink nk-werkgebied__link"<?php echo nk_link_attrs( $s['link'] ); ?>><?php echo $link; ?></a>
					<?php endif; ?>
				</div>

				<div class="nk-werkgebied__kaart" role="group" aria-label="<?php echo esc_attr( 'Kaart: ' . $s['titel'] ); ?>">
					<img class="nk-werkgebied__ondergrond" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/home/werkgebied-kaart.svg' ); ?>" alt="" width="680" height="520" loading="lazy">
					<?php if ( $s['zee_label'] !== '' ) : ?>
						<span class="nk-werkgebied__zee" aria-hidden="true"><?php echo esc_html( $s['zee_label'] ); ?></span>
					<?php endif; ?>
					<?php foreach ( (array) $s['pins'] as $pin ) : ?>
						<?php
						$x       = max( 0, min( 100, (float) $pin['x'] ) );
						$y       = max( 0, min( 100, (float) $pin['y'] ) );
						$type    = in_array( $pin['type'], [ 'thuisbasis', 'onshore', 'offshore' ], true ) ? $pin['type'] : 'onshore';
						$klassen = 'nk-pin nk-pin--' . $type . ( $pin['label_tonen'] === 'yes' ? ' nk-pin--label nk-pin--' . ( $pin['label_kant'] === 'links' ? 'links' : 'rechts' ) : '' );
						$tag     = ! empty( $pin['link']['url'] ) ? 'a' : 'span';
						$stijl   = sprintf( 'left:%s%%;top:%s%%', esc_attr( (string) $x ), esc_attr( (string) $y ) );
						?>
						<<?php echo $tag; ?> class="<?php echo esc_attr( $klassen ); ?>" style="<?php echo $stijl; ?>"<?php echo $tag === 'a' ? nk_link_attrs( $pin['link'] ) : ''; ?>>
							<span class="nk-pin__bol" aria-hidden="true"></span>
							<span class="nk-pin__label<?php echo $pin['label_tonen'] === 'yes' ? '' : ' nk-sr-only'; ?>"><?php echo esc_html( $pin['naam'] ); ?></span>
						</<?php echo $tag; ?>>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( ! empty( $s['projecten'] ) ) : ?>
				<ul class="nk-werkgebied__projecten">
					<?php foreach ( $s['projecten'] as $kaart ) : ?>
						<?php $tag = ! empty( $kaart['link']['url'] ) ? 'a' : 'div'; ?>
						<li>
							<<?php echo $tag; ?> class="nk-projectkaart"<?php echo $tag === 'a' ? nk_link_attrs( $kaart['link'] ) : ''; ?>>
								<span class="nk-projectkaart__beeld">
									<?php echo nk_beeld( $kaart['foto'], 'large', '', (string) $kaart['titel'] ); ?>
									<?php if ( $kaart['voor_en_na'] === 'yes' ) : ?>
										<span class="nk-projectkaart__badge">Voor en na</span>
									<?php endif; ?>
								</span>
								<span class="nk-projectkaart__inhoud">
									<?php if ( $kaart['tags'] !== '' ) : ?>
										<span class="nk-projectkaart__tags"><?php echo esc_html( $kaart['tags'] ); ?></span>
									<?php endif; ?>
									<span class="nk-projectkaart__titel"><?php echo esc_html( $kaart['titel'] ); ?></span>
									<?php if ( $kaart['meta'] !== '' ) : ?>
										<span class="nk-projectkaart__meta"><?php echo esc_html( $kaart['meta'] ); ?></span>
									<?php endif; ?>
								</span>
							</<?php echo $tag; ?>>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $link ) : ?>
				<a class="nk-pijllink nk-werkgebied__link nk-werkgebied__link--mobiel"<?php echo nk_link_attrs( $s['link'] ); ?>><?php echo $link; ?></a>
			<?php endif; ?>
		</div>
		<?php
	}
}
