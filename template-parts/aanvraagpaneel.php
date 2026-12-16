<?php
/**
 * Aanvraagpaneel: schuift op desktop rechts in, op mobiel van onderen omhoog (bottom sheet).
 * Opent via elk element met data-nk-aanvraag. Met data-nk-aanvraag="storing" (sleutel of titel
 * van een keuze) is stap 1 al ingevuld en opent het paneel op stap 2.
 * Geladen via wp_footer (inc/extra-globaal.php), gedrag in assets/js/globaal.js.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="nk-paneel" id="nk-aanvraagpaneel" hidden data-nk-paneel>
	<div class="nk-paneel__overlay" data-nk-paneel-sluit></div>
	<div class="nk-paneel__venster" role="dialog" aria-modal="true" aria-labelledby="nk-paneel-titel">
		<div class="nk-paneel__greep" aria-hidden="true"></div>
		<div class="nk-paneel__kop">
			<div>
				<h2 class="nk-paneel__titel" id="nk-paneel-titel">Aanvraag</h2>
				<p class="nk-paneel__sub"><?php echo esc_html( nk_globaal_optie( 'contactpersoon' ) ); ?> · reactie dezelfde werkdag</p>
			</div>
			<button class="nk-paneel__sluit" type="button" data-nk-paneel-sluit>
				<?php echo nk_icoon( 'sluiten', 24 ); ?>
				<span class="nk-sr-only">Aanvraag sluiten</span>
			</button>
		</div>
		<div class="nk-paneel__inhoud">
			<?php echo nk_aanvraag_formulier( [ 'id' => 'nk-aanvraag-paneel', 'context' => 'paneel', 'kop_tag' => 'h3' ] ); ?>
		</div>
		<p class="nk-paneel__voet">
			<?php echo nk_icoon( 'telefoon', 20 ); ?>
			<a href="<?php echo esc_url( nk_tel_href() ); ?>">Spoed? Bel direct <?php echo esc_html( nk_optie( 'telefoon' ) ); ?></a>
		</p>
	</div>
</div>
