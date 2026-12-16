<?php
/**
 * Paginakop van een subpagina: kruimelpad, label (met on- of offshore-icoon),
 * paginatitel (h1), intro, knoppen en optioneel een foto rechts.
 * Component "Blok / Paginakop" (varianten Met foto en Zonder foto).
 * Container: CSS-klassen "nk-sectie nk-sectie--kop" (eigen ruimte boven en onder).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Paginakop extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_paginakop'; }
	public function get_title()      { return 'NK Paginakop'; }
	public function get_icon()       { return 'eicon-header'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-paginakop' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'variant', [
			'label'   => 'Variant',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'met_foto',
			'options' => [
				'met_foto'    => 'Met foto',
				'zonder_foto' => 'Zonder foto',
			],
		] );
		$this->add_control( 'kruimelpad', [
			'label'        => 'Kruimelpad tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Wordt automatisch opgebouwd uit Home, de bovenliggende pagina\'s en deze pagina.',
		] );
		$this->add_control( 'icoon', [
			'label'   => 'Icoon bij het label',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'onshore',
			'options' => [
				'geen'     => 'Geen',
				'onshore'  => 'Onshore',
				'offshore' => 'Offshore',
			],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Onshore',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Paginatitel (h1)',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Voorman op de werkvloer',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => 'Ik stuur de ploeg aan, houd de planning vast en zorg dat iedereen veilig werkt. Jij hebt één aanspreekpunt op de vloer.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_acties', [
			'label' => 'Knoppen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'acties', [
			'label'        => 'Knoppen tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		nk_blok_actie_controls( $this, 'knop', 'Knop (rood)', [
			'tekst' => 'Bel Nick: {telefoon}',
			'actie' => 'bellen',
		], [ 'acties' => 'yes' ] );
		nk_blok_actie_controls( $this, 'link', 'Link met pijl', [
			'tekst' => 'Stuur een bericht',
			'actie' => 'aanvraag',
		], [ 'acties' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_beeld', [
			'label'     => 'Foto',
			'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
			'condition' => [ 'variant' => 'met_foto' ],
		] );
		$this->add_control( 'beeld', [
			'label'   => 'Foto',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$this->add_control( 'beeld_alt', [
			'label'       => 'Omschrijving (alt-tekst)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Foto: Nick als voorman op de vloer',
		] );
		$this->end_controls_section();
	}

	// Kruimelpad: Home, de bovenliggende pagina's en de huidige pagina.
	private function kruimelpad(): string {
		$id = get_the_ID();
		if ( ! $id ) {
			return '';
		}
		$stappen = [ [ 'Home', home_url( '/' ) ] ];
		foreach ( array_reverse( get_post_ancestors( $id ) ) as $ouder ) {
			$stappen[] = [ get_the_title( $ouder ), get_permalink( $ouder ) ];
		}
		$stappen[] = [ get_the_title( $id ), '' ];

		$html = '<nav class="nk-paginakop__kruimel" aria-label="Kruimelpad"><ol>';
		foreach ( $stappen as [ $titel, $url ] ) {
			$html .= $url !== ''
				? '<li><a href="' . esc_url( $url ) . '">' . esc_html( $titel ) . '</a></li>'
				: '<li aria-current="page">' . esc_html( $titel ) . '</li>';
		}
		return $html . '</ol></nav>';
	}

	protected function render(): void {
		$s        = $this->get_settings_for_display();
		$met_foto = ( $s['variant'] ?? 'met_foto' ) === 'met_foto';
		$icoon    = in_array( $s['icoon'] ?? '', [ 'onshore', 'offshore' ], true ) ? $s['icoon'] : '';
		?>
		<div class="nk-paginakop<?php echo $met_foto ? ' nk-paginakop--foto' : ''; ?>">
			<div class="nk-paginakop__tekst">
				<?php
				if ( ( $s['kruimelpad'] ?? '' ) === 'yes' ) {
					echo $this->kruimelpad(); // phpcs:ignore WordPress.Security.EscapeOutput -- al ge-escaped.
				}
				if ( ! empty( $s['label'] ) ) : ?>
					<p class="nk-paginakop__label nk-label">
						<?php echo $icoon ? nk_icoon( $icoon, 18 ) : ''; // phpcs:ignore ?>
						<span><?php echo esc_html( $s['label'] ); ?></span>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $s['titel'] ) ) : ?>
					<h1 class="nk-paginakop__titel nk-display"><?php echo esc_html( $s['titel'] ); ?></h1>
				<?php endif; ?>
				<?php if ( ! empty( $s['intro'] ) ) : ?>
					<p class="nk-paginakop__intro nk-intro"><?php echo esc_html( $s['intro'] ); ?></p>
				<?php endif; ?>
				<?php
				if ( ( $s['acties'] ?? '' ) === 'yes' ) {
					$knop = nk_blok_knop( $s, 'knop', 'primair' );
					$link = nk_blok_pijllink( $s, 'link' );
					if ( $knop . $link !== '' ) {
						echo '<div class="nk-paginakop__acties">' . $knop . $link . '</div>'; // phpcs:ignore
					}
				}
				?>
			</div>
			<?php if ( $met_foto ) : ?>
				<div class="nk-paginakop__beeld">
					<?php echo nk_beeld( $s['beeld'] ?? [], 'large', '', (string) ( $s['beeld_alt'] ?? '' ) ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
