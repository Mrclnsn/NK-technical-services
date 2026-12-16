<?php
/**
 * Video: sectiekop met een groot videobeeld (sectie "Video · Een dag met Nick").
 * Een klik op het beeld opent een modale overlay ("Overlay · Video Een dag met Nick")
 * met de video: YouTube, Vimeo of een eigen videobestand uit de mediabibliotheek.
 * Container: "nk-sectie nk-sectie--donker".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Video extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_video'; }
	public function get_title()      { return 'NK Video'; }
	public function get_icon()       { return 'eicon-youtube'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-video' ]; }
	public function get_script_depends(): array { return [ 'nk-video' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'stijl', [
			'label'       => 'Stijl',
			'type'        => \Elementor\Controls_Manager::SELECT,
			'default'     => 'antraciet',
			'options'     => [
				'antraciet' => 'Antraciet (container nk-sectie--donker)',
				'licht'     => 'Licht (wit of nk-sectie--alt)',
			],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'In beeld',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Een dag met Nick',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => 'Van de eerste koffie in de bus tot de oplevering. Anderhalve minuut, zonder poespas.',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_video', [
			'label' => 'Video',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'bron', [
			'label'   => 'Bron',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'url',
			'options' => [
				'url'     => 'YouTube of Vimeo',
				'bestand' => 'Videobestand (mediabibliotheek)',
			],
		] );
		$this->add_control( 'video_url', [
			'label'       => 'YouTube- of Vimeo-link',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => '',
			'placeholder' => 'https://www.youtube.com/watch?v=...',
			'condition'   => [ 'bron' => 'url' ],
		] );
		$this->add_control( 'video_bestand', [
			'label'       => 'Videobestand (mp4)',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'media_types' => [ 'video' ],
			'default'     => [ 'url' => '' ],
			'condition'   => [ 'bron' => 'bestand' ],
		] );
		$this->add_control( 'poster', [
			'label'       => 'Voorbeeldbeeld',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'default'     => [ 'url' => '' ],
			'description' => 'Zonder beeld toont de widget een donker vlak met de omschrijving.',
		] );
		$this->add_control( 'bijschrift', [
			'label'       => 'Omschrijving onder de afspeelknop',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Video: een dag met Nick (1:30) · ondertiteld',
		] );
		$this->add_control( 'overlay_titel', [
			'label'       => 'Titel in de overlay',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => 'Een dag met Nick, offshore · 0:45',
		] );
		$this->end_controls_section();
	}

	// Embed-URL voor YouTube of Vimeo, met autoplay (de bezoeker klikte zelf op afspelen).
	private function embed_url( string $url ): string {
		$url = trim( $url );
		if ( $url === '' ) {
			return '';
		}
		if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&modestbranding=1&cc_load_policy=1';
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)(?:/([A-Za-z0-9]+))?~', $url, $m ) ) {
			$h = ! empty( $m[2] ) ? '&h=' . $m[2] : '';
			return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . $h;
		}
		return '';
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$donker  = ( $s['stijl'] ?? 'antraciet' ) !== 'licht';
		$embed   = ( $s['bron'] ?? 'url' ) === 'url' ? $this->embed_url( (string) ( $s['video_url'] ?? '' ) ) : '';
		$bestand = ( $s['bron'] ?? '' ) === 'bestand' ? (string) ( $s['video_bestand']['url'] ?? '' ) : '';
		$heeft   = $embed !== '' || $bestand !== '';
		$id      = 'nk-video-' . $this->get_id();
		$titel   = (string) ( $s['overlay_titel'] ?? '' );
		if ( $titel === '' ) {
			$titel = (string) ( $s['titel'] ?? 'Video' );
		}
		$poster  = $s['poster'] ?? [];
		$met_beeld = ! empty( $poster['id'] ) || ( ! empty( $poster['url'] ) && ! str_contains( (string) $poster['url'], 'placeholder.png' ) );
		$poster_tag = $heeft ? 'button' : 'div';
		?>
		<div class="nk-video<?php echo $donker ? ' nk-op-donker' : ' nk-video--licht'; ?>" data-nk-video>
			<?php echo nk_sectiekop( (string) ( $s['label'] ?? '' ), (string) ( $s['titel'] ?? '' ), (string) ( $s['intro'] ?? '' ), [ 'donker' => $donker ] ); // phpcs:ignore ?>

			<<?php echo $poster_tag; // phpcs:ignore ?> class="nk-video__poster<?php echo $met_beeld ? ' nk-video__poster--beeld' : ''; ?>"
				<?php if ( $heeft ) : ?>type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $id ); ?>" data-nk-video-open<?php endif; ?>>
				<?php if ( $met_beeld ) {
					echo nk_beeld( $poster, 'full', 'nk-video__beeld', '' ); // phpcs:ignore
				} ?>
				<span class="nk-video__play" aria-hidden="true"><?php echo nk_icoon( 'play', 24 ); // phpcs:ignore ?></span>
				<?php if ( ! empty( $s['bijschrift'] ) ) : ?>
					<span class="nk-video__bijschrift"><?php echo esc_html( $s['bijschrift'] ); ?></span>
				<?php endif; ?>
				<?php if ( $heeft ) : ?>
					<span class="nk-sr-only"><?php echo esc_html( 'Video afspelen: ' . $titel ); ?></span>
				<?php endif; ?>
			</<?php echo $poster_tag; // phpcs:ignore ?>>

			<?php if ( $heeft ) : ?>
				<dialog class="nk-video__dialoog" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-titel"
					data-nk-video-dialoog
					<?php if ( $embed !== '' ) : ?>data-embed="<?php echo esc_url( $embed ); ?>"<?php endif; ?>
					<?php if ( $bestand !== '' ) : ?>data-bestand="<?php echo esc_url( $bestand ); ?>"<?php endif; ?>
					data-titel="<?php echo esc_attr( $titel ); ?>">
					<div class="nk-video__balk">
						<p class="nk-video__titel" id="<?php echo esc_attr( $id ); ?>-titel"><?php echo esc_html( $titel ); ?></p>
						<button type="button" class="nk-video__sluiten" data-nk-video-sluiten aria-label="Video sluiten">
							<?php echo nk_icoon( 'sluiten', 24 ); // phpcs:ignore ?>
						</button>
					</div>
					<div class="nk-video__speler" data-nk-video-speler></div>
				</dialog>
			<?php endif; ?>
		</div>
		<?php
	}
}
