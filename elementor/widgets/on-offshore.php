<?php
/**
 * Blok "On- en offshore": twee grote panelen met foto en een donker kaartje
 * met de diensten per werkgebied. De links komen uit nk_diensten().
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_On_Offshore extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_on_offshore'; }
	public function get_title()      { return 'NK On- en offshore'; }
	public function get_icon()       { return 'eicon-gallery-grid'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-on-offshore' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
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
			'default' => 'Aan land en op zee',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_panelen', [
			'label' => 'Panelen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'uitleg', [
			'type' => \Elementor\Controls_Manager::RAW_HTML,
			'raw'  => 'De titels en links per werkgebied komen uit de vaste dienstenlijst van het thema.',
			'content_classes' => 'elementor-descriptor',
		] );
		$this->add_control( 'foto_onshore', [
			'label'   => 'Foto onshore',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$this->add_control( 'foto_offshore', [
			'label'   => 'Foto offshore',
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		?>
		<div class="nk-on-offshore">
			<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], '', [ 'tag' => $s['titel_tag'] ?? 'h2' ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="nk-on-offshore__panelen">
				<?php foreach ( nk_diensten() as $sleutel => $groep ) :
					$titel_id = 'nk-oo-' . $this->get_id() . '-' . $sleutel;
					?>
					<section class="nk-on-offshore__paneel" aria-labelledby="<?php echo esc_attr( $titel_id ); ?>">
						<div class="nk-on-offshore__foto">
							<?php echo nk_beeld( $s[ 'foto_' . $sleutel ] ?? [], 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
						<div class="nk-on-offshore__kaart">
							<h3 class="nk-on-offshore__titel" id="<?php echo esc_attr( $titel_id ); ?>">
								<?php echo nk_icoon( $groep['icoon'], 28 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span><?php echo esc_html( $groep['titel'] ); ?></span>
							</h3>
							<ul class="nk-on-offshore__links">
								<?php foreach ( $groep['diensten'] as $dienst ) : ?>
									<li>
										<a class="nk-on-offshore__link" href="<?php echo esc_url( nk_pagina_url( $dienst['pad'] ) ); ?>">
											<span><?php echo esc_html( $dienst['titel'] ); ?></span>
											<?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
