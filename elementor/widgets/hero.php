<?php
/**
 * Hero van de homepage: video-achtergrond, kop, belknoppen, bewijspunten en een videoknop.
 * Figma: Hero · Video (98:71), mobiel 101:431, component Blok / Hero home (41:563).
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Hero extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_hero'; }
	public function get_title()      { return 'NK Hero'; }
	public function get_icon()       { return 'eicon-header'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-hero' ]; }
	public function get_script_depends(): array { return [ 'nk-hero' ]; }

	protected function register_controls(): void {
		$cm = \Elementor\Controls_Manager::class;

		// Achtergrond
		$this->start_controls_section( 'sectie_achtergrond', [
			'label' => 'Achtergrond',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'video', [
			'label'       => 'Achtergrondvideo (mp4, zonder geluid)',
			'type'        => $cm::MEDIA,
			'media_types' => [ 'video' ],
			'description' => 'Korte loop van Nick op locatie. Speelt automatisch zonder geluid, alleen op grotere schermen en niet bij "minder beweging".',
		] );
		$this->add_control( 'poster', [
			'label'       => 'Posterbeeld',
			'type'        => $cm::MEDIA,
			'description' => 'Wordt getoond zolang de video laadt, op mobiel en als er geen video is.',
		] );
		$this->end_controls_section();

		// Inhoud
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Inhoud',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'status', [
			'label'   => 'Beschikbaarheid',
			'type'    => $cm::SELECT,
			'default' => 'uit', // Op verzoek van de klant standaard niet tonen.
			'options' => [
				'beschikbaar' => 'Beschikbaar (groen)',
				'beperkt'     => 'Beperkt (oranje)',
				'vol'         => 'Volgeboekt (rood)',
				'uit'         => 'Niet tonen',
			],
		] );
		$this->add_control( 'status_tekst', [
			'label'     => 'Tekst beschikbaarheid',
			'type'      => $cm::TEXT,
			'default'   => 'Beschikbaar · deze week nog ruimte',
			'condition' => [ 'status!' => 'uit' ],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Onshore · Offshore · Westerbork',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXTAREA,
			'rows'    => 2,
			'default' => 'Jouw partner in techniek.',
		] );
		$this->add_control( 'ondertitel', [
			'label'   => 'Ondertitel',
			'type'    => $cm::TEXT,
			'default' => 'Persoonlijk geregeld.',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Ik ben Nick. Voorman, coördinator en monteur, aan land en op zee. Van een losse reparatie tot de leiding over een complete onderhoudsstop.',
		] );
		$this->end_controls_section();

		// Knoppen
		$this->start_controls_section( 'sectie_knoppen', [
			'label' => 'Knoppen',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$acties = [
			'telefoon'  => 'Bellen (telefoonnummer uit Customizer)',
			'whatsapp'  => 'WhatsApp',
			'aanvraag'  => 'Aanvraagpaneel openen',
			'link'      => 'Eigen link',
		];
		foreach ( [ 1 => [ 'Bel Nick: {telefoon}', 'telefoon', 'Primaire knop (rood)' ], 2 => [ 'Storing? App direct', 'whatsapp', 'Tweede knop (rand)' ] ] as $nr => [ $tekst, $actie, $kop ] ) {
			$this->add_control( "knop{$nr}_kop", [
				'label'     => $kop,
				'type'      => $cm::HEADING,
				'separator' => $nr > 1 ? 'before' : 'none',
			] );
			$this->add_control( "knop{$nr}_tekst", [
				'label'       => 'Tekst',
				'type'        => $cm::TEXT,
				'default'     => $tekst,
				'description' => '{telefoon} wordt vervangen door het nummer uit de Customizer.',
			] );
			$this->add_control( "knop{$nr}_actie", [
				'label'   => 'Actie',
				'type'    => $cm::SELECT,
				'default' => $actie,
				'options' => $acties,
			] );
			$this->add_control( "knop{$nr}_whatsapp", [
				'label'     => 'Vooraf ingevuld bericht',
				'type'      => $cm::TEXT,
				'default'   => 'Hoi Nick, er staat iets stil.',
				'condition' => [ "knop{$nr}_actie" => 'whatsapp' ],
			] );
			$this->add_control( "knop{$nr}_link", [
				'label'     => 'Link',
				'type'      => $cm::URL,
				'condition' => [ "knop{$nr}_actie" => 'link' ],
			] );
		}
		$this->end_controls_section();

		// Bewijspunten
		$this->start_controls_section( 'sectie_bewijs', [
			'label' => 'Bewijspunten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'tekst', [
			'label'   => 'Tekst',
			'type'    => $cm::TEXT,
			'default' => 'Bewijspunt',
		] );
		$this->add_control( 'bewijs', [
			'label'       => 'Punten',
			'type'        => $cm::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ tekst }}}',
			'default'     => [
				[ 'tekst' => 'VCA-VOL en GWO' ],
				[ 'tekst' => 'PE-lassen NTA 8776' ],
				[ 'tekst' => 'On- en offshore' ],
			],
		] );
		$this->end_controls_section();

		// Videoknop
		$this->start_controls_section( 'sectie_film', [
			'label' => 'Video',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'film_tonen', [
			'label'        => 'Video tonen',
			'description'  => 'Vult de rechterkant van de hero, speelt herhalend en start vanzelf zonder geluid.',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		$this->add_control( 'film_titel', [
			'label'     => 'Titel',
			'type'      => $cm::TEXT,
			'default'   => 'Een dag met Nick, offshore',
			'condition' => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_meta', [
			'label'     => 'Onderregel',
			'type'      => $cm::TEXT,
			'default'   => 'Video · 0:45 · met ondertiteling',
			'condition' => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_bron', [
			'label'     => 'Bron',
			'type'      => $cm::SELECT,
			'default'   => 'bestand',
			'options'   => [
				'url'     => 'YouTube of Vimeo',
				'bestand' => 'Videobestand (mediabibliotheek)',
			],
			'condition' => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_link', [
			'label'       => 'YouTube- of Vimeo-link',
			'type'        => $cm::TEXT,
			'label_block' => true,
			'default'     => '',
			'placeholder' => 'https://www.youtube.com/watch?v=...',
			'description' => 'Ondertitels zet je aan in YouTube of Vimeo zelf.',
			'condition'   => [ 'film_tonen' => 'yes', 'film_bron' => 'url' ],
		] );
		$this->add_control( 'film', [
			'label'       => 'Video',
			'type'        => $cm::MEDIA,
			'media_types' => [ 'video' ],
			'condition'   => [ 'film_tonen' => 'yes', 'film_bron' => 'bestand' ],
		] );
		$this->add_control( 'film_doorlopend', [
			'label'        => 'Video achter de tekst laten doorlopen',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Op brede schermen vult deze video de hele hero: rechts helder, links donker achter de tekst. De achtergrondvideo hierboven wordt dan niet gebruikt.',
			'condition'    => [ 'film_tonen' => 'yes', 'film_bron' => 'bestand' ],
		] );
		$this->add_control( 'film_mobiel', [
			'label'       => 'Video voor mobiel (optioneel)',
			'type'        => $cm::MEDIA,
			'media_types' => [ 'video' ],
			'description' => 'Lichtere versie voor telefoons, bijvoorbeeld 720p en zo kort mogelijk. Zelfde beeld als de gewone video. Leeg laten: telefoons krijgen de gewone video.',
			'condition'   => [ 'film_tonen' => 'yes', 'film_bron' => 'bestand' ],
		] );
		$this->add_control( 'film_ondertitels', [
			'label'       => 'Ondertitels (.vtt)',
			'type'        => $cm::URL,
			'options'     => false,
			'description' => 'Link naar een WebVTT-bestand met Nederlandse ondertitels.',
			'condition'   => [ 'film_tonen' => 'yes', 'film_bron' => 'bestand' ],
		] );
		$this->add_control( 'film_kader_kop', [
			'label'     => 'Uitsnede',
			'type'      => $cm::HEADING,
			'separator' => 'before',
			'condition' => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_x', [
			'label'       => 'Links / rechts (%)',
			'type'        => $cm::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100, 'step' => 1 ] ],
			'default'     => [ 'unit' => '%', 'size' => 50 ],
			'description' => '0 toont de linkerkant van de video, 100 de rechterkant.',
			'condition'   => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_y', [
			'label'       => 'Boven / onder (%)',
			'type'        => $cm::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 100, 'step' => 1 ] ],
			'default'     => [ 'unit' => '%', 'size' => 50 ],
			'description' => '0 toont de bovenkant, 100 de onderkant. Werkt alleen als de video hoger is dan het vlak: zoom dan iets in.',
			'condition'   => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_zoom', [
			'label'       => 'Inzoomen (%)',
			'type'        => $cm::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 100, 'max' => 200, 'step' => 5 ] ],
			'default'     => [ 'unit' => '%', 'size' => 100 ],
			'description' => '100 is de hele hoogte of breedte; hoger geeft ruimte om te verschuiven.',
			'condition'   => [ 'film_tonen' => 'yes' ],
		] );

		// Eigen uitsnede voor telefoons (tot 768px). Leeg = zelfde als hierboven.
		$this->add_control( 'film_kader_mobiel_kop', [
			'label'       => 'Uitsnede op mobiel',
			'type'        => $cm::HEADING,
			'separator'   => 'before',
			'condition'   => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_kader_mobiel_uitleg', [
			'type'            => $cm::RAW_HTML,
			'raw'             => 'Alleen voor telefoons. Leeg laten: zelfde uitsnede als hierboven. Bekijk het in Elementor met de telefoonweergave onderaan het paneel.',
			'content_classes' => 'elementor-descriptor',
			'condition'       => [ 'film_tonen' => 'yes' ],
		] );
		foreach ( [
			'x'    => [ 'Links / rechts (%)', 0, 100, 1 ],
			'y'    => [ 'Boven / onder (%)', 0, 100, 1 ],
			'zoom' => [ 'Inzoomen (%)', 100, 200, 5 ],
		] as $as => [ $label, $min, $max, $stap ] ) {
			$this->add_control( "film_{$as}_mobiel", [
				'label'      => $label,
				'type'       => $cm::SLIDER,
				'size_units' => [ '%' ],
				'range'      => [ '%' => [ 'min' => $min, 'max' => $max, 'step' => $stap ] ],
				'default'    => [ 'unit' => '%', 'size' => '' ],
				'condition'  => [ 'film_tonen' => 'yes' ],
			] );
		}
		$this->end_controls_section();

		// Scrollhint onderaan de hero
		$this->start_controls_section( 'sectie_scroll', [
			'label' => 'Scrollhint',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'scroll_tonen', [
			'label'        => 'Scrollhint tonen',
			'description'  => 'Knop onderaan de hero die uitnodigt om verder te scrollen. Niet op mobiel.',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );
		$this->add_control( 'scroll_tekst', [
			'label'     => 'Tekst',
			'type'      => $cm::TEXT,
			'default'   => 'Scroll verder',
			'condition' => [ 'scroll_tonen' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	// Knop als HTML, afhankelijk van de gekozen actie.
	private function knop( array $s, int $nr, string $type ): string {
		$tekst = str_replace( '{telefoon}', nk_optie( 'telefoon' ), (string) $s[ "knop{$nr}_tekst" ] );
		if ( $tekst === '' ) {
			return '';
		}
		switch ( $s[ "knop{$nr}_actie" ] ) {
			case 'telefoon':
				return nk_knop( $tekst, nk_tel_href(), $type );
			case 'whatsapp':
				return nk_knop( $tekst, nk_whatsapp_href( (string) $s[ "knop{$nr}_whatsapp" ] ), $type, [
					'attrs' => [ 'target' => '_blank', 'rel' => 'noopener' ],
				] );
			case 'aanvraag':
				return nk_knop( $tekst, '', $type, [ 'attrs' => [ 'data-nk-aanvraag' => '' ] ] );
			default:
				$link = $s[ "knop{$nr}_link" ] ?? [];
				if ( empty( $link['url'] ) ) {
					return '';
				}
				$attrs = [];
				if ( ! empty( $link['is_external'] ) ) {
					$attrs['target'] = '_blank';
					$attrs['rel']    = 'noopener';
				}
				return nk_knop( $tekst, $link['url'], $type, [ 'attrs' => $attrs ] );
		}
	}

	protected function render(): void {
		$s         = $this->get_settings_for_display();
		$video_url = (string) ( $s['video']['url'] ?? '' );
		$poster    = (string) ( $s['poster']['url'] ?? '' );
		if ( str_contains( $poster, 'placeholder.png' ) ) {
			$poster = '';
		}
		$film_link = ( $s['film_bron'] ?? 'bestand' ) === 'url';
		$film_url  = $film_link ? '' : (string) ( $s['film']['url'] ?? '' );
		$film_emb  = $film_link ? nk_video_embed_url( (string) ( $s['film_link'] ?? '' ) ) : '';
		// Doorlopend: hero.js zet de video rechts op brede schermen in de achtergrond (één video, één download).
		$doorlopend = ( $s['film_tonen'] ?? '' ) === 'yes' && $film_url !== '' && ( $s['film_doorlopend'] ?? 'yes' ) === 'yes';
		?>
		<section class="nk-hero nk-volle-breedte<?php echo $doorlopend ? ' nk-hero--doorlopend' : ''; ?>"<?php echo $doorlopend ? ' data-nk-doorlopend' : ''; ?>>
			<div class="nk-hero__beeld" aria-hidden="true">
				<?php if ( $video_url && ! $doorlopend ) : ?>
					<video class="nk-hero__video" muted loop playsinline preload="none"
						<?php echo $poster ? 'poster="' . esc_url( $poster ) . '"' : ''; ?>
						data-src="<?php echo esc_url( $video_url ); ?>"></video>
				<?php elseif ( $poster ) : ?>
					<img class="nk-hero__poster" src="<?php echo esc_url( $poster ); ?>" alt="" fetchpriority="high">
				<?php endif; ?>
			</div>

			<div class="container nk-hero__binnen">
				<div class="nk-hero__inhoud">
					<?php if ( $s['status'] !== 'uit' && $s['status_tekst'] !== '' ) : ?>
						<p class="nk-hero__status nk-hero__status--<?php echo esc_attr( $s['status'] ); ?>">
							<span class="nk-hero__stip" aria-hidden="true"></span>
							<?php echo esc_html( $s['status_tekst'] ); ?>
						</p>
					<?php endif; ?>

					<?php if ( $s['label'] !== '' ) : ?>
						<p class="nk-label nk-hero__label"><?php echo esc_html( $s['label'] ); ?></p>
					<?php endif; ?>

					<?php if ( $s['titel'] !== '' ) : ?>
						<h1 class="nk-hero__titel"><?php echo esc_html( $s['titel'] ); ?></h1>
					<?php endif; ?>

					<?php if ( $s['ondertitel'] !== '' ) : ?>
						<p class="nk-hero__ondertitel"><?php echo esc_html( $s['ondertitel'] ); ?></p>
					<?php endif; ?>

					<?php if ( $s['intro'] !== '' ) : ?>
						<p class="nk-hero__intro"><?php echo esc_html( $s['intro'] ); ?></p>
					<?php endif; ?>

					<?php
					$knoppen = $this->knop( $s, 1, 'primair' ) . $this->knop( $s, 2, 'antraciet' );
					if ( $knoppen !== '' ) {
						echo '<div class="nk-hero__knoppen">' . $knoppen . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- nk_knop escapet zelf.
					}
					?>

					<?php if ( ! empty( $s['bewijs'] ) ) : ?>
						<ul class="nk-hero__bewijs">
							<?php foreach ( $s['bewijs'] as $punt ) : ?>
								<?php if ( $punt['tekst'] === '' ) continue; ?>
								<li><?php echo nk_icoon( 'vink', 20 ); ?><span><?php echo esc_html( $punt['tekst'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<?php if ( $s['film_tonen'] === 'yes' ) : ?>
					<?php
					// Titel plus de speelduur uit de onderregel, zoals "Een dag met Nick, offshore · 0:45".
					$duur       = preg_match( '/\d+:\d{2}/', (string) $s['film_meta'], $m ) ? ' · ' . $m[0] : '';
					$film_titel = (string) $s['film_titel'] . $duur;
					?>
					<?php
					$kader = static function ( $waarde, int $min, int $max, int $standaard ): float {
						$n = is_array( $waarde ) && is_numeric( $waarde['size'] ?? null ) ? (float) $waarde['size'] : $standaard;
						return max( $min, min( $max, $n ) );
					};
					$film_stijl = sprintf(
						'--film-x:%s;--film-y:%s;--film-zoom:%s',
						$kader( $s['film_x'] ?? null, 0, 100, 50 ) / 100,
						$kader( $s['film_y'] ?? null, 0, 100, 50 ) / 100,
						$kader( $s['film_zoom'] ?? null, 100, 200, 100 ) / 100
					);
					// Uitsnede op mobiel: alleen de ingevulde waarden, als --film-x-m enz. (hero.css).
					foreach ( [ 'x' => [ 0, 100 ], 'y' => [ 0, 100 ], 'zoom' => [ 100, 200 ] ] as $as => [ $min, $max ] ) {
						$waarde = $s[ "film_{$as}_mobiel" ] ?? null;
						if ( is_array( $waarde ) && is_numeric( $waarde['size'] ?? null ) ) {
							$film_stijl .= sprintf( ';--film-%s-m:%s', $as, $kader( $waarde, $min, $max, $min ) / 100 );
						}
					}
					?>
					<figure class="nk-hero__film" data-nk-film style="<?php echo esc_attr( $film_stijl ); ?>">
						<div class="nk-hero__filmbeeld">
							<?php if ( $film_emb ) : ?>
								<?php // hero.js zet de bron: zonder bediening, herhalend, vanzelf zonder geluid (niet bij "minder beweging"). ?>
								<iframe data-src="<?php echo esc_url( $film_emb ); ?>" title="<?php echo esc_attr( $film_titel ?: 'Video' ); ?>"
									allow="autoplay; fullscreen; picture-in-picture; encrypted-media" tabindex="-1"></iframe>
							<?php elseif ( $film_url ) : ?>
								<?php
								// autoplay: de browser start meteen, zonder op hero.js te wachten (bij "minder beweging" pauzeert hero.js).
								// #t=0.1 zonder poster: iOS toont dan het eerste beeld in plaats van een leeg vak,
								// ook als de video niet vanzelf speelt (bijv. in energiebesparingsmodus).
								$film_bron   = $poster ? $film_url : $film_url . '#t=0.1';
								$film_mobiel = (string) ( $s['film_mobiel']['url'] ?? '' );
								$film_mobiel = $film_mobiel !== '' ? ( $poster ? $film_mobiel : $film_mobiel . '#t=0.1' ) : '';
								?>
								<video muted loop playsinline autoplay preload="auto" <?php echo $poster ? 'poster="' . esc_url( $poster ) . '"' : ''; ?>>
									<?php if ( $film_mobiel ) : ?>
										<?php // De browser kiest de eerste bron die past: op een telefoon de lichte versie. ?>
										<source src="<?php echo esc_url( $film_mobiel ); ?>" media="(max-width: 768px)">
									<?php endif; ?>
									<source src="<?php echo esc_url( $film_bron ); ?>">
									<?php if ( ! empty( $s['film_ondertitels']['url'] ) ) : ?>
										<track kind="subtitles" srclang="nl" label="Nederlands" default src="<?php echo esc_url( $s['film_ondertitels']['url'] ); ?>">
									<?php endif; ?>
								</video>
							<?php else : ?>
								<div class="nk-hero__filmleeg">
									<span class="nk-hero__play" aria-hidden="true"><?php echo nk_icoon( 'play', 24 ); ?></span>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( ( $film_emb || $film_url ) && ( $s['film_titel'] !== '' || $s['film_meta'] !== '' ) ) : // geen tekst bij een leeg vlak ?>
							<figcaption class="nk-hero__filmtekst">
								<?php if ( $s['film_titel'] !== '' ) : ?>
									<span class="nk-hero__filmtitel"><?php echo esc_html( $s['film_titel'] ); ?></span>
								<?php endif; ?>
								<?php if ( $s['film_meta'] !== '' ) : ?>
									<span class="nk-hero__filmmeta"><?php echo esc_html( $s['film_meta'] ); ?></span>
								<?php endif; ?>
							</figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>
			</div>

			<?php if ( $video_url ) : ?>
				<button type="button" class="nk-hero__pauze" aria-pressed="false" hidden>
					<span class="nk-sr-only">Achtergrondvideo pauzeren</span>
					<span class="nk-hero__pauze-icoon" aria-hidden="true"></span>
				</button>
			<?php endif; ?>


			<?php if ( ( $s['scroll_tonen'] ?? 'yes' ) === 'yes' && ( $s['scroll_tekst'] ?? '' ) !== '' ) : ?>
				<?php // Rail van 0px hoog als laatste kind: plakt aan de onderkant van het scherm zolang de hero daar nog doorloopt. ?>
				<div class="nk-hero__scrollrail">
					<button type="button" class="nk-hero__scroll" data-nk-hero-scroll>
						<span class="nk-hero__scroll-label"><?php echo esc_html( $s['scroll_tekst'] ); ?></span>
						<span class="nk-hero__scroll-blok" aria-hidden="true"><?php echo nk_icoon( 'chevron-omlaag', 24 ); // phpcs:ignore ?></span>
					</button>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
