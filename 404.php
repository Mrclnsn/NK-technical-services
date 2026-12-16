<?php
// Terugval voor berichten, archieven en zoekresultaten.
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container nk-sectie">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'nk-artikel' ); ?>>
				<h1 class="nk-kop-1"><?php the_title(); ?></h1>
				<div class="nk-opmaak"><?php the_content(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<h1 class="nk-kop-1">Niets gevonden</h1>
		<p class="nk-intro">Deze pagina bestaat niet (meer). Ga terug naar de <a href="<?php echo esc_url( home_url( '/' ) ); ?>">homepage</a>.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
