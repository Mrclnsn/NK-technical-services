<?php
/**
 * CTA: afsluitende oproep met portret van Nick, kop, intro en twee knoppen
 * (component "Blok / CTA", stijl Antraciet of Licht).
 * Container: "nk-sectie nk-sectie--donker" (Antraciet) of "nk-sectie nk-sectie--alt" (Licht).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Cta extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_cta'; }
	public function get_title()      { return 'NK CTA'; }
	public function get_icon()       { return 'eicon-call-to-action'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-cta' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'stijl', [
			'label'       => 'Stijl',
			'type'        => \Elementor\Controls_Manager::SELECT,
			'default'     => 'antraciet',
			'options'     => [
				'antraciet' => 'Antraciet',
				'licht'     => 'Licht',
			],
			'description' => 'Zet op de container de klasse nk-sectie--donker (Antraciet) of nk-sectie--alt (Licht).',
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Vragen of een klus?',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Bel me, dan kijken we wat er nodig is',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => 'Liever eerst een offerte? Stuur een bericht met wat er speelt. Ik reageer dezelfde werkdag.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_acties', [
			'label' => 'Knoppen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		nk_blok_actie_controls( $this, 'knop', 'Knop 1 (rood)', [
			'tekst' => 'Bel Nick: {telefoon}',
			'actie' => 'bellen',
		] );
		nk_blok_actie_controls( $this, 'knop2', 'Knop 2 (rand)', [
			'tekst' => 'Stuur een bericht',
			'actie' => 'aanvraag',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_beeld', [
			'label' => 'Portret',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'beeld', [
			'label'   => 'Foto',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
			'description' => 'Leeg laten: het portret uit Bedrijfsgegevens (Weergave > Customizer).',
		] );
		$this->add_control( 'beeld_alt', [
			'label'       => 'Omschrijving (alt-tekst)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Portret: Nick',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$donker = ( $s['stijl'] ?? 'antraciet' ) !== 'licht';
		$knop   = nk_blok_knop( $s, 'knop', 'primair' );
		$knop2  = nk_blok_knop( $s, 'knop2', $donker ? 'antraciet' : 'secundair' );
		?>
		<div class="nk-cta nk-cta--<?php echo $donker ? 'antraciet' : 'licht'; ?>">
			<div class="nk-cta__beeld">
				<?php echo nk_portret( '', 'large', $s['beeld'] ?? [], (string) ( $s['beeld_alt'] ?? '' ) ); // phpcs:ignore ?>
			</div>
			<div class="nk-cta__tekst">
				<?php
				echo nk_sectiekop( // phpcs:ignore
					(string) ( $s['label'] ?? '' ),
					(string) ( $s['titel'] ?? '' ),
					(string) ( $s['intro'] ?? '' ),
					[ 'stijl' => 'display', 'donker' => $donker ]
				);
				if ( $knop . $knop2 !== '' ) {
					echo '<div class="nk-cta__acties">' . $knop . $knop2 . '</div>'; // phpcs:ignore
				}
				?>
			</div>
		</div>
		<?php
	}
}
