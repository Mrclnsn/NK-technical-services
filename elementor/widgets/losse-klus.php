<?php
/**
 * Blok "Van losse klus tot project": tekst met tandmotief en knop links,
 * genummerde schaal (stappen) rechts. Hoort in een donkere sectie.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Losse_Klus extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_losse_klus'; }
	public function get_title()      { return 'NK Van losse klus tot project'; }
	public function get_icon()       { return 'eicon-number-field'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-losse-klus' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_tekst', [
			'label' => 'Tekst',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'tandmotief', [
			'label'        => 'Tandmotief tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'return_value' => 'ja',
			'default'      => 'ja',
			'description'  => 'Maximaal één keer per pagina.',
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Klein of groot',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Van losse klus tot project',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => 'Bij het bedrijf om de hoek, op een productielocatie of op zee: je hebt één vast aanspreekpunt dat weet wat er speelt op de vloer.',
		] );
		$this->add_control( 'knop_tekst', [
			'label'   => 'Knoptekst',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Bekijk mijn werk',
		] );
		$this->add_control( 'knop_link', [
			'label'       => 'Knoplink',
			'type'        => \Elementor\Controls_Manager::URL,
			'description' => 'Leeg laten voor de projectenpagina.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_stappen', [
			'label' => 'Stappen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Stap',
		] );
		$rep->add_control( 'titel', [
			'label'       => 'Titel',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Titel',
			'label_block' => true,
		] );
		$rep->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => '',
		] );
		$this->add_control( 'stappen', [
			'label'       => 'Stappen',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ label }}}',
			'default'     => [
				[ 'label' => 'De losse klus', 'titel' => 'Reparatie en storing', 'tekst' => 'Een machine die stilstaat. Ik kom langs, zoek de oorzaak en los het op.' ],
				[ 'label' => 'Het vaste werk', 'titel' => 'Onderhoud en mechanisch werk', 'tekst' => 'Preventief onderhoud, rotating equipment en lassen. Zodat stilstand de uitzondering blijft.' ],
				[ 'label' => 'Het grote project', 'titel' => 'Voorman, coördinatie en projectleiding', 'tekst' => 'Meerdere partijen op de vloer. Ik regel planning, werkvergunningen en veiligheid.' ],
			],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$stappen = is_array( $s['stappen'] ?? null ) ? $s['stappen'] : [];
		$url     = ! empty( $s['knop_link']['url'] ) ? (string) $s['knop_link']['url'] : nk_pagina_url( 'projecten' );
		?>
		<div class="nk-losse-klus nk-op-donker">
			<div class="nk-losse-klus__tekst">
				<?php if ( ! empty( $s['tandmotief'] ) ) : ?>
					<div class="nk-losse-klus__tanden" aria-hidden="true"><?php echo str_repeat( '<span></span>', 8 ); // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], '', [ 'tag' => $s['titel_tag'] ?? 'h2', 'donker' => true ] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( ! empty( $s['tekst'] ) ) : ?>
					<p class="nk-losse-klus__intro"><?php echo esc_html( (string) $s['tekst'] ); ?></p>
				<?php endif; ?>
				<?php echo nk_knop( (string) $s['knop_tekst'], $url, 'antraciet' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<?php if ( $stappen ) : ?>
				<ol class="nk-losse-klus__schaal">
					<?php foreach ( $stappen as $i => $stap ) : ?>
						<li class="nk-losse-klus__stap">
							<span class="nk-losse-klus__nummer" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
							<div class="nk-losse-klus__inhoud">
								<?php if ( ! empty( $stap['label'] ) ) : ?>
									<p class="nk-label"><?php echo esc_html( (string) $stap['label'] ); ?></p>
								<?php endif; ?>
								<h3 class="nk-kop-2"><?php echo esc_html( (string) $stap['titel'] ); ?></h3>
								<?php if ( ! empty( $stap['tekst'] ) ) : ?>
									<p class="nk-losse-klus__staptekst"><?php echo esc_html( (string) $stap['tekst'] ); ?></p>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
		<?php
	}
}
