<?php
/**
 * Blok "Dienstenoverzicht": kopregel met filters (alles, onshore, offshore),
 * een raster met dienstkaarten en een balk "Staat jouw klus er niet tussen?".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Dienstenoverzicht extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_dienstenoverzicht'; }
	public function get_title()      { return 'NK Dienstenoverzicht'; }
	public function get_icon()       { return 'eicon-posts-grid'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-dienstenoverzicht' ]; }
	public function get_script_depends(): array { return [ 'nk-dienstenoverzicht' ]; }

	// Diensten uit de vaste structuur als keuzelijst (pad => titel).
	private function dienst_opties(): array {
		$opties = [ '' => 'Eigen link (hieronder)' ];
		foreach ( nk_diensten() as $groep ) {
			foreach ( $groep['diensten'] as $dienst ) {
				$opties[ $dienst['pad'] ] = $groep['titel'] . ': ' . $dienst['titel'];
			}
		}
		return $opties;
	}

	private function standaard_kaarten(): array {
		$teksten = [
			'diensten/voorman'                  => 'Ik stuur de ploeg op de vloer aan. Iedereen weet wat er moet gebeuren en het werk is veilig en op tijd klaar.',
			'diensten/projectleiding'           => 'Van planning tot oplevering. Ik houd overzicht over mensen, materiaal en budget, en ben jouw vaste aanspreekpunt.',
			'diensten/coordinator-techniek'     => 'De schakel tussen monteurs, management en productie. Zo loopt een onderhoudsstop veilig en op schema.',
			'diensten/wtb-en-rotating'          => 'Onderhoud aan windturbines en roterende apparatuur: pompen, compressoren en tandwielkasten.',
			'diensten/pe-nta-lassen'            => 'Gecertificeerd laswerk in polyethyleen volgens NTA 8776, bijvoorbeeld aan leidingwerk. Netjes en controleerbaar.',
			'diensten/allround-mechanisch-werk' => 'Montage, demontage, uitlijnen en reparatie. Wat nodig is om de installatie draaiend te houden.',
		];
		$kaarten = [];
		foreach ( nk_diensten() as $sleutel => $groep ) {
			foreach ( $groep['diensten'] as $dienst ) {
				$kaarten[] = [
					'titel'        => $dienst['titel'],
					'groep'        => $sleutel,
					'omschrijving' => $teksten[ $dienst['pad'] ] ?? $dienst['kort'],
					'dienst'       => $dienst['pad'],
				];
			}
		}
		return $kaarten;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Wat ik voor je doe',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'On- en offshore, één aanspreekpunt',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => 'Zes vakgebieden aan land en op zee. Kies wat je nodig hebt, of bel me en we kijken samen.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_filters', [
			'label' => 'Filters',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'toon_filters', [
			'label'        => 'Filters tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'ja',
			'default'      => 'ja',
		] );
		$this->add_control( 'filter_alles', [
			'label'     => 'Tekst filter alles',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Alles',
			'condition' => [ 'toon_filters' => 'ja' ],
		] );
		$this->add_control( 'filter_onshore', [
			'label'     => 'Tekst filter onshore',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Onshore',
			'condition' => [ 'toon_filters' => 'ja' ],
		] );
		$this->add_control( 'filter_offshore', [
			'label'     => 'Tekst filter offshore',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Offshore',
			'condition' => [ 'toon_filters' => 'ja' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_kaarten', [
			'label' => 'Dienstkaarten',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Dienst',
			'label_block' => true,
		] );
		$rep->add_control( 'groep', [
			'label'   => 'Werkgebied',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'onshore',
			'options' => [ 'onshore' => 'Onshore', 'offshore' => 'Offshore' ],
		] );
		$rep->add_control( 'omschrijving', [
			'label'   => 'Omschrijving',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => '',
		] );
		$rep->add_control( 'foto', [
			'label'   => 'Foto',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$rep->add_control( 'dienst', [
			'label'   => 'Linkt naar',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => '',
			'options' => $this->dienst_opties(),
		] );
		$rep->add_control( 'link', [
			'label'     => 'Eigen link',
			'type'      => \Elementor\Controls_Manager::URL,
			'condition' => [ 'dienst' => '' ],
		] );
		$this->add_control( 'kaarten', [
			'label'       => 'Kaarten',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'default'     => $this->standaard_kaarten(),
			'title_field' => '{{{ titel }}}',
		] );
		$this->add_control( 'linktekst', [
			'label'   => 'Linktekst op de kaarten',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Meer over deze dienst',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_balk', [
			'label' => 'Balk onderaan',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'balk_titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Staat jouw klus er niet tussen?',
			'label_block' => true,
			'description' => 'Leeg laten om de balk te verbergen.',
		] );
		$this->add_control( 'balk_tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => 'Neem contact op. Vaak kan ik het zelf, en anders weet ik wie het wel kan.',
		] );
		$this->add_control( 'balk_knop', [
			'label'   => 'Knoptekst',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Neem contact op',
		] );
		$this->add_control( 'balk_link', [
			'label'       => 'Knoplink',
			'type'        => \Elementor\Controls_Manager::URL,
			'description' => 'Leeg laten voor de contactpagina.',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$kaarten = is_array( $s['kaarten'] ?? null ) ? $s['kaarten'] : [];
		$diensten = nk_diensten();
		$filters = ! empty( $s['toon_filters'] ) ? [
			'alles'    => (string) $s['filter_alles'],
			'onshore'  => (string) $s['filter_onshore'],
			'offshore' => (string) $s['filter_offshore'],
		] : [];
		$raster_id = 'nk-do-' . $this->get_id();
		?>
		<div class="nk-dienstenoverzicht" data-nk-filter data-nk-filter-eenheid="dienst|diensten">
			<div class="nk-dienstenoverzicht__kopregel">
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], (string) $s['intro'], [ 'tag' => $s['titel_tag'] ?? 'h2' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $filters ) : ?>
					<div class="nk-filters" role="group" aria-label="Filter diensten op werkgebied">
						<?php foreach ( $filters as $waarde => $tekst ) :
							if ( $tekst === '' ) continue; ?>
							<button type="button" class="nk-filter" data-nk-filter-knop="<?php echo esc_attr( $waarde ); ?>" aria-controls="<?php echo esc_attr( $raster_id ); ?>" aria-pressed="<?php echo $waarde === 'alles' ? 'true' : 'false'; ?>"><?php echo esc_html( $tekst ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<p class="nk-sr-only" role="status" aria-live="polite" data-nk-filter-status></p>

			<ul class="nk-dienstenoverzicht__raster" id="<?php echo esc_attr( $raster_id ); ?>">
				<?php foreach ( $kaarten as $kaart ) :
					$groep = in_array( $kaart['groep'] ?? '', [ 'onshore', 'offshore' ], true ) ? $kaart['groep'] : 'onshore';
					if ( ! empty( $kaart['dienst'] ) ) {
						$href = nk_pagina_url( (string) $kaart['dienst'] );
						$link = ' href="' . esc_url( $href ) . '"';
					} else {
						$link = nk_link_attrs( $kaart['link'] ?? [] );
					}
					$tag = $link !== '' ? 'a' : 'div';
					?>
					<li class="nk-dienstenoverzicht__item" data-nk-filter-item data-categorieen="<?php echo esc_attr( $groep ); ?>">
						<<?php echo $tag; // phpcs:ignore ?> class="nk-dienstkaart"<?php echo $link; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
							<div class="nk-dienstkaart__beeld">
								<?php echo nk_beeld( $kaart['foto'] ?? [], 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</div>
							<div class="nk-dienstkaart__inhoud">
								<p class="nk-dienstkaart__tag">
									<?php echo nk_icoon( $diensten[ $groep ]['icoon'] ?? $groep, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<span><?php echo esc_html( $diensten[ $groep ]['titel'] ?? ucfirst( $groep ) ); ?></span>
								</p>
								<h3 class="nk-kop-3 nk-dienstkaart__titel"><?php echo esc_html( (string) $kaart['titel'] ); ?></h3>
								<?php if ( ! empty( $kaart['omschrijving'] ) ) : ?>
									<p class="nk-dienstkaart__tekst"><?php echo esc_html( (string) $kaart['omschrijving'] ); ?></p>
								<?php endif; ?>
								<?php if ( $link !== '' && ! empty( $s['linktekst'] ) ) : ?>
									<span class="nk-dienstkaart__link"><?php echo esc_html( (string) $s['linktekst'] ); ?><?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore ?></span>
								<?php endif; ?>
							</div>
						</<?php echo $tag; // phpcs:ignore ?>>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( ! empty( $s['balk_titel'] ) ) :
				$balk_url = ! empty( $s['balk_link']['url'] ) ? (string) $s['balk_link']['url'] : nk_pagina_url( 'contact' );
				?>
				<div class="nk-dienstenoverzicht__balk">
					<div class="nk-dienstenoverzicht__balktekst">
						<p class="nk-kop-3"><?php echo esc_html( (string) $s['balk_titel'] ); ?></p>
						<?php if ( ! empty( $s['balk_tekst'] ) ) : ?>
							<p class="nk-dienstenoverzicht__balkintro"><?php echo esc_html( (string) $s['balk_tekst'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php echo nk_knop( (string) $s['balk_knop'], $balk_url, 'secundair' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
