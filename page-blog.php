<?php
/**
 * Template Name: Blog
 *
 * Full, paginated list of posts. Assign this template to a page named "Blog"
 * (the front section's "View all posts" button links to /blog/).
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ta_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$ta_args  = array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => (int) get_option( 'posts_per_page' ),
	'paged'          => $ta_paged,
);
// /blog/technology, /blog/perfumery: the topic lists (see the_alpha_topics()).
$ta_topic = the_alpha_blog_topic();
if ( $ta_topic ) {
	$ta_args = array_merge( $ta_args, the_alpha_topic_query_args( $ta_topic ) );
}
$ta_q = new WP_Query( $ta_args );
?>
<div class="page-head<?php echo $ta_topic ? '' : ' page-head--bare'; ?>">
	<div class="wrap">
		<?php if ( $ta_topic ) : ?>
			<?php the_alpha_breadcrumb( array( the_alpha_crumb_blog(), array( the_alpha_topic_label( $ta_topic ) ) ) ); ?>
			<?php the_alpha_topic_head( $ta_topic ); ?>
		<?php else : ?>
			<?php the_alpha_breadcrumb( array( array( __( 'Blog', 'the-alpha' ) ) ) ); ?>
			<h1 class="page-title screen-reader-text"><?php the_title(); ?></h1>
			<?php the_alpha_blog_lede( get_the_ID() ); ?>
		<?php endif; ?>
		<?php the_alpha_paper_filters(); ?>
	</div>
</div>

<div class="content-grid">
	<div>
		<?php if ( $ta_q->have_posts() ) : ?>
			<div class="post-list">
				<?php
				while ( $ta_q->have_posts() ) :
					$ta_q->the_post();
					get_template_part( 'template-parts/post-row' );
				endwhile;
				?>
			</div>

			<?php
			$ta_links = paginate_links( array(
				'total'     => $ta_q->max_num_pages,
				'current'   => $ta_paged,
				'mid_size'  => 1,
				'prev_text' => '&larr;',
				'next_text' => '&rarr;',
			) );
			if ( $ta_links ) {
				echo '<nav class="pagination" aria-label="' . esc_attr__( 'Posts', 'the-alpha' ) . '">' . wp_kses_post( $ta_links ) . '</nav>';
			}
			wp_reset_postdata();
			?>
		<?php else : ?>
			<div class="notice"><p><?php esc_html_e( 'No posts found.', 'the-alpha' ); ?></p></div>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
