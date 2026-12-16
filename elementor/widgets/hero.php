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
			'default' => 'beschikbaar',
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
			'label' => 'Videoknop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'film_tonen', [
			'label'        => 'Videoknop tonen',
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
		$this->add_control( 'film', [
			'label'       => 'Video (met geluid)',
			'type'        => $cm::MEDIA,
			'media_types' => [ 'video' ],
			'condition'   => [ 'film_tonen' => 'yes' ],
		] );
		$this->add_control( 'film_ondertitels', [
			'label'       => 'Ondertitels (.vtt)',
			'type'        => $cm::URL,
			'options'     => false,
			'description' => 'Link naar een WebVTT-bestand met Nederlandse ondertitels.',
			'condition'   => [ 'film_tonen' => 'yes' ],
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
		$film_url  = (string) ( $s['film']['url'] ?? '' );
		$dialog_id = 'nk-hero-film-' . $this->get_id();
		?>
		<section class="nk-hero nk-volle-breedte">
			<div class="nk-hero__beeld" aria-hidden="true">
				<?php if ( $video_url ) : ?>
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
					<button type="button" class="nk-hero__filmknop" data-nk-film="<?php echo esc_attr( $dialog_id ); ?>" aria-haspopup="dialog">
						<span class="nk-hero__play" aria-hidden="true"><?php echo nk_icoon( 'play', 24 ); ?></span>
						<span class="nk-hero__filmtekst">
							<span class="nk-hero__filmtitel"><?php echo esc_html( $s['film_titel'] ); ?></span>
							<?php if ( $s['film_meta'] !== '' ) : ?>
								<span class="nk-hero__filmmeta"><?php echo esc_html( $s['film_meta'] ); ?></span>
							<?php endif; ?>
						</span>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( $video_url ) : ?>
				<button type="button" class="nk-hero__pauze" aria-pressed="false" hidden>
					<span class="nk-sr-only">Achtergrondvideo pauzeren</span>
					<span class="nk-hero__pauze-icoon" aria-hidden="true"></span>
				</button>
			<?php endif; ?>

			<?php if ( $s['film_tonen'] === 'yes' ) : ?>
				<dialog class="nk-hero__dialog" id="<?php echo esc_attr( $dialog_id ); ?>" aria-labelledby="<?php echo esc_attr( $dialog_id ); ?>-titel">
					<div class="nk-hero__dialogkop">
						<p class="nk-hero__dialogtitel" id="<?php echo esc_attr( $dialog_id ); ?>-titel">
							<?php
							// Titel plus de speelduur uit de onderregel, zoals "Een dag met Nick, offshore · 0:45".
							$duur = preg_match( '/\d+:\d{2}/', (string) $s['film_meta'], $m ) ? ' · ' . $m[0] : '';
							echo esc_html( $s['film_titel'] . $duur );
							?>
						</p>
						<button type="button" class="nk-hero__sluit" data-nk-sluit>
							<span class="nk-sr-only">Sluiten</span><?php echo nk_icoon( 'sluiten', 24 ); ?>
						</button>
					</div>
					<div class="nk-hero__dialogbeeld">
						<?php if ( $film_url ) : ?>
							<video controls playsinline preload="none" <?php echo $poster ? 'poster="' . esc_url( $poster ) . '"' : ''; ?>>
								<source src="<?php echo esc_url( $film_url ); ?>">
								<?php if ( ! empty( $s['film_ondertitels']['url'] ) ) : ?>
									<track kind="subtitles" srclang="nl" label="Nederlands" default src="<?php echo esc_url( $s['film_ondertitels']['url'] ); ?>">
								<?php endif; ?>
							</video>
						<?php else : ?>
							<div class="nk-hero__dialogleeg">
								<span class="nk-hero__dialogplay" aria-hidden="true"><?php echo nk_icoon( 'play', 24 ); ?></span>
								<p>Video: <?php echo esc_html( lcfirst( $s['film_titel'] ) ); ?> (met ondertiteling)</p>
							</div>
						<?php endif; ?>
					</div>
				</dialog>
			<?php endif; ?>
		</section>
		<?php
	}
}
