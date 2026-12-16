<?php
/**
 * Widget Contactformulier: formulier met foto-upload en een contactkaart ernaast.
 * Verwerking in inc/extra-formulieren.php, versturen via assets/js/globaal.js.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Contactformulier extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_contactformulier'; }
	public function get_title()      { return 'NK Contactformulier'; }
	public function get_icon()       { return 'eicon-form-horizontal'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-contactformulier' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_formulier', [
			'label' => 'Formulier',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'titel', [ 'label' => 'Titel', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Stuur een bericht', 'label_block' => true ] );
		$this->add_control( 'intro', [ 'label' => 'Intro', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Vertel kort wat er speelt. Ik reageer dezelfde werkdag.', 'rows' => 2 ] );
		$this->add_control( 'upload_titel', [ 'label' => 'Upload: titel', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Foto’s toevoegen (optioneel)', 'label_block' => true ] );
		$this->add_control( 'upload_tekst', [ 'label' => 'Upload: uitleg', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Een foto van de machine of situatie helpt. Tot 5 bestanden, max. 10 MB per stuk.', 'label_block' => true ] );
		$this->add_control( 'knoptekst', [ 'label' => 'Knoptekst', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Verstuur bericht' ] );
		$this->add_control( 'privacy', [ 'label' => 'Tekst naast de knop', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Je gegevens gebruik ik alleen om contact met je op te nemen.', 'label_block' => true ] );
		$this->add_control( 'bevestiging', [ 'label' => 'Bevestiging na verzenden', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Bedankt, ik bel of mail je vandaag nog.', 'label_block' => true ] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_kaart', [
			'label' => 'Contactkaart',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'toon_kaart', [ 'label' => 'Contactkaart tonen', 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ] );
		$this->add_control( 'portret', [ 'label' => 'Portret', 'type' => \Elementor\Controls_Manager::MEDIA, 'description' => 'Leeg laten: het portret uit Bedrijfsgegevens (Weergave > Customizer).', 'condition' => [ 'toon_kaart' => 'yes' ] ] );
		$this->add_control( 'naam', [ 'label' => 'Naam', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Nick Kremer', 'condition' => [ 'toon_kaart' => 'yes' ] ] );
		$this->add_control( 'subtekst', [ 'label' => 'Tekst onder de naam', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Liever bellen? Dat is het snelst.', 'label_block' => true, 'condition' => [ 'toon_kaart' => 'yes' ] ] );
		$this->add_control( 'whatsapp_label', [ 'label' => 'WhatsApp-regel', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'App me via WhatsApp', 'condition' => [ 'toon_kaart' => 'yes' ] ] );
		$this->add_control( 'bereikbaar', [ 'label' => 'Bereikbaarheid', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Bereikbaar ma t/m vr 07.30 – 17.30 uur. Bij spoed ook daarbuiten.', 'rows' => 2, 'condition' => [ 'toon_kaart' => 'yes' ] ] );
		$this->add_control( 'kaart_uitleg', [
			'type'            => \Elementor\Controls_Manager::RAW_HTML,
			'raw'             => 'Telefoon, e-mail en plaats komen uit Weergave > Customizer > NK bedrijfsgegevens.',
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'toon_kaart' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$id     = 'nk-contact-' . $this->get_id();
		$m      = nk_formulier_melding( $id );
		$fouten = $m['fouten'] ?? [];
		$oud    = $m['waarden'] ?? [];
		$klaar  = ( $m['status'] ?? '' ) === 'ok';
		$w      = fn( string $naam ) => (string) ( $oud[ $naam ] ?? '' );

		$veld = function ( string $naam, string $label, string $type, string $placeholder, string $autocomplete, bool $verplicht = false ) use ( $id, $fouten, $w ) {
			$vid = $id . '-' . $naam;
			return sprintf(
				'<div class="nk-veld"><label class="nk-veld__label" for="%1$s">%2$s</label><input class="nk-veld__invoer" type="%3$s" name="%4$s" value="%5$s" placeholder="%6$s" autocomplete="%7$s"%8$s%9$s>%10$s</div>',
				esc_attr( $vid ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $naam ),
				esc_attr( $w( $naam ) ),
				esc_attr( $placeholder ),
				esc_attr( $autocomplete ),
				$verplicht ? ' required' : '',
				nk_veld_attrs( $vid, $fouten, $naam ),
				nk_veld_fout( $vid, $fouten, $naam )
			);
		};
		?>
		<div class="nk-contactblok">
			<form class="nk-contactformulier<?php echo $klaar ? ' is-verstuurd' : ''; ?>" id="<?php echo esc_attr( $id ); ?>" action="<?php echo esc_url( nk_formulier_actie_url( 'contact', $id ) ); ?>" method="post" enctype="multipart/form-data" novalidate data-nk-formulier="contact">
				<?php echo nk_formulier_verborgen( 'contact', $id ); ?>

				<div class="nk-contactformulier__velden">
					<?php if ( $s['titel'] ) : ?><h2 class="nk-contactformulier__titel"><?php echo esc_html( $s['titel'] ); ?></h2><?php endif; ?>
					<?php if ( $s['intro'] ) : ?><p class="nk-contactformulier__intro"><?php echo esc_html( $s['intro'] ); ?></p><?php endif; ?>

					<p class="nk-formulier__melding" role="alert" data-nk-melding<?php echo empty( $fouten['algemeen'] ) ? ' hidden' : ''; ?>><?php echo esc_html( $fouten['algemeen'] ?? '' ); ?></p>

					<div class="nk-velden-rij">
						<?php echo $veld( 'naam', 'Naam', 'text', 'Je voor- en achternaam', 'name', true ); ?>
						<?php echo $veld( 'bedrijf', 'Bedrijf', 'text', 'Naam van je bedrijf', 'organization' ); ?>
					</div>
					<div class="nk-velden-rij">
						<?php echo $veld( 'telefoon', 'Telefoonnummer', 'tel', '06 12 34 56 78', 'tel' ); ?>
						<?php echo $veld( 'email', 'E-mailadres', 'email', 'naam@bedrijf.nl', 'email' ); ?>
					</div>

					<div class="nk-veld">
						<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-onderwerp">Waar gaat het om?</label>
						<div class="nk-veld__keuze">
							<select class="nk-veld__invoer" name="onderwerp"<?php echo nk_veld_attrs( $id . '-onderwerp', $fouten, 'onderwerp' ); ?>>
								<option value="">Kies een dienst of “iets anders”</option>
								<?php foreach ( nk_contact_onderwerpen() as $onderwerp ) : ?>
									<option value="<?php echo esc_attr( $onderwerp ); ?>"<?php selected( $w( 'onderwerp' ), $onderwerp ); ?>><?php echo esc_html( $onderwerp ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php echo nk_icoon( 'chevron-omlaag', 20 ); ?>
						</div>
						<?php echo nk_veld_fout( $id . '-onderwerp', $fouten, 'onderwerp' ); ?>
					</div>

					<div class="nk-veld">
						<label class="nk-veld__label" for="<?php echo esc_attr( $id ); ?>-vraag">Je vraag</label>
						<textarea class="nk-veld__invoer nk-veld__invoer--tekstvak" name="vraag" rows="5" required placeholder="Wat speelt er? Hoe groter de klus, hoe meer je vertelt."<?php echo nk_veld_attrs( $id . '-vraag', $fouten, 'vraag' ); ?>><?php echo esc_textarea( $w( 'vraag' ) ); ?></textarea>
						<?php echo nk_veld_fout( $id . '-vraag', $fouten, 'vraag' ); ?>
					</div>

					<div class="nk-veld">
						<label class="nk-upload nk-upload--vlak">
							<input class="nk-upload__invoer" type="file" name="fotos[]" multiple accept="image/*,application/pdf" data-nk-upload<?php echo nk_veld_attrs( $id . '-fotos', $fouten, 'fotos' ); ?>>
							<?php echo nk_icoon( 'upload', 24 ); ?>
							<span class="nk-upload__tekst">
								<span class="nk-upload__titel" data-nk-upload-naam data-standaard="<?php echo esc_attr( $s['upload_titel'] ); ?>"><?php echo esc_html( $s['upload_titel'] ); ?></span>
								<span class="nk-upload__sub"><?php echo esc_html( $s['upload_tekst'] ); ?></span>
							</span>
						</label>
						<?php echo nk_veld_fout( $id . '-fotos', $fouten, 'fotos' ); ?>
					</div>

					<div class="nk-contactformulier__verzenden">
						<button type="submit" class="nk-btn nk-btn--primair" data-nk-verstuur><?php echo esc_html( $s['knoptekst'] ?: 'Verstuur bericht' ); ?></button>
						<?php if ( $s['privacy'] ) : ?><p class="nk-contactformulier__privacy"><?php echo esc_html( $s['privacy'] ); ?></p><?php endif; ?>
					</div>
				</div>

				<div class="nk-contactformulier__bedankt" data-nk-bedankt tabindex="-1"<?php echo $klaar ? '' : ' hidden'; ?>>
					<span class="nk-aanvraag__vink" aria-hidden="true"><?php echo nk_icoon( 'vink', 32 ); ?></span>
					<p class="nk-contactformulier__titel"><?php echo esc_html( $s['bevestiging'] ); ?></p>
				</div>
			</form>

			<?php if ( $s['toon_kaart'] === 'yes' ) : ?>
				<aside class="nk-contactkaart" aria-label="Contactgegevens">
					<div class="nk-contactkaart__portret"><?php echo nk_portret( '', 'medium_large', $s['portret'] ?? [], (string) $s['naam'] ); ?></div>
					<div>
						<p class="nk-contactkaart__naam"><?php echo esc_html( $s['naam'] ); ?></p>
						<?php if ( $s['subtekst'] ) : ?><p class="nk-contactkaart__sub"><?php echo esc_html( $s['subtekst'] ); ?></p><?php endif; ?>
					</div>
					<ul class="nk-contactkaart__lijst">
						<li><a href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo nk_icoon( 'telefoon', 22 ); ?><span><?php echo esc_html( nk_optie( 'telefoon' ) ); ?></span></a></li>
						<?php if ( nk_optie( 'whatsapp' ) && $s['whatsapp_label'] ) : ?>
							<li><a href="<?php echo esc_url( nk_whatsapp_href( nk_globaal_optie( 'whatsapp_tekst' ) ) ); ?>" target="_blank" rel="noopener"><?php echo nk_icoon( 'whatsapp', 22 ); ?><span><?php echo esc_html( $s['whatsapp_label'] ); ?></span></a></li>
						<?php endif; ?>
						<li><a href="mailto:<?php echo esc_attr( antispambot( nk_optie( 'email' ) ) ); ?>"><?php echo nk_icoon( 'mail', 22 ); ?><span><?php echo esc_html( antispambot( nk_optie( 'email' ) ) ); ?></span></a></li>
						<li><?php echo nk_icoon( 'locatie', 22 ); ?><span><?php echo esc_html( nk_optie( 'plaats' ) ); ?></span></li>
					</ul>
					<?php if ( $s['bereikbaar'] ) : ?><p class="nk-contactkaart__bereikbaar"><?php echo esc_html( $s['bereikbaar'] ); ?></p><?php endif; ?>
				</aside>
			<?php endif; ?>
		</div>
		<?php
	}
}
