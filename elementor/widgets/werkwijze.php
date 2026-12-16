<?php
/**
 * Werkwijze: sectiekop met genummerde stappen (component "Blok / Werkwijze").
 * De bovenlijn loopt bij scrollen van de eerste naar de laatste stap.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Werkwijze extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_werkwijze'; }
	public function get_title()      { return 'NK Werkwijze'; }
	public function get_icon()       { return 'eicon-number-field'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-werkwijze' ]; }
	public function get_script_depends(): array { return [ 'nk-werkwijze' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Zo werk ik',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Bellen, kijken, doen, opleveren',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_stappen', [
			'label' => 'Stappen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$stap = new \Elementor\Repeater();
		$stap->add_control( 'titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Nieuwe stap',
		] );
		$stap->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => '',
		] );
		$this->add_control( 'stappen', [
			'label'       => 'Stappen',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $stap->get_controls(),
			'title_field' => '{{{ titel }}}',
			'description' => 'De nummers (01, 02, ...) worden automatisch toegevoegd.',
			'default'     => [
				[ 'titel' => 'Je belt of appt', 'tekst' => 'Je vertelt wat er speelt. Ik stel de vragen die nodig zijn.' ],
				[ 'titel' => 'Ik kom kijken', 'tekst' => 'Op locatie of aan de hand van foto’s. Daarna krijg je een duidelijke prijs.' ],
				[ 'titel' => 'Ik doe het werk', 'tekst' => 'Veilig, volgens planning en met de juiste certificaten.' ],
				[ 'titel' => 'Netjes opgeleverd', 'tekst' => 'Ik loop het werk met je door en laat de plek schoon achter.' ],
			],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$stappen = array_values( array_filter( (array) ( $s['stappen'] ?? [] ), fn( $st ) => ! empty( $st['titel'] ) || ! empty( $st['tekst'] ) ) );
		?>
		<div class="nk-werkwijze" data-nk-werkwijze>
			<?php echo nk_sectiekop( (string) ( $s['label'] ?? '' ), (string) ( $s['titel'] ?? '' ) ); // phpcs:ignore ?>
			<?php if ( $stappen ) : ?>
				<ol class="nk-werkwijze__stappen" style="--nk-stappen: <?php echo (int) count( $stappen ); ?>">
					<?php foreach ( $stappen as $i => $st ) : ?>
						<li class="nk-werkwijze__stap<?php echo $i === 0 ? ' is-actief' : ''; ?>">
							<span class="nk-werkwijze__nummer nk-display" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( ! empty( $st['titel'] ) ) : ?>
								<h3 class="nk-werkwijze__titel nk-kop-3"><?php echo esc_html( $st['titel'] ); ?></h3>
							<?php endif; ?>
							<?php if ( ! empty( $st['tekst'] ) ) : ?>
								<p class="nk-werkwijze__tekst"><?php echo esc_html( $st['tekst'] ); ?></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
		<?php
	}
}
