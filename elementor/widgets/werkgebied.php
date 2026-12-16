<?php
/**
 * Werkgebied: kop met legenda, kaart van Noord-Nederland en de Noordzee met pins, en projectkaarten.
 * Desktop (optie "Kaart blijft staan"): de kaart blijft links in beeld terwijl rechts de projecten
 * voorbij scrollen; het project in beeld wordt op de kaart gemarkeerd.
 * Figma: 99:228, mobiel 101:626, component Projectkaart (38:199).
 * Bron "Uit het CMS" (standaard): pins van alle projecten met een plek op de kaart,
 * projectkaarten van de projecten met "Op de homepage" (inc/extra-projecten.php).
 * Hoort in een container met de klasse "nk-sectie".
 */

defined( 'ABSPATH' ) || exit;

class NK_Widget_Werkgebied extends \Elementor\Widget_Base {

	public function get_name()       { return 'nk_werkgebied'; }
	public function get_title()      { return 'NK Werkgebied'; }
	public function get_icon()       { return 'eicon-google-maps'; }
	public function get_categories() { return [ 'nk' ]; }
	public function get_style_depends(): array { return [ 'nk-werkgebied' ]; }
	public function get_script_depends(): array { return [ 'nk-werkgebied' ]; }

	protected function register_controls(): void {
		$cm        = \Elementor\Controls_Manager::class;
		$projecten = [ 'url' => nk_pagina_url( 'projecten' ) ];

		// Kop en legenda
		$this->start_controls_section( 'sectie_kop', [
			'label' => 'Kop',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'label', [
			'label'   => 'Label',
			'type'    => $cm::TEXT,
			'default' => 'Werkgebied',
		] );
		$this->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'Aan land en op zee',
		] );
		$this->add_control( 'intro', [
			'label'   => 'Intro',
			'type'    => $cm::TEXTAREA,
			'default' => 'Vanuit Westerbork werk ik door heel Noord-Nederland en offshore op de Noordzee. Elke pin is een afgeronde klus.',
		] );
		$this->add_control( 'legenda_onshore', [
			'label'   => 'Legenda onshore',
			'type'    => $cm::TEXT,
			'default'     => 'Onshore · {aantal} projecten',
			'description' => '{aantal} wordt het aantal projecten in dat werkgebied (uit het CMS) of het aantal pins (handmatig).',
		] );
		$this->add_control( 'legenda_offshore', [
			'label'   => 'Legenda offshore',
			'type'    => $cm::TEXT,
			'default' => 'Offshore · {aantal} projecten',
		] );
		$this->add_control( 'link_tekst', [
			'label'   => 'Linktekst',
			'type'    => $cm::TEXT,
			'default' => 'Bekijk alle projecten',
		] );
		$this->add_control( 'link', [
			'label'   => 'Link',
			'type'    => $cm::URL,
			'default' => $projecten,
		] );
		$this->end_controls_section();

		// Kaart
		$this->start_controls_section( 'sectie_kaart', [
			'label' => 'Kaart',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$this->add_control( 'projectbron', [
			'label'       => 'Pins en projectkaarten',
			'type'        => $cm::SELECT,
			'default'     => 'cms',
			'options'     => [ 'cms' => 'Uit het CMS (menu Projecten)', 'handmatig' => 'Handmatig in dit blok' ],
			'description' => 'Uit het CMS: elk project met een plek op de kaart wordt een pin; de kaarten rechts zijn de projecten met "Op de homepage".',
		] );
		$this->add_control( 'thuisbasis', [
			'label'     => 'Thuisbasis (pin)',
			'type'      => $cm::TEXT,
			'default'   => 'Westerbork · thuisbasis',
			'condition' => [ 'projectbron' => 'cms' ],
		] );
		$this->add_control( 'inzoomen', [
			'label'        => 'Inzoomen op de pins',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Vergroot de kaart rond de projecten, zodat ze niet allemaal in een hoekje staan. Met projecten op zee zoomt de kaart vanzelf minder ver in.',
			'condition'    => [ 'projectbron' => 'cms' ],
		] );
		$this->add_control( 'zee_label', [
			'label'   => 'Label zee',
			'type'    => $cm::TEXT,
			'default' => 'Noordzee',
		] );
		$pin = new \Elementor\Repeater();
		$pin->add_control( 'naam', [
			'label'       => 'Naam',
			'type'        => $cm::TEXT,
			'default'     => 'Project',
			'description' => 'Ook voor schermlezers als er geen label getoond wordt.',
		] );
		$pin->add_control( 'type', [
			'label'   => 'Soort',
			'type'    => $cm::SELECT,
			'default' => 'onshore',
			'options' => [
				'thuisbasis' => 'Thuisbasis',
				'onshore'    => 'Onshore',
				'offshore'   => 'Offshore',
			],
		] );
		$pin->add_control( 'x', [
			'label'       => 'Positie van links (%)',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'step'        => 0.1,
			'default'     => 50,
		] );
		$pin->add_control( 'y', [
			'label'   => 'Positie van boven (%)',
			'type'    => $cm::NUMBER,
			'min'     => 0,
			'max'     => 100,
			'step'    => 0.1,
			'default' => 50,
		] );
		$pin->add_control( 'label_tonen', [
			'label'        => 'Label tonen',
			'type'         => $cm::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		] );
		$pin->add_control( 'label_kant', [
			'label'     => 'Label aan de',
			'type'      => $cm::SELECT,
			'default'   => 'rechts',
			'options'   => [ 'rechts' => 'Rechterkant', 'links' => 'Linkerkant' ],
			'condition' => [ 'label_tonen' => 'yes' ],
		] );
		$pin->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );

		// Posities gemeten in Figma (kaart 680 x 520), als percentage van het middelpunt van de pin.
		$p = function ( string $naam, string $type, float $x, float $y, string $kant = '' ) use ( $projecten ): array {
			return [
				'naam'        => $naam,
				'type'        => $type,
				'x'           => round( $x / 680 * 100, 1 ),
				'y'           => round( $y / 520 * 100, 1 ),
				'label_tonen' => $kant ? 'yes' : '',
				'label_kant'  => $kant ?: 'rechts',
				'link'        => $projecten,
			];
		};
		$this->add_control( 'pins', [
			'label'       => 'Pins',
			'condition'   => [ 'projectbron' => 'handmatig' ],
			'type'        => $cm::REPEATER,
			'fields'      => $pin->get_controls(),
			'title_field' => '{{{ naam }}}',
			'default'     => [
				$p( 'Westerbork · thuisbasis', 'thuisbasis', 510, 246.5, 'links' ),
				$p( 'Emmen · pompfundatie', 'onshore', 567, 364.5, 'links' ),
				$p( 'Groningen', 'onshore', 477, 154.5, 'rechts' ),
				$p( 'Zuivelfabriek, Drenthe', 'onshore', 407, 314.5, 'rechts' ),
				$p( 'Onshore project', 'onshore', 567, 197 ),
				$p( 'Onshore project', 'onshore', 437, 387 ),
				$p( 'Onshore project', 'onshore', 607, 407 ),
				$p( 'Onshore project', 'onshore', 527, 87 ),
				$p( 'Windpark Noordzee · gearbox', 'offshore', 47, 154.5, 'rechts' ),
				$p( 'Offshore project', 'offshore', 97, 307 ),
				$p( 'Offshore project', 'offshore', 237, 67 ),
				$p( 'Offshore project', 'offshore', 67, 427 ),
			],
		] );
		$this->end_controls_section();

		// Projecten
		$this->start_controls_section( 'sectie_projecten', [
			'label' => 'Projecten',
			'tab'   => $cm::TAB_CONTENT,
		] );
		$kaart = new \Elementor\Repeater();
		$kaart->add_control( 'foto', [
			'label' => 'Foto',
			'type'  => $cm::MEDIA,
		] );
		$kaart->add_control( 'tags', [
			'label'   => 'Tags',
			'type'    => $cm::TEXT,
			'default' => 'Onshore · PE/NTA lassen',
		] );
		$kaart->add_control( 'titel', [
			'label'   => 'Titel',
			'type'    => $cm::TEXT,
			'default' => 'PE-leidingwerk koelwatercircuit',
		] );
		$kaart->add_control( 'meta', [
			'label'   => 'Gegevens',
			'type'    => $cm::TEXT,
			'default' => 'Voedingsmiddelenindustrie, Emmen · 2026',
		] );
		$kaart->add_control( 'voor_en_na', [
			'label'        => 'Badge "Voor en na"',
			'type'         => $cm::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
		] );
		$kaart->add_control( 'link', [
			'label' => 'Link',
			'type'  => $cm::URL,
		] );
		$kaart->add_control( 'kaart_x', [
			'label'       => 'Plek op de kaart, van links (%)',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'step'        => 0.1,
			'description' => 'Leeg laten: geen markering op de kaart. Neem de waarden van een pin over.',
		] );
		$kaart->add_control( 'kaart_y', [
			'label' => 'Plek op de kaart, van boven (%)',
			'type'  => $cm::NUMBER,
			'min'   => 0,
			'max'   => 100,
			'step'  => 0.1,
		] );
		$this->add_control( 'projecten', [
			'label'       => 'Projectkaarten',
			'condition'   => [ 'projectbron' => 'handmatig' ],
			'type'        => $cm::REPEATER,
			'fields'      => $kaart->get_controls(),
			'title_field' => '{{{ titel }}}',
			'default'     => [
				[ 'tags' => 'Onshore · Onderhoudsstop', 'titel' => 'Onderhoudsstop zuivelfabriek', 'meta' => 'Drenthe · 2026 · 3 weken · 40 monteurs', 'link' => $projecten, 'kaart_x' => 59.9, 'kaart_y' => 60.5 ],
				[ 'tags' => 'Offshore · WTB en rotating', 'titel' => 'Revisie gearbox windturbine', 'meta' => 'Noordzee · 2026 · 5 dagen', 'link' => $projecten, 'kaart_x' => 6.9, 'kaart_y' => 29.7 ],
				[ 'tags' => 'Onshore · PE/NTA lassen', 'titel' => 'Nieuw PE-leidingwerk koelwater', 'meta' => 'Emmen · 2026 · 2 weken', 'link' => $projecten, 'kaart_x' => 83.4, 'kaart_y' => 70.1 ],
			],
		] );
		$this->add_control( 'kaart_mee', [
			'label'        => 'Kaart blijft staan bij scrollen',
			'type'         => $cm::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Op desktop blijft de kaart links in beeld terwijl rechts de projecten voorbij scrollen.',
		] );
		$this->add_control( 'scroll_tempo', [
			'label'       => 'Tempo van de projecten (%)',
			'type'        => $cm::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 30, 'max' => 100, 'step' => 5 ] ],
			'default'     => [ 'unit' => '%', 'size' => 60 ],
			'description' => '100% beweegt even snel als de pagina; lager is trager.',
			'condition'   => [ 'kaart_mee' => 'yes' ],
		] );
		$this->end_controls_section();
	}

	private function link( array $s ): string {
		if ( $s['link_tekst'] === '' || empty( $s['link']['url'] ) ) {
			return '';
		}
		return '<span>' . esc_html( $s['link_tekst'] ) . '</span>' . nk_icoon( 'pijl', 20 );
	}

	// Pins op (bijna) dezelfde plek, zoals twee projecten in Emmen, een stukje uit elkaar zetten.
	private function uit_elkaar( array $pins ): array {
		$stappen = [ [ 2.2, 0 ], [ -2.2, 0 ], [ 0, 2.8 ], [ 0, -2.8 ], [ 2.2, 2.8 ], [ -2.2, -2.8 ], [ 2.2, -2.8 ], [ -2.2, 2.8 ] ];
		$gezet   = [];
		foreach ( $pins as &$pin ) {
			foreach ( array_merge( [ [ 0, 0 ] ], $stappen ) as [ $dx, $dy ] ) {
				$x = max( 2, min( 98, $pin['x'] + $dx ) );
				$y = max( 2, min( 98, $pin['y'] + $dy ) );
				$vrij = true;
				foreach ( $gezet as [ $gx, $gy ] ) {
					if ( abs( $gx - $x ) < 2 && abs( $gy - $y ) < 2.6 ) {
						$vrij = false;
						break;
					}
				}
				if ( $vrij ) {
					break;
				}
			}
			$pin['x'] = $x;
			$pin['y'] = $y;
			$gezet[]  = [ $x, $y ];
		}
		unset( $pin );
		return $pins;
	}

	/**
	 * Inzoomen: de grootste vergroting (tot 1,5x) waarbij alle pins ruim binnen de kaart vallen
	 * en de kust met het label Noordzee in beeld blijft, zodat herkenbaar blijft wat de kaart is.
	 * Een punt p komt op o + (p - o) * z; o ligt tussen 0 en 100, zodat de ondergrond de kaart blijft vullen.
	 * Per vergroting kiest hij de o waarbij de pins het dichtst bij het midden staan.
	 */
	private function zoom( array $pins ): ?array {
		if ( count( $pins ) < 2 ) {
			return null;
		}
		$xs = array_column( $pins, 'x' );
		$ys = array_column( $pins, 'y' );
		// Punten die in beeld moeten blijven: het zeelabel en een stuk kust eronder.
		$vast = [ [ 10.3, 17.3, 2, 75 ], [ 20, 45, 2, 95 ] ];
		$beste_o = function ( array $waarden, float $z, int $as ) use ( $vast ): ?float {
			$midden = ( min( $waarden ) + max( $waarden ) ) / 2;
			$beste  = null;
			$score  = INF;
			for ( $o = 0; $o <= 100; $o++ ) {
				$lo = $as ? 10 : 12;
				$hi = $as ? 90 : 88;
				$ok = true;
				foreach ( $waarden as $w ) {
					$m = $o + ( $w - $o ) * $z;
					if ( $m < $lo || $m > $hi ) { $ok = false; break; }
				}
				foreach ( $vast as $v ) {
					$m = $o + ( $v[ $as ] - $o ) * $z;
					$min = $as ? 2 : $v[2];
					$max = $as ? 95 : $v[3];
					if ( $m < $min || $m > $max ) { $ok = false; break; }
				}
				if ( ! $ok ) continue;
				$afwijking = abs( $o + ( $midden - $o ) * $z - 50 );
				if ( $afwijking < $score ) { $score = $afwijking; $beste = (float) $o; }
			}
			return $beste;
		};
		for ( $z = 1.5; $z > 1.05; $z -= 0.05 ) {
			$ox = $beste_o( $xs, $z, 0 );
			$oy = $beste_o( $ys, $z, 1 );
			if ( $ox !== null && $oy !== null ) {
				return [ 'z' => round( $z, 2 ), 'ox' => $ox, 'oy' => $oy ];
			}
		}
		return null;
	}

	private function zoom_plek( array $zoom, float $x, float $y ): array {
		return [
			round( $zoom['ox'] + ( $x - $zoom['ox'] ) * $zoom['z'], 2 ),
			round( $zoom['oy'] + ( $y - $zoom['oy'] ) * $zoom['z'], 2 ),
		];
	}

	// Pins en projectkaarten, uit het CMS of uit de handmatige invoer.
	private function gegevens( array $s ): array {
		if ( ( $s['projectbron'] ?? 'cms' ) !== 'handmatig' ) {
			$pins = [];
			if ( ( $s['thuisbasis'] ?? '' ) !== '' ) {
				[ $tx, $ty ] = nk_kaart_plek( NK_THUISBASIS[0], NK_THUISBASIS[1] );
				$pins[] = [ 'naam' => (string) $s['thuisbasis'], 'type' => 'thuisbasis', 'x' => $tx, 'y' => $ty, 'label' => true, 'kant' => 'links', 'link' => '' ];
			}
			$alle   = nk_projecten();
			$aantal = array_count_values( array_column( $alle, 'werkgebied' ) );
			foreach ( $alle as $p ) {
				if ( ! $p['op_kaart'] ) continue;
				$pins[] = [
					'id'    => $p['id'],
					'naam'  => $p['kaart_naam'] ?: $p['titel'],
					'type'  => $p['werkgebied'],
					'x'     => $p['x'],
					'y'     => $p['y'],
					'label' => $p['kaart_naam'] !== '',
					'kant'  => $p['x'] > 75 ? 'links' : 'rechts',
					'link'  => $p['link'],
				];
			}
			$pins    = $this->uit_elkaar( $pins );
			$zoom    = ( $s['inzoomen'] ?? 'yes' ) === 'yes' ? $this->zoom( $pins ) : null;
			if ( $zoom ) {
				foreach ( $pins as &$pin ) {
					[ $pin['x'], $pin['y'] ] = $this->zoom_plek( $zoom, $pin['x'], $pin['y'] );
				}
				unset( $pin );
			}
			$plekken = array_column( array_filter( $pins, fn( $pin ) => ! empty( $pin['id'] ) ), null, 'id' );
			$kaarten = nk_projecten( [ 'op_home' => true ] );
			foreach ( $kaarten as &$k ) {
				// De markering bij het scrollen valt precies op de (eventueel verschoven) pin.
				if ( isset( $plekken[ $k['id'] ] ) ) {
					$k['x'] = $plekken[ $k['id'] ]['x'];
					$k['y'] = $plekken[ $k['id'] ]['y'];
				}
			}
			unset( $k );
			return [ $pins, $kaarten, $aantal, $zoom ];
		}

		$pins = [];
		foreach ( (array) ( $s['pins'] ?? [] ) as $pin ) {
			$pins[] = [
				'naam'  => (string) $pin['naam'],
				'type'  => in_array( $pin['type'], [ 'thuisbasis', 'onshore', 'offshore' ], true ) ? $pin['type'] : 'onshore',
				'x'     => max( 0, min( 100, (float) $pin['x'] ) ),
				'y'     => max( 0, min( 100, (float) $pin['y'] ) ),
				'label' => $pin['label_tonen'] === 'yes',
				'kant'  => $pin['label_kant'] === 'links' ? 'links' : 'rechts',
				'link'  => nk_link_attrs( $pin['link'] ?? [] ),
			];
		}
		$kaarten = [];
		foreach ( (array) ( $s['projecten'] ?? [] ) as $k ) {
			$kaarten[] = nk_project_normaliseer( [
				'titel'   => (string) $k['titel'],
				'tags'    => (string) $k['tags'],
				'meta'    => (string) $k['meta'],
				'foto'    => $k['foto'] ?? [],
				'voor_na' => ( $k['voor_en_na'] ?? '' ) === 'yes',
				'link'    => nk_link_attrs( $k['link'] ?? [] ),
				'x'       => $k['kaart_x'] ?? '',
				'y'       => $k['kaart_y'] ?? '',
			] );
		}
		return [ $pins, $kaarten, array_count_values( array_column( $pins, 'type' ) ), null ];
	}

	protected function render(): void {
		$s    = $this->get_settings_for_display();
		$link = $this->link( $s );
		[ $pins, $kaarten, $tellers, $zoom ] = $this->gegevens( $s );
		// Bij inzoomen schaalt de ondergrond mee vanuit hetzelfde punt als de pins.
		$ondergrond_stijl = $zoom ? sprintf( ' style="transform:scale(%s);transform-origin:%s%% %s%%"', $zoom['z'], $zoom['ox'], $zoom['oy'] ) : '';
		$zee              = $zoom ? $this->zoom_plek( $zoom, 10.3, 17.3 ) : [ 10.3, 17.3 ];
		$zee_zichtbaar    = $zee[0] >= 0 && $zee[0] <= 80 && $zee[1] >= 2 && $zee[1] <= 90;
		$aantal = fn( string $type ) => (string) ( $tellers[ $type ] ?? 0 );
		$legenda = [
			'onshore'  => str_replace( '{aantal}', $aantal( 'onshore' ), (string) $s['legenda_onshore'] ),
			'offshore' => str_replace( '{aantal}', $aantal( 'offshore' ), (string) $s['legenda_offshore'] ),
		];
		?>
		<?php $mee = ( $s['kaart_mee'] ?? 'yes' ) === 'yes' && $kaarten; ?>
		<?php $tempo = max( 30, min( 100, (int) ( $s['scroll_tempo']['size'] ?? 60 ) ) ); ?>
		<div class="nk-werkgebied<?php echo $mee ? ' nk-werkgebied--mee' : ''; ?>" data-nk-werkgebied data-tempo="<?php echo esc_attr( (string) $tempo ); ?>">
			<div class="nk-werkgebied__boven">
				<div class="nk-werkgebied__kop">
					<?php echo nk_sectiekop( (string) $s['label'], (string) $s['titel'], (string) $s['intro'] ); ?>
					<ul class="nk-werkgebied__legenda">
						<?php foreach ( $legenda as $type => $tekst ) : ?>
							<?php if ( $tekst !== '' ) : ?>
								<li><span class="nk-werkgebied__bol nk-werkgebied__bol--<?php echo esc_attr( $type ); ?>" aria-hidden="true"></span><?php echo nk_icoon( $type, 20 ); ?><span><?php echo esc_html( $tekst ); ?></span></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
					<?php if ( $link ) : ?>
						<a class="nk-pijllink nk-werkgebied__link"<?php echo nk_link_attrs( $s['link'] ); ?>><?php echo $link; ?></a>
					<?php endif; ?>
				</div>

				<div class="nk-werkgebied__kaart" role="group" aria-label="<?php echo esc_attr( 'Kaart: ' . $s['titel'] ); ?>">
					<img class="nk-werkgebied__ondergrond" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/home/werkgebied-kaart.svg' ); ?>" alt="" width="680" height="520" loading="lazy"<?php echo $ondergrond_stijl; // phpcs:ignore ?>>
					<?php if ( $s['zee_label'] !== '' && $zee_zichtbaar ) : ?>
						<span class="nk-werkgebied__zee" aria-hidden="true"<?php echo $zoom ? sprintf( ' style="left:%s%%;top:%s%%"', $zee[0], $zee[1] ) : ''; // phpcs:ignore ?>><?php echo esc_html( $s['zee_label'] ); ?></span>
					<?php endif; ?>
					<?php foreach ( $pins as $pin ) : ?>
						<?php
						$klassen = 'nk-pin nk-pin--' . $pin['type'] . ( $pin['label'] ? ' nk-pin--label nk-pin--' . $pin['kant'] : '' );
						$tag     = $pin['link'] !== '' ? 'a' : 'span';
						$stijl   = sprintf( 'left:%s%%;top:%s%%', esc_attr( (string) $pin['x'] ), esc_attr( (string) $pin['y'] ) );
						?>
						<<?php echo $tag; ?> class="<?php echo esc_attr( $klassen ); ?>" style="<?php echo $stijl; ?>"<?php echo $tag === 'a' ? $pin['link'] : ''; // phpcs:ignore ?>>
							<span class="nk-pin__bol" aria-hidden="true"></span>
							<span class="nk-pin__label<?php echo $pin['label'] ? '' : ' nk-sr-only'; ?>"><?php echo esc_html( $pin['naam'] ); ?></span>
						</<?php echo $tag; ?>>
					<?php endforeach; ?>
					<?php if ( $mee ) : ?>
						<?php // Markering van het project dat rechts in beeld is (werkgebied.js). ?>
						<span class="nk-werkgebied__focus" data-nk-focus hidden aria-hidden="true">
							<span class="nk-werkgebied__focusbol"></span>
							<span class="nk-werkgebied__focuslabel" data-nk-focus-label></span>
						</span>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $kaarten ) : ?>
				<ul class="nk-werkgebied__projecten">
					<?php foreach ( $kaarten as $kaart ) : ?>
						<?php
						$tag  = $kaart['link'] !== '' ? 'a' : 'div';
						$plek = $mee && $kaart['op_kaart'] ? sprintf( ' data-x="%s" data-y="%s"', esc_attr( (string) $kaart['x'] ), esc_attr( (string) $kaart['y'] ) ) : '';
						?>
						<li data-nk-project<?php echo $plek; // phpcs:ignore ?> data-titel="<?php echo esc_attr( $kaart['titel'] ); ?>">
							<<?php echo $tag; ?> class="nk-projectkaart"<?php echo $kaart['link']; // phpcs:ignore ?>>
								<span class="nk-projectkaart__beeld">
									<?php echo nk_beeld( $kaart['foto'], 'large', '', (string) $kaart['titel'] ); ?>
									<?php if ( $kaart['voor_na'] ) : ?>
										<span class="nk-projectkaart__badge">Voor en na</span>
									<?php endif; ?>
								</span>
								<span class="nk-projectkaart__inhoud">
									<?php if ( $kaart['tags'] !== '' ) : ?>
										<span class="nk-projectkaart__tags"><?php echo esc_html( $kaart['tags'] ); ?></span>
									<?php endif; ?>
									<span class="nk-projectkaart__titel"><?php echo esc_html( $kaart['titel'] ); ?></span>
									<?php if ( $kaart['meta'] !== '' ) : ?>
										<span class="nk-projectkaart__meta"><?php echo esc_html( $kaart['meta'] ); ?></span>
									<?php endif; ?>
								</span>
							</<?php echo $tag; ?>>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $link ) : ?>
				<a class="nk-pijllink nk-werkgebied__link nk-werkgebied__link--mobiel"<?php echo nk_link_attrs( $s['link'] ); ?>><?php echo $link; ?></a>
			<?php endif; ?>
		</div>
		<?php
	}
}
