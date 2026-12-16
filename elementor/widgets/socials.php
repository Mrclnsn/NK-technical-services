<?php
/**
 * Socials: kop, tekst en social-knoppen naast een feed met foto's en staande video's
 * (component "Blok / Socials"). Video's spelen stil af bij hover of focus.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Socials extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_socials'; }
	public function get_title()      { return 'NK Socials'; }
	public function get_icon()       { return 'eicon-social-icons'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-socials' ]; }
	public function get_script_depends(): array { return [ 'nk-socials' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Volg het werk',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Op de vloer en op zee',
		] );
		$this->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => 'Korte filmpjes en foto’s van lopende klussen, onderhoudsstops en laswerk. Zo zie je hoe ik werk.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_kanalen', [
			'label' => 'Social-knoppen',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		foreach ( [ 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'facebook' => 'Facebook' ] as $kanaal => $naam ) {
			$this->add_control( "{$kanaal}_url", [
				'label'       => "{$naam}-URL",
				'type'        => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '',
				'placeholder' => 'Leeg = URL uit de bedrijfsgegevens',
				'description' => $kanaal === 'linkedin' ? 'Leeg laten om de URL uit Weergave > Customizer > NK bedrijfsgegevens te gebruiken. Zonder URL wordt de knop niet getoond.' : '',
			] );
		}
		$this->add_control( 'whatsapp', [
			'label'        => 'WhatsApp-knop tonen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_feed', [
			'label' => 'Feed',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$tegel = new \Elementor\Repeater();
		$tegel->add_control( 'type', [
			'label'   => 'Type',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'foto',
			'options' => [
				'foto'  => 'Foto',
				'video' => 'Video (reel)',
			],
		] );
		$tegel->add_control( 'beeld', [
			'label'       => 'Foto (bij video: voorbeeldbeeld)',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
		] );
		$tegel->add_control( 'video', [
			'label'      => 'Videobestand (mp4)',
			'type'       => \Elementor\Controls_Manager::MEDIA,
			'media_types' => [ 'video' ],
			'default'    => [ 'url' => '' ],
			'condition'  => [ 'type' => 'video' ],
		] );
		$tegel->add_control( 'omschrijving', [
			'label'       => 'Omschrijving (alt-tekst)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => '',
		] );
		$tegel->add_control( 'link', [
			'label'       => 'Link naar de post',
			'type'        => \Elementor\Controls_Manager::URL,
			'default'     => [ 'url' => '' ],
			'placeholder' => 'https://www.instagram.com/...',
		] );
		$this->add_control( 'feed', [
			'label'       => 'Tegels',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $tegel->get_controls(),
			'title_field' => '{{{ omschrijving }}}',
			'default'     => [
				[ 'type' => 'video', 'omschrijving' => 'Reel: PE-lassen in de werkplaats' ],
				[ 'type' => 'foto', 'omschrijving' => 'Foto: onderhoudsstop' ],
				[ 'type' => 'video', 'omschrijving' => 'Reel: op weg naar het windpark' ],
				[ 'type' => 'foto', 'omschrijving' => 'Foto: voor en na' ],
			],
		] );
		$this->end_controls_section();
	}

	// Social-knoppen: eigen URL of de URL uit de bedrijfsgegevens.
	private function kanalen( array $s ): array {
		$lijst = [];
		foreach ( [ 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'facebook' => 'Facebook' ] as $kanaal => $naam ) {
			$url = trim( (string) ( $s[ "{$kanaal}_url" ] ?? '' ) );
			if ( $url === '' ) {
				$url = nk_optie( $kanaal );
			}
			if ( $url !== '' ) {
				$lijst[] = [ $kanaal, $naam, $url ];
			}
		}
		if ( ( $s['whatsapp'] ?? '' ) === 'yes' && nk_optie( 'whatsapp' ) !== '' ) {
			$lijst[] = [ 'whatsapp', 'WhatsApp', nk_whatsapp_href() ];
		}
		return $lijst;
	}

	private function tegel( array $t ): string {
		$video   = ( $t['type'] ?? 'foto' ) === 'video';
		$alt     = (string) ( $t['omschrijving'] ?? '' );
		$beeld   = $t['beeld'] ?? [];
		$heeft   = ! empty( $beeld['id'] ) || ( ! empty( $beeld['url'] ) && ! str_contains( (string) $beeld['url'], 'placeholder.png' ) );
		$bestand = $video ? (string) ( $t['video']['url'] ?? '' ) : '';
		$attrs   = nk_link_attrs( $t['link'] ?? [] );
		$tag     = $attrs !== '' ? 'a' : 'div';
		$klasse  = 'nk-socials__tegel nk-socials__tegel--' . ( $video ? 'video' : 'foto' );

		$binnen = '';
		if ( $bestand !== '' ) {
			$poster  = $heeft ? (string) ( wp_get_attachment_image_url( (int) ( $beeld['id'] ?? 0 ), 'large' ) ?: ( $beeld['url'] ?? '' ) ) : '';
			$binnen .= sprintf(
				'<video class="nk-socials__video" src="%s"%s muted loop playsinline preload="metadata" aria-hidden="true"></video>',
				esc_url( $bestand ),
				$poster !== '' ? ' poster="' . esc_url( $poster ) . '"' : ''
			);
		} elseif ( $heeft || ! $video ) {
			$binnen .= nk_beeld( $beeld, 'medium_large', '', $alt );
		}
		if ( $video ) {
			$binnen .= '<span class="nk-socials__play" aria-hidden="true">' . nk_icoon( 'play', 24 ) . '</span>';
		}
		// Omschrijving voor schermlezers als er geen <img> met alt-tekst staat.
		$label = ( $alt !== '' && ! ( $heeft && $bestand === '' ) ) ? '<span class="nk-sr-only">' . esc_html( $alt ) . '</span>' : '';

		return sprintf( '<li><%1$s%2$s class="%3$s"%5$s>%4$s</%1$s></li>', $tag, $attrs, esc_attr( $klasse ), $binnen . $label, $bestand !== '' ? ' data-nk-video' : '' );
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$kanalen = $this->kanalen( $s );
		$feed    = (array) ( $s['feed'] ?? [] );
		?>
		<div class="nk-socials">
			<div class="nk-socials__tekst">
				<?php echo nk_sectiekop( (string) ( $s['label'] ?? '' ), (string) ( $s['titel'] ?? '' ) ); // phpcs:ignore ?>
				<?php if ( ! empty( $s['tekst'] ) ) : ?>
					<p class="nk-socials__intro"><?php echo esc_html( $s['tekst'] ); ?></p>
				<?php endif; ?>
				<?php if ( $kanalen ) : ?>
					<ul class="nk-socials__kanalen">
						<?php foreach ( $kanalen as [ $kanaal, $naam, $url ] ) : ?>
							<li>
								<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $naam . ' (opent in nieuw venster)' ); ?>">
									<?php echo nk_icoon( $kanaal, 20 ); // phpcs:ignore ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<?php if ( $feed ) : ?>
				<ul class="nk-socials__feed" data-nk-socials>
					<?php
					foreach ( $feed as $t ) {
						echo $this->tegel( (array) $t ); // phpcs:ignore -- ge-escaped in tegel().
					}
					?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
