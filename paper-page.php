<?php
/**
 * Paper look: the About and Contact pages (see the_alpha_paper_page()).
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/paper', the_alpha_paper_page() );
get_footer();
