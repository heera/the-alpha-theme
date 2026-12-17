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
$ta_first    = get_posts( array( 'numberposts' => 1, 'order' => 'ASC', 'fields' => 'ids' ) );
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

// Small line icons: 24px box, thin round strokes, no fills.
$ta_links = array(
	array( 'GitHub', 'https://github.com/heera', '<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/>' ),
	array( 'Stack Overflow', 'https://stackoverflow.com/users/741747/the-alpha', '<path d="M4 15v5h16v-5"/><path d="M8 16.5h8"/><path d="m8.4 12.8 7.8 1.6"/><path d="m9.7 8.9 7.1 3.6"/><path d="m12.3 5.3 5.8 5.3"/>' ),
	array( 'LinkedIn', 'https://www.linkedin.com/in/sheikh-heera', '<rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M8 10.5V17"/><path d="M8 7.2v.1"/><path d="M12 17v-3.6a2.4 2.4 0 0 1 4.8 0V17"/><path d="M12 10.5V17"/>' ),
	array( 'Twitter', 'https://x.com/heerasheikh', '<path d="M4 4l16 16"/><path d="M20 4l-6.6 6.6"/><path d="M10.6 13.4 4 20"/>' ),
	array( 'Facebook', 'https://www.facebook.com/sheikh.heera', '<path d="M15 3h-2.2A3.8 3.8 0 0 0 9 6.8V10H6.5v3.5H9V21h3.5v-7.5h2.7l.6-3.5h-3.3V7.4c0-.6.4-1 1-1H15z"/>' ),
	array( 'Pinterest', 'https://www.pinterest.com/sheikhheera', '<circle cx="12" cy="12" r="9"/><path d="m10.3 20.5 1.9-8"/><path d="M10.8 14.4c.6.6 1.5.9 2.4.7 2-.4 3.1-2.4 2.7-4.3-.4-1.9-2.3-3-4.3-2.7-2.3.4-3.7 2.5-3 4.6"/>' ),
	array( 'Fragrantica', 'https://www.fragrantica.com/member/1374163', '<rect x="7.5" y="10" width="9" height="11" rx="2.4"/><path d="M10.5 10V7.5h3V10"/><rect x="10" y="4" width="4" height="3.5" rx=".8"/>' ),
);
?>
<div class="paper-home">
	<section class="paper-landing" aria-label="<?php esc_attr_e( 'Introduction', 'the-alpha' ); ?>">
		<figure class="paper-pic">
			<?php // Lazy: never fetched while Paper is off. ?>
			<span class="paper-pic__tint"><img src="<?php echo esc_url( add_query_arg( 'v', the_alpha_asset_ver( 'assets/img/portrait-light-480.webp' ), THE_ALPHA_URI . '/assets/img/portrait-light-480.webp' ) ); ?>" width="480" height="480" loading="lazy" decoding="async" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></span>
			<figcaption><?php esc_html_e( 'Sylhet, Bangladesh', 'the-alpha' ); ?></figcaption>
		</figure>
		<div class="paper-name">
			<div>
				<p class="paper-lab"><?php esc_html_e( 'Software Developer · Fragrance Lover · Dreamer', 'the-alpha' ); ?></p>
				<?php // Not an <h1>: the hidden hero in the same HTML already has the page's one. ?>
				<p class="paper-name__title" role="heading" aria-level="1"><?php bloginfo( 'name' ); ?></p>
				<p class="paper-name__tag"><?php esc_html_e( 'Building tech and chasing scents.', 'the-alpha' ); ?></p>
			</div>
			<p class="paper-name__intro">
				<?php echo wp_kses_post( __( 'Programmer and system architect, CTO of <a href="https://authlab.io/" target="_blank" rel="noopener">authLab</a>. Here I write about building software in the age of AI, and about the perfumes on my shelf. Outside the screens I layer oud, smoke and memory the way I’d layer systems.', 'the-alpha' ) ); ?>
			</p>
		</div>
		<div class="paper-facts">
			<div>
				<p class="paper-facts__k"><?php esc_html_e( 'Craft', 'the-alpha' ); ?></p>
				<h2><?php esc_html_e( 'Code', 'the-alpha' ); ?></h2>
				<p><?php esc_html_e( 'Since 1995, when I wrote my first lines. Decades later, I still feel like a beginner, learning something new almost every day.', 'the-alpha' ); ?></p>
			</div>
			<div>
				<p class="paper-facts__k"><?php esc_html_e( 'Habit', 'the-alpha' ); ?></p>
				<h2><?php esc_html_e( 'Writing', 'the-alpha' ); ?></h2>
				<p>
					<?php
					/* translators: 1: number of posts, 2: year of the first one. */
					printf( esc_html__( '%1$s posts since %2$s, mostly on PHP, JavaScript, AI and software engineering, and some from my perfume shelf.', 'the-alpha' ), esc_html( number_format_i18n( wp_count_posts()->publish ) ), esc_html( $ta_first ? get_the_date( 'Y', $ta_first[0] ) : gmdate( 'Y' ) ) );
					?>
				</p>
			</div>
			<div>
				<p class="paper-facts__k"><?php esc_html_e( 'Passion', 'the-alpha' ); ?></p>
				<h2><?php esc_html_e( 'Perfume', 'the-alpha' ); ?></h2>
				<p><?php esc_html_e( 'Another form of architecture for me, built not with frameworks and servers, but with smoke, wood, resin and memory.', 'the-alpha' ); ?></p>
			</div>
		</div>
		<nav class="paper-elsewhere" aria-label="<?php esc_attr_e( 'Find me on the web', 'the-alpha' ); ?>">
			<?php foreach ( $ta_links as $l ) : ?>
				<a href="<?php echo esc_url( $l[1] ); ?>" target="_blank" rel="me noopener"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $l[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hand-written SVG above. ?></svg><?php echo esc_html( $l[0] ); ?></a>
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
