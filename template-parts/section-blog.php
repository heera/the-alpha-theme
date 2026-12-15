<?php
/**
 * Section: Latest blog posts (3 most recent; a short row shows 2, see main.css #blog .cards).
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ta_blog = get_page_by_path( 'blog' );
$ta_blog_url = $ta_blog ? get_permalink( $ta_blog ) : the_alpha_page_url( 'blog' );

$ta_latest = new WP_Query( array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 3,
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
) );
?>
<section id="blog" class="section" aria-label="<?php esc_attr_e( 'Latest writing', 'the-alpha' ); ?>">
	<div class="wrap">
		<div class="reveal" style="margin-bottom:2.4rem;">
			<p class="eyebrow"><?php esc_html_e( 'Read', 'the-alpha' ); ?></p>
			<h2 class="section-heading"><?php esc_html_e( 'Latest from the blog', 'the-alpha' ); ?></h2>
			<p class="lede"><?php esc_html_e( 'I write about building software, designing systems, and the decisions that make products work in the real world. I also write about fragrance, a craft I have explored for years. Both are things I enjoy deeply, and both keep teaching me to look closer, think carefully, and appreciate the details. This is a place for sharing what I learn, what I build, and the ideas that stay with me along the way.', 'the-alpha' ); ?></p>
		</div>

		<?php if ( $ta_latest->have_posts() ) : ?>
			<div class="cards reveal">
				<?php
				while ( $ta_latest->have_posts() ) :
					$ta_latest->the_post();
					get_template_part( 'template-parts/card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>

			<?php
			// "View all posts" is the one button; two quiet topic links branch off
			// it, left and right, on thin curved lines (CSS, .blog-cta--branched).
			// Technology = every post outside Perfumery (/blog/technology; there
			// is no Technology category), Perfumery = its category archive.
			$ta_perfumery = get_category_by_slug( 'perfumery' );
			?>
			<div class="section__cta blog-cta<?php echo $ta_perfumery ? ' blog-cta--branched' : ''; ?>">
				<a class="btn btn--ghost blog-cta__main" href="<?php echo esc_url( $ta_blog_url ); ?>"><?php esc_html_e( 'View all posts', 'the-alpha' ); ?></a>
				<?php if ( $ta_perfumery ) : ?>
					<nav class="blog-cta__topics" aria-label="<?php esc_attr_e( 'Posts by topic', 'the-alpha' ); ?>">
						<a class="blog-cta__topic blog-cta__topic--tech" href="<?php echo esc_url( the_alpha_tech_url() ); ?>">
							<svg class="blog-cta__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m8 8-4 4 4 4"/><path d="m16 8 4 4-4 4"/><path d="m13.5 5.5-3 13"/></svg>
							<?php esc_html_e( 'Technology', 'the-alpha' ); ?>
						</a>
						<a class="blog-cta__topic blog-cta__topic--perf" href="<?php echo esc_url( get_category_link( $ta_perfumery ) ); ?>">
							<svg class="blog-cta__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="8" y="10.5" width="8" height="9.5" rx="2.2"/><path d="M10.5 10.5V8h3v2.5"/><rect x="10" y="5" width="4" height="3" rx="0.8"/><path d="M16.5 5.5h2M16.8 8h2.2"/></svg>
							<?php esc_html_e( 'Perfumery', 'the-alpha' ); ?>
						</a>
					</nav>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<p class="lede"><?php esc_html_e( 'No posts published yet — check back soon.', 'the-alpha' ); ?></p>
		<?php endif; ?>
	</div>
</section>
