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

		$handmatig = [ 'projectbron' => 'handmatig' ];
		$cms       = [ 'projectbron' => 'cms' ];

		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'projectbron', [
			'label'       => 'Case',
			'type'        => $cm::SELECT,
			'default'     => 'cms',
			'options'     => [ 'cms' => 'Uitgelicht project uit het CMS', 'handmatig' => 'Handmatig in dit blok' ],
			'description' => 'Uit het CMS: het project met "Uitgelicht" (menu Projecten). Titel, tekst, foto\'s, resultaten en quote komen dan van het project.',
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Uitgelichte case',
		] );
		$this->add_control( 'titel', [
			'condition' => $handmatig,
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Pompfundatie vervangen in twee dagen',
		] );
		$this->add_control( 'intro', [
			'condition' => $handmatig,
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Een versleten pompfundatie bij een voedingsmiddelenproducent in Emmen, vervangen en opnieuw uitgelijnd tijdens de geplande stop. Sleep de schuif om te vergelijken.',
		] );
		$this->add_control( 'intro_extra', [
			'label'     => 'Zin na de omschrijving',
			'type'      => $cm::TEXT,
			'default'   => 'Sleep de schuif om te vergelijken.',
			'condition' => $cms,
		] );
		$this->add_control( 'project_link_tekst', [
			'label'       => 'Link naar de projectpagina',
			'type'        => $cm::TEXT,
			'default'     => 'Lees het hele project',
			'description' => 'Leeg laten: geen link.',
			'condition'   => $cms,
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
			'condition' => $handmatig,
			'label'       => 'Foto voor',
			'type'        => $cm::MEDIA,
			'description' => 'Situatie bij aankomst. Gebruik twee foto\'s vanaf hetzelfde standpunt, liggend 2:1.',
		] );
		$this->add_control( 'voor_alt', [
			'condition' => $handmatig,
			'label'   => 'Alt-tekst voor',
			'type'    => $cm::TEXT,
			'default' => 'Versleten pompfundatie bij aankomst',
		] );
		$this->add_control( 'na', [
			'condition' => $handmatig,
			'label'       => 'Foto na',
			'type'        => $cm::MEDIA,
			'description' => 'Zelfde standpunt, na de klus.',
		] );
		$this->add_control( 'na_alt', [
			'condition' => $handmatig,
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
			'condition' => $handmatig,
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
			'condition' => $handmatig,
			'label'     => 'Quote',
			'type'      => $cm::TEXTAREA,
			'default'   => '“Nick had het binnen de stop klaar, zonder gedoe. Precies wat je wilt.”',
			'separator' => 'before',
		] );
		$this->add_control( 'bron', [
			'condition' => $handmatig,
			'label'   => 'Bron van de quote',
			'type'    => $cm::TEXT,
			'default' => 'Technisch manager, voedingsmiddelenproducent in Emmen',
		] );
		$this->add_control( 'meta', [
			'condition' => $handmatig,
			'label'   => 'Projectgegevens',
			'type'    => $cm::TEXT,
			'default' => 'Klant: voedingsmiddelenindustrie, Emmen  ·  Werk: allround mechanisch werk  ·  Jaar: 2026  ·  Duur: 2 dagen',
		] );
		$this->end_controls_section();
	}

	// De case in de vorm van nk_project(): het uitgelichte project of de handmatige invoer.
	private function gegevens( array $s ): ?array {
		if ( ( $s['projectbron'] ?? 'cms' ) !== 'handmatig' ) {
			$p = nk_project_uitgelicht();
			if ( $p && ( $s['intro_extra'] ?? '' ) !== '' && $p['voor'] && $p['na'] ) {
				$p['intro'] = trim( $p['intro'] . ' ' . $s['intro_extra'] );
			}
			return $p;
		}
		return nk_project_normaliseer( [
			'titel'      => (string) $s['titel'],
			'intro'      => (string) $s['intro'],
			'voor'       => $s['voor'] ?? [],
			'na'         => $s['na'] ?? [],
			'voor_alt'   => (string) $s['voor_alt'],
			'na_alt'     => (string) $s['na_alt'],
			'cijfers'    => (array) ( $s['cijfers'] ?? [] ),
			'quote'      => (string) $s['quote'],
			'quote_bron' => (string) $s['bron'],
			'case_meta'  => (string) $s['meta'],
		] );
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		$c = $this->gegevens( $s );
		if ( ! $c ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="nk-klein">Nog geen uitgelicht project. Vink bij een project in het menu Projecten "Uitgelicht" aan.</p>';
			}
			return;
		}
		$label_voor = (string) $s['label_voor'];
		$label_na   = (string) $s['label_na'];
		$project    = ( $s['projectbron'] ?? 'cms' ) !== 'handmatig' && ( $s['project_link_tekst'] ?? '' ) !== '' ? $c['url'] : '';
		?>
		<div class="nk-case">
			<div class="nk-case__kopregel">
				<?php echo nk_sectiekop( (string) $s['label'], $c['titel'], $c['intro'] ); ?>
				<?php if ( $s['link_tekst'] !== '' && ! empty( $s['link']['url'] ) ) : ?>
					<a class="nk-pijllink"<?php echo nk_link_attrs( $s['link'] ); ?>><span><?php echo esc_html( $s['link_tekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?></a>
				<?php endif; ?>
			</div>

			<?php
			echo nk_project_voorna( $c, $label_voor, $label_na ); // phpcs:ignore
			echo nk_project_resultaat( $c ); // phpcs:ignore
			?>

			<?php if ( $c['case_meta'] !== '' || $project !== '' ) : ?>
				<div class="nk-case__voet">
					<?php if ( $c['case_meta'] !== '' ) : ?>
						<p class="nk-case__meta"><?php echo esc_html( $c['case_meta'] ); ?></p>
					<?php endif; ?>
					<?php if ( $project !== '' ) : ?>
						<a class="nk-pijllink" href="<?php echo esc_url( $project ); ?>"><span><?php echo esc_html( (string) $s['project_link_tekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
