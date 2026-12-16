<?php
/**
 * In beeld: kop met een fotogalerij (foto's en video's), een voor/na-slider,
 * of allebei. Klik op een foto of video opent een lightbox.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_In_Beeld extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_in_beeld'; }
	public function get_title()      { return 'NK In beeld'; }
	public function get_icon()       { return 'eicon-gallery-masonry'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-in-beeld' ]; }
	public function get_script_depends(): array { return [ 'nk-in-beeld' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'In beeld',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Op de vloer',
		] );
		$this->add_control( 'titel_tag', [
			'label'   => 'Kopniveau',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->add_control( 'layout', [
			'label'     => 'Opbouw',
			'type'      => \Elementor\Controls_Manager::SELECT,
			'default'   => 'galerij',
			'options'   => [
				'galerij'         => 'Galerij',
				'voor_na'         => 'Voor/na-slider',
				'voor_na_galerij' => 'Voor/na-slider met galerij eronder',
			],
			'separator' => 'before',
		] );
		$this->end_controls_section();

		// Galerij.
		$this->start_controls_section( 'sectie_galerij', [
			'label'     => 'Galerij',
			'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
			'condition' => [ 'layout!' => 'voor_na' ],
		] );
		$this->add_control( 'indeling', [
			'label'   => 'Indeling',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'uitgelicht',
			'options' => [
				'uitgelicht' => 'Eerste groot, de rest ernaast',
				'raster'     => 'Gelijk raster (3 per rij)',
			],
		] );

		$beeld = new \Elementor\Repeater();
		$beeld->add_control( 'type', [
			'label'   => 'Soort',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'foto',
			'options' => [ 'foto' => 'Foto', 'video' => 'Video' ],
		] );
		$beeld->add_control( 'afbeelding', [
			'label'       => 'Foto',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'description' => 'Bij een video: de stilstaande afbeelding (poster).',
		] );
		$beeld->add_control( 'video', [
			'label'       => 'Videobestand (mp4)',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'media_types' => [ 'video' ],
			'condition'   => [ 'type' => 'video' ],
		] );
		$beeld->add_control( 'bijschrift', [
			'label'       => 'Omschrijving',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Foto: Nick aan het werk',
			'description' => 'Alt-tekst en bijschrift in de lightbox. Zonder foto staat deze tekst in het lege vlak.',
		] );
		$this->add_control( 'beelden', [
			'label'       => 'Beelden',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $beeld->get_controls(),
			'title_field' => '{{{ bijschrift }}}',
			'default'     => [
				[ 'type' => 'video', 'bijschrift' => 'Video: dagstart en rondgang (0:40)' ],
				[ 'type' => 'foto', 'bijschrift' => 'Foto: ploeg aan het werk' ],
				[ 'type' => 'foto', 'bijschrift' => 'Foto: overdracht met productie' ],
			],
		] );
		$this->add_control( 'video_autoplay', [
			'label'        => 'Video speelt stil af in beeld',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => 'ja',
			'description'  => 'Zonder geluid, alleen als de bezoeker geen beperkte beweging heeft ingesteld. Klik opent de video met geluid.',
		] );
		$this->add_control( 'lightbox', [
			'label'        => 'Lightbox bij klik',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Aan',
			'label_off'    => 'Uit',
			'return_value' => 'ja',
			'default'      => 'ja',
		] );
		$this->end_controls_section();

		// Voor/na.
		$this->start_controls_section( 'sectie_voor_na', [
			'label'     => 'Voor/na-slider',
			'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
			'condition' => [ 'layout!' => 'galerij' ],
		] );
		$this->add_control( 'voor_beeld', [
			'label'       => 'Foto voor',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'description' => 'Gebruik twee foto\'s vanaf hetzelfde standpunt.',
		] );
		$this->add_control( 'na_beeld', [
			'label' => 'Foto na',
			'type'  => \Elementor\Controls_Manager::MEDIA,
		] );
		$this->add_control( 'voor_label', [
			'label'   => 'Label voor',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Voor',
		] );
		$this->add_control( 'na_label', [
			'label'   => 'Label na',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Na',
		] );
		$this->add_control( 'voor_na_bijschrift', [
			'label'   => 'Bijschrift',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Voor: lekkend koelwaterleidingwerk. Na: nieuw PE-leidingwerk, getest en opgeleverd.',
		] );
		$this->add_control( 'voor_na_hint', [
			'label'        => 'Beweeg kort bij binnenscrollen',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Ja',
			'label_off'    => 'Nee',
			'return_value' => 'ja',
			'default'      => 'ja',
			'description'  => 'De greep schuift eenmaal heen en weer om te laten zien dat je kunt slepen.',
		] );
		$this->end_controls_section();
	}

	private static function heeft_beeld( $media ): bool {
		if ( ! is_array( $media ) ) {
			return (bool) $media;
		}
		return ! empty( $media['id'] ) || ( ! empty( $media['url'] ) && ! str_contains( $media['url'], 'placeholder.png' ) );
	}

	private static function beeld_url( $media, string $grootte = 'full' ): string {
		if ( ! empty( $media['id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $media['id'], $grootte );
			if ( $url ) {
				return $url;
			}
		}
		return (string) ( $media['url'] ?? '' );
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$tag    = in_array( $s['titel_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['titel_tag'] : 'h2';
		$layout = in_array( $s['layout'] ?? 'galerij', [ 'galerij', 'voor_na', 'voor_na_galerij' ], true ) ? $s['layout'] : 'galerij';
		?>
		<div class="nk-in-beeld" data-nk-in-beeld>
			<?php if ( ! empty( $s['label'] ) || ! empty( $s['titel'] ) ) : ?>
				<div class="nk-in-beeld__kop">
					<?php if ( ! empty( $s['label'] ) ) : ?>
						<p class="nk-label"><?php echo esc_html( $s['label'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $s['titel'] ) ) : ?>
						<<?php echo $tag; ?> class="nk-kop-1"><?php echo esc_html( $s['titel'] ); ?></<?php echo $tag; ?>>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php
			if ( $layout !== 'galerij' ) {
				$this->render_voor_na( $s );
			}
			if ( $layout !== 'voor_na' ) {
				$this->render_galerij( $s );
			}
			?>
		</div>
		<?php
	}

	private function render_voor_na( array $s ): void {
		$id   = 'nk-voor-na-' . $this->get_id();
		$voor = $s['voor_beeld'] ?? [];
		$na   = $s['na_beeld'] ?? [];
		?>
		<figure class="nk-in-beeld__voor-na-blok">
			<div class="nk-voor-na" data-nk-voor-na<?php echo ( $s['voor_na_hint'] ?? '' ) === 'ja' ? ' data-hint' : ''; ?> style="--nk-positie: 50%">
				<div class="nk-voor-na__laag nk-voor-na__laag--na">
					<?php echo self::heeft_beeld( $na )
						? nk_beeld( $na, 'full' )
						: '<div class="nk-beeld nk-beeld--leeg" aria-hidden="true">' . nk_icoon( 'foto', 32 ) . '<span class="nk-klein">Foto NA: zelfde standpunt, na de klus</span></div>'; ?>
				</div>
				<div class="nk-voor-na__laag nk-voor-na__laag--voor">
					<?php echo self::heeft_beeld( $voor )
						? nk_beeld( $voor, 'full' )
						: '<div class="nk-beeld nk-beeld--leeg" aria-hidden="true">' . nk_icoon( 'foto', 32 ) . '<span class="nk-klein">Foto VOOR: situatie bij aankomst</span></div>'; ?>
				</div>
				<div class="nk-voor-na__lijn" aria-hidden="true">
					<span class="nk-voor-na__greep"><?php echo nk_icoon( 'schuif', 24 ); ?></span>
				</div>
				<?php if ( ! empty( $s['voor_label'] ) ) : ?>
					<span class="nk-voor-na__label nk-voor-na__label--voor" aria-hidden="true"><?php echo esc_html( $s['voor_label'] ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $s['na_label'] ) ) : ?>
					<span class="nk-voor-na__label nk-voor-na__label--na" aria-hidden="true"><?php echo esc_html( $s['na_label'] ); ?></span>
				<?php endif; ?>
				<label class="nk-sr-only" for="<?php echo esc_attr( $id ); ?>">Vergelijk voor en na</label>
				<input class="nk-voor-na__schuif" type="range" id="<?php echo esc_attr( $id ); ?>" min="0" max="100" step="1" value="50" aria-valuetext="50% voor">
			</div>
			<?php if ( ! empty( $s['voor_na_bijschrift'] ) ) : ?>
				<figcaption class="nk-klein nk-in-beeld__bijschrift"><?php echo esc_html( $s['voor_na_bijschrift'] ); ?></figcaption>
			<?php endif; ?>
		</figure>
		<?php
	}

	private function render_galerij( array $s ): void {
		$beelden = array_values( (array) ( $s['beelden'] ?? [] ) );
		if ( ! $beelden ) {
			return;
		}
		$indeling = ( $s['indeling'] ?? '' ) === 'raster' ? 'raster' : 'uitgelicht';
		$lightbox = ( $s['lightbox'] ?? '' ) === 'ja';
		$autoplay = ( $s['video_autoplay'] ?? '' ) === 'ja';
		?>
		<ul class="nk-in-beeld__galerij nk-in-beeld__galerij--<?php echo esc_attr( $indeling ); ?>" role="list"<?php echo $lightbox ? ' data-lightbox' : ''; ?>>
			<?php foreach ( $beelden as $i => $b ) :
				$is_video  = ( $b['type'] ?? 'foto' ) === 'video';
				$tekst     = (string) ( $b['bijschrift'] ?? '' );
				$heeft     = self::heeft_beeld( $b['afbeelding'] ?? [] );
				$video_url = $is_video ? self::beeld_url( $b['video'] ?? [] ) : '';
				$groot_url = $heeft ? self::beeld_url( $b['afbeelding'], 'full' ) : '';
				$klikbaar  = $lightbox && ( $video_url !== '' || $groot_url !== '' );
				$klassen   = 'nk-in-beeld__item nk-in-beeld__item--' . ( $is_video ? 'video' : 'foto' );
				?>
				<li class="<?php echo esc_attr( $klassen ); ?>" style="--nk-i: <?php echo (int) $i; ?>">
					<?php if ( $is_video && $video_url !== '' ) : ?>
						<video class="nk-in-beeld__video" src="<?php echo esc_url( $video_url ); ?>"<?php echo $heeft ? ' poster="' . esc_url( self::beeld_url( $b['afbeelding'], 'large' ) ) . '"' : ''; ?> muted loop playsinline preload="metadata"<?php echo $autoplay ? ' data-autoplay' : ''; ?> aria-hidden="true"></video>
					<?php elseif ( $heeft ) : ?>
						<?php echo nk_beeld( $b['afbeelding'], $i === 0 && $indeling === 'uitgelicht' ? 'large' : 'medium_large', '', $tekst ); ?>
					<?php else : ?>
						<div class="nk-beeld nk-beeld--leeg" aria-hidden="true"></div>
					<?php endif; ?>

					<?php
					// Midden: play-knop bij video, foto-icoon en omschrijving bij een leeg vlak.
					$leeg = ! $heeft && $video_url === '';
					if ( $is_video || $leeg ) :
						?>
						<span class="nk-in-beeld__midden" aria-hidden="true">
							<?php if ( $is_video ) : ?>
								<span class="nk-in-beeld__play"><?php echo nk_icoon( 'play', 24 ); ?></span>
							<?php else : ?>
								<?php echo nk_icoon( 'foto', 32 ); ?>
							<?php endif; ?>
							<?php if ( $leeg && $tekst !== '' ) : ?>
								<span class="nk-klein nk-in-beeld__hint"><?php echo esc_html( $tekst ); ?></span>
							<?php endif; ?>
						</span>
					<?php endif; ?>

					<?php if ( $klikbaar ) : ?>
						<button type="button" class="nk-in-beeld__open"
							data-soort="<?php echo $video_url !== '' ? 'video' : 'foto'; ?>"
							data-bron="<?php echo esc_url( $video_url !== '' ? $video_url : $groot_url ); ?>"
							data-tekst="<?php echo esc_attr( $tekst ); ?>">
							<span class="nk-sr-only"><?php echo esc_html( ( $video_url !== '' ? 'Video afspelen: ' : 'Vergroot: ' ) . $tekst ); ?></span>
						</button>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
