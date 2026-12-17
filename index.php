<?php
/**
 * Fallback / blog index.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<?php $ta_topic = the_alpha_blog_topic(); ?>
<div class="page-head<?php echo $ta_topic ? '' : ' page-head--bare'; ?>">
	<div class="wrap">
		<?php if ( $ta_topic ) : ?>
			<?php the_alpha_breadcrumb( array( the_alpha_crumb_blog(), array( the_alpha_topic_label( $ta_topic ) ) ) ); ?>
			<?php the_alpha_topic_head( $ta_topic ); ?>
		<?php else : ?>
			<?php the_alpha_breadcrumb( array( array( __( 'Blog', 'the-alpha' ) ) ) ); ?>
			<h1 class="page-title screen-reader-text">
				<?php
				$ta_posts_page = (int) get_option( 'page_for_posts' );
				echo esc_html( $ta_posts_page ? get_the_title( $ta_posts_page ) : __( 'Blog', 'the-alpha' ) );
				?>
			</h1>
			<?php the_alpha_blog_lede( $ta_posts_page ); ?>
		<?php endif; ?>
		<?php the_alpha_paper_filters(); ?>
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
				<p><?php esc_html_e( 'Nothing here yet.', 'the-alpha' ); ?></p>
				<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back home', 'the-alpha' ); ?></a>
			</div>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>
<?php
get_footer();
