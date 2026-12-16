<?php
/**
 * Waar loop je tegenaan?: probleemtegels die het aanvraagpaneel openen, plus een compact dienstenoverzicht.
 * Figma: 98:121, mobiel 101:460, componenten Probleemtegel (97:564) en Dienstregel (110:649).
 * Hoort in een container met de klassen "nk-sectie nk-sectie--donker".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Probleemtegels extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_probleemtegels'; }
	public function get_title()      { return 'NK Probleemtegels'; }
	public function get_icon()       { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-probleemtegels' ]; }

	private function iconen(): array {
		return [
			'telefoon'    => 'Telefoon',
			'onshore'     => 'Fabriek (onshore)',
			'offshore'    => 'Anker (offshore)',
			'plus'        => 'Plus',
			'certificaat' => 'Certificaat',
			'schuif'      => 'Schuif',
			'whatsapp'    => 'Bericht',
		];
	}

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		// Kop
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Klein of groot',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Waar loop je tegenaan?',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Kies wat er speelt. Je hebt altijd Nick aan de lijn, van een losse storing tot de leiding over een complete stop.',
		] );
		$this->add_control( 'tandmotief', [
			'label'        => 'Tandmotief tonen',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Maximaal één keer per pagina.',
		] );
		$this->end_controls_section();

		// Tegels
		$this->start_controls_section( 'sectie_tegels', [
			'label' => 'Tegels',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'icoon', [
			'label'   => 'Icoon',
			'type'    => $cm::SELECT,
			'default' => 'telefoon',
			'options' => $this->iconen(),
		] );
		$rep->add_control( 'label', [
			'label'       => 'Label (keuze in het aanvraagpaneel)',
			'type'        => $cm::TEXT,
			'default'     => 'Storing',
			'description' => 'Deze waarde wordt bij een klik als keuze in stap 2 van het aanvraagpaneel ingevuld.',
		] );
		$rep->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Er staat iets stil',
		] );
		$rep->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXTAREA,
			'default' => '',
		] );
		$rep->add_control( 'knop', [
			'label'   => 'Linktekst',
			'type'    => $cm::TEXT,
			'default' => 'Start aanvraag',
		] );
		$rep->add_control( 'extra_tekst', [
			'label'       => 'Tweede link: tekst',
			'type'        => $cm::TEXT,
			'default'     => '',
			'description' => '{telefoon} wordt vervangen door het nummer uit de Customizer.',
		] );
		$rep->add_control( 'extra_link', [
			'label' => 'Tweede link: adres',
			'type'  => $cm::URL,
		] );

		$tel = nk_tel_href();
		$this->add_control( 'tegels', [
			'label'       => 'Tegels',
			'type'        => $cm::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ label }}}',
			'default'     => [
				[
					'icoon'       => 'telefoon',
					'label'       => 'Storing',
					'titel'       => 'Er staat iets stil',
					'tekst'       => 'Ik kom langs, zoek de oorzaak en los het op. Pompen, aandrijvingen en mechanisch werk.',
					'knop'        => 'Start aanvraag',
					'extra_tekst' => 'Spoed? Bel direct {telefoon}, ook in het weekend',
					'extra_link'  => [ 'url' => $tel ],
				],
				[
					'icoon'       => 'onshore',
					'label'       => 'Gepland onderhoud',
					'titel'       => 'Onderhoud dat gewoon moet gebeuren',
					'tekst'       => 'Preventief onderhoud, rotating equipment en allround mechanisch werk. Zodat stilstand de uitzondering blijft.',
					'knop'        => 'Start aanvraag',
					'extra_tekst' => 'Meer over allround mechanisch werk',
					'extra_link'  => [ 'url' => nk_pagina_url( 'diensten/allround-mechanisch-werk' ) ],
				],
				[
					'icoon'       => 'plus',
					'label'       => 'Onderhoudsstop',
					'titel'       => 'Een stop die op tijd klaar moet',
					'tekst'       => 'Als voorman, coördinator of projectleider stuur ik de ploeg aan en regel ik planning, vergunningen en veiligheid.',
					'knop'        => 'Start aanvraag',
					'extra_tekst' => 'Meer over voorman en projectleiding',
					'extra_link'  => [ 'url' => nk_pagina_url( 'diensten/voorman' ) ],
				],
				[
					'icoon'       => 'certificaat',
					'label'       => 'Laswerk',
					'titel'       => 'PE-leidingwerk dat moet kloppen',
					'tekst'       => 'Gecertificeerd PE-lassen volgens NTA 8776. Netjes, controleerbaar en vastgelegd per las.',
					'knop'        => 'Start aanvraag',
					'extra_tekst' => 'Meer over PE-lassen volgens NTA 8776',
					'extra_link'  => [ 'url' => nk_pagina_url( 'diensten/pe-nta-lassen' ) ],
				],
			],
		] );
		$this->end_controls_section();

		// Dienstenoverzicht
		$this->start_controls_section( 'sectie_diensten', [
			'label' => 'Alle diensten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'diensten_tonen', [
			'label'        => 'Dienstenoverzicht tonen',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		$this->add_control( 'diensten_label', [
			'label'     => 'Label',
			'type'      => $cm::TEXT,
			'default'   => 'Alle diensten',
			'condition' => [ 'diensten_tonen' => 'yes' ],
		] );
		$this->add_control( 'diensten_titel', [
			'label'     => 'Titel',
			'type'      => $cm::TEXT,
			'default'   => 'Of zoek je iemand voor een rol?',
			'condition' => [ 'diensten_tonen' => 'yes' ],
		] );
		$this->add_control( 'diensten_link_tekst', [
			'label'     => 'Linktekst',
			'type'      => $cm::TEXT,
			'default'   => 'Bekijk alle diensten',
			'condition' => [ 'diensten_tonen' => 'yes' ],
		] );
		$this->add_control( 'diensten_link', [
			'label'     => 'Link',
			'type'      => $cm::URL,
			'default'   => [ 'url' => nk_pagina_url( 'diensten' ) ],
			'condition' => [ 'diensten_tonen' => 'yes' ],
		] );

		$regel = new \Elementor\Repeater();
		$regel->add_control( 'naam', [
			'label'   => 'Naam',
			'type'    => $cm::TEXT,
			'default' => 'Dienst',
		] );
		$regel->add_control( 'tag', [
			'label'   => 'Tag',
			'type'    => $cm::SELECT,
			'default' => 'Onshore',
			'options' => [ 'Onshore' => 'Onshore', 'Offshore' => 'Offshore', '' => 'Geen' ],
		] );
		$regel->add_control( 'uitleg', [
			'label'   => 'Uitleg',
			'type'    => $cm::TEXT,
			'default' => '',
		] );
		$regel->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );

		$groepen = [
			1 => [ 'Rollen', [
				[ 'naam' => 'Voorman', 'tag' => 'Onshore', 'uitleg' => 'Ik stuur de ploeg op de vloer aan: veilig, op tijd en volgens plan.', 'link' => [ 'url' => nk_pagina_url( 'diensten/voorman' ) ] ],
				[ 'naam' => 'Projectleiding', 'tag' => 'Onshore', 'uitleg' => 'Van planning tot oplevering, met overzicht over mensen, materiaal en budget.', 'link' => [ 'url' => nk_pagina_url( 'diensten/projectleiding' ) ] ],
				[ 'naam' => 'Coördinator techniek', 'tag' => 'Onshore', 'uitleg' => 'De schakel tussen monteurs, management en productie tijdens een stop.', 'link' => [ 'url' => nk_pagina_url( 'diensten/coordinator-techniek' ) ] ],
			] ],
			2 => [ 'Vakwerk', [
				[ 'naam' => 'WTB- en rotating', 'tag' => 'Offshore', 'uitleg' => 'Onderhoud aan windturbines, pompen, compressoren en tandwielkasten.', 'link' => [ 'url' => nk_pagina_url( 'diensten/wtb-en-rotating' ) ] ],
				[ 'naam' => 'PE/NTA lassen', 'tag' => 'Offshore', 'uitleg' => 'Gecertificeerd laswerk in polyethyleen volgens NTA 8776.', 'link' => [ 'url' => nk_pagina_url( 'diensten/pe-nta-lassen' ) ] ],
				[ 'naam' => 'Allround mechanisch werk', 'tag' => 'Offshore', 'uitleg' => 'Montage, demontage, uitlijnen en reparatie.', 'link' => [ 'url' => nk_pagina_url( 'diensten/allround-mechanisch-werk' ) ] ],
			] ],
		];
		foreach ( $groepen as $nr => [ $titel, $regels ] ) {
			$this->add_control( "groep{$nr}_titel", [
				'label'     => "Kolom {$nr}: kop",
				'type'      => $cm::TEXT,
				'default'   => $titel,
				'separator' => 'before',
				'condition' => [ 'diensten_tonen' => 'yes' ],
			] );
			$this->add_control( "groep{$nr}", [
				'label'       => "Kolom {$nr}: diensten",
				'type'        => $cm::REPEATER,
				'fields'      => $regel->get_controls(),
				'title_field' => '{{{ naam }}}',
				'default'     => $regels,
				'condition'   => [ 'diensten_tonen' => 'yes' ],
			] );
		}
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		?>
		<div class="nk-probleem">
			<div class="nk-probleem__kopregel">
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], (string) $s['intro'], [ 'donker' => true ] ); ?>
				<?php if ( $s['tandmotief'] === 'yes' ) : ?>
					<span class="nk-probleem__tanden" aria-hidden="true"><?php echo str_repeat( '<span></span>', 8 ); ?></span>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $s['tegels'] ) ) : ?>
				<ul class="nk-probleem__tegels">
					<?php foreach ( $s['tegels'] as $i => $tegel ) : ?>
						<li class="nk-probleem__tegel">
							<div class="nk-probleem__boven">
								<div class="nk-probleem__tegelkop">
									<span class="nk-probleem__icoon"><?php echo nk_icoon( (string) $tegel['icoon'], 32 ); ?></span>
									<span class="nk-probleem__nummer" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
								</div>
								<div class="nk-probleem__inhoud">
									<?php if ( $tegel['label'] !== '' ) : ?>
										<p class="nk-label"><?php echo esc_html( $tegel['label'] ); ?></p>
									<?php endif; ?>
									<h3 class="nk-kop-3"><?php echo esc_html( $tegel['titel'] ); ?></h3>
									<?php if ( $tegel['tekst'] !== '' ) : ?>
										<p class="nk-probleem__tekst"><?php echo esc_html( $tegel['tekst'] ); ?></p>
									<?php endif; ?>
								</div>
							</div>
							<div class="nk-probleem__links">
								<?php // De knop dekt met ::after de hele tegel af, zodat de hele tegel klikbaar is. ?>
								<button type="button" class="nk-probleem__start" data-nk-aanvraag="<?php echo esc_attr( $tegel['label'] ); ?>">
									<span><?php echo esc_html( $tegel['knop'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?>
									<span class="nk-sr-only">: <?php echo esc_html( $tegel['label'] ); ?></span>
								</button>
								<?php
								$extra = str_replace( '{telefoon}', nk_optie( 'telefoon' ), (string) $tegel['extra_tekst'] );
								if ( $extra !== '' && ! empty( $tegel['extra_link']['url'] ) ) :
									?>
									<a class="nk-probleem__extra"<?php echo nk_link_attrs( $tegel['extra_link'] ); ?>><?php echo esc_html( $extra ); ?></a>
								<?php elseif ( $extra !== '' ) : ?>
									<p class="nk-probleem__extra"><?php echo esc_html( $extra ); ?></p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $s['diensten_tonen'] === 'yes' ) : ?>
				<div class="nk-probleem__diensten">
					<div class="nk-probleem__dienstenkop">
						<div>
							<?php if ( $s['diensten_label'] !== '' ) : ?>
								<p class="nk-label"><?php echo esc_html( $s['diensten_label'] ); ?></p>
							<?php endif; ?>
							<?php if ( $s['diensten_titel'] !== '' ) : ?>
								<h3 class="nk-kop-2"><?php echo esc_html( $s['diensten_titel'] ); ?></h3>
							<?php endif; ?>
						</div>
						<?php if ( $s['diensten_link_tekst'] !== '' && ! empty( $s['diensten_link']['url'] ) ) : ?>
							<a class="nk-pijllink"<?php echo nk_link_attrs( $s['diensten_link'] ); ?>><span><?php echo esc_html( $s['diensten_link_tekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?></a>
						<?php endif; ?>
					</div>
					<div class="nk-probleem__kolommen">
						<?php foreach ( [ 1, 2 ] as $nr ) : ?>
							<?php if ( empty( $s[ "groep{$nr}" ] ) ) continue; ?>
							<div class="nk-probleem__groep">
								<?php if ( $s[ "groep{$nr}_titel" ] !== '' ) : ?>
									<h4 class="nk-probleem__groepkop"><?php echo esc_html( $s[ "groep{$nr}_titel" ] ); ?></h4>
								<?php endif; ?>
								<ul>
									<?php foreach ( $s[ "groep{$nr}" ] as $dienst ) : ?>
										<li>
											<?php $tag = ! empty( $dienst['link']['url'] ) ? 'a' : 'div'; ?>
											<<?php echo $tag; ?> class="nk-dienstregel"<?php echo $tag === 'a' ? nk_link_attrs( $dienst['link'] ) : ''; ?>>
												<span class="nk-dienstregel__tekst">
													<span class="nk-dienstregel__kop">
														<span class="nk-dienstregel__naam"><?php echo esc_html( $dienst['naam'] ); ?></span>
														<?php if ( $dienst['tag'] !== '' ) : ?>
															<span class="nk-dienstregel__tag"><?php echo esc_html( $dienst['tag'] ); ?></span>
														<?php endif; ?>
													</span>
													<?php if ( $dienst['uitleg'] !== '' ) : ?>
														<span class="nk-dienstregel__uitleg"><?php echo esc_html( $dienst['uitleg'] ); ?></span>
													<?php endif; ?>
												</span>
												<?php echo nk_icoon( 'pijl', 24 ); ?>
											</<?php echo $tag; ?>>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endforeach; ?>
					</div>
					<?php if ( $s['diensten_link_tekst'] !== '' && ! empty( $s['diensten_link']['url'] ) ) : ?>
						<a class="nk-pijllink nk-probleem__mobiellink"<?php echo nk_link_attrs( $s['diensten_link'] ); ?>><span><?php echo esc_html( $s['diensten_link_tekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
