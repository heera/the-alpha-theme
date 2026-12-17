<?php
/**
 * Paper look: Home. Printed on the front page next to the usual sections and
 * hidden until paper.css shows it, because the cached HTML serves every look.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ta_blog_url = the_alpha_page_url( 'blog' );
$ta_latest   = new WP_Query( array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 5,
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
) );

// The two topic lists (see the_alpha_topics()), with the main Home's icons.
$ta_topics = array(
	'technology' => '<path d="m8 8-4 4 4 4"/><path d="m16 8 4 4-4 4"/><path d="m13.5 5.5-3 13"/>',
	'perfumery'  => '<rect x="8" y="10.5" width="8" height="9.5" rx="2.2"/><path d="M10.5 10.5V8h3v2.5"/><rect x="10" y="5" width="4" height="3" rx="0.8"/><path d="M16.5 5.5h2M16.8 8h2.2"/>',
);
?>
<div class="paper-home">
	<section class="paper-landing" aria-label="<?php esc_attr_e( 'Introduction', 'the-alpha' ); ?>">
		<figure class="paper-pic">
			<?php // Lazy: never fetched while Paper is off. ?>
			<span class="paper-pic__tint"><img src="<?php echo esc_url( add_query_arg( 'v', the_alpha_asset_ver( 'assets/img/portrait-paper.webp' ), THE_ALPHA_URI . '/assets/img/portrait-paper.webp' ) ); ?>" width="480" height="640" loading="lazy" decoding="async" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></span>
		</figure>
		<div class="paper-name">
			<?php // Who he is, in short. The story itself is told once, on About. ?>
			<div>
				<p class="paper-lab"><?php esc_html_e( 'Hello, I build, I write & I dream', 'the-alpha' ); ?></p>
				<?php // Not an <h1>: the hidden hero in the same HTML already has the page's one. ?>
				<p class="paper-name__title" role="heading" aria-level="1"><?php bloginfo( 'name' ); ?></p>
				<?php // Non-breaking spaces inside each role, so a phone never splits one. ?>
				<p class="paper-name__tag"><?php esc_html_e( 'Software Developer · Fragrance Lover · Dreamer', 'the-alpha' ); ?></p>
			</div>
			<div class="paper-name__bio">
				<p class="paper-name__intro">
					<?php echo wp_kses_post( __( 'I lead the tech side of <a href="https://authlab.io/" target="_blank" rel="noopener">authLab</a> as CTO. Here I write about code, AI and the perfumes I love.', 'the-alpha' ) ); ?>
				</p>
				<p class="paper-name__more"><a href="<?php echo esc_url( home_url( user_trailingslashit( '/about' ) ) ); ?>"><?php esc_html_e( 'More about me →', 'the-alpha' ); ?></a></p>
			</div>
		</div>

		<nav class="paper-elsewhere" aria-label="<?php esc_attr_e( 'Find me on the web', 'the-alpha' ); ?>">
			<?php foreach ( the_alpha_paper_links() as $l ) : ?>
				<a href="<?php echo esc_url( $l[1] ); ?>" target="_blank" rel="me noopener"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $l[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hand-written SVG in the_alpha_paper_links(). ?></svg><?php echo esc_html( $l[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</section>

	<div class="paper-screen2">
		<section>
			<div class="paper-lab"><h2><?php esc_html_e( 'What I write about', 'the-alpha' ); ?></h2><button type="button" data-paper-search="categories" aria-haspopup="dialog"><?php esc_html_e( 'All topics →', 'the-alpha' ); ?></button></div>
			<div class="paper-topics">
				<?php
				foreach ( $ta_topics as $ta_slug => $ta_icon ) :
					$ta_count = new WP_Query( the_alpha_topic_query_args( $ta_slug ) + array(
						'post_type'           => 'post',
						'post_status'         => 'publish',
						'posts_per_page'      => 1,
						'fields'              => 'ids',
						'ignore_sticky_posts' => true,
					) );
					?>
					<a href="<?php echo esc_url( the_alpha_topic_url( $ta_slug ) ); ?>">
						<span class="paper-topics__head">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $ta_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hand-written SVG above. ?></svg>
							<b><?php echo esc_html( the_alpha_topic_label( $ta_slug ) ); ?></b>
							<small>
								<?php
								/* translators: %s: number of posts. */
								printf( esc_html( _n( '%s post', '%s posts', $ta_count->found_posts, 'the-alpha' ) ), esc_html( number_format_i18n( $ta_count->found_posts ) ) );
								?>
							</small>
						</span>
						<?php if ( the_alpha_topic_description( $ta_slug ) ) : ?>
							<span class="paper-topics__text"><?php echo esc_html( wptexturize( the_alpha_topic_description( $ta_slug ) ) ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<section>
			<div class="paper-lab"><h2><?php esc_html_e( 'Latest posts', 'the-alpha' ); ?></h2><a href="<?php echo esc_url( $ta_blog_url ); ?>"><?php esc_html_e( 'All posts →', 'the-alpha' ); ?></a></div>
			<ul class="paper-list">
				<?php
				while ( $ta_latest->have_posts() ) :
					$ta_latest->the_post();
					$ta_cat = get_the_category();
					?>
					<li><a href="<?php the_permalink(); ?>"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'M d' ) ); ?></time><span><?php the_title(); ?></span><small><?php echo esc_html( $ta_cat ? $ta_cat[0]->name : '' ); ?></small></a></li>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</ul>
		</section>
	</div>
</div>
