<?php
/**
 * Search results.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="page-head">
	<div class="wrap">
		<?php the_alpha_breadcrumb( array( the_alpha_crumb_blog(), array( __( 'Search', 'the-alpha' ) ) ) ); ?>
		<h1 class="page-title">
			<?php
			/* translators: %s: search query. */
			printf( esc_html__( 'Results for &ldquo;%s&rdquo;', 'the-alpha' ), esc_html( get_search_query() ) );
			?>
		</h1>
		<?php
		// The result count is the search page's description: same standfirst
		// and closing line as a category's, so the header doesn't sit empty.
		// Search finds pages too, so it counts "results", not "posts".
		if ( have_posts() ) :
			global $wp_query;
			$ta_found = (int) $wp_query->found_posts;
			?>
			<p class="lede page-lede">
				<?php
				/* translators: %s: number of search results. */
				printf( esc_html( _n( '%s result matches your search.', '%s results match your search, with the best matches first.', $ta_found, 'the-alpha' ) ), esc_html( number_format_i18n( $ta_found ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
</div>

<div class="content-grid">
	<div>
		<?php if ( have_posts() ) : ?>
			<div class="post-list">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/post-row' );
				endwhile;
				?>
			</div>
			<?php
			the_posts_pagination( array(
				'mid_size'  => 1,
				'prev_text' => '&larr;',
				'next_text' => '&rarr;',
				'class'     => 'pagination',
			) );
			?>
		<?php else : ?>
			<div class="notice">
				<p><?php esc_html_e( 'No matches. Try another phrase.', 'the-alpha' ); ?></p>
				<?php get_search_form(); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
