<?php
/**
 * Vaste kop: topbalk + header. Op mobiel een compacte header met menuknop.
 * Megamenu en mobiel menu staan in template-parts/.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="nk-skiplink" href="#inhoud">Naar de inhoud</a>

<header class="nk-kop" data-nk-kop>
	<div class="nk-topbar">
		<div class="container nk-topbar__binnen">
			<p><?php echo esc_html( nk_optie( 'topbar_links' ) ); ?></p>
			<p><?php echo esc_html( nk_optie( 'topbar_rechts' ) ); ?></p>
		</div>
	</div>

	<div class="nk-header">
		<div class="container nk-header__binnen">
			<a class="nk-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" width="80" height="72" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ?: 'NK Technical Services' ); ?>">
			</a>

			<nav class="nk-nav" aria-label="Hoofdmenu">
				<ul class="nk-nav__lijst">
					<?php foreach ( nk_hoofdnavigatie() as $sleutel => $item ) :
						$actief = nk_is_actief( $item['pad'] );
						?>
						<li class="nk-nav__item<?php echo ! empty( $item['megamenu'] ) ? ' nk-nav__item--mega' : ''; ?>">
							<a class="nk-navlink<?php echo $actief ? ' is-actief' : ''; ?>" href="<?php echo esc_url( nk_pagina_url( $item['pad'] ) ); ?>"<?php echo $actief ? ' aria-current="page"' : ''; ?><?php echo ! empty( $item['megamenu'] ) ? ' aria-haspopup="true" aria-expanded="false" data-nk-mega-knop' : ''; ?>>
								<span><?php echo esc_html( $item['titel'] ); ?></span>
								<?php if ( ! empty( $item['megamenu'] ) ) echo nk_icoon( 'chevron-omlaag', 16 ); ?>
							</a>
							<?php if ( ! empty( $item['megamenu'] ) ) get_template_part( 'template-parts/megamenu' ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<a class="nk-btn nk-btn--secundair nk-header__bel" href="<?php echo esc_url( nk_tel_href() ); ?>">Bel <?php echo esc_html( nk_optie( 'telefoon' ) ); ?></a>
			</nav>

			<div class="nk-header__mobiel">
				<a class="nk-header__belicoon" href="<?php echo esc_url( nk_tel_href() ); ?>" aria-label="Bel <?php echo esc_attr( nk_optie( 'telefoon' ) ); ?>"><?php echo nk_icoon( 'telefoon', 24 ); ?></a>
				<button class="nk-header__menuknop" type="button" aria-expanded="false" aria-controls="nk-mobiel-menu" data-nk-menu-knop>
					<?php echo nk_icoon( 'menu', 24 ); ?>
					<span class="nk-sr-only">Menu</span>
				</button>
			</div>
		</div>
	</div>
</header>

<?php get_template_part( 'template-parts/mobiel-menu' ); ?>

<main id="inhoud" class="nk-main">
