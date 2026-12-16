<?php
/**
 * Projectoverzicht: filters (alles, onshore, offshore, voor en na), een
 * uitgelicht project met voor/na-slider, een raster met projectkaarten en
 * een knop "Meer projecten laden". Filteren en laden gebeurt client-side.
 * Bron "Projecten uit het CMS" (standaard): de projecten uit het menu Projecten
 * (inc/extra-projecten.php); het uitgelichte project staat bovenaan.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Projectoverzicht extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_projectoverzicht'; }
	public function get_title()      { return 'NK Projectoverzicht'; }
	public function get_icon()       { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-projectoverzicht' ]; }
	public function get_script_depends(): array { return [ 'nk-projectoverzicht' ]; }

	private function werkgebieden(): array {
		return [ 'onshore' => 'Onshore', 'offshore' => 'Offshore' ];
	}

	protected function register_controls(): void {
		$handmatig = [ 'projectbron' => 'handmatig' ];

		// Bron
		$this->start_controls_section( 'sectie_bron', [
			'label' => 'Bron',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'projectbron', [
			'label'       => 'Projecten',
			'type'        => \Elementor\Controls_Manager::SELECT,
			'default'     => 'cms',
			'options'     => [ 'cms' => 'Uit het CMS (menu Projecten)', 'handmatig' => 'Handmatig in dit blok' ],
			'description' => 'Uit het CMS: alle gepubliceerde projecten, op volgorde. Het project met "Uitgelicht" staat bovenaan.',
		] );
		$this->end_controls_section();

		// Filters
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
		foreach ( [
			'filter_alles'    => [ 'Tekst filter alles', 'Alles' ],
			'filter_onshore'  => [ 'Tekst filter onshore', 'Onshore' ],
			'filter_offshore' => [ 'Tekst filter offshore', 'Offshore' ],
			'filter_voor_na'  => [ 'Tekst filter voor en na', 'Voor en na' ],
		] as $naam => [ $label, $standaard ] ) {
			$this->add_control( $naam, [
				'label'     => $label,
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => $standaard,
				'condition' => [ 'toon_filters' => 'ja' ],
			] );
		}
		$this->end_controls_section();

		// Uitgelicht project
		$this->start_controls_section( 'sectie_uitgelicht', [
			'label' => 'Uitgelicht project',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'toon_uitgelicht', [
			'label'        => 'Uitgelicht project tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'ja',
			'default'      => 'ja',
		] );
		$voorwaarde = [ 'toon_uitgelicht' => 'ja' ];
		$this->add_control( 'uit_label', [
			'label'     => 'Label',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Uitgelicht · Voor en na',
			'condition' => $voorwaarde,
		] );
		$this->add_control( 'uit_titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Pompfundatie vervangen en uitgelijnd',
			'label_block' => true,
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->add_control( 'uit_tekst', [
			'label'     => 'Tekst',
			'type'      => \Elementor\Controls_Manager::TEXTAREA,
			'default'   => 'Tijdens een geplande stop van twee dagen. Oude fundatie verwijderd, nieuwe geplaatst en de pomp opnieuw uitgelijnd.',
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->add_control( 'uit_werkgebied', [
			'label'     => 'Werkgebied (voor het filter)',
			'type'      => \Elementor\Controls_Manager::SELECT,
			'default'   => 'onshore',
			'options'   => $this->werkgebieden(),
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->add_control( 'uit_foto_voor', [
			'label'     => 'Foto voor',
			'type'      => \Elementor\Controls_Manager::MEDIA,
			'default'   => [ 'url' => '' ],
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->add_control( 'uit_foto_na', [
			'label'       => 'Foto na',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
			'description' => 'Gebruik twee foto’s vanaf hetzelfde standpunt.',
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->add_control( 'uit_label_voor', [
			'label'     => 'Label voor',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Voor',
			'condition' => $voorwaarde,
		] );
		$this->add_control( 'uit_label_na', [
			'label'     => 'Label na',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Na',
			'condition' => $voorwaarde,
		] );
		$this->add_control( 'uit_linktekst', [
			'label'       => 'Linktekst',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Lees het hele project',
			'description' => 'Uit het CMS linkt hij naar de projectpagina.',
			'condition'   => $voorwaarde,
		] );
		$this->add_control( 'uit_link', [
			'label'       => 'Link',
			'type'        => \Elementor\Controls_Manager::URL,
			'description' => 'Zonder link wordt de linktekst niet getoond.',
			'condition'   => $voorwaarde + $handmatig,
		] );
		$this->end_controls_section();

		// Projecten
		$this->start_controls_section( 'sectie_projecten', [
			'label' => 'Projecten',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Project',
			'label_block' => true,
		] );
		$rep->add_control( 'werkgebied', [
			'label'   => 'Werkgebied',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'onshore',
			'options' => $this->werkgebieden(),
		] );
		$rep->add_control( 'dienst', [
			'label'       => 'Dienst',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => '',
			'description' => 'Staat achter het werkgebied, bijvoorbeeld "Voorman".',
		] );
		$rep->add_control( 'meta', [
			'label'       => 'Plaats en jaar',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => '',
			'label_block' => true,
			'description' => 'Bijvoorbeeld "Emmen · 2026".',
		] );
		$rep->add_control( 'foto', [
			'label'   => 'Foto',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$rep->add_control( 'voor_na', [
			'label'        => 'Voor-en-na-project',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'ja',
			'default'      => '',
		] );
		$rep->add_control( 'link', [
			'label' => 'Link (optioneel)',
			'type'  => \Elementor\Controls_Manager::URL,
		] );
		$this->add_control( 'projecten', [
			'label'       => 'Projecten',
			'condition'   => $handmatig,
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ titel }}}',
			'default'     => [
				[ 'titel' => 'Onderhoudsstop zuivelfabriek', 'werkgebied' => 'onshore', 'dienst' => 'Coördinator techniek', 'meta' => 'Drenthe · 3 weken · 40 monteurs' ],
				[ 'titel' => 'Revisie gearbox windturbine', 'werkgebied' => 'offshore', 'dienst' => 'WTB- en rotating', 'meta' => 'Noordzee · 2026' ],
				[ 'titel' => 'Nieuw PE-leidingwerk koelwater', 'werkgebied' => 'onshore', 'dienst' => 'PE/NTA lassen', 'meta' => 'Emmen · 2026', 'voor_na' => 'ja' ],
				[ 'titel' => 'Ombouw productielijn verpakking', 'werkgebied' => 'onshore', 'dienst' => 'Voorman', 'meta' => 'Overijssel · 6 weken' ],
				[ 'titel' => 'Vervangen lieren op platform', 'werkgebied' => 'offshore', 'dienst' => 'Allround mechanisch werk', 'meta' => 'Noordzee · 2025', 'voor_na' => 'ja' ],
				[ 'titel' => 'Verplaatsing complete machinepark', 'werkgebied' => 'onshore', 'dienst' => 'Projectleiding', 'meta' => 'Groningen · 2025' ],
			],
		] );
		$this->add_control( 'per_pagina', [
			'label'       => 'Aantal projecten per keer',
			'type'        => \Elementor\Controls_Manager::NUMBER,
			'default'     => 6,
			'min'         => 1,
			'max'         => 48,
			'description' => 'Zijn er meer projecten, dan verschijnt de knop om meer te laden.',
		] );
		$this->add_control( 'meer_tekst', [
			'label'   => 'Tekst knop meer laden',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Meer projecten laden',
		] );
		$this->end_controls_section();
	}

	// Uitgelicht project en de lijst, in de vorm van nk_project().
	private function gegevens( array $s ): array {
		$uit = null;
		if ( ( $s['projectbron'] ?? 'cms' ) !== 'handmatig' ) {
			$uit = ! empty( $s['toon_uitgelicht'] ) ? nk_project_uitgelicht() : null;
			return [ $uit, nk_projecten( [ 'uitsluiten' => $uit ? [ $uit['id'] ] : [] ] ) ];
		}
		if ( ! empty( $s['toon_uitgelicht'] ) ) {
			$uit = nk_project_normaliseer( [
				'titel'      => (string) ( $s['uit_titel'] ?? '' ),
				'intro'      => (string) ( $s['uit_tekst'] ?? '' ),
				'werkgebied' => (string) ( $s['uit_werkgebied'] ?? '' ),
				'voor'       => $s['uit_foto_voor'] ?? [],
				'na'         => $s['uit_foto_na'] ?? [],
				'voor_na'    => true,
				'link'       => nk_link_attrs( $s['uit_link'] ?? [] ),
			] );
		}
		$lijst = [];
		foreach ( (array) ( $s['projecten'] ?? [] ) as $p ) {
			$lijst[] = nk_project_normaliseer( [
				'titel'      => (string) ( $p['titel'] ?? '' ),
				'werkgebied' => (string) ( $p['werkgebied'] ?? '' ),
				'dienst'     => (string) ( $p['dienst'] ?? '' ),
				'meta'       => (string) ( $p['meta'] ?? '' ),
				'foto'       => $p['foto'] ?? [],
				'voor_na'    => ! empty( $p['voor_na'] ),
				'link'       => nk_link_attrs( $p['link'] ?? [] ),
			] );
		}
		return [ $uit, $lijst ];
	}

	protected function render(): void {
		$s          = $this->get_settings_for_display();
		[ $uit, $projecten ] = $this->gegevens( $s );
		$per_pagina = max( 1, (int) ( $s['per_pagina'] ?? 6 ) );
		$id         = 'nk-po-' . $this->get_id();
		$voor_na    = (string) ( $s['filter_voor_na'] ?? 'Voor en na' );
		$filters    = ! empty( $s['toon_filters'] ) ? [
			'alles'      => (string) $s['filter_alles'],
			'onshore'    => (string) $s['filter_onshore'],
			'offshore'   => (string) $s['filter_offshore'],
			'voor-en-na' => $voor_na,
		] : [];
		?>
		<div class="nk-projectoverzicht" data-nk-filter data-nk-filter-eenheid="project|projecten" data-nk-per-pagina="<?php echo esc_attr( (string) $per_pagina ); ?>">
			<?php if ( $filters ) : ?>
				<div class="nk-projectoverzicht__filters" role="group" aria-label="Filter projecten">
					<?php foreach ( $filters as $waarde => $tekst ) :
						if ( $tekst === '' ) continue; ?>
						<button type="button" class="nk-po-filter" data-nk-filter-knop="<?php echo esc_attr( $waarde ); ?>" aria-controls="<?php echo esc_attr( $id ); ?>" aria-pressed="<?php echo $waarde === 'alles' ? 'true' : 'false'; ?>"><?php echo esc_html( $tekst ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<p class="nk-sr-only" role="status" aria-live="polite" data-nk-filter-status></p>

			<div class="nk-projectoverzicht__lijst" id="<?php echo esc_attr( $id ); ?>">
				<?php if ( $uit ) :
					$uit_gebied = $uit['werkgebied'];
					$uit_link   = $uit['link'];
					?>
					<article class="nk-projectoverzicht__uitgelicht" data-nk-filter-item data-nk-vast data-categorieen="<?php echo esc_attr( $uit_gebied . ( $uit['voor_na'] ? ' voor-en-na' : '' ) ); ?>">
						<?php [ $beeld_voor, $beeld_na, $stijl ] = nk_voorna_paar( $uit['voor'], $uit['na'], trim( $s['uit_label_voor'] . ': ' . $uit['titel'], ': ' ), trim( $s['uit_label_na'] . ': ' . $uit['titel'], ': ' ) ); ?>
						<div class="nk-voorna" style="--nk-voorna-pos: 50%; <?php echo esc_attr( $stijl ); ?>">
							<div class="nk-voorna__na"><?php echo $beeld_na; // phpcs:ignore ?></div>
							<div class="nk-voorna__voor"><?php echo $beeld_voor; // phpcs:ignore ?></div>
							<span class="nk-voorna__lijn" aria-hidden="true"></span>
							<input class="nk-voorna__schuif" type="range" min="0" max="100" step="1" value="50" aria-label="<?php echo esc_attr( sprintf( 'Vergelijk %s en %s', strtolower( (string) $s['uit_label_voor'] ), strtolower( (string) $s['uit_label_na'] ) ) ); ?>" aria-valuetext="50%">
							<span class="nk-voorna__greep" aria-hidden="true"><?php echo nk_icoon( 'schuif', 24 ); // phpcs:ignore ?></span>
							<?php if ( ! empty( $s['uit_label_voor'] ) ) : ?>
								<span class="nk-voorna__label nk-voorna__label--voor" aria-hidden="true"><?php echo esc_html( (string) $s['uit_label_voor'] ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $s['uit_label_na'] ) ) : ?>
								<span class="nk-voorna__label nk-voorna__label--na" aria-hidden="true"><?php echo esc_html( (string) $s['uit_label_na'] ); ?></span>
							<?php endif; ?>
						</div>
						<div class="nk-projectoverzicht__uittekst">
							<?php if ( ! empty( $s['uit_label'] ) ) : ?>
								<p class="nk-label"><?php echo esc_html( (string) $s['uit_label'] ); ?></p>
							<?php endif; ?>
							<h2 class="nk-kop-2"><?php echo esc_html( (string) $uit['titel'] ); ?></h2>
							<?php if ( $uit['intro'] !== '' ) : ?>
								<p class="nk-projectoverzicht__uitintro"><?php echo esc_html( $uit['intro'] ); ?></p>
							<?php endif; ?>
							<?php if ( $uit_link !== '' && ! empty( $s['uit_linktekst'] ) ) : ?>
								<a class="nk-projectoverzicht__link"<?php echo $uit_link; // phpcs:ignore ?>><span><?php echo esc_html( (string) $s['uit_linktekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore ?></a>
							<?php endif; ?>
						</div>
					</article>
				<?php endif; ?>

				<ul class="nk-projectoverzicht__raster">
					<?php foreach ( $projecten as $i => $p ) :
						$cats = $p['werkgebied'] . ( $p['voor_na'] ? ' voor-en-na' : '' );
						?>
						<li class="nk-projectoverzicht__item" data-nk-filter-item data-categorieen="<?php echo esc_attr( $cats ); ?>"<?php echo $i >= $per_pagina ? ' hidden' : ''; ?>>
							<?php echo nk_project_kaart( $p, $voor_na ); // phpcs:ignore ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<?php if ( ! empty( $s['meer_tekst'] ) ) : ?>
				<div class="nk-projectoverzicht__meer"<?php echo count( $projecten ) <= $per_pagina ? ' hidden' : ''; ?> data-nk-meer-wrap>
					<?php echo nk_knop( (string) $s['meer_tekst'], '', 'secundair', [ 'attrs' => [ 'data-nk-meer' => '1', 'aria-controls' => $id ] ] ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
