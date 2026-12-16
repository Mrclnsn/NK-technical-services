<?php
/**
 * Footer in antraciet, diensten gegroepeerd per on- en offshore.
 */

defined( 'ABSPATH' ) || exit;

$socials = array_filter( [
	'linkedin'  => [ 'LinkedIn', nk_optie( 'linkedin' ) ],
	'instagram' => [ 'Instagram', nk_optie( 'instagram' ) ],
	'facebook'  => [ 'Facebook', nk_optie( 'facebook' ) ],
	'whatsapp'  => [ 'WhatsApp', nk_optie( 'whatsapp' ) ? nk_whatsapp_href() : '' ],
], fn( $s ) => $s[1] !== '' );
?>
</main>

<footer class="nk-footer">
	<div class="container">
		<div class="nk-footer__kolommen">
			<div class="nk-footer__merk">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" width="104" height="93" alt="NK Technical Services" loading="lazy">
				<p><?php echo esc_html( nk_optie( 'slogan' ) ); ?></p>
				<?php if ( $socials ) : ?>
					<ul class="nk-footer__socials">
						<?php foreach ( $socials as $icoon => [ $naam, $url ] ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $naam ); ?>"><?php echo nk_icoon( $icoon, 20 ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php foreach ( nk_diensten() as $groep ) : ?>
				<div class="nk-footer__kolom">
					<p class="nk-footer__kop"><?php echo esc_html( $groep['titel'] ); ?></p>
					<ul>
						<?php foreach ( $groep['diensten'] as $dienst ) : ?>
							<li><a href="<?php echo esc_url( nk_pagina_url( $dienst['pad'] ) ); ?>"><?php echo esc_html( $dienst['titel'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<div class="nk-footer__kolom">
				<p class="nk-footer__kop">NK</p>
				<ul>
					<?php
					// Volgorde zoals in het ontwerp.
					$nav = nk_hoofdnavigatie();
					foreach ( [ 'over-ons', 'projecten', 'certificeringen', 'contact' ] as $sleutel ) :
						$item = $nav[ $sleutel ]; ?>
						<li><a href="<?php echo esc_url( nk_pagina_url( $item['pad'] ) ); ?>"><?php echo esc_html( $item['titel'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>

			<div class="nk-footer__kolom nk-footer__kolom--contact">
				<p class="nk-footer__kop">Contact</p>
				<ul>
					<li><a href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo esc_html( nk_optie( 'telefoon' ) ); ?></a></li>
					<li><a href="mailto:<?php echo esc_attr( antispambot( nk_optie( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( nk_optie( 'email' ) ) ); ?></a></li>
					<li><?php echo esc_html( nk_optie( 'plaats' ) ); ?></li>
				</ul>
			</div>
		</div>

		<?php // Compacte footer voor mobiel (ontwerp "Footer mobiel"). ?>
		<div class="nk-footer__mobiel">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" width="73" height="65" alt="NK Technical Services" loading="lazy">
			<p class="nk-footer__slogan"><?php echo esc_html( nk_optie( 'slogan' ) ); ?></p>
			<nav class="nk-footer__snelmenu" aria-label="Footermenu">
				<?php
				$snel = [];
				foreach ( [ 'diensten' => 'Diensten', 'projecten' => 'Projecten', 'over-ons' => 'Over Nick', 'certificeringen' => 'Certificaten', 'contact' => 'Contact' ] as $pad => $titel ) {
					$snel[] = '<a href="' . esc_url( nk_pagina_url( $pad ) ) . '">' . esc_html( $titel ) . '</a>';
				}
				echo implode( '<span aria-hidden="true">·</span>', $snel ); // Alleen geëscapete onderdelen.
				?>
			</nav>
			<p class="nk-footer__contact">
				<a href="<?php echo esc_url( nk_tel_href() ); ?>"><?php echo esc_html( nk_optie( 'telefoon' ) ); ?></a><br>
				<a href="mailto:<?php echo esc_attr( antispambot( nk_optie( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( nk_optie( 'email' ) ) ); ?></a><br>
				<?php echo esc_html( nk_optie( 'plaats' ) ); ?>
			</p>
			<?php if ( $socials ) : ?>
				<ul class="nk-footer__socials">
					<?php foreach ( $socials as $icoon => [ $naam, $url ] ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $naam ); ?>"><?php echo nk_icoon( $icoon, 20 ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="nk-footer__onder">
			<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> NK Technical Services · KvK <?php echo esc_html( nk_optie( 'kvk' ) ); ?> · Btw <?php echo esc_html( nk_optie( 'btw' ) ); ?></p>
			<p>
				<?php
				$links = [];
				$links[] = nk_optie( 'privacy_url' ) ? '<a href="' . esc_url( nk_optie( 'privacy_url' ) ) . '">Privacy</a>' : 'Privacy';
				$links[] = nk_optie( 'voorwaarden_url' ) ? '<a href="' . esc_url( nk_optie( 'voorwaarden_url' ) ) . '">Algemene voorwaarden</a>' : 'Algemene voorwaarden';
				$links[] = 'nktechnicalservices.nl';
				echo implode( ' · ', $links ); // Bevat alleen geëscapete onderdelen.
				?>
			</p>
		</div>
	</div>
</footer>

<?php get_template_part( 'template-parts/zwevend' ); ?>

<?php wp_footer(); ?>
</body>
</html>
