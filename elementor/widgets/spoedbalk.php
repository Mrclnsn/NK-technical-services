<?php
/**
 * Spoedbalk: rode band over de volle breedte die WhatsApp opent.
 * Figma: Spoedbalk (98:112), mobiel 101:451.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Spoedbalk extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_spoedbalk'; }
	public function get_title()      { return 'NK Spoedbalk'; }
	public function get_icon()       { return 'eicon-alert'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-spoedbalk' ]; }

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'titel', [
			'label'   => 'Kop',
			'type'    => $cm::TEXT,
			'default' => 'Machine staat stil?',
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXTAREA,
			'rows'    => 2,
			'default' => 'Stuur een foto via WhatsApp. Ik reageer binnen het uur, ook in het weekend.',
		] );
		$this->add_control( 'tekst_mobiel', [
			'label'       => 'Tekst op mobiel',
			'type'        => $cm::TEXT,
			'default'     => 'App een foto, ik reageer binnen het uur.',
			'description' => 'Kortere tekst voor smalle schermen. Leeg laten om de gewone tekst te gebruiken.',
		] );
		$this->add_control( 'knop', [
			'label'   => 'Knoptekst',
			'type'    => $cm::TEXT,
			'default' => 'App een foto',
		] );
		$this->add_control( 'actie', [
			'label'   => 'Actie',
			'type'    => $cm::SELECT,
			'default' => 'whatsapp',
			'options' => [
				'whatsapp' => 'WhatsApp (nummer uit Customizer)',
				'link'     => 'Eigen link',
			],
		] );
		$this->add_control( 'bericht', [
			'label'     => 'Vooraf ingevuld bericht',
			'type'      => $cm::TEXT,
			'default'   => 'Hoi Nick, er staat iets stil.',
			'condition' => [ 'actie' => 'whatsapp' ],
		] );
		$this->add_control( 'link', [
			'label'     => 'Link',
			'type'      => $cm::URL,
			'condition' => [ 'actie' => 'link' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		if ( $s['actie'] === 'link' ) {
			$attrs = nk_link_attrs( $s['link'] );
		} else {
			$attrs = ' href="' . esc_url( nk_whatsapp_href( (string) $s['bericht'] ) ) . '" target="_blank" rel="noopener"';
		}
		if ( $attrs === '' ) {
			return;
		}
		$mobiel = $s['tekst_mobiel'] !== '' ? $s['tekst_mobiel'] : $s['tekst'];
		?>
		<a class="nk-spoedbalk nk-volle-breedte"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- al ge-escaped. ?>>
			<span class="container nk-spoedbalk__binnen">
				<span class="nk-spoedbalk__icoon" aria-hidden="true"><?php echo nk_icoon( 'whatsapp', 48 ); ?></span>
				<span class="nk-spoedbalk__tekst">
					<span class="nk-spoedbalk__kop"><?php echo esc_html( $s['titel'] ); ?></span>
					<?php if ( $s['tekst'] !== '' ) : ?>
						<span class="nk-spoedbalk__zin nk-spoedbalk__zin--breed"><?php echo esc_html( $s['tekst'] ); ?></span>
					<?php endif; ?>
					<?php if ( $mobiel !== '' ) : ?>
						<span class="nk-spoedbalk__zin nk-spoedbalk__zin--smal"><?php echo esc_html( $mobiel ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( $s['knop'] !== '' ) : ?>
					<span class="nk-spoedbalk__knop nk-btn nk-btn--antraciet"><?php echo esc_html( $s['knop'] ); ?></span>
				<?php endif; ?>
				<span class="nk-spoedbalk__pijl" aria-hidden="true"><?php echo nk_icoon( 'pijl', 24 ); ?></span>
			</span>
		</a>
		<?php
	}
}
