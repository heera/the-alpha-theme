<?php
/**
 * Paper, the "Quiet Haven" theme: everything it needs on the PHP side.
 *
 * Paper is a second theme of the same site. The page HTML is cached and the
 * same for everyone, so all of it is printed on every page and paper.css shows
 * it only when <html data-look="paper">. The look itself is decided in the
 * browser, in the_alpha_no_fouc() (functions.php).
 *
 * In this file: loading paper.css, the way in (the sidebar's "Quiet Haven"
 * button), the /about/ and /contact/ pages with their routing, and the small
 * helpers Paper's templates use. The templates are template-parts/paper-*.php
 * and paper-page.php.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Paper's stylesheet, fetched only by visitors who picked Paper.
 *
 * The page HTML is cached and the same for everyone, so the server cannot know
 * the look; this inline script does. document.write is deliberate: a <link> it
 * writes while <head> is parsing blocks the first paint like a normal
 * stylesheet, so Paper never flashes Light first. A script-created <link> would
 * not. Priority 9 puts it right after main.css (wp_print_styles, 8). Switching
 * looks is a page load (theme.js), so this is the only place that loads it.
 */
function the_alpha_paper_css() {
	$css = the_alpha_asset( 'assets/css/paper.css' );
	$url = add_query_arg( 'ver', the_alpha_asset_ver( $css ), THE_ALPHA_URI . '/' . $css );
	?>
<script>
(function(){var u=<?php echo wp_json_encode( esc_url_raw( $url ) ); ?>;if(document.documentElement.getAttribute('data-look')==='paper'){document.write('<link rel="preload" as="font" type="font/woff2" crossorigin href="<?php echo esc_url( THE_ALPHA_URI . '/assets/fonts/literata-n-400-700-latin.woff2' ); ?>"><link rel="stylesheet" id="the-alpha-paper-css" href="'+u+'">');}})();
</script>
	<?php
}
add_action( 'wp_head', 'the_alpha_paper_css', 9 );

/**
 * "Quiet Haven", the way into the Paper theme, under the colour icons. Paper
 * has its own pages and links, so it is a choice of theme, not a fourth colour:
 * theme.js loads the same page in Paper. Paper's bar has the way back, "Vibrant
 * Studio".
 */
function the_alpha_paper_switch() {
	printf(
		'<button class="theme-switch" type="button" data-to="paper" aria-label="%1$s">%2$s<span>%3$s</span></button>',
		esc_attr__( 'Quiet Haven — the same site, calm and clean, made for reading', 'the-alpha' ),
		'<svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true"><path fill="currentColor" fill-rule="evenodd" d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm1.5 4.2v1.6h7V7.2zm0 4v1.6h7v-1.6zm0 4v1.6h4.5v-1.6z"/></svg>',
		esc_html__( 'Quiet Haven', 'the-alpha' )
	);
}

/**
 * Paper's social links, shown with names in Home's card and as bare icons in
 * the footer. Names and addresses come from the_alpha_socials(), so a profile
 * is changed in one place; only Paper's icons live here. Small line icons:
 * 24px box, thin round strokes, no fills.
 *
 * @return array<int,array{0:string,1:string,2:string}> Name, URL, SVG shapes.
 */
function the_alpha_paper_links() {
	// Social key => [ name shown, or '' for the_alpha_socials()' label; icon ].
	$icons = array(
		'github'        => array( '', '<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/>' ),
		'stackoverflow' => array( '', '<path d="M4 15v5h16v-5"/><path d="M8 16.5h8"/><path d="m8.4 12.8 7.8 1.6"/><path d="m9.7 8.9 7.1 3.6"/><path d="m12.3 5.3 5.8 5.3"/>' ),
		'linkedin'      => array( '', '<rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M8 10.5V17"/><path d="M8 7.2v.1"/><path d="M12 17v-3.6a2.4 2.4 0 0 1 4.8 0V17"/><path d="M12 10.5V17"/>' ),
		'x'             => array( 'Twitter', '<path d="M4 4l16 16"/><path d="M20 4l-6.6 6.6"/><path d="M10.6 13.4 4 20"/>' ),
		'facebook'      => array( '', '<path d="M15 3h-2.2A3.8 3.8 0 0 0 9 6.8V10H6.5v3.5H9V21h3.5v-7.5h2.7l.6-3.5h-3.3V7.4c0-.6.4-1 1-1H15z"/>' ),
		'pinterest'     => array( '', '<circle cx="12" cy="12" r="9"/><path d="m10.3 20.5 1.9-8"/><path d="M10.8 14.4c.6.6 1.5.9 2.4.7 2-.4 3.1-2.4 2.7-4.3-.4-1.9-2.3-3-4.3-2.7-2.3.4-3.7 2.5-3 4.6"/>' ),
		'fragrantica'   => array( '', '<rect x="7.5" y="10" width="9" height="11" rx="2.4"/><path d="M10.5 10V7.5h3V10"/><rect x="10" y="4" width="4" height="3.5" rx=".8"/>' ),
	);
	$socials = the_alpha_socials();
	$links   = array();
	foreach ( $icons as $key => $icon ) {
		if ( isset( $socials[ $key ] ) ) {
			$links[] = array( $icon[0] ? $icon[0] : $socials[ $key ]['label'], $socials[ $key ]['url'], $icon[1] );
		}
	}
	return $links;
}

/**
 * Whether this year differs from the one asked about last, i.e. whether a post
 * list has reached its first post of a year.
 *
 * @param string $year Four-digit year.
 * @return bool
 */
function the_alpha_is_new_year( $year ) {
	static $last = '';
	$new  = $year !== $last;
	$last = $year;
	return $new;
}

/**
 * Paper look: All · Technology · Perfumery · more above the post lists,
 * standing in for the blog sidebar that Paper leaves out. "more" opens the
 * categories in the search panel; on a category, tag or author page it carries
 * that page's name instead. Hidden in the other looks.
 */
function the_alpha_paper_filters() {
	$topic = the_alpha_blog_topic();
	$other = is_archive() ? wp_strip_all_tags( is_author() ? get_the_author_meta( 'display_name', get_queried_object_id() ) : the_alpha_archive_crumb_label() ) : '';
	$items = array(
		array( __( 'All', 'the-alpha' ), the_alpha_page_url( 'blog' ), ! $topic && ! $other ),
		array( __( 'Technology', 'the-alpha' ), the_alpha_tech_url(), 'technology' === $topic ),
		array( __( 'Perfumery', 'the-alpha' ), the_alpha_topic_url( 'perfumery' ), 'perfumery' === $topic ),
	);
	echo '<nav class="paper-filters" aria-label="' . esc_attr__( 'Posts by topic', 'the-alpha' ) . '">';
	foreach ( $items as $i ) {
		printf(
			'<a href="%s"%s>%s</a>',
			esc_url( $i[1] ),
			$i[2] ? ' aria-current="page"' : '',
			esc_html( $i[0] )
		);
	}
	printf(
		'<button type="button" data-paper-search="%s" aria-haspopup="dialog"%s>%s</button></nav>',
		is_tag() ? 'tags' : 'categories',
		$other ? ' class="is-on"' : '',
		$other ? esc_html( $other ) : esc_html__( 'more', 'the-alpha' ) . ' <svg width="16" height="4" viewBox="0 0 16 4" fill="currentColor" aria-hidden="true"><circle cx="2" cy="2" r="1.8"/><circle cx="8" cy="2" r="1.8"/><circle cx="14" cy="2" r="1.8"/></svg>'
	);
}

/**
 * Paper's own pages. In Light and Dark, Home is one long page with About and
 * Contact as sections; in Paper they are pages of their own, /about/ and
 * /contact/. The server sends everyone the same cached HTML, so the switch is
 * made in the browser: the_alpha_paper_route() sends Light and Dark visitors
 * to the Home section, and Paper visitors of /#about to /about/.
 *
 * Each address is the front page underneath, so its canonical stays Home.
 */
add_action( 'init', function () {
	add_rewrite_tag( '%ta_page%', '(about|contact)' );
	add_rewrite_rule( '^(about|contact)/?$', 'index.php?ta_page=$matches[1]', 'top' );
} );

add_filter( 'request', function ( $vars ) {
	if ( isset( $vars['ta_page'] ) ) {
		// Only our two addresses; ?ta_page=anything is just Home.
		if ( ! in_array( $vars['ta_page'], array( 'about', 'contact' ), true ) ) {
			unset( $vars['ta_page'] );
			return $vars;
		}
		$vars['page_id'] = (int) get_option( 'page_on_front' );
	}
	return $vars;
} );

/** @return string 'about' or 'contact' on Paper's own pages, else ''. */
function the_alpha_paper_page() {
	return (string) get_query_var( 'ta_page' );
}

add_filter( 'redirect_canonical', function ( $url ) {
	return the_alpha_paper_page() ? false : $url;
} );

add_filter( 'template_include', function ( $template ) {
	return the_alpha_paper_page() ? THE_ALPHA_DIR . '/paper-page.php' : $template;
} );

add_filter( 'body_class', function ( $classes ) {
	if ( the_alpha_paper_page() ) {
		$classes   = array_diff( $classes, array( 'home' ) );
		$classes[] = 'is-paper-page';
	}
	return $classes;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	$page = the_alpha_paper_page();
	if ( $page ) {
		$parts = array(
			'title' => 'about' === $page ? __( 'About', 'the-alpha' ) : __( 'Contact', 'the-alpha' ),
			'site'  => get_bloginfo( 'name' ),
		);
	}
	return $parts;
} );

/** Runs right after the look is known (wp_head 1), before anything paints. */
function the_alpha_paper_route() {
	$page = the_alpha_paper_page();
	if ( $page ) {
		$to = wp_json_encode( home_url( '/#' . $page ) );
		echo "<script>if(document.documentElement.getAttribute('data-look')!=='paper'){location.replace({$to});}</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.
	} elseif ( is_front_page() ) {
		$map = wp_json_encode( array(
			'#about'   => the_alpha_page_url( 'about' ),
			'#contact' => the_alpha_page_url( 'contact' ),
			'#blog'    => the_alpha_page_url( 'blog' ),
		) );
		echo "<script>(function(){var to={$map}[location.hash];if(to&&document.documentElement.getAttribute('data-look')==='paper'){location.replace(to);}})();</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.
	}
}
add_action( 'wp_head', 'the_alpha_paper_route', 1 );
