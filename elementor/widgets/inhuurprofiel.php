<?php
/**
 * Inhuurprofiel en contact: twee omlijnde kaarten met icoon, kop, tekst en een knop of tekstlink.
 * Figma: 99:680, mobiel 101:1011. Hoort in een container met de klasse "nk-sectie".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Inhuurprofiel extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_inhuurprofiel'; }
	public function get_title()      { return 'NK Inhuurprofiel'; }
	public function get_icon()       { return 'eicon-download-button'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-inhuurprofiel' ]; }

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'sectie_kaarten', [
			'label' => 'Kaarten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'icoon', [
			'label'   => 'Icoon',
			'type'    => $cm::SELECT,
			'default' => 'download',
			'options' => [
				'download'    => 'Download',
				'plus'        => 'Plus',
				'certificaat' => 'Certificaat',
				'telefoon'    => 'Telefoon',
				'mail'        => 'Mail',
				'onshore'     => 'Onshore',
				'offshore'    => 'Offshore',
			],
		] );
		$rep->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Titel',
		] );
		$rep->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXTAREA,
			'default' => '',
		] );
		$rep->add_control( 'cta_tekst', [
			'label'   => 'Knop of link: tekst',
			'type'    => $cm::TEXT,
			'default' => 'Lees meer',
		] );
		$rep->add_control( 'cta_link', [
			'label'       => 'Knop of link: adres',
			'type'        => $cm::URL,
			'description' => 'Voor de pdf: upload het bestand bij Media en plak de URL hier.',
		] );
		$rep->add_control( 'cta_stijl', [
			'label'   => 'Weergave',
			'type'    => $cm::SELECT,
			'default' => 'knop',
			'options' => [
				'knop'      => 'Knop (rand)',
				'tekstlink' => 'Tekstlink met pijl',
			],
		] );
		$rep->add_control( 'cta_download', [
			'label'        => 'Bestand downloaden in plaats van openen',
			'type'         => $cm::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		] );

		$this->add_control( 'kaarten', [
			'label'       => 'Kaarten',
			'type'        => $cm::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ titel }}}',
			'default'     => [
				[
					'icoon'        => 'download',
					'titel'        => 'Inhuurprofiel voor inkoop en HSE',
					'tekst'        => 'Cv, certificaten met geldigheidsdata, VCA, GWO, NTA 8776 en verzekeringen in één pdf. Handig voor je leveranciersdossier of het bureau dat je inschakelt.',
					'cta_tekst'    => 'Download pdf · 1,2 MB',
					'cta_link'     => [ 'url' => '#' ],
					'cta_stijl'    => 'knop',
					'cta_download' => 'yes',
				],
				[
					'icoon'     => 'plus',
					'titel'     => 'Staat jouw klus er niet tussen?',
					'tekst'     => 'Ik help bij veel meer dan wat hier staat. Vertel wat er speelt, dan kijk ik wat ik kan doen. En lukt het niet alleen, dan regel ik het met vaste partners. Jij houdt één aanspreekpunt.',
					'cta_tekst' => 'Neem contact op',
					'cta_link'  => [ 'url' => nk_pagina_url( 'contact' ) ],
					'cta_stijl' => 'tekstlink',
				],
			],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		if ( empty( $s['kaarten'] ) ) {
			return;
		}
		?>
		<ul class="nk-inhuur">
			<?php foreach ( $s['kaarten'] as $k ) : ?>
				<li class="nk-inhuur__kaart">
					<span class="nk-inhuur__icoon" aria-hidden="true"><?php echo nk_icoon( (string) $k['icoon'], 32 ); ?></span>
					<h2 class="nk-inhuur__titel"><?php echo esc_html( $k['titel'] ); ?></h2>
					<?php if ( $k['tekst'] !== '' ) : ?>
						<p class="nk-inhuur__tekst"><?php echo esc_html( $k['tekst'] ); ?></p>
					<?php endif; ?>
					<?php
					if ( $k['cta_tekst'] !== '' && ! empty( $k['cta_link']['url'] ) ) {
						$attrs = $k['cta_download'] === 'yes' ? ' download' : '';
						if ( $k['cta_stijl'] === 'tekstlink' ) {
							echo '<a class="nk-pijllink"' . nk_link_attrs( $k['cta_link'] ) . $attrs . '><span>' . esc_html( $k['cta_tekst'] ) . '</span>' . nk_icoon( 'pijl', 20 ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
						} else {
							echo '<a class="nk-btn nk-btn--secundair"' . nk_link_attrs( $k['cta_link'] ) . $attrs . '><span>' . esc_html( $k['cta_tekst'] ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
						}
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
