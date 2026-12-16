<?php
/**
 * Mobiel menu: overlay in antraciet over het hele scherm.
 * Openen via de menuknop in header.php (data-nk-menu-knop), gedrag in assets/js/globaal.js.
 */

defined( 'ABSPATH' ) || exit;

$voornaam = nk_voornaam();
?>
<div class="nk-mobielmenu" id="nk-mobiel-menu" role="dialog" aria-modal="true" aria-label="Menu" hidden data-nk-mobielmenu>
	<div class="nk-mobielmenu__kop">
		<p class="nk-mobielmenu__label">Menu</p>
		<button class="nk-mobielmenu__sluit" type="button" data-nk-menu-sluit>
			<?php echo nk_icoon( 'sluiten', 28 ); ?>
			<span class="nk-sr-only">Menu sluiten</span>
		</button>
	</div>

	<nav class="nk-mobielmenu__nav" aria-label="Hoofdmenu mobiel">
		<ul class="nk-mobielmenu__lijst">
			<?php foreach ( nk_hoofdnavigatie() as $sleutel => $item ) :
				$actief = nk_is_actief( $item['pad'] );
				?>
				<li class="nk-mobielmenu__item<?php echo ! empty( $item['megamenu'] ) ? ' nk-mobielmenu__item--sub' : ''; ?>">
					<a class="nk-mobielmenu__link<?php echo $actief ? ' is-actief' : ''; ?>" href="<?php echo esc_url( nk_pagina_url( $item['pad'] ) ); ?>"<?php echo $actief ? ' aria-current="page"' : ''; ?>>
						<span><?php echo esc_html( $item['titel'] ); ?></span>
						<?php echo nk_icoon( 'pijl', 20 ); ?>
					</a>
					<?php if ( ! empty( $item['megamenu'] ) ) : ?>
						<ul class="nk-mobielmenu__sub">
							<?php foreach ( nk_diensten() as $groep ) :
								foreach ( $groep['diensten'] as $dienst ) : ?>
									<li>
										<a class="nk-mobielmenu__sublink" href="<?php echo esc_url( nk_pagina_url( $dienst['pad'] ) ); ?>">
											<span><?php echo esc_html( $dienst['titel'] ); ?></span>
											<?php echo nk_icoon( 'pijl', 20 ); ?>
										</a>
									</li>
								<?php endforeach;
							endforeach; ?>
						</ul>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<div class="nk-mobielmenu__contact">
		<?php
		echo nk_knop( trim( 'Bel ' . $voornaam ) . ': ' . nk_optie( 'telefoon' ), nk_tel_href(), 'primair' );
		if ( nk_optie( 'whatsapp' ) ) {
			echo nk_knop( trim( 'WhatsApp ' . $voornaam ), nk_whatsapp_href( nk_globaal_optie( 'whatsapp_tekst' ) ), 'antraciet', [
				'attrs' => [ 'target' => '_blank', 'rel' => 'noopener' ],
			] );
		}
		echo nk_beschikbaarheid( 'donker' );
		?>
	</div>
</div>
