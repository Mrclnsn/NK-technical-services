<?php
/**
 * Certificaten: kaarten per groep (Veiligheid, Offshore, ...). Elke kaart kan
 * een scan hebben: een afbeelding opent in een lightbox, een PDF in een nieuw tabblad.
 * Groepen ontstaan uit het veld "Groep": opeenvolgende kaarten met dezelfde groep
 * komen samen onder één kop.
 * Standaard komen de certificaten uit het CMS (menu Certificaten); "Handmatig in dit
 * blok" gebruikt de lijst hieronder.
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Certificaten extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_certificaten'; }
	public function get_title()      { return 'NK Certificaten'; }
	public function get_icon()       { return 'eicon-check-circle'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-certificaten' ]; }
	public function get_script_depends(): array { return [ 'nk-certificaten' ]; }

	private function standaard(): array {
		$lijst = [
			'Veiligheid'         => [
				[ 'VCA-VOL', 'Veiligheid voor operationeel leidinggevenden · geldig tot 2029' ],
				[ 'BHV', 'Bedrijfshulpverlening · jaarlijkse herhaling' ],
				[ 'Werken op hoogte', 'Valbeveiliging en redding · geldig tot 2027' ],
				[ 'Besloten ruimten', 'Werken in besloten ruimten · geldig tot 2027' ],
			],
			'Offshore'           => [
				[ 'GWO Basic Safety Training', 'First Aid, Manual Handling, Fire Awareness, Working at Heights, Sea Survival' ],
				[ 'GWO Basic Technical Training', 'Mechanisch, elektrisch en hydraulisch · windturbines' ],
				[ 'Offshore medische keuring', 'Geldig tot 2027' ],
				[ 'HUET / helikopteronderdompeling', 'Onderdeel van Sea Survival' ],
			],
			'Lassen en techniek' => [
				[ 'PE-lassen NTA 8776', 'Polyethyleen lassen, elektrofusie en stuiklassen' ],
				[ 'NEN 3140 VOP', 'Voldoende onderricht persoon elektrotechniek' ],
				[ 'Hoogwerker en heftruck', 'IPAF 3a/3b en heftruckcertificaat' ],
				[ 'Hijsen en aanslaan', 'Rigging & slinging · geldig tot 2028' ],
			],
		];
		$items = [];
		foreach ( $lijst as $groep => $certs ) {
			foreach ( $certs as [ $naam, $details ] ) {
				$items[] = [ 'groep' => $groep, 'naam' => $naam, 'details' => $details ];
			}
		}
		return $items;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'sectie_inhoud', [
			'label' => 'Certificaten',
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'certbron', [
			'label'       => 'Certificaten',
			'type'        => \Elementor\Controls_Manager::SELECT,
			'default'     => 'cms',
			'options'     => [ 'cms' => 'Uit het CMS', 'handmatig' => 'Handmatig in dit blok' ],
			'description' => 'Uit het CMS: alles onder Certificaten in het beheer, per groep en op volgorde.',
		] );
		$this->add_control( 'notitie', [
			'label'       => 'Notitie boven de lijst',
			'type'        => \Elementor\Controls_Manager::TEXTAREA,
			'default'     => '',
			'description' => 'Leeg laten om de notitie te verbergen.',
		] );
		$rep = new \Elementor\Repeater();
		$rep->add_control( 'groep', [
			'label'       => 'Groep',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Veiligheid',
			'description' => 'Kaarten met dezelfde groep na elkaar komen onder één kop.',
		] );
		$rep->add_control( 'naam', [
			'label'       => 'Naam',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Certificaat',
			'label_block' => true,
		] );
		$rep->add_control( 'details', [
			'label'   => 'Details',
			'type'    => \Elementor\Controls_Manager::TEXTAREA,
			'default' => '',
		] );
		$rep->add_control( 'bestand', [
			'label'       => 'Scan (afbeelding of PDF)',
			'type'        => \Elementor\Controls_Manager::MEDIA,
			'media_types' => [ 'image', 'application/pdf' ],
			'default'     => [ 'url' => '' ],
			'description' => 'Zonder scan wordt de link "Bekijk certificaat" niet getoond.',
		] );
		$this->add_control( 'certificaten', [
			'label'       => 'Certificaten',
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $rep->get_controls(),
			'title_field' => '{{{ groep }}}: {{{ naam }}}',
			'default'     => $this->standaard(),
			'condition'   => [ 'certbron' => 'handmatig' ],
		] );
		$this->add_control( 'linktekst', [
			'label'   => 'Linktekst',
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Bekijk certificaat',
		] );
		$this->add_control( 'groep_tag', [
			'label'   => 'Kopniveau groepen',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h2',
			'options' => [ 'h2' => 'H2', 'h3' => 'H3' ],
		] );
		$this->end_controls_section();
	}

	// Certificaten uit het CMS in dezelfde vorm als de handmatige lijst.
	private function items( array $s ): array {
		if ( ( $s['certbron'] ?? 'cms' ) === 'handmatig' ) {
			return is_array( $s['certificaten'] ?? null ) ? $s['certificaten'] : [];
		}
		$items = [];
		foreach ( nk_certificaten() as $c ) {
			$items[ $c['groep'] ][] = [
				'groep'   => $c['groep'],
				'naam'    => $c['naam'],
				'details' => implode( ' · ', array_filter( [ $c['details'], $c['meta'] ] ) ),
				'bestand' => [ 'id' => 0, 'url' => $c['scan'] ],
			];
		}
		// Groep op de plek van zijn eerste certificaat, ook als de volgorde ze door elkaar zet.
		return $items ? array_merge( ...array_values( $items ) ) : [];
	}

	// Kaarten groeperen op opeenvolgende gelijke groepsnamen.
	private function groepeer( array $items ): array {
		$groepen = [];
		$laatste = null;
		foreach ( $items as $item ) {
			$naam = trim( (string) ( $item['groep'] ?? '' ) );
			if ( $laatste === null || $naam !== $laatste ) {
				$groepen[] = [ 'titel' => $naam, 'items' => [] ];
				$laatste   = $naam;
			}
			$groepen[ count( $groepen ) - 1 ]['items'][] = $item;
		}
		return $groepen;
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$items   = $this->items( $s );
		$tag     = in_array( $s['groep_tag'] ?? 'h2', [ 'h2', 'h3' ], true ) ? $s['groep_tag'] : 'h2';
		$naamtag = $tag === 'h2' ? 'h3' : 'h4';
		$dialoog = 'nk-cert-' . $this->get_id();
		$heeft_lightbox = false;
		?>
		<div class="nk-certificaten">
			<?php if ( ! empty( $s['notitie'] ) ) : ?>
				<p class="nk-certificaten__notitie"><?php echo esc_html( (string) $s['notitie'] ); ?></p>
			<?php endif; ?>

			<?php foreach ( $this->groepeer( $items ) as $groep ) : ?>
				<div class="nk-certificaten__groep">
					<?php if ( $groep['titel'] !== '' ) : ?>
						<<?php echo $tag; // phpcs:ignore ?> class="nk-kop-2"><?php echo esc_html( $groep['titel'] ); ?></<?php echo $tag; // phpcs:ignore ?>>
					<?php endif; ?>
					<ul class="nk-certificaten__raster">
						<?php foreach ( $groep['items'] as $item ) :
							$id   = (int) ( $item['bestand']['id'] ?? 0 );
							$url  = $id ? (string) wp_get_attachment_url( $id ) : (string) ( $item['bestand']['url'] ?? '' );
							$url  = str_contains( $url, 'placeholder.png' ) ? '' : $url;
							$type = $url !== '' ? (string) ( wp_check_filetype( $url )['type'] ?? '' ) : '';
							$is_pdf = $type === 'application/pdf';
							?>
							<li class="nk-certkaart">
								<span class="nk-certkaart__icoon" aria-hidden="true"><?php echo nk_icoon( 'certificaat', 28 ); // phpcs:ignore ?></span>
								<div class="nk-certkaart__tekst">
									<<?php echo $naamtag; // phpcs:ignore ?> class="nk-kop-3"><?php echo esc_html( (string) $item['naam'] ); ?></<?php echo $naamtag; // phpcs:ignore ?>>
									<?php if ( ! empty( $item['details'] ) ) : ?>
										<p class="nk-klein nk-certkaart__details"><?php echo esc_html( (string) $item['details'] ); ?></p>
									<?php endif; ?>
									<?php if ( $url !== '' && ! empty( $s['linktekst'] ) ) :
										$label = $s['linktekst'] . ': ' . $item['naam'];
										if ( $is_pdf ) : ?>
											<a class="nk-certkaart__link" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $label . ' (PDF, opent in nieuw tabblad)' ); ?>">
										<?php else :
											$heeft_lightbox = true; ?>
											<a class="nk-certkaart__link" href="<?php echo esc_url( $url ); ?>" data-nk-certbox="<?php echo esc_attr( $dialoog ); ?>" data-nk-titel="<?php echo esc_attr( (string) $item['naam'] ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" aria-haspopup="dialog">
										<?php endif; ?>
											<span><?php echo esc_html( (string) $s['linktekst'] ); ?></span><?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore ?>
										</a>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<?php if ( $heeft_lightbox ) : ?>
				<dialog class="nk-certbox" id="<?php echo esc_attr( $dialoog ); ?>" aria-labelledby="<?php echo esc_attr( $dialoog ); ?>-titel">
					<div class="nk-certbox__kop">
						<p class="nk-kop-3" id="<?php echo esc_attr( $dialoog ); ?>-titel"></p>
						<button type="button" class="nk-certbox__sluit" data-nk-sluit aria-label="Sluiten"><?php echo nk_icoon( 'sluiten', 24 ); // phpcs:ignore ?></button>
					</div>
					<img class="nk-certbox__beeld" src="" alt="">
				</dialog>
			<?php endif; ?>
		</div>
		<?php
	}
}
