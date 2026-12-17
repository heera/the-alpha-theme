<?php
/**
 * Post (blog / archive / search listings) — full-width banner image on top,
 * meta, title, excerpt. The whole row is clickable via a stretched link on
 * the title (single accessible link, no separate "Read More").
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Paper groups a list by year: the first row of each year carries the label.
// Search is sorted by best match, so its dates keep their year instead.
$ta_year     = is_search() ? '' : get_the_date( 'Y' );
$ta_new_year = $ta_year && the_alpha_is_new_year( $ta_year );
?>
<article <?php post_class( 'post-row' ); ?><?php echo $ta_new_year ? ' data-year="' . esc_attr( $ta_year ) . '"' : ''; ?>>
	<?php if ( get_theme_mod( 'the_alpha_show_featured_listing', true ) ) : ?>
		<?php $ta_cover_id = the_alpha_thumb_id(); ?>
		<a class="post-row__media card__media<?php echo $ta_cover_id ? '' : ' card__media--ph'; ?>" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $ta_cover_id ) : ?>
				<?php // Listing rows display the cover in a short banner box; the 760x480 card keeps the download small instead of the full-size/banner image. ?>
				<?php // The wrapping link is aria-hidden, so this alt never reaches a screen reader (the title link below names the post) — it exists for image search and scanners. ?>
				<?php echo wp_get_attachment_image( $ta_cover_id, 'the_alpha_card', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title() ) ); ?>
			<?php else : ?>
				<?php
				$ta_cats = get_the_category();
				$ta_kick = $ta_cats ? $ta_cats[0]->name : get_bloginfo( 'name' );
				?>
				<span class="card__ph-kicker"><?php echo esc_html( $ta_kick ); ?></span>
				<span class="card__ph-mark" aria-hidden="true">&lt;/&gt;</span>
			<?php endif; ?>
		</a>
	<?php endif; ?>

	<p class="post-row__meta">
		<time data-short="<?php echo esc_attr( get_the_date( is_search() ? 'M Y' : 'M d' ) ); ?>" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		<?php
		$ta_cat_links = get_the_category_list( ', ' );
		if ( $ta_cat_links ) {
			echo ' <span class="sep" aria-hidden="true">|</span> <span class="post-row__cats">' . wp_kses_post( $ta_cat_links ) . '</span>';
		}
		echo ' <span class="sep" aria-hidden="true">|</span> <span class="post-row__readtime">' . esc_html( the_alpha_reading_time() ) . '</span>';
		?>
	</p>

	<h2 class="post-row__title">
		<a class="post-row__link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</h2>

	<p class="post-row__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 60, '&hellip;' ) ); ?></p>

	<a class="post-row__more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'the-alpha' ); ?></a>
</article>
