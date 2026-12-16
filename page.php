<?php
// Kale paginatemplate: widgets bepalen zelf hun breedte.
defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) {
	the_post();
	the_content();
}
get_footer();
