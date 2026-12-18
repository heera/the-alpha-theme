<?php
/**
 * Paper look: the fixed top bar and the full-screen search.
 *
 * Printed on every page, but display:none until paper.css shows
 * it, because the cached HTML is the same for every look.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Same rule as the sidebar nav: posts, lists and search all live under Blog.
$ta_in_blog = ! is_front_page() && ( is_singular( 'post' ) || is_home() || is_page( 'blog' ) || is_page_template( 'page-blog.php' ) || is_archive() || is_search() );
?>
<header class="paperbar">
	<div class="paperbar__row">
		<a class="paperbar__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php // Lazy: never fetched while the bar is hidden. Empty alt: the name is right beside it. ?>
			<img src="<?php echo esc_url( add_query_arg( 'v', the_alpha_asset_ver( 'assets/img/avatar.webp' ), THE_ALPHA_URI . '/assets/img/avatar.webp' ) ); ?>"
				alt="" width="46" height="46" loading="lazy" decoding="async">
			<span><?php bloginfo( 'name' ); ?> <small><?php esc_html_e( '— The Alpha', 'the-alpha' ); ?></small></span>
		</a>
		<nav class="paperbar__nav" aria-label="<?php esc_attr_e( 'Primary', 'the-alpha' ); ?>">
			<a<?php echo 'about' === the_alpha_paper_page() ? ' class="is-active" aria-current="page"' : ''; ?> href="<?php echo esc_url( home_url( user_trailingslashit( '/about' ) ) ); ?>"><?php esc_html_e( 'About', 'the-alpha' ); ?></a>
			<a<?php echo $ta_in_blog ? ' class="is-active" aria-current="true"' : ''; ?> href="<?php echo esc_url( the_alpha_page_url( 'blog' ) ); ?>"><?php esc_html_e( 'Blog', 'the-alpha' ); ?></a>
			<a<?php echo 'contact' === the_alpha_paper_page() ? ' class="is-active" aria-current="page"' : ''; ?> href="<?php echo esc_url( home_url( user_trailingslashit( '/contact' ) ) ); ?>"><?php esc_html_e( 'Contact', 'the-alpha' ); ?></a>
			<button class="paperbar__search" type="button" data-paper-search aria-haspopup="dialog">
				<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
				<span><?php esc_html_e( 'Search', 'the-alpha' ); ?></span>
			</button>
		</nav>
		<?php
		// "Vibrant Studio", the one way back to the Classic theme: theme.js loads this same page there, in
		// the colour the visitor had before Paper, or the site's default (data-mode).
		// On Paper's own About and Contact, data-main is where Classic shows them.
		$ta_main = the_alpha_sanitize_scheme( get_theme_mod( 'the_alpha_default_scheme', 'auto' ) );
		$ta_mode = in_array( $ta_main, array( 'light', 'dark' ), true ) ? $ta_main : 'system';
		$ta_back = the_alpha_paper_page() ? ' data-main="' . esc_url( home_url( '/#' . the_alpha_paper_page() ) ) . '"' : '';
		?>
		<button class="paperbar__classic paperbar__pill" type="button" data-mode="<?php echo esc_attr( $ta_mode ); ?>"<?php echo $ta_back; ?> aria-label="<?php esc_attr_e( 'Vibrant Studio — the full site, with every picture and motion', 'the-alpha' ); ?>">
			<?php // A sparkle: the lively Classic theme. ?>
			<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M11 3.5c.6 4.2 2.3 5.9 6.5 6.5-4.2.6-5.9 2.3-6.5 6.5-.6-4.2-2.3-5.9-6.5-6.5 4.2-.6 5.9-2.3 6.5-6.5zM18.5 15.5c.3 1.7 1 2.4 2.5 2.7-1.5.3-2.2 1-2.5 2.8-.3-1.8-1-2.5-2.5-2.8 1.5-.3 2.2-1 2.5-2.7z"/></svg>
			<span><?php esc_html_e( 'Vibrant Studio', 'the-alpha' ); ?></span>
		</button>
	</div>
</header>

<dialog class="paper-search" id="paper-search" data-rest="<?php echo esc_url( rest_url( 'wp/v2/' ) ); ?>" aria-label="<?php esc_attr_e( 'Search posts', 'the-alpha' ); ?>">
	<form class="paper-search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
		<label class="screen-reader-text" for="paper-search-s"><?php esc_html_e( 'Search for:', 'the-alpha' ); ?></label>
		<input type="search" id="paper-search-s" name="s" autocomplete="off" autofocus placeholder="<?php esc_attr_e( 'Search posts, tags, categories', 'the-alpha' ); ?>">
		<button class="paper-search__close" type="button" aria-label="<?php esc_attr_e( 'Close search', 'the-alpha' ); ?>"><kbd>esc</kbd></button>
	</form>
	<div class="paper-search__tabs" role="group" aria-label="<?php esc_attr_e( 'Search in', 'the-alpha' ); ?>">
		<button type="button" data-tab="posts" aria-pressed="true"><?php esc_html_e( 'posts', 'the-alpha' ); ?> <span></span></button>
		<button type="button" data-tab="tags" aria-pressed="false"><?php esc_html_e( 'tags', 'the-alpha' ); ?> <span></span></button>
		<button type="button" data-tab="categories" aria-pressed="false"><?php esc_html_e( 'categories', 'the-alpha' ); ?> <span></span></button>
	</div>
	<p class="paper-search__count" role="status"><?php esc_html_e( 'Titles and full text. Press esc to close.', 'the-alpha' ); ?></p>
	<?php // Posts and tags are fetched when asked for; the few categories are here already. ?>
	<ul class="paper-list" data-panel="posts"></ul>
	<ul class="paper-cats" data-panel="tags" hidden></ul>
	<ul class="paper-cats" data-panel="categories" hidden>
		<?php foreach ( get_categories() as $ta_cat ) : ?>
			<li><a data-id="<?php echo (int) $ta_cat->term_id; ?>" href="<?php echo esc_url( get_category_link( $ta_cat ) ); ?>"<?php echo is_category( $ta_cat->term_id ) ? ' aria-current="page"' : ''; ?>><span><?php echo esc_html( $ta_cat->name ); ?></span><small><?php echo esc_html( number_format_i18n( $ta_cat->count ) ); ?></small></a></li>
		<?php endforeach; ?>
	</ul>
</dialog>
