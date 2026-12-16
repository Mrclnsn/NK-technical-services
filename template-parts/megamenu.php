<?php
/**
 * Megamenu Diensten (desktop). Staat binnen <li class="nk-nav__item--mega"> in header.php.
 * Openen en sluiten regelt assets/js/globaal.js via .is-open op het menu-item.
 */

defined( 'ABSPATH' ) || exit;

$i = 0;
?>
<div class="nk-mega" id="nk-megamenu" data-nk-mega>
	<div class="container nk-mega__binnen">
		<?php foreach ( nk_diensten() as $sleutel => $groep ) : ?>
			<div class="nk-mega__kolom">
				<p class="nk-mega__kop" id="nk-mega-<?php echo esc_attr( $sleutel ); ?>">
					<?php echo nk_icoon( $groep['icoon'], 18 ); ?>
					<span><?php echo esc_html( $groep['titel'] ); ?></span>
				</p>
				<ul class="nk-mega__lijst" aria-labelledby="nk-mega-<?php echo esc_attr( $sleutel ); ?>">
					<?php foreach ( $groep['diensten'] as $dienst ) : ?>
						<li style="--i: <?php echo (int) $i++; ?>">
							<a class="nk-mega__item" href="<?php echo esc_url( nk_pagina_url( $dienst['pad'] ) ); ?>">
								<span class="nk-mega__tekst">
									<span class="nk-mega__titel"><?php echo esc_html( $dienst['titel'] ); ?></span>
									<?php if ( ! empty( $dienst['kort'] ) ) : ?>
										<span class="nk-mega__kort"><?php echo esc_html( $dienst['kort'] ); ?></span>
									<?php endif; ?>
								</span>
								<?php echo nk_icoon( 'pijl', 20 ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>

		<div class="nk-mega__cta">
			<p class="nk-mega__cta-titel">Staat jouw klus er niet tussen?</p>
			<p class="nk-mega__cta-tekst">Neem contact op. Vaak kan ik het zelf, en anders weet ik wie het wel kan.</p>
			<?php echo nk_knop( 'Neem contact op', nk_pagina_url( 'contact' ), 'antraciet' ); ?>
		</div>
	</div>
</div>
