<?php
/**
 * Front page — the single-page experience (Home / About / Blog / Contact),
 * plus Paper's own Home, which replaces all four in that look.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part( 'template-parts/paper', 'home' );
get_template_part( 'template-parts/section', 'hero' );
get_template_part( 'template-parts/section', 'about' );
get_template_part( 'template-parts/section', 'blog' );
get_template_part( 'template-parts/section', 'contact' );

get_footer();
