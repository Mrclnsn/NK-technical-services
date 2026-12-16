<?php
/**
 * Widget Aanvraag: homepageblok "Aanvraag in 3 stappen" met kop, contactgegevens
 * en het stappenformulier. Hoort in een container met nk-sectie nk-sectie--donker.
 * Formulier: nk_aanvraag_formulier() in inc/extra-formulieren.php, gedrag in assets/js/globaal.js.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Aanvraag extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_aanvraag'; }
	public function get_title()      { return 'NK Aanvraag'; }
	public function get_icon()       { return 'eicon-form-vertical'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-aanvraag' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [ 'label' => 'Label', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Vragen of een klus?' ] );
		$this->add_control( 'titel', [ 'label' => 'Titel', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Vertel wat er speelt, ik regel de rest', 'rows' => 2 ] );
		$this->add_control( 'titel_mobiel', [
			'label'       => 'Titel op mobiel (optioneel)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Vertel wat er speelt',
			'label_block' => true,
			'description' => 'Kortere titel voor kleine schermen. Leeg = dezelfde titel.',
		] );
		$this->add_control( 'intro', [ 'label' => 'Intro', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Drie korte stappen, of bel direct. Ik reageer dezelfde werkdag.', 'rows' => 2 ] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_contact', [
			'label' => 'Contactpersoon',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'portret', [ 'label' => 'Portret', 'type' => \Elementor\Controls_Manager::MEDIA, 'description' => 'Leeg laten: het portret uit Bedrijfsgegevens (Weergave > Customizer).' ] );
		$this->add_control( 'naam', [ 'label' => 'Naam', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Nick Kremer' ] );
		$this->add_control( 'toon_email', [ 'label' => 'E-mailadres tonen', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'contact_uitleg', [
			'type'            => \Elementor\Controls_Manager::RAW_HTML,
			'raw'             => 'Telefoon en e-mail komen uit Weergave > Customizer > NK bedrijfsgegevens.',
			'content_classes' => 'elementor-descriptor',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s     = $this->get_settings_for_display();
		$titel = (string) $s['titel'];
		$kort  = trim( (string) $s['titel_mobiel'] );
		?>
		<div class="nk-aanvraagblok">
			<div class="nk-aanvraagblok__kop">
				<?php if ( $s['label'] ) : ?><p class="nk-label"><?php echo esc_html( $s['label'] ); ?></p><?php endif; ?>
				<?php if ( $titel !== '' ) : ?>
					<h2 class="nk-kop-1 nk-aanvraagblok__titel">
						<?php if ( $kort !== '' && $kort !== $titel ) : ?>
							<span class="nk-aanvraagblok__titel-lang"><?php echo esc_html( $titel ); ?></span>
							<span class="nk-aanvraagblok__titel-kort"><?php echo esc_html( $kort ); ?></span>
						<?php else : ?>
							<?php echo esc_html( $titel ); ?>
						<?php endif; ?>
					</h2>
				<?php endif; ?>
				<?php if ( $s['intro'] ) : ?><p class="nk-intro nk-aanvraagblok__intro"><?php echo esc_html( $s['intro'] ); ?></p><?php endif; ?>

				<div class="nk-aanvraagblok__contact">
					<div class="nk-aanvraagblok__portret"><?php echo nk_portret( '', 'medium', $s['portret'] ?? [], (string) $s['naam'] ); ?></div>
					<div class="nk-aanvraagblok__gegevens">
						<?php if ( $s['naam'] ) : ?><p class="nk-aanvraagblok__naam"><?php echo esc_html( $s['naam'] ); ?></p><?php endif; ?>
						<a class="nk-aanvraagblok__tel" href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo esc_html( nk_optie( 'telefoon' ) ); ?></a>
						<?php if ( $s['toon_email'] === 'yes' ) : ?>
							<a class="nk-aanvraagblok__mail" href="mailto:<?php echo esc_attr( antispambot( nk_optie( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( nk_optie( 'email' ) ) ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="nk-aanvraagblok__formulier">
				<?php echo nk_aanvraag_formulier( [ 'id' => 'nk-aanvraag-' . $this->get_id(), 'context' => 'blok', 'kop_tag' => 'h3' ] ); ?>
			</div>
		</div>
		<?php
	}
}
