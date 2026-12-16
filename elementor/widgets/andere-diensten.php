<?php
/**
 * Andere diensten: kop met link naar alle diensten en een raster van dienstkaarten
 * (component Dienstkaart · Foto). Standaard automatisch de volgende diensten uit
 * nk_diensten(), zonder de huidige pagina. Handmatig kiezen kan ook.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Andere_Diensten extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_andere_diensten'; }
	public function get_title()      { return 'NK Andere diensten'; }
	public function get_icon()       { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-andere-diensten' ]; }

	// Omschrijvingen op de dienstkaarten, zoals in het ontwerp. Valt terug op 'kort' uit nk_diensten().
	private static function omschrijvingen(): array {
		return [
			'diensten/voorman'                  => 'Ik stuur de ploeg op de vloer aan. Iedereen weet wat er moet gebeuren en het werk is veilig en op tijd klaar.',
			'diensten/projectleiding'           => 'Van planning tot oplevering. Ik houd overzicht over mensen, materiaal en budget.',
			'diensten/coordinator-techniek'     => 'De schakel tussen monteurs, management en productie. Zo loopt een stop veilig en op schema.',
			'diensten/wtb-en-rotating'          => 'Onderhoud aan windturbines en roterende apparatuur: pompen, compressoren en tandwielkasten.',
			'diensten/pe-nta-lassen'            => 'Gecertificeerd laswerk in polyethyleen volgens NTA 8776. Netjes en controleerbaar.',
			'diensten/allround-mechanisch-werk' => 'Montage, demontage, uitlijnen en reparatie. Zodat de installatie blijft draaien.',
		];
	}

	// Alle diensten als platte lijst, met groep (Onshore/Offshore) en icoon.
	private static function alle_diensten(): array {
		$lijst = [];
		foreach ( nk_diensten() as $groep ) {
			foreach ( $groep['diensten'] as $d ) {
				$lijst[ $d['pad'] ] = $d + [ 'groep' => $groep['titel'], 'icoon' => $groep['icoon'] ];
			}
		}
		return $lijst;
	}

	protected function register_controls(): void {
		$opties = [];
		foreach ( self::alle_diensten() as $pad => $d ) {
			$opties[ $pad ] = $d['groep'] . ': ' . $d['titel'];
		}

		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Meer van NK',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Andere diensten',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'link_tekst', [
			'label'   => 'Linktekst',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Alle diensten',
		] );
		$this->add_control( 'link', [
			'label'       => 'Link',
			'type'        => \Elementor\Controls_Manager::URL,
			'placeholder' => '/diensten/',
			'description' => 'Leeg laten voor de pagina Diensten.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_diensten', [
			'label' => 'Diensten',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'handmatig', [
			'label'        => 'Handmatig kiezen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => '',
			'description'  => 'Uit: automatisch de volgende diensten, zonder de dienst van deze pagina.',
		] );
		$this->add_control( 'aantal', [
			'label'     => 'Aantal kaarten',
			'type'      => \Elementor\Controls_Manager::SELECT,
			'default'   => '3',
			'options'   => [ '2' => '2', '3' => '3', '4' => '4', '5' => '5' ],
			'condition' => [ 'handmatig!' => 'ja' ],
		] );

		$kaart = new \Elementor\Repeater();
		$kaart->add_control( 'dienst', [
			'label'   => 'Dienst',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => $opties,
			'default' => array_key_first( $opties ),
		] );
		$kaart->add_control( 'beeld', [
			'label'       => 'Foto',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'description' => 'Leeg: de uitgelichte afbeelding van de dienstpagina.',
		] );
		$kaart->add_control( 'omschrijving', [
			'label'       => 'Omschrijving',
			'type'        => \Elementor\Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'description' => 'Leeg: de standaardomschrijving van de dienst.',
		] );
		$this->add_control( 'kaarten', [
			'label'       => 'Kaarten',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $kaart->get_controls(),
			'title_field' => '{{{ dienst }}}',
			'condition'   => [ 'handmatig' => 'ja' ],
			'default'     => [
				[ 'dienst' => 'diensten/projectleiding' ],
				[ 'dienst' => 'diensten/coordinator-techniek' ],
				[ 'dienst' => 'diensten/wtb-en-rotating' ],
			],
		] );
		$this->add_control( 'kaart_link_tekst', [
			'label'     => 'Linktekst op kaart',
			'type'      => \Elementor\Controls_Manager::TEXT,
			'default'   => 'Meer over deze dienst',
			'separator' => 'before',
		] );
		$this->end_controls_section();
	}

	// Pad van de huidige pagina, of leeg als dat geen dienst is.
	private static function huidige_dienst( array $alle ): string {
		foreach ( array_keys( $alle ) as $pad ) {
			if ( nk_is_actief( $pad ) ) {
				return $pad;
			}
		}
		// In de editor-preview is is_page() soms onwaar: vergelijk dan op het pad van het document.
		$id = get_the_ID();
		if ( $id ) {
			$uri = trim( (string) get_page_uri( $id ), '/' );
			if ( isset( $alle[ $uri ] ) ) {
				return $uri;
			}
		}
		return '';
	}

	// Kaarten in automatische modus: de diensten na de huidige, rondlopend.
	private static function automatisch( array $alle, int $aantal ): array {
		$paden   = array_keys( $alle );
		$huidig  = self::huidige_dienst( $alle );
		$start   = $huidig !== '' ? array_search( $huidig, $paden, true ) + 1 : 0;
		$kaarten = [];
		for ( $i = 0; $i < count( $paden ) && count( $kaarten ) < $aantal; $i++ ) {
			$pad = $paden[ ( $start + $i ) % count( $paden ) ];
			if ( $pad !== $huidig ) {
				$kaarten[] = [ 'dienst' => $pad ];
			}
		}
		return $kaarten;
	}

	protected function render(): void {
		$s    = $this->get_settings_for_display();
		$tag  = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		$ktag = $tag === 'h2' ? 'h3' : 'h4';
		$alle = self::alle_diensten();
		$oms  = self::omschrijvingen();

		$kaarten = ( $s['handmatig'] ?? '' ) === 'ja'
			? (array) ( $s['kaarten'] ?? [] )
			: self::automatisch( $alle, max( 1, (int) ( $s['aantal'] ?? 3 ) ) );
		$kaarten = array_values( array_filter( $kaarten, fn( $k ) => isset( $alle[ $k['dienst'] ?? '' ] ) ) );

		$link_attrs = ! empty( $s['link']['url'] ) ? nk_link_attrs( $s['link'] ) : ' href="' . esc_url( nk_pagina_url( 'diensten' ) ) . '"';
		$kolommen   = min( 4, max( 1, count( $kaarten ) ) );
		?>
		<div class="nk-andere-diensten">
			<div class="nk-andere-diensten__kopregel">
				<div class="nk-andere-diensten__kop">
					<?php if ( ! empty( $s['label'] ) ) : ?>
						<p class="nk-label"><?php echo esc_html( $s['label'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $s['titel'] ) ) : ?>
						<<?php echo $tag; ?> class="nk-kop-1"><?php echo esc_html( $s['titel'] ); ?></<?php echo $tag; ?>>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $s['link_tekst'] ) ) : ?>
					<a class="nk-andere-diensten__link"<?php echo $link_attrs; ?>>
						<span><?php echo esc_html( $s['link_tekst'] ); ?></span>
						<?php echo nk_icoon( 'pijl', 20 ); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php if ( $kaarten ) : ?>
				<ul class="nk-andere-diensten__raster" role="list" style="--nk-kolommen: <?php echo (int) $kolommen; ?>">
					<?php foreach ( $kaarten as $k ) :
						$d      = $alle[ $k['dienst'] ];
						$pagina = get_page_by_path( $d['pad'] );
						$url    = nk_pagina_url( $d['pad'] );
						$tekst  = trim( (string) ( $k['omschrijving'] ?? '' ) );
						$tekst  = $tekst !== '' ? $tekst : ( $oms[ $d['pad'] ] ?? $d['kort'] );
						$beeld  = ! empty( $k['beeld']['id'] ) || ( ! empty( $k['beeld']['url'] ) && ! str_contains( $k['beeld']['url'], 'placeholder.png' ) )
							? $k['beeld']
							: ( $pagina ? (int) get_post_thumbnail_id( $pagina ) : 0 );
						?>
						<li class="nk-andere-diensten__kaart">
							<div class="nk-andere-diensten__beeld">
								<?php echo nk_beeld( $beeld, 'medium_large', '', '' ); ?>
							</div>
							<div class="nk-andere-diensten__inhoud">
								<p class="nk-andere-diensten__tag nk-label">
									<?php echo nk_icoon( $d['icoon'], 16 ); ?>
									<span><?php echo esc_html( $d['groep'] ); ?></span>
								</p>
								<<?php echo $ktag; ?> class="nk-kop-3 nk-andere-diensten__titel"><?php echo esc_html( $d['titel'] ); ?></<?php echo $ktag; ?>>
								<p class="nk-tekst nk-andere-diensten__tekst"><?php echo esc_html( $tekst ); ?></p>
								<a class="nk-andere-diensten__kaartlink" href="<?php echo esc_url( $url ); ?>">
									<span><?php echo esc_html( $s['kaart_link_tekst'] ?: $d['titel'] ); ?></span>
									<span class="nk-sr-only"><?php echo esc_html( ': ' . $d['titel'] ); ?></span>
									<?php echo nk_icoon( 'pijl', 20 ); ?>
								</a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
