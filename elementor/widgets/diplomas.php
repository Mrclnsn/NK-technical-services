<?php
/**
 * Diploma's: foto links, rechts een sectiekop met een lijst diploma's en cursussen.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Diplomas extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_diplomas'; }
	public function get_title()      { return 'NK Diploma’s'; }
	public function get_icon()       { return 'eicon-bullet-list'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-diplomas' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'foto', [
			'label'   => 'Foto',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Opleidingen',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Diploma’s en vakopleiding',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'naam', [
			'label'       => 'Naam',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Diploma',
			'label_block' => true,
		] );
		$rep->add_control( 'details', [
			'label'   => 'Details',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '',
		] );
		$this->add_control( 'diplomas', [
			'label'       => 'Diploma’s',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ naam }}}',
			'default'     => [
				[ 'naam' => 'MBO 4 Werktuigbouwkunde', 'details' => 'Voorbeeld · vakopleiding' ],
				[ 'naam' => 'Leidinggeven op de werkvloer', 'details' => 'Voorbeeld · cursus' ],
				[ 'naam' => 'Projectmatig werken', 'details' => 'Voorbeeld · cursus' ],
			],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s     = $this->get_settings_for_display();
		$items = is_array( $s['diplomas'] ?? null ) ? $s['diplomas'] : [];
		?>
		<div class="nk-diplomas">
			<div class="nk-diplomas__foto">
				<?php echo nk_beeld( $s['foto'] ?? [], 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<div class="nk-diplomas__tekst">
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], '', [ 'tag' => $s['titel_tag'] ?? 'h2' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $items ) : ?>
					<ul class="nk-diplomas__lijst">
						<?php foreach ( $items as $item ) : ?>
							<li class="nk-diplomas__item">
								<span class="nk-kop-3"><?php echo esc_html( (string) $item['naam'] ); ?></span>
								<?php if ( ! empty( $item['details'] ) ) : ?>
									<span class="nk-klein nk-diplomas__details"><?php echo esc_html( (string) $item['details'] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
