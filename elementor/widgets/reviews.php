<?php
/**
 * Reviews: carrousel met reviewkaarten (component "Blok / Reviews" en "Reviewkaart").
 * Variant "Pijlen": pijlknoppen rechts van de kop (subpagina's).
 * Variant "Google-score": Google-score rechts van de kop (homepage).
 * Desktop 3 kaarten zichtbaar, tablet 2, mobiel 1. Pijlen, swipe en voortgangsstippen.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Reviews extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_reviews'; }
	public function get_title()      { return 'NK Reviews'; }
	public function get_icon()       { return 'eicon-testimonial-carousel'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array  { return [ 'nk-reviews' ]; }
	public function get_script_depends(): array { return [ 'nk-reviews' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'variant', [
			'label'   => 'Variant',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'pijlen',
			'options' => [
				'pijlen' => 'Met pijlknoppen',
				'google' => 'Met Google-score (homepage)',
			],
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Wat klanten zeggen',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 2,
			'default' => 'Fijne alleskunner met oog voor details',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_google', [
			'label'     => 'Google-score',
			'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
			'condition' => [ 'variant' => 'google' ],
		] );
		$this->add_control( 'google_score', [
			'label'   => 'Score',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '4,9',
		] );
		$this->add_control( 'google_tekst', [
			'label'   => 'Tekst onder de sterren',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '23 Google-reviews',
		] );
		$this->add_control( 'google_url', [
			'label'   => 'Link naar de reviews',
			'type'    => \Elementor\Controls_Manager::URL,
			'default' => [
				'url'         => 'https://www.google.com/search?q=NK+Technical+Services+Westerbork+reviews',
				'is_external' => true,
			],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'sectie_kaarten', [
			'label' => 'Reviews',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$kaart = new \Elementor\Repeater();
		$kaart->add_control( 'citaat', [
			'label'   => 'Citaat',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'rows'    => 4,
			'default' => '',
		] );
		$kaart->add_control( 'naam', [
			'label'       => 'Naam (of bedrijf)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => '',
		] );
		$kaart->add_control( 'functie', [
			'label'       => 'Functie',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => '',
		] );
		$this->add_control( 'kaarten', [
			'label'       => 'Reviews',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $kaart->get_controls(),
			'title_field' => '{{{ naam }}}',
			'description' => 'Alleen echte quotes van klanten, met toestemming. Geen sterren of superlatieven.',
			'default'     => [
				[
					'citaat'  => 'Nick denkt mee, belt terug wanneer hij zegt dat hij terugbelt en levert netjes werk af. Precies wat je wilt tijdens een stop.',
					'naam'    => 'Jan de Vries',
					'functie' => 'Technisch manager, productiebedrijf',
				],
				[
					'citaat'  => 'Tijdens de stop had Nick monteurs, planning en productie op één lijn. We waren een dag eerder klaar dan gepland.',
					'naam'    => 'Sandra Bakker',
					'functie' => 'Plant manager, procesindustrie',
				],
				[
					'citaat'  => 'Op zee wil je iemand die zelfstandig werkt en weet wat hij doet. Met Nick heb je dat.',
					'naam'    => 'Mark Jansen',
					'functie' => 'Site supervisor, offshore wind',
				],
			],
		] );
		$this->add_control( 'notitie', [
			'label'       => 'Kleine tekst onder de reviews',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'label_block' => true,
			'default'     => '',
			'description' => 'Optioneel, bijvoorbeeld een bronvermelding.',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$variant = ( $s['variant'] ?? 'pijlen' ) === 'google' ? 'google' : 'pijlen';
		$kaarten = array_values( array_filter( (array) ( $s['kaarten'] ?? [] ), fn( $k ) => ! empty( $k['citaat'] ) ) );
		$id      = 'nk-reviews-' . $this->get_id();
		?>
		<div class="nk-reviews nk-reviews--<?php echo esc_attr( $variant ); ?>" data-nk-reviews>
			<div class="nk-reviews__kopregel">
				<?php echo nk_sectiekop( (string) ( $s['label'] ?? '' ), (string) ( $s['titel'] ?? '' ) ); // phpcs:ignore ?>
				<?php if ( $variant === 'pijlen' ) : ?>
					<div class="nk-reviews__pijlen">
						<button type="button" class="nk-reviews__pijl nk-reviews__pijl--vorige" data-nk-vorige aria-controls="<?php echo esc_attr( $id ); ?>" aria-label="Vorige review">
							<?php echo nk_icoon( 'chevron-links', 22 ); // phpcs:ignore ?>
						</button>
						<button type="button" class="nk-reviews__pijl nk-reviews__pijl--volgende" data-nk-volgende aria-controls="<?php echo esc_attr( $id ); ?>" aria-label="Volgende review">
							<?php echo nk_icoon( 'chevron-rechts', 22 ); // phpcs:ignore ?>
						</button>
					</div>
				<?php else :
					$score  = (string) ( $s['google_score'] ?? '' );
					$tekst  = (string) ( $s['google_tekst'] ?? '' );
					$attrs  = nk_link_attrs( $s['google_url'] ?? [] );
					$tag    = $attrs !== '' ? 'a' : 'div';
					if ( $score !== '' || $tekst !== '' ) : ?>
						<<?php echo $tag . $attrs; // phpcs:ignore ?> class="nk-reviews__google">
							<span class="nk-reviews__score"><?php echo esc_html( $score ); ?></span>
							<span class="nk-reviews__google-tekst">
								<span class="nk-reviews__sterren" aria-hidden="true">★★★★★</span>
								<span class="nk-sr-only"><?php echo esc_html( $score . ' van 5 sterren' ); ?>,</span>
								<span class="nk-reviews__aantal"><?php echo esc_html( $tekst ); ?></span>
							</span>
						</<?php echo $tag; // phpcs:ignore ?>>
					<?php endif;
				endif; ?>
			</div>

			<?php if ( $kaarten ) : ?>
				<ul class="nk-reviews__spoor" id="<?php echo esc_attr( $id ); ?>" data-nk-spoor tabindex="0" aria-label="Reviews">
					<?php foreach ( $kaarten as $k ) : ?>
						<li class="nk-reviews__item">
							<figure class="nk-reviewkaart">
								<span class="nk-reviewkaart__teken nk-display" aria-hidden="true">“</span>
								<blockquote class="nk-reviewkaart__citaat nk-kop-3"><p><?php echo esc_html( $k['citaat'] ); ?></p></blockquote>
								<figcaption class="nk-reviewkaart__afzender">
									<?php if ( ! empty( $k['naam'] ) ) : ?>
										<span class="nk-reviewkaart__naam"><?php echo esc_html( $k['naam'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $k['functie'] ) ) : ?>
										<span class="nk-reviewkaart__functie"><?php echo esc_html( $k['functie'] ); ?></span>
									<?php endif; ?>
								</figcaption>
							</figure>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="nk-reviews__voortgang" data-nk-voortgang aria-hidden="true"></div>
			<?php endif; ?>

			<?php if ( ! empty( $s['notitie'] ) ) : ?>
				<p class="nk-reviews__notitie"><?php echo esc_html( $s['notitie'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
