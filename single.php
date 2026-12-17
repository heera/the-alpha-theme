<?php
/**
 * Single post.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$ta_cover_id  = the_alpha_cover_id();
	$ta_has_cover = $ta_cover_id && get_theme_mod( 'the_alpha_show_featured_single', true );
	?>
<div class="page-head">
	<div class="wrap">
		<?php the_alpha_breadcrumb( array( the_alpha_crumb_blog() ) ); ?>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<div style="margin-top:1rem;"><?php the_alpha_post_meta_single(); ?></div>
	</div>
</div>

<div class="content-grid content-grid--tight">
	<article <?php post_class( 'entry' ); ?>>
		<?php if ( $ta_has_cover ) : ?>
			<figure class="entry__cover">
				<?php
				// The cover is CONTENT, not decoration — a hard-coded alt="" here
				// discarded the attachment's stored alt text for every post. Use
				// the stored alt, and fall back to the post title so the banner
				// is never nameless. (The listing thumbnails in card.php and
				// post-row.php deliberately keep alt="": an image beside its own
				// title link is the a11y-recommended decorative pattern.)
				echo wp_get_attachment_image( $ta_cover_id, 'the_alpha_banner', false, array(
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					// The cover sits in the text column, not the full screen.
					// Measured widths (2026-12-16): <1100 ≈ 100vw-66,
					// 1100–1359 ≈ 100vw-444 (sidebar), 1360–1699 ≈ 100vw-920
					// (nav + blog aside), 1700+ = 718. Without this WordPress
					// says 100vw and big screens pull the 1600px file for an
					// ~720px box. Re-measure if the single-post layout changes.
					'sizes'         => '(max-width: 1099px) calc(100vw - 64px), (max-width: 1359px) calc(100vw - 444px), (max-width: 1699px) calc(100vw - 920px), 720px',
					'alt'           => ( trim( (string) get_post_meta( $ta_cover_id, '_wp_attachment_image_alt', true ) ) ?: get_the_title() ),
				) );
				?>
			</figure>
		<?php endif; ?>

		<div class="prose entry-content">
			<?php
			the_content();
			wp_link_pages( array(
				'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'the-alpha' ) . ' ',
				'after'  => '</div>',
			) );
			?>
		</div>

		<?php $ta_tags = get_the_tags(); ?>
		<?php
		// Paper's version of the tag row below, with the categories; hidden in the
		// other looks. It comes first because main.css styles .entry__foot + .related.
		?>
		<dl class="paper-filed">
			<?php if ( $ta_tags ) : ?>
				<dt><?php esc_html_e( 'Tagged', 'the-alpha' ); ?></dt>
				<dd>
					<?php foreach ( (array) $ta_tags as $t ) : ?>
						<a href="<?php echo esc_url( get_tag_link( $t->term_id ) ); ?>"><b aria-hidden="true">#</b><?php echo esc_html( $t->name ); ?></a>
					<?php endforeach; ?>
				</dd>
			<?php endif; ?>
			<dt><?php esc_html_e( 'Filed under', 'the-alpha' ); ?></dt>
			<dd>
				<?php foreach ( get_the_category() as $t ) : ?>
					<a href="<?php echo esc_url( get_category_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a>
				<?php endforeach; ?>
				<a class="paper-filed__all" href="<?php echo esc_url( the_alpha_page_url( 'blog' ) ); ?>"><?php esc_html_e( 'all posts →', 'the-alpha' ); ?></a>
			</dd>
		</dl>

		<?php
		if ( $ta_tags ) :
			?>
			<footer class="entry__foot">
				<?php
				foreach ( (array) $ta_tags as $t ) {
					printf(
						'<a class="tag-link" href="%s"><span class="tag-link__hash">#</span>%s</a>',
						esc_url( get_tag_link( $t->term_id ) ),
						esc_html( $t->name )
					);
				}
				?>
			</footer>
		<?php endif; ?>

		<?php
		// "Continue reading" — three same-category posts, replacing the old
		// prev/next pair. A post's chronological neighbours are rarely its most
		// relevant follow-ups; see template-parts/related.php for the picking.
		get_template_part( 'template-parts/related' );
		?>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>

	<?php get_sidebar(); ?>
</div>
	<?php
endwhile;

get_footer();
