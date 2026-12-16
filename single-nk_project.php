<?php
/**
 * Projectpagina (post type nk_project, inc/extra-projecten.php).
 * Vaste opmaak met de bouwstenen van de blokken: paginakop, voor en na met resultaten
 * (NK Uitgelichte case), het verhaal, meer projecten (NK Projectoverzicht) en de CTA.
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$p          = nk_project( get_the_ID() );
	$met_voorna = $p['voor'] && $p['na'];
	$gegevens   = array_filter( [
		'Klant'      => $p['klant'],
		'Werk'       => $p['dienst'],
		'Plaats'     => $p['plaats'],
		'Jaar'       => $p['jaar'],
		'Duur'       => $p['duur'],
	] );
	$overzicht  = nk_pagina_url( 'projecten' );
	$meer       = nk_projecten( [ 'uitsluiten' => [ $p['id'] ], 'werkgebied' => $p['werkgebied'], 'aantal' => 3 ] );
	if ( count( $meer ) < 3 ) {
		$al   = array_merge( [ $p['id'] ], array_column( $meer, 'id' ) );
		$meer = array_merge( $meer, nk_projecten( [ 'uitsluiten' => $al, 'aantal' => 3 - count( $meer ) ] ) );
	}
	?>
	<section class="nk-sectie nk-sectie--kop">
		<div class="container">
			<div class="nk-paginakop nk-paginakop--foto nk-project__kop">
				<div class="nk-paginakop__tekst">
					<nav class="nk-paginakop__kruimel" aria-label="Kruimelpad">
						<ol>
							<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a></li>
							<li><a href="<?php echo esc_url( $overzicht ); ?>">Projecten</a></li>
							<li aria-current="page"><?php echo esc_html( $p['titel'] ); ?></li>
						</ol>
					</nav>
					<p class="nk-paginakop__label nk-label">
						<?php echo nk_icoon( $p['werkgebied'], 18 ); // phpcs:ignore ?>
						<span><?php echo esc_html( $p['tags'] ); ?></span>
					</p>
					<h1 class="nk-paginakop__titel nk-display"><?php echo esc_html( $p['titel'] ); ?></h1>
					<?php if ( $p['intro'] !== '' ) : ?>
						<p class="nk-paginakop__intro nk-intro"><?php echo esc_html( $p['intro'] ); ?></p>
					<?php endif; ?>
					<?php if ( $gegevens ) : ?>
						<dl class="nk-project__gegevens">
							<?php foreach ( $gegevens as $naam => $waarde ) : ?>
								<div>
									<dt><?php echo esc_html( $naam ); ?></dt>
									<dd><?php echo esc_html( $waarde ); ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
				</div>
				<div class="nk-paginakop__beeld">
					<?php echo nk_beeld( $p['foto'] ?: $p['na'], 'large', '', $p['titel'] ); // phpcs:ignore ?>
				</div>
			</div>
		</div>
	</section>

	<?php $resultaat = nk_project_resultaat( $p ); ?>
	<?php if ( $met_voorna || $resultaat !== '' ) : ?>
		<section class="nk-sectie nk-sectie--alt">
			<div class="container">
				<div class="nk-case">
					<?php if ( $met_voorna ) : ?>
						<?php echo nk_project_voorna( $p ); // phpcs:ignore ?>
					<?php endif; ?>
					<?php echo $resultaat; // phpcs:ignore ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( trim( get_the_content() ) !== '' ) : ?>
		<section class="nk-sectie">
			<div class="container">
				<div class="nk-project__verhaal">
					<?php the_content(); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php $fotoblok = nk_project_fotos( $p ); ?>
	<?php if ( $fotoblok !== '' ) : ?>
		<section class="nk-sectie">
			<div class="container nk-project__fotos">
				<?php echo nk_sectiekop( 'In beeld', 'Foto\'s van het werk' ); // phpcs:ignore ?>
				<?php echo $fotoblok; // phpcs:ignore WordPress.Security.EscapeOutput -- in nk_project_fotos() ge-escaped. ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $meer ) : ?>
		<section class="nk-sectie nk-sectie--alt">
			<div class="container">
				<div class="nk-project__meer">
					<div class="nk-project__meerkop">
						<?php echo nk_sectiekop( 'Meer projecten', 'Ander werk van ' . nk_voornaam() ); // phpcs:ignore ?>
						<a class="nk-pijllink" href="<?php echo esc_url( $overzicht ); ?>"><span>Alle projecten</span><?php echo nk_icoon( 'pijl', 20 ); // phpcs:ignore ?></a>
					</div>
					<ul class="nk-projectoverzicht__raster">
						<?php foreach ( $meer as $ander ) : ?>
							<li class="nk-projectoverzicht__item"><?php echo nk_project_kaart( $ander ); // phpcs:ignore ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="nk-sectie nk-sectie--donker nk-sectie--compact">
		<div class="container">
			<?php
			$knoppen = [
				'knop_tekst'  => 'Bel ' . nk_voornaam() . ': {telefoon}',
				'knop_actie'  => 'bellen',
				'knop2_tekst' => 'Stuur een bericht',
				'knop2_actie' => 'aanvraag',
			];
			?>
			<div class="nk-cta nk-cta--antraciet">
				<div class="nk-cta__beeld"><?php echo nk_portret( '', 'large' ); // phpcs:ignore ?></div>
				<div class="nk-cta__tekst">
					<?php echo nk_sectiekop( 'Zelf zo’n klus?', 'Bel me, dan kijken we wat er nodig is', 'Liever eerst een offerte? Stuur een bericht met wat er speelt. Ik reageer dezelfde werkdag.', [ 'stijl' => 'display', 'donker' => true ] ); // phpcs:ignore ?>
					<div class="nk-cta__acties">
						<?php echo nk_blok_knop( $knoppen, 'knop', 'primair' ) . nk_blok_knop( $knoppen, 'knop2', 'antraciet' ); // phpcs:ignore ?>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
