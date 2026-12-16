<?php
/**
 * Zwevende knoppen: WhatsApp-knop met chatkaart (desktop en tablet)
 * en de mobiele actiebalk (bellen, WhatsApp, aanvraag).
 */

defined( 'ABSPATH' ) || exit;

$voornaam = nk_voornaam();
$logo     = get_template_directory_uri() . '/assets/img/whatsapp/';
$wa_url   = nk_optie( 'whatsapp' ) ? nk_whatsapp_href( nk_globaal_optie( 'whatsapp_tekst' ) ) : '';
?>
<?php if ( $wa_url ) : ?>
	<div class="nk-whatsapp" data-nk-whatsapp>
		<div class="nk-whatsapp__kaart" id="nk-whatsapp-kaart" role="dialog" aria-labelledby="nk-whatsapp-naam" hidden>
			<div class="nk-whatsapp__kop">
				<div class="nk-whatsapp__portret"><?php echo nk_portret( 'nk-whatsapp__foto' ); ?></div>
				<div>
					<p class="nk-whatsapp__naam" id="nk-whatsapp-naam"><?php echo esc_html( nk_globaal_optie( 'contactpersoon' ) ); ?></p>
					<p class="nk-whatsapp__sub"><?php echo esc_html( nk_globaal_optie( 'whatsapp_sub' ) ); ?></p>
				</div>
			</div>
			<div class="nk-whatsapp__bericht">
				<p class="nk-whatsapp__ballon"><?php echo esc_html( nk_globaal_optie( 'whatsapp_bericht' ) ); ?></p>
				<a class="nk-whatsapp__start" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">
					<img src="<?php echo esc_url( $logo . 'whatsapp-logo-donker.svg' ); ?>" width="20" height="20" alt="">
					<span>Open WhatsApp</span>
				</a>
			</div>
		</div>

		<button class="nk-whatsapp__knop" type="button" aria-expanded="false" aria-controls="nk-whatsapp-kaart" data-nk-whatsapp-knop>
			<span class="nk-whatsapp__icoon nk-whatsapp__icoon--logo"><img src="<?php echo esc_url( $logo . 'whatsapp-logo-wit.svg' ); ?>" width="32" height="32" alt=""></span>
			<span class="nk-whatsapp__icoon nk-whatsapp__icoon--sluiten"><?php echo nk_icoon( 'sluiten', 24 ); ?></span>
			<span class="nk-whatsapp__stip" aria-hidden="true" data-nk-online></span>
			<span class="nk-whatsapp__tooltip" aria-hidden="true">App met <?php echo esc_html( $voornaam ); ?></span>
			<span class="nk-sr-only">WhatsApp met <?php echo esc_html( $voornaam ); ?></span>
		</button>
	</div>
<?php endif; ?>

<nav class="nk-actiebalk" aria-label="Snel contact">
	<a class="nk-actiebalk__actie nk-actiebalk__actie--bel" href="<?php echo esc_url( nk_tel_href() ); ?>">
		<?php echo nk_icoon( 'telefoon', 24 ); ?>
		<span>Bel <?php echo esc_html( $voornaam ); ?></span>
	</a>
	<?php if ( $wa_url ) : ?>
		<a class="nk-actiebalk__actie" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">
			<?php echo nk_icoon( 'whatsapp', 24 ); ?>
			<span>WhatsApp</span>
		</a>
	<?php endif; ?>
	<button class="nk-actiebalk__actie" type="button" data-nk-aanvraag aria-controls="nk-aanvraagpaneel">
		<?php echo nk_icoon( 'mail', 24 ); ?>
		<span>Aanvraag</span>
	</button>
</nav>
