<?php
/**
 * Section: Latest blog posts (3 most recent; a short row shows 2, see main.css #blog .cards).
 * Where cards sit side by side the row slides sideways to the latest 12 (inc/blog-rail.php).
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ta_blog = get_page_by_path( 'blog' );
$ta_blog_url = $ta_blog ? get_permalink( $ta_blog ) : the_alpha_page_url( 'blog' );

$ta_latest = the_alpha_rail_query();
?>
<section id="blog" class="section" aria-label="<?php esc_attr_e( 'Latest writing', 'the-alpha' ); ?>">
	<div class="wrap">
		<div class="reveal" style="margin-bottom:2.4rem;">
			<p class="eyebrow"><?php esc_html_e( 'Read', 'the-alpha' ); ?></p>
			<h2 class="section-heading"><?php esc_html_e( 'Latest from the blog', 'the-alpha' ); ?></h2>
			<p class="lede"><?php esc_html_e( 'I write about building software, designing systems, and the decisions that make products work in the real world. I also write about fragrance, a craft I have explored for years. Both are things I enjoy deeply, and both keep teaching me to look closer, think carefully, and appreciate the details. This is a place for sharing what I learn, what I build, and the ideas that stay with me along the way.', 'the-alpha' ); ?></p>
		</div>

		<?php if ( $ta_latest->have_posts() ) : ?>
			<div class="cards reveal" id="blog-cards" data-total="<?php echo esc_attr( the_alpha_rail_total() ); ?>" data-src="<?php echo esc_url( rest_url( 'the-alpha/v1/blog-cards' ) ); ?>">
				<?php
				while ( $ta_latest->have_posts() ) :
					$ta_latest->the_post();
					get_template_part( 'template-parts/card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php // The row's last card; theme.js adds it once every post is in. ?>
			<template id="blog-rail-end"><a class="card card--end" href="<?php echo esc_url( $ta_blog_url ); ?>">
				<?php $ta_count = (int) wp_count_posts( 'post' )->publish; ?>
				<span class="card--end__kicker"><?php esc_html_e( 'On the blog', 'the-alpha' ); ?></span>
				<span class="card--end__count"><?php echo esc_html( number_format_i18n( $ta_count ) ); ?></span>
				<span class="card--end__rule" aria-hidden="true"></span>
				<span class="card--end__text"><?php echo esc_html( _n( 'post on software and perfume', 'posts on software and perfume', $ta_count, 'the-alpha' ) ); ?></span>
				<span class="card--end__more"><?php esc_html_e( 'View all posts', 'the-alpha' ); ?></span>
			</a></template>

			<?php
			// "View all posts" is the one button; two quiet topic links branch off
			// it, left and right, on thin curved lines (CSS, .blog-cta--branched).
			// Topic lists on the Blog page, always shown: Technology = every post
			// outside Perfumery, Perfumery = its category (see the_alpha_topics()).
			?>
			<div class="section__cta blog-cta blog-cta--branched">
				<?php // The arrows show only while the row can slide (#blog.is-rail, set by theme.js). ?>
				<div class="blog-cta__row">
					<button type="button" data-rail="prev" aria-controls="blog-cards" aria-disabled="true" aria-label="<?php esc_attr_e( 'Newer posts', 'the-alpha' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg></button>
					<a class="btn btn--ghost blog-cta__main" href="<?php echo esc_url( $ta_blog_url ); ?>"><?php esc_html_e( 'View all posts', 'the-alpha' ); ?></a>
					<button type="button" data-rail="next" aria-controls="blog-cards" aria-label="<?php esc_attr_e( 'Older posts', 'the-alpha' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></button>
				</div>
				<nav class="blog-cta__topics" aria-label="<?php esc_attr_e( 'Posts by topic', 'the-alpha' ); ?>">
					<a class="blog-cta__topic blog-cta__topic--tech" href="<?php echo esc_url( the_alpha_tech_url() ); ?>">
						<svg class="blog-cta__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m8 8-4 4 4 4"/><path d="m16 8 4 4-4 4"/><path d="m13.5 5.5-3 13"/></svg>
						<?php esc_html_e( 'Technology', 'the-alpha' ); ?>
					</a>
					<a class="blog-cta__topic blog-cta__topic--perf" href="<?php echo esc_url( the_alpha_topic_url( 'perfumery' ) ); ?>">
						<svg class="blog-cta__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="8" y="10.5" width="8" height="9.5" rx="2.2"/><path d="M10.5 10.5V8h3v2.5"/><rect x="10" y="5" width="4" height="3" rx="0.8"/><path d="M16.5 5.5h2M16.8 8h2.2"/></svg>
						<?php esc_html_e( 'Perfumery', 'the-alpha' ); ?>
					</a>
				</nav>
			</div>
		<?php else : ?>
			<p class="lede"><?php esc_html_e( 'No posts published yet — check back soon.', 'the-alpha' ); ?></p>
		<?php endif; ?>
	</div>
</section>
