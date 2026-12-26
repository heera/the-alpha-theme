<?php
/**
 * Home Blog band: the sideways row of posts, wherever cards sit side by side.
 *
 * The page prints the latest three cards as always. theme.js turns them into a
 * row that slides, and asks this endpoint for the next three just before the
 * reader gets there. Without JavaScript, or if a request fails, the three cards
 * and "View all posts" remain.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Cards per request. Also what the page itself prints. */
const THE_ALPHA_RAIL_STEP = 3;

/** ⭐ HIS CALL, 2026-12-27: the row stops here and hands over to the Blog page. */
const THE_ALPHA_RAIL_MAX = 12;

/** Query for one batch; page 1 is the three cards printed with the page. */
function the_alpha_rail_query( $page = 1 ) {
	return new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => THE_ALPHA_RAIL_STEP,
		'paged'               => $page,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );
}

/** How many posts the row can reach on this site. */
function the_alpha_rail_total() {
	return min( THE_ALPHA_RAIL_MAX, (int) wp_count_posts( 'post' )->publish );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'the-alpha/v1', '/blog-cards', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true', // Published posts, already public.
		'args'                => array(
			'page' => array(
				'type'     => 'integer',
				'required' => true,
				'minimum'  => 2,
				'maximum'  => (int) ceil( THE_ALPHA_RAIL_MAX / THE_ALPHA_RAIL_STEP ),
			),
		),
		'callback'            => function ( WP_REST_Request $request ) {
			$query = the_alpha_rail_query( (int) $request['page'] );
			ob_start();
			while ( $query->have_posts() ) {
				$query->the_post();
				get_template_part( 'template-parts/card' );
			}
			wp_reset_postdata();
			return array( 'html' => ob_get_clean() );
		},
	) );
} );
