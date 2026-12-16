<?php
/**
 * Wat ik doe: kop met intro links, takenlijst met vinkjes rechts (dienstpagina's).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Wat_Ik_Doe extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_wat_ik_doe'; }
	public function get_title()      { return 'NK Wat ik doe'; }
	public function get_icon()       { return 'eicon-check-circle'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-wat-ik-doe' ]; }
	public function get_script_depends(): array { return [ 'nk-wat-ik-doe' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Wat ik doe',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Een ploeg die weet wat er moet gebeuren',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => 'Ik spring in bij projecten, stops en ombouw. Met mijn eigen vakmensen of met jouw ploeg en onderaannemers.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_taken', [
			'label' => 'Taken',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$taak = new \Elementor\Repeater();
		$taak->add_control( 'tekst', [
			'label'       => 'Taak',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Nieuwe taak',
		] );
		$this->add_control( 'taken', [
			'label'       => 'Taken',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $taak->get_controls(),
			'title_field' => '{{{ tekst }}}',
			'default'     => [
				[ 'tekst' => 'Ploeg aansturen en werk verdelen' ],
				[ 'tekst' => 'Toolbox en LMRA voor de start' ],
				[ 'tekst' => 'Werkvergunningen regelen' ],
				[ 'tekst' => 'Voortgang bewaken en rapporteren' ],
				[ 'tekst' => 'Kwaliteit controleren en opleveren' ],
				[ 'tekst' => 'Schakel met opdrachtgever' ],
			],
		] );
		$this->add_control( 'kolommen', [
			'label'   => 'Kolommen takenlijst',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => '2',
			'options' => [ '1' => 'Eén kolom', '2' => 'Twee kolommen' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s     = $this->get_settings_for_display();
		$tag   = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		$taken = array_filter( (array) ( $s['taken'] ?? [] ), fn( $t ) => trim( (string) ( $t['tekst'] ?? '' ) ) !== '' );
		$kol   = ( $s['kolommen'] ?? '2' ) === '1' ? '1' : '2';
		?>
		<div class="nk-wat-ik-doe" data-nk-wat-ik-doe>
			<div class="nk-wat-ik-doe__kop">
				<?php if ( ! empty( $s['label'] ) ) : ?>
					<p class="nk-label"><?php echo esc_html( $s['label'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $s['titel'] ) ) : ?>
					<<?php echo $tag; ?> class="nk-kop-1"><?php echo esc_html( $s['titel'] ); ?></<?php echo $tag; ?>>
				<?php endif; ?>
				<?php if ( ! empty( $s['intro'] ) ) : ?>
					<p class="nk-tekst nk-wat-ik-doe__intro"><?php echo esc_html( $s['intro'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $taken ) : ?>
				<ul class="nk-wat-ik-doe__taken nk-wat-ik-doe__taken--<?php echo esc_attr( $kol ); ?>" role="list">
					<?php foreach ( array_values( $taken ) as $i => $t ) : ?>
						<li class="nk-wat-ik-doe__taak" style="--nk-i: <?php echo (int) $i; ?>">
							<?php echo nk_icoon( 'vink', 20, 'nk-wat-ik-doe__vink' ); ?>
							<span class="nk-tekst-sterk"><?php echo esc_html( $t['tekst'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
