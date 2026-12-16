<?php
/**
 * Uitgelichte case: kop, werkende voor/na-slider, resultaatcijfers met teller, quote en projectgegevens.
 * Figma: 98:269, mobiel 101:586, componenten Voor/na slider (40:643) en Resultaatcijfer (97:577).
 * Hoort in een container met de klassen "nk-sectie nk-sectie--alt".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Uitgelichte_Case extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_uitgelichte_case'; }
	public function get_title()      { return 'NK Uitgelichte case'; }
	public function get_icon()       { return 'eicon-image-before-after'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-uitgelichte-case' ]; }
	public function get_script_depends(): array { return [ 'nk-uitgelichte-case' ]; }

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Uitgelichte case',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Pompfundatie vervangen in twee dagen',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Een versleten pompfundatie bij een voedingsmiddelenproducent in Emmen, vervangen en opnieuw uitgelijnd tijdens de geplande stop. Sleep de schuif om te vergelijken.',
		] );
		$this->add_control( 'link_tekst', [
			'label'   => 'Linktekst',
			'type'    => $cm::TEXT,
			'default' => 'Alle projecten',
		] );
		$this->add_control( 'link', [
			'label'   => 'Link',
			'type'    => $cm::URL,
			'default' => [ 'url' => nk_pagina_url( 'projecten' ) ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_slider', [
			'label' => 'Voor/na',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'voor', [
			'label'       => 'Foto voor',
			'type'        => $cm::MEDIA,
			'description' => 'Situatie bij aankomst. Gebruik twee foto\'s vanaf hetzelfde standpunt, liggend 2:1.',
		] );
		$this->add_control( 'voor_alt', [
			'label'   => 'Alt-tekst voor',
			'type'    => $cm::TEXT,
			'default' => 'Versleten pompfundatie bij aankomst',
		] );
		$this->add_control( 'na', [
			'label'       => 'Foto na',
			'type'        => $cm::MEDIA,
			'description' => 'Zelfde standpunt, na de klus.',
		] );
		$this->add_control( 'na_alt', [
			'label'   => 'Alt-tekst na',
			'type'    => $cm::TEXT,
			'default' => 'Nieuwe pompfundatie, opnieuw uitgelijnd',
		] );
		$this->add_control( 'label_voor', [
			'label'   => 'Label voor',
			'type'    => $cm::TEXT,
			'default' => 'Voor',
		] );
		$this->add_control( 'label_na', [
			'label'   => 'Label na',
			'type'    => $cm::TEXT,
			'default' => 'Na',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_resultaat', [
			'label' => 'Resultaat',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'cijfer', [
			'label'       => 'Cijfer',
			'type'        => $cm::TEXT,
			'default'     => '1 dag',
			'description' => 'Het getal aan het begin loopt op bij het in beeld komen.',
		] );
		$rep->add_control( 'label', [
			'label'   => 'Omschrijving',
			'type'    => $cm::TEXT,
			'default' => 'eerder klaar dan gepland',
		] );
		$this->add_control( 'cijfers', [
			'label'       => 'Resultaatcijfers',
			'type'        => $cm::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ cijfer }}}',
			'default'     => [
				[ 'cijfer' => '2 dagen', 'label' => 'binnen de geplande stop' ],
				[ 'cijfer' => '0', 'label' => 'incidenten of nawerk' ],
				[ 'cijfer' => '0,05 mm', 'label' => 'uitlijning binnen tolerantie' ],
			],
		] );
		$this->add_control( 'quote', [
			'label'     => 'Quote',
			'type'      => $cm::TEXTAREA,
			'default'   => '“Nick had het binnen de stop klaar, zonder gedoe. Precies wat je wilt.”',
			'separator' => 'before',
		] );
		$this->add_control( 'bron', [
			'label'   => 'Bron van de quote',
			'type'    => $cm::TEXT,
			'default' => 'Technisch manager, voedingsmiddelenproducent in Emmen',
		] );
		$this->add_control( 'meta', [
			'label'   => 'Projectgegevens',
			'type'    => $cm::TEXT,
			'default' => 'Klant: voedingsmiddelenindustrie, Emmen  ·  Werk: allround mechanisch werk  ·  Jaar: 2026  ·  Duur: 2 dagen',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		?>
		<div class="nk-case">
			<div class="nk-case__kopregel">
				<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], (string) $s['intro'] ); ?>
				<?php if ( $s['link_tekst'] !== '' && ! empty( $s['link']['url'] ) ) : ?>
					<a class="nk-pijllink"<?php echo nk_link_attrs( $s['link'] ); ?>><span><?php echo esc_html( $s['link_tekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?></a>
				<?php endif; ?>
			</div>

			<div class="nk-voorna" data-nk-voorna style="--nk-positie: 50%;">
				<div class="nk-voorna__laag nk-voorna__laag--na">
					<?php echo nk_beeld( $s['na'], 'full', '', (string) $s['na_alt'] ); ?>
				</div>
				<div class="nk-voorna__laag nk-voorna__laag--voor">
					<?php echo nk_beeld( $s['voor'], 'full', '', (string) $s['voor_alt'] ); ?>
				</div>
				<?php if ( $s['label_voor'] !== '' ) : ?>
					<span class="nk-voorna__label nk-voorna__label--voor" aria-hidden="true"><?php echo esc_html( $s['label_voor'] ); ?></span>
				<?php endif; ?>
				<?php if ( $s['label_na'] !== '' ) : ?>
					<span class="nk-voorna__label nk-voorna__label--na" aria-hidden="true"><?php echo esc_html( $s['label_na'] ); ?></span>
				<?php endif; ?>
				<span class="nk-voorna__lijn" aria-hidden="true"></span>
				<span class="nk-voorna__greep" role="slider" tabindex="0"
					aria-label="<?php echo esc_attr( sprintf( 'Vergelijk %s en %s', strtolower( $s['label_voor'] ?: 'voor' ), strtolower( $s['label_na'] ?: 'na' ) ) ); ?>"
					aria-orientation="horizontal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50"
					aria-valuetext="<?php echo esc_attr( '50 procent ' . strtolower( $s['label_voor'] ?: 'voor' ) ); ?>"
					data-label-voor="<?php echo esc_attr( strtolower( $s['label_voor'] ?: 'voor' ) ); ?>">
					<?php echo nk_icoon( 'schuif', 24 ); ?>
				</span>
			</div>

			<?php if ( ! empty( $s['cijfers'] ) || $s['quote'] !== '' ) : ?>
				<div class="nk-case__resultaat">
					<?php foreach ( $s['cijfers'] as $c ) : ?>
						<?php if ( $c['cijfer'] === '' ) continue; ?>
						<div class="nk-resultaat">
							<span class="nk-resultaat__accent" aria-hidden="true"></span>
							<p class="nk-resultaat__cijfer" data-nk-teller><?php echo esc_html( $c['cijfer'] ); ?></p>
							<?php if ( $c['label'] !== '' ) : ?>
								<p class="nk-resultaat__label"><?php echo esc_html( $c['label'] ); ?></p>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<?php if ( $s['quote'] !== '' ) : ?>
						<figure class="nk-case__quote">
							<blockquote><p><?php echo esc_html( $s['quote'] ); ?></p></blockquote>
							<?php if ( $s['bron'] !== '' ) : ?>
								<figcaption><?php echo esc_html( $s['bron'] ); ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $s['meta'] !== '' ) : ?>
				<p class="nk-case__meta"><?php echo esc_html( $s['meta'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
