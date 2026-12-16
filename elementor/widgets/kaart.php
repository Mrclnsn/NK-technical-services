<?php
/**
 * Blok "Kaart": schermbrede kaart met een kaartje over het werkgebied.
 * Er laadt niets van buiten zonder toestemming: eerst staat er een getekende
 * kaart (CSS) met pin. Pas na een klik op "Kaart laden" komt een
 * OpenStreetMap-iframe. De link "Routebeschrijving" opent Google Maps.
 * Hoort in een container met klasse nk-kaal (volle breedte).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Kaart extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_kaart'; }
	public function get_title()      { return 'NK Kaart'; }
	public function get_icon()       { return 'eicon-google-maps'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-kaart' ]; }
	public function get_script_depends(): array { return [ 'nk-kaart' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kaartje', [
			'label' => 'Kaartje',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Werkgebied',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Vanuit Westerbork',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => 'Onshore door heel Nederland, offshore op de Noordzee. Langskomen in Drenthe en omgeving kan meestal dezelfde week.',
		] );
		$this->add_control( 'linktekst', [
			'label'   => 'Linktekst route',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Routebeschrijving',
		] );
		$this->add_control( 'bestemming', [
			'label'       => 'Bestemming voor de route',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => '',
			'description' => 'Adres of plaats. Leeg laten voor de vestigingsplaats uit de bedrijfsgegevens.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_kaart', [
			'label' => 'Kaart',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'breedtegraad', [
			'label'   => 'Breedtegraad pin',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '52.8497',
		] );
		$this->add_control( 'lengtegraad', [
			'label'   => 'Lengtegraad pin',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '6.6069',
		] );
		$this->add_control( 'knoptekst', [
			'label'   => 'Tekst knop kaart laden',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Kaart laden',
		] );
		$this->add_control( 'privacytekst', [
			'label'   => 'Uitleg bij de knop',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'De kaart komt van OpenStreetMap en laadt pas na een klik.',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s          = $this->get_settings_for_display();
		$bestemming = ! empty( $s['bestemming'] ) ? (string) $s['bestemming'] : nk_optie( 'plaats' );
		$route      = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $bestemming );
		$lat        = (float) str_replace( ',', '.', (string) $s['breedtegraad'] );
		$lng        = (float) str_replace( ',', '.', (string) $s['lengtegraad'] );
		$osm        = '';
		if ( $lat && $lng ) {
			$bbox = sprintf( '%.4f,%.4f,%.4f,%.4f', $lng - 0.25, $lat - 0.09, $lng + 0.25, $lat + 0.09 );
			$osm  = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( sprintf( '%.5f,%.5f', $lat, $lng ) );
		}
		$tag = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		?>
		<div class="nk-kaart nk-volle-breedte" data-nk-kaart>
			<div class="nk-kaart__vlak" data-nk-kaart-vlak<?php echo $osm ? ' data-src="' . esc_url( $osm ) . '"' : ''; ?> data-titel="<?php echo esc_attr( 'Kaart: ' . $bestemming ); ?>">
				<div class="nk-kaart__tekening" aria-hidden="true">
					<span class="nk-kaart__weg nk-kaart__weg--h1"></span>
					<span class="nk-kaart__weg nk-kaart__weg--h2"></span>
					<span class="nk-kaart__weg nk-kaart__weg--h3"></span>
					<span class="nk-kaart__weg nk-kaart__weg--v1"></span>
					<span class="nk-kaart__weg nk-kaart__weg--v2"></span>
					<span class="nk-kaart__weg nk-kaart__weg--v3"></span>
					<span class="nk-kaart__weg nk-kaart__weg--v4"></span>
					<span class="nk-kaart__water"></span>
					<span class="nk-kaart__pin"><?php echo nk_icoon( 'locatie', 48 ); // phpcs:ignore ?></span>
				</div>
				<?php if ( $osm && ! empty( $s['knoptekst'] ) ) : ?>
					<div class="nk-kaart__laden">
						<button type="button" class="nk-kaart__knop" data-nk-kaart-laden><?php echo nk_icoon( 'locatie', 20 ); // phpcs:ignore ?><span><?php echo esc_html( (string) $s['knoptekst'] ); ?></span></button>
						<?php if ( ! empty( $s['privacytekst'] ) ) : ?>
							<p class="nk-klein"><?php echo esc_html( (string) $s['privacytekst'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<div class="container nk-kaart__container">
				<div class="nk-kaart__kaartje">
					<?php if ( ! empty( $s['label'] ) ) : ?>
						<p class="nk-label"><?php echo esc_html( (string) $s['label'] ); ?></p>
					<?php endif; ?>
					<<?php echo $tag; // phpcs:ignore ?> class="nk-kop-2"><?php echo esc_html( (string) $s['titel'] ); ?></<?php echo $tag; // phpcs:ignore ?>>
					<?php if ( ! empty( $s['tekst'] ) ) : ?>
						<p class="nk-kaart__tekst"><?php echo esc_html( (string) $s['tekst'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $s['linktekst'] ) ) : ?>
						<a class="nk-kaart__link" href="<?php echo esc_url( $route ); ?>" target="_blank" rel="noopener">
							<span><?php echo esc_html( (string) $s['linktekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore ?>
							<span class="nk-sr-only">(Google Maps, opent in nieuw tabblad)</span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
