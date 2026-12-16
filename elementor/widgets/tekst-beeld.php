<?php
/**
 * Tekst + beeld: sectiekop, tekst, lijst met vinkjes en knoppen naast een foto.
 * Component "Blok / Tekst + beeld" (beeld links of rechts, lijst en knoppen aan/uit).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Tekst_Beeld extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_tekst_beeld'; }
	public function get_title()      { return 'NK Tekst + beeld'; }
	public function get_icon()       { return 'eicon-image-box'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-tekst-beeld' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'beeld_positie', [
			'label'   => 'Beeld',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'rechts',
			'options' => [
				'rechts' => 'Rechts',
				'links'  => 'Links',
			],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Over Nick',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Techniek begint bij de juiste mensen',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::WYSIWYG,
			'default' => '<p>Ik ben Nick Kremer, technicus uit Westerbork. Met mijn eigen bedrijf werk ik voor ondernemers in de buurt, voor grote organisaties en offshore. Je krijgt geen callcenter of wisselende monteurs, maar mij.</p>',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_lijst', [
			'label' => 'Lijst',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'lijst', [
			'label'        => 'Lijst tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		$punt = new \Elementor\Repeater();
		$punt->add_control( 'tekst', [
			'label'       => 'Punt',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Nieuw punt',
		] );
		$this->add_control( 'punten', [
			'label'       => 'Punten',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $punt->get_controls(),
			'title_field' => '{{{ tekst }}}',
			'condition'   => [ 'lijst' => 'yes' ],
			'default'     => [
				[ 'tekst' => 'Eén vast aanspreekpunt, van offerte tot oplevering' ],
				[ 'tekst' => 'Gecertificeerd voor on- en offshore werk' ],
				[ 'tekst' => 'Duidelijke prijs vooraf, zonder verrassingen' ],
			],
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
		nk_blok_actie_controls( $this, 'knop', 'Knop (rand)', [
			'tekst' => 'Meer over Nick',
			'actie' => 'link',
			'url'   => '/over-ons/',
		], [ 'acties' => 'yes' ] );
		nk_blok_actie_controls( $this, 'link', 'Link met pijl', [
			'tekst' => 'Bekijk projecten',
			'actie' => 'link',
			'url'   => '/projecten/',
		], [ 'acties' => 'yes' ] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_beeld', [
			'label' => 'Foto',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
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
			'default'     => 'Foto: Nick aan het werk',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$links  = ( $s['beeld_positie'] ?? 'rechts' ) === 'links';
		$tag    = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		$punten = ( $s['lijst'] ?? '' ) === 'yes' ? array_filter( (array) ( $s['punten'] ?? [] ), fn( $p ) => ! empty( $p['tekst'] ) ) : [];
		?>
		<div class="nk-tb<?php echo $links ? ' nk-tb--links' : ''; ?>">
			<div class="nk-tb__tekst">
				<?php echo nk_sectiekop( (string) ( $s['label'] ?? '' ), (string) ( $s['titel'] ?? '' ), '', [ 'tag' => $tag ] ); // phpcs:ignore ?>
				<?php if ( ! empty( $s['tekst'] ) ) : ?>
					<div class="nk-tb__body nk-opmaak"><?php echo wp_kses_post( $s['tekst'] ); ?></div>
				<?php endif; ?>
				<?php if ( $punten ) : ?>
					<ul class="nk-tb__lijst">
						<?php foreach ( $punten as $p ) : ?>
							<li><?php echo nk_icoon( 'vink', 20 ); // phpcs:ignore ?><span><?php echo esc_html( $p['tekst'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php
				if ( ( $s['acties'] ?? '' ) === 'yes' ) {
					$knop = nk_blok_knop( $s, 'knop', 'secundair' );
					$link = nk_blok_pijllink( $s, 'link' );
					if ( $knop . $link !== '' ) {
						echo '<div class="nk-tb__acties">' . $knop . $link . '</div>'; // phpcs:ignore
					}
				}
				?>
			</div>
			<div class="nk-tb__beeld">
				<?php echo nk_beeld( $s['beeld'] ?? [], 'large', '', (string) ( $s['beeld_alt'] ?? '' ) ); // phpcs:ignore ?>
			</div>
		</div>
		<?php
	}
}
