<?php
/**
 * Vragen: kop links, accordeon met vragen rechts (component Vraag).
 * Voor "Vragen" op dienstpagina's en "Veelgestelde vragen" op Contact.
 * Optioneel FAQPage-structured data (JSON-LD).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Vragen extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_vragen'; }
	public function get_title()      { return 'NK Vragen'; }
	public function get_icon()       { return 'eicon-accordion'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-vragen' ]; }
	public function get_script_depends(): array { return [ 'nk-vragen' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Vragen over voorman',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Goed om te weten',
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
			'rows'    => 2,
			'default' => 'Andere vraag? Bel me gerust.',
		] );
		$this->add_control( 'intro_bellen', [
			'label'        => 'Intro linkt naar telefoonnummer',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => '',
			'description'  => 'Maakt de intro klikbaar met het telefoonnummer uit de thema-instellingen.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_vragen', [
			'label' => 'Vragen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$vraag = new \Elementor\Repeater();
		$vraag->add_control( 'vraag', [
			'label'       => 'Vraag',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Nieuwe vraag?',
		] );
		$vraag->add_control( 'antwoord', [
			'label'   => 'Antwoord',
			'type'    => \Elementor\Controls_Manager::WYSIWYG,
			'default' => 'Het antwoord op de vraag.',
		] );
		$this->add_control( 'vragen', [
			'label'       => 'Vragen',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $vraag->get_controls(),
			'title_field' => '{{{ vraag }}}',
			'default'     => [
				[
					'vraag'    => 'Neem je je eigen ploeg mee?',
					'antwoord' => 'Dat kan. Ik werk met vaste vakmensen die ik ken. Ik kan ook jouw eigen mensen of die van een onderaannemer aansturen.',
				],
				[
					'vraag'    => 'Voor hoe lang kun je inspringen?',
					'antwoord' => 'Van een paar dagen tot maanden. Bij een stop of project stem ik de duur vooraf met je af.',
				],
				[
					'vraag'    => 'Werk je ook in ploegendienst?',
					'antwoord' => 'Ja, als het project dat vraagt. Dag-, avond- en nachtdiensten zijn bespreekbaar.',
				],
			],
		] );
		$this->add_control( 'eerste_open', [
			'label'        => 'Eerste vraag open',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => 'ja',
		] );
		$this->add_control( 'een_tegelijk', [
			'label'        => 'Maar één vraag tegelijk open',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => '',
		] );
		$this->add_control( 'schema', [
			'label'        => 'FAQ-structured data (JSON-LD)',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Aan',
			'label_off'    => 'Uit',
			'return_value' => 'ja',
			'default'      => 'ja',
			'description'  => 'Voegt FAQPage-gegevens toe voor zoekmachines. Zet uit als dezelfde vragen al elders op de pagina als FAQ zijn gemarkeerd.',
			'separator'    => 'before',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$tag    = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		$vtag   = $tag === 'h2' ? 'h3' : 'h4';
		$vragen = array_values( array_filter( (array) ( $s['vragen'] ?? [] ), fn( $v ) => trim( (string) ( $v['vraag'] ?? '' ) ) !== '' ) );
		$id     = 'nk-vragen-' . $this->get_id();
		$open1  = ( $s['eerste_open'] ?? '' ) === 'ja';
		$tel    = ( $s['intro_bellen'] ?? '' ) === 'ja' && function_exists( 'nk_tel_href' ) ? nk_tel_href() : '';
		?>
		<div class="nk-vragen" data-nk-vragen<?php echo ( $s['een_tegelijk'] ?? '' ) === 'ja' ? ' data-een-tegelijk' : ''; ?>>
			<div class="nk-vragen__kop">
				<?php if ( ! empty( $s['label'] ) ) : ?>
					<p class="nk-label"><?php echo esc_html( $s['label'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $s['titel'] ) ) : ?>
					<<?php echo $tag; ?> class="nk-kop-1"><?php echo esc_html( $s['titel'] ); ?></<?php echo $tag; ?>>
				<?php endif; ?>
				<?php if ( ! empty( $s['intro'] ) ) : ?>
					<p class="nk-tekst nk-vragen__intro">
						<?php if ( $tel ) : ?>
							<a href="<?php echo esc_url( $tel ); ?>"><?php echo esc_html( $s['intro'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $s['intro'] ); ?>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $vragen ) : ?>
				<div class="nk-vragen__lijst">
					<?php foreach ( $vragen as $i => $v ) :
						$open   = $open1 && $i === 0;
						$knopid = "{$id}-knop-{$i}";
						$panid  = "{$id}-paneel-{$i}";
						?>
						<div class="nk-vragen__item<?php echo $open ? ' is-open' : ''; ?>">
							<<?php echo $vtag; ?> class="nk-vragen__vraag">
								<button type="button" class="nk-vragen__knop" id="<?php echo esc_attr( $knopid ); ?>" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panid ); ?>">
									<span class="nk-kop-3"><?php echo esc_html( $v['vraag'] ); ?></span>
									<span class="nk-vragen__icoon" aria-hidden="true">
										<?php echo nk_icoon( 'plus', 24, 'nk-vragen__plus' ); ?>
										<?php echo nk_icoon( 'min', 24, 'nk-vragen__min' ); ?>
									</span>
								</button>
							</<?php echo $vtag; ?>>
							<div class="nk-vragen__paneel" id="<?php echo esc_attr( $panid ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $knopid ); ?>"<?php echo $open ? '' : ' inert'; ?>>
								<div class="nk-vragen__binnen">
									<div class="nk-tekst nk-opmaak nk-vragen__antwoord"><?php echo wp_kses_post( wpautop( (string) ( $v['antwoord'] ?? '' ) ) ); ?></div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		if ( $vragen && ( $s['schema'] ?? '' ) === 'ja' ) {
			$this->render_schema( $vragen );
		}
	}

	// FAQPage-gegevens. Niet in de editor, daar heeft het geen zin.
	private function render_schema( array $vragen ): void {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$items = [];
		foreach ( $vragen as $v ) {
			$antwoord = trim( wp_strip_all_tags( (string) ( $v['antwoord'] ?? '' ) ) );
			if ( $antwoord === '' ) {
				continue;
			}
			$items[] = [
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( (string) $v['vraag'] ),
				'acceptedAnswer' => [ '@type' => 'Answer', 'text' => $antwoord ],
			];
		}
		if ( ! $items ) {
			return;
		}
		$data = [
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $items,
		];
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>';
	}
}
