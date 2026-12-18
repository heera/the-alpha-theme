<?php
/**
 * Reusable template helpers.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL for a known page path, in the site's own trailing-slash style.
 *
 * Hard-coding "/blog/" is a 301 on every link when permalinks are slash-less:
 * three such links (Blog, Subscribe, Terms) sit in the breadcrumb and footer of
 * every page, so they alone accounted for ~250 site-wide redirects — each one a
 * crawl the search engine spends without reaching new content. This asks the
 * permalink structure how the site writes its URLs instead of guessing, so the
 * links land first time whichever way the setting is flipped.
 *
 * @param string $path Path relative to the site root, e.g. 'blog'.
 * @return string Absolute URL.
 */
function the_alpha_page_url( $path ) {
	return home_url( user_trailingslashit( '/' . ltrim( $path, '/' ), 'page' ) );
}

/**
 * The short description under the Blog breadcrumb, in the same standfirst as
 * a category's description.
 *
 * Reads the Blog page's Excerpt (Pages > Blog > Excerpt), so it can be changed
 * in wp-admin; falls back to a default line while the excerpt is empty.
 *
 * @param int $page_id The Blog page's ID, or 0 if there is none.
 */
function the_alpha_blog_lede( $page_id = 0 ) {
	$text = $page_id ? trim( (string) get_post_field( 'post_excerpt', $page_id ) ) : '';
	if ( '' === $text ) {
		$text = __( 'This is where I write about building software, working with AI, and the lessons I pick up along the way. And sometimes about perfumes, my other love.', 'the-alpha' );
	}
	echo '<p class="lede page-lede">' . esc_html( $text ) . '</p>';
}

/**
 * The breadcrumb at the top of every inner page: Home, then the given trail.
 *
 * A real <nav> list, so screen readers announce it as navigation and the
 * current page is marked. An item without a URL is the page you are on; the
 * "/" between items is drawn by CSS, so it is never read aloud.
 *
 * @param array $trail Items after Home: array( label, url ) pairs; url may be
 *                     '' for the current page.
 */
function the_alpha_breadcrumb( array $trail = array() ) {
	$items = array_merge(
		array( array( __( 'Home', 'the-alpha' ), home_url( '/' ) ) ),
		$trail
	);
	echo '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'the-alpha' ) . '"><ol class="breadcrumb__list">';
	foreach ( $items as $item ) {
		list( $label, $url ) = array_pad( $item, 2, '' );
		if ( $url ) {
			echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		} else {
			echo '<li aria-current="page">' . esc_html( $label ) . '</li>';
		}
	}
	echo '</ol></nav>';
}

/**
 * The linked "Blog" crumb: the way back to the full post list from a post, an
 * archive or a search (the nav's Blog item goes to the homepage section).
 *
 * @return array A the_alpha_breadcrumb() item.
 */
function the_alpha_crumb_blog() {
	return array( __( 'Blog', 'the-alpha' ), the_alpha_page_url( 'blog' ) );
}

/**
 * The name of the current archive for its breadcrumb: the term, author or
 * date alone, without the "Category:" style prefix the page title carries.
 *
 * @return string
 */
function the_alpha_archive_crumb_label() {
	if ( is_category() || is_tag() || is_tax() ) {
		return single_term_title( '', false );
	}
	add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	$label = wp_strip_all_tags( get_the_archive_title() );
	remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
	return $label;
}

/**
 * Where the footer drawer reads a page's content from: its REST address.
 *
 * The drawer used to fetch the page's own URL as HTML. That breaks for /terms:
 * the retired-page redirect answers every plain request for it with a 301 to
 * /#terms, and both caches in front of the site — Cloudflare's and the origin's
 * — keep that 301 for hours without keying on request headers. So the header
 * the drawer sent to be let through was honoured by PHP and ignored by the
 * caches: one bot's visit to /terms, and every anonymous visitor's drawer
 * followed the cached redirect to the homepage and found nothing to show. The
 * owner never saw it — a logged-in session bypasses both caches.
 *
 * No request header gets past a cached answer, so the drawer reads such a page
 * through the REST API instead, which nothing redirects and the edge never
 * caches here. Only for a page whose content IS its post content (Terms,
 * Privacy); Subscribe's body is template markup no API carries, so it stays an
 * HTML fetch of its own URL — which nothing redirects.
 *
 * Empty when the page is missing or unpublished: the drawer then offers its
 * "open the page" fallback.
 *
 * @param int|string $page A page ID, or a top-level slug such as 'terms'.
 * @return string REST URL of the page, or '' when there is no page to read.
 */
function the_alpha_drawer_src( $page ) {
	if ( is_numeric( $page ) ) {
		$post = (int) $page > 0 ? get_post( (int) $page ) : null;
	} else {
		$post = get_page_by_path( (string) $page );
	}
	if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	return rest_url( 'wp/v2/pages/' . $post->ID );
}

/**
 * Site copyright line.
 *
 * Full (footer):  "Copyright © {start}–{current} {site name}".
 * Short (sidebar, $short = true): "© {current} {site name}" — a compact
 * persistent credit that doesn't duplicate the footer's formal line.
 *
 * End year is dynamic (wp_date, site timezone); the full form collapses to a
 * single year until the current year passes the start. Start year filterable.
 *
 * @param bool $short Output the compact sidebar variant.
 */
function the_alpha_copyright( $short = false ) {
	$now = (int) wp_date( 'Y' );

	if ( $short ) {
		/* translators: 1: current year, 2: site name. */
		printf( '&copy; %1$d %2$s', $now, esc_html( get_bloginfo( 'name' ) ) );
		return;
	}

	$start = (int) apply_filters( 'the_alpha_copyright_start_year', 2011 );
	$years = ( $now > $start ) ? $start . '&ndash;' . $now : (string) $now;
	printf(
		/* translators: 1: year or year range, 2: site name. */
		esc_html__( 'Copyright', 'the-alpha' ) . ' &copy; %1$s %2$s',
		$years, // safe: ints + literal entity built above.
		esc_html( get_bloginfo( 'name' ) )
	);
}

/**
 * Social profiles (sourced from the previous site). Edit here to update everywhere.
 *
 * @return array<string,array{label:string,url:string,icon:string}>
 */
function the_alpha_socials() {
	return array(
		'stackoverflow' => array(
			'label' => 'Stack Overflow',
			'url'   => 'https://stackoverflow.com/users/741747/the-alpha',
			'icon'  => 'M21 21v-7h-2v5H5v-5H3v7h18zM7.5 14.6l8.1 1.7.4-2-8.1-1.7-.4 2zm1-4.7 7.5 3.5.9-1.8-7.5-3.5-.9 1.8zm2-4.3 6.4 5.3 1.3-1.5-6.4-5.3-1.3 1.5zM15 2l-1.6 1.2 5 6.6L20 8.6 15 2zM7 19h9v-2H7v2z',
		),
		'github'        => array(
			'label' => 'GitHub',
			'url'   => 'https://github.com/heera',
			'icon'  => 'M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.22.68-.48l-.01-1.7c-2.78.6-3.37-1.34-3.37-1.34-.46-1.16-1.11-1.47-1.11-1.47-.9-.62.07-.6.07-.6 1 .07 1.53 1.03 1.53 1.03.9 1.52 2.34 1.08 2.91.83.09-.65.35-1.09.63-1.34-2.22-.25-4.55-1.11-4.55-4.94 0-1.09.39-1.98 1.03-2.68-.1-.25-.45-1.27.1-2.64 0 0 .84-.27 2.75 1.02a9.56 9.56 0 0 1 5 0c1.91-1.29 2.75-1.02 2.75-1.02.55 1.37.2 2.39.1 2.64.64.7 1.03 1.59 1.03 2.68 0 3.84-2.34 4.68-4.57 4.93.36.31.68.92.68 1.85l-.01 2.75c0 .27.18.58.69.48A10 10 0 0 0 12 2z',
		),
		'linkedin'      => array(
			'label' => 'LinkedIn',
			'url'   => 'https://www.linkedin.com/in/sheikh-heera/',
			'icon'  => 'M6.94 5a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM3.2 8.5h3.5V21H3.2V8.5zm5.96 0h3.36v1.7h.05c.47-.85 1.6-1.75 3.3-1.75 3.53 0 4.18 2.23 4.18 5.13V21h-3.5v-5.55c0-1.32-.02-3.02-1.85-3.02-1.85 0-2.13 1.43-2.13 2.92V21H9.16V8.5z',
		),
		'x'             => array(
			'label' => 'X',
			'url'   => 'https://x.com/heerasheikh',
			'icon'  => 'M17.53 3H20.5l-6.49 7.41L21.75 21h-6l-4.7-6.14L5.66 21H2.69l6.94-7.93L2.25 3h6.15l4.25 5.62L17.53 3zm-1.05 16.2h1.65L7.6 4.71H5.83L16.48 19.2z',
		),
		'facebook'      => array(
			'label' => 'Facebook',
			'url'   => 'https://www.facebook.com/sheikh.heera',
			'icon'  => 'M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z',
		),
		'pinterest'     => array(
			'label' => 'Pinterest',
			'url'   => 'https://www.pinterest.com/sheikhheera/',
			'icon'  => 'M12 2a10 10 0 0 0-3.65 19.31c-.09-.78-.17-1.98.03-2.83.19-.81 1.2-5.13 1.2-5.13s-.31-.61-.31-1.52c0-1.42.83-2.48 1.86-2.48.88 0 1.3.66 1.3 1.45 0 .88-.56 2.2-.85 3.42-.24 1.02.51 1.85 1.52 1.85 1.82 0 3.22-1.92 3.22-4.7 0-2.46-1.77-4.18-4.29-4.18-2.92 0-4.64 2.19-4.64 4.46 0 .88.34 1.83.76 2.34a.3.3 0 0 1 .07.29c-.08.32-.25 1.02-.29 1.16-.04.19-.15.23-.35.14-1.3-.61-2.11-2.5-2.11-4.02 0-3.28 2.38-6.29 6.86-6.29 3.6 0 6.4 2.57 6.4 6 0 3.58-2.26 6.46-5.39 6.46-1.05 0-2.04-.55-2.38-1.19l-.65 2.47c-.23.91-.86 2.04-1.29 2.74A10 10 0 1 0 12 2z',
		),
		'wordpress'     => array(
			'label'  => 'WordPress.org',
			'url'    => 'https://profiles.wordpress.org/heera/',
			// sameAs only: a strong developer profile (Agentimus is published
			// under it), hidden from the visible icon row.
			'hidden' => true,
		),
		'fragrantica'   => array(
			'label' => 'Fragrantica',
			'url'   => 'https://www.fragrantica.com/member/1374163',
			// Kept here so the profile still feeds the JSON-LD sameAs signal
			// (see functions.php), but hidden from the visible icon row — it
			// gets a contextual home in the About fragrance copy instead.
			'hidden' => true,
			// Official Fragrantica hummingbird mark; carries its own 0 0 100 100
			// viewBox + fill-rule (bird is negative space), so it ships as full
			// inline SVG rather than the shared 24x24 single-path template.
			'svg'   => '<svg viewBox="0 0 100 100" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M50,0a50,50,0,1,0,50,50A50,50,0,0,0,50,0ZM15.16,36.43a130.39,130.39,0,0,1,13.19-1.34,46.9,46.9,0,0,1,6.14.41c12.83,1.66,28,11.81,32,19.31a13.2,13.2,0,0,0-1.27-1.39c-6.59-5.85-18.37-11.51-29.37-12.24-5.56-.37-11.34.74-18.2,2.5A44.56,44.56,0,0,1,15.16,36.43ZM19,46.29c4.11-1.24,8-2.85,16.62-3.3,9.43-.5,21,4.37,29.39,11a6.34,6.34,0,0,1,1.48,1.59c-19.32-9.85-36-3.83-42-.47A49,49,0,0,1,19,46.29Zm7.53,10.78c6-2.92,12.14-4.93,18.3-5.24a41,41,0,0,1,19.86,3.62c1.22.47,1.46.84,1.46.84-.48-.11-5.63-.44-7.2-.44-.76,0-1.53,0-2.28,0-8.1.42-15.73,2.08-23.23,7.44A50.1,50.1,0,0,1,26.52,57.07Zm8.74,7.58c7-5.23,13.58-7,21.56-7.76,1.53-.14,5.26-.12,6.42-.06,0,0,2.47.1,2.84.16a41.24,41.24,0,0,0-25,11.08A48.63,48.63,0,0,1,35.26,64.65Zm8,4.47C47.17,65.34,49.62,63,56,60.25a33.16,33.16,0,0,1,9.88-2.56,21.58,21.58,0,0,0-3.21,5.65A36.33,36.33,0,0,0,61,70C54.25,71.43,48.67,71.49,43.29,69.12Zm50-25.77a55.65,55.65,0,0,0-10.17,4.11,4.55,4.55,0,0,0-2.71,3c-.9,2.37-1,6.28-.86,9.8a21.39,21.39,0,0,1,.06,4.28c-.67,11.37-9.54,18.11-18,25.63-2.66,2.38-8.55,7.23-8.92,7.38-.86.34-.18-.8-.18-.8l9.43-16.42c0-13.41,3-19.34,6.29-23.5a5,5,0,0,1,1.12-1.07,4,4,0,0,1-.64-.65c-1.16-1.44-1.72-3.82-.9-5.34a8.38,8.38,0,0,1,6.46-4.32,7.8,7.8,0,0,1,1.9.06c1.33.06,2.8.35,4.15.49s4.37-1.5,8-2.49a30.79,30.79,0,0,1,7.66-1.15c.33,0,1.37,0,1.5.2a4.51,4.51,0,0,1-1.23.15A25.74,25.74,0,0,0,93.28,43.35Z"/></svg>',
		),
	);
}

/**
 * Render the social icon list.
 *
 * @param string $classname Wrapper class.
 */
function the_alpha_social_links( $classname = 'socials' ) {
	$socials = the_alpha_socials();
	echo '<ul class="' . esc_attr( $classname ) . '">';
	foreach ( $socials as $key => $s ) {
		// Entries flagged 'hidden' stay in the data (for sameAs / SEO) but
		// are not rendered as visible icons.
		if ( ! empty( $s['hidden'] ) ) {
			continue;
		}
		// Most entries carry an 'icon' path drawn into a shared 24x24 svg;
		// an entry may instead supply ready-made 'svg' markup (e.g. a brand
		// mark with its own viewBox). Both are theme-authored, not user input.
		if ( ! empty( $s['svg'] ) ) {
			$glyph = $s['svg'];
		} else {
			$glyph = sprintf(
				'<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="%s"/></svg>',
				esc_attr( $s['icon'] )
			);
		}
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s" title="%2$s">%3$s</a></li>',
			esc_url( $s['url'] ),
			esc_attr( $s['label'] ),
			$glyph
		);
	}
	echo '</ul>';
}

/**
 * The colour control: System (half-lit disc) / Light / Dark, all visible at
 * once as icons; a click selects that palette in place. System follows the
 * visitor's OS live. CSS keys the selected highlight off <html data-theme-mode>,
 * so it is right before theme.js runs; JS keeps aria-pressed in sync (the
 * values printed here are the pre-JS placeholder, matching the CSS default of
 * System). Paper is not a colour but a theme of its own: see
 * the_alpha_paper_switch().
 */
function the_alpha_theme_toggle() {
	$modes = array(
		'system' => array(
			__( 'System theme — follows your device', 'the-alpha' ),
			'<svg class="icon-system" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" fill-rule="evenodd" d="M12 3a9 9 0 1 1 0 18 9 9 0 0 1 0-18zm0 2a7 7 0 0 1 0 14z"/></svg>',
		),
		'light'  => array(
			__( 'Light theme', 'the-alpha' ),
			'<svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0-13a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0V5a1 1 0 0 1 1-1zm0 15a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0v-1a1 1 0 0 1 1-1zM4 12a1 1 0 0 1 1-1h1a1 1 0 1 1 0 2H5a1 1 0 0 1-1-1zm14 0a1 1 0 0 1 1-1h1a1 1 0 1 1 0 2h-1a1 1 0 0 1-1-1zM5.6 5.6a1 1 0 0 1 1.4 0l.7.7a1 1 0 1 1-1.4 1.4l-.7-.7a1 1 0 0 1 0-1.4zm10.7 10.7a1 1 0 0 1 1.4 0l.7.7a1 1 0 1 1-1.4 1.4l-.7-.7a1 1 0 0 1 0-1.4zM18.4 5.6a1 1 0 0 1 0 1.4l-.7.7a1 1 0 1 1-1.4-1.4l.7-.7a1 1 0 0 1 1.4 0zM7.7 16.3a1 1 0 0 1 0 1.4l-.7.7a1 1 0 0 1-1.4-1.4l.7-.7a1 1 0 0 1 1.4 0z"/></svg>',
		),
		'dark'   => array(
			__( 'Dark theme', 'the-alpha' ),
			'<svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>',
		),
	);

	echo '<div class="theme-toggle" role="group" aria-label="' . esc_attr__( 'Colour theme', 'the-alpha' ) . '">';
	foreach ( $modes as $mode => $m ) {
		printf(
			'<button class="theme-toggle__opt" type="button" data-mode="%1$s" aria-pressed="%2$s" aria-label="%3$s">%4$s</button>',
			esc_attr( $mode ),
			'system' === $mode ? 'true' : 'false',
			esc_attr( $m[0] ),
			$m[1] // safe: hand-authored inline SVG above.
		);
	}
	echo '</div>';
}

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
 * The office's live "Available now / Away" line. Printed once per page:
 * theme.js keeps the first one it finds up to date.
 */
function the_alpha_office_status( $open_label = '', $away_label = '' ) {
	$open_label = $open_label ? $open_label : __( 'Available now', 'the-alpha' );
	$away_label = $away_label ? $away_label : __( 'Away', 'the-alpha' );
	/*
	 * Live office availability — derived from the posted hours so the
	 * "Hours" row reflects reality instead of a static string. Office
	 * sits in Sylhet (Asia/Dhaka); open Mon–Fri, 09:00–18:00, minus any
	 * holidays. JS keeps it honest if the page stays open across a
	 * boundary (theme.js).
	 */
	$office_open_h  = 9;
	$office_close_h = 18;
	/*
	 * Days the office is shut even though they fall on a weekday — each a
	 * Y-m-d date in the office timezone. Edit this list, or hook the
	 * `the_alpha_office_holidays` filter, e.g.
	 *   add_filter( 'the_alpha_office_holidays', fn() => array( '2026-12-16' ) );
	 */
	$office_holidays = array_values( (array) apply_filters( 'the_alpha_office_holidays', array() ) );

	$office_now = new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Dhaka' ) );

	// A working day = Mon–Fri AND not a listed holiday.
	$office_is_working = static function ( DateTimeImmutable $d ) use ( $office_holidays ) {
		return (int) $d->format( 'N' ) <= 5 && ! in_array( $d->format( 'Y-m-d' ), $office_holidays, true );
	};

	$office_min           = (int) $office_now->format( 'G' ) * 60 + (int) $office_now->format( 'i' );
	$office_today_holiday = in_array( $office_now->format( 'Y-m-d' ), $office_holidays, true );
	$office_is_open       = ( $office_is_working( $office_now )
		&& $office_min >= $office_open_h * 60 && $office_min < $office_close_h * 60 );

	if ( $office_is_open ) {
		$office_status_label = $open_label;
	} elseif ( $office_today_holiday ) {
		$office_status_label = __( 'Holiday', 'the-alpha' );
	} else {
		$office_status_label = $away_label;
	}

	$office_reopen = '';
	if ( ! $office_is_open ) {
		// Walk forward to the next working day's opening (skips weekends
		// and holidays — up to a fortnight to clear a holiday cluster).
		for ( $i = 0; $i <= 14; $i++ ) {
			$cand = $office_now->modify( "+{$i} day" )->setTime( $office_open_h, 0 );
			if ( $office_is_working( $cand ) && $cand > $office_now ) {
				$days = (int) $office_now->setTime( 0, 0 )->diff( $cand->setTime( 0, 0 ) )->format( '%a' );
				if ( 0 === $days ) {
					$office_reopen = __( 'opens 09:00', 'the-alpha' );
				} elseif ( 1 === $days ) {
					$office_reopen = __( 'opens tomorrow, 09:00', 'the-alpha' );
				} else {
					/* translators: %s: weekday name, e.g. Monday. */
					$office_reopen = sprintf( __( 'opens %s, 09:00', 'the-alpha' ), $cand->format( 'l' ) );
				}
				break;
			}
		}
	}
	?>
	<span class="contact__status <?php echo $office_is_open ? 'is-open' : 'is-closed'; ?>"
		data-tz="Asia/Dhaka" data-open="<?php echo esc_attr( $office_open_h ); ?>" data-close="<?php echo esc_attr( $office_close_h ); ?>"
		data-holidays="<?php echo esc_attr( implode( ',', $office_holidays ) ); ?>"
		data-label-open="<?php echo esc_attr( $open_label ); ?>"
		data-label-away="<?php echo esc_attr( $away_label ); ?>"
		data-label-holiday="<?php esc_attr_e( 'Holiday', 'the-alpha' ); ?>">
		<span class="contact__status-dot" aria-hidden="true"></span>
		<span class="contact__status-text"><?php echo esc_html( $office_status_label ); ?></span>
		<?php if ( ! $office_is_open && $office_reopen ) : ?>
			<span class="contact__status-detail">· <?php echo esc_html( $office_reopen ); ?></span>
		<?php endif; ?>
	</span>
	<?php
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
			'#about'   => home_url( user_trailingslashit( '/about' ) ),
			'#contact' => home_url( user_trailingslashit( '/contact' ) ),
			'#blog'    => the_alpha_page_url( 'blog' ),
		) );
		echo "<script>(function(){var to={$map}[location.hash];if(to&&document.documentElement.getAttribute('data-look')==='paper'){location.replace(to);}})();</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON.
	}
}
add_action( 'wp_head', 'the_alpha_paper_route', 1 );

/**
 * Estimated reading time for the current post.
 *
 * @return string e.g. "4 min read"
 */
function the_alpha_reading_time() {
	// ⭐ HIS CALL, 2026-09-06: count prose only. Code blocks (ASCII diagrams,
	// JSON, terminal output) are scanned, not read, and str_word_count() split
	// identifiers like cache_read_input_tokens into four "words", so a code-heavy
	// post read as 38 minutes when its prose was ~29. Drop <pre> blocks first,
	// then count runs of letters/digits/underscores/apostrophes/hyphens as one
	// word each. Everything else is unchanged: 200 wpm, rounded up, never < 1.
	$content = preg_replace( '#<pre\b[^>]*>.*?</pre>#is', ' ', get_the_content() );
	$text    = wp_strip_all_tags( $content );
	$words   = preg_match_all( "/[\p{L}\p{N}_'’-]+/u", $text );
	$minutes = max( 1, (int) ceil( $words / 200 ) );
	/* translators: %d: number of minutes. */
	return sprintf( _n( '%d min read', '%d min read', $minutes, 'the-alpha' ), $minutes );
}

/**
 * One inline SVG for the meta rows — the single post's line, the related
 * cards' foot and the sidebar's Recent Writing entries — so an icon is drawn
 * once and every row agrees. Outlined on a 24-unit grid, 1.6 stroke in
 * currentColor; $size is the box.
 *
 * @param string $name author | date | clock | folder | comment.
 * @param int    $size Rendered width and height in px.
 * @return string SVG markup, or '' for a name the set does not have.
 */
function the_alpha_meta_icon( $name, $size = 14 ) {
	$paths = array(
		'author'  => '<circle cx="12" cy="8" r="3.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4.5 19.2c1.4-3.2 4.2-5 7.5-5s6.1 1.8 7.5 5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
		'date'    => '<rect x="3.2" y="5" width="17.6" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.2 9.5h17.6M8 3.5v3M16 3.5v3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
		'clock'   => '<circle cx="12" cy="12" r="8.4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 7.3V12l3.2 1.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>',
		'folder'  => '<path d="M3.5 7.5a2 2 0 0 1 2-2h4l2 2.5h7a2 2 0 0 1 2 2V17a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2V7.5z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
		'comment' => '<path d="M4.5 5.5h15a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5H10l-4.5 3.2v-3.2H4.5A1.5 1.5 0 0 1 3 16V7a1.5 1.5 0 0 1 1.5-1.5z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	$size = (int) $size;
	return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Single-post meta bar: author · date · comments-count link. Author and
 * date are static (informational); the comments item is an anchor link
 * to #comments and only renders when there is a comments section to
 * scroll to (open or has existing comments).
 */
function the_alpha_post_meta_single() {
	$author_icon = the_alpha_meta_icon( 'author' );
	$date_icon = the_alpha_meta_icon( 'date' );
	$cat_icon = the_alpha_meta_icon( 'folder' );
	$comm_icon = the_alpha_meta_icon( 'comment' );
	$clock_icon = the_alpha_meta_icon( 'clock' );

	echo '<div class="post-meta-single">';
	// Who, when and how long make one group; what and how many the other. The
	// row wraps at the group boundary when it must (see .post-meta-single__line
	// in main.css); the reading-focus layout gives each group its own line.
	echo '<span class="post-meta-single__line post-meta-single__line--who">';

	// rel="author" keeps the byline machine-readable for search/AI crawlers (an
	// E-E-A-T signal), but it has to point somewhere real: this site does not
	// publish author archives, so /author/{slug} answers 404 and the old link
	// was one broken internal link on every post. The About section on the front
	// page is the page about the author, so that is where the byline goes — the
	// same destination /who already redirects to. Anyone else writing here has
	// no About section of their own, so their name renders as plain text; the
	// BlogPosting JSON-LD still names them either way.
	$author_name = get_the_author();
	$person_name = apply_filters( 'the_alpha_person_name', 'Sheikh Heera' );
	$byline      = ( 0 === strcasecmp( trim( $author_name ), trim( $person_name ) ) )
		? sprintf(
			'<a class="author" rel="author" href="%s">%s</a>',
			esc_url( home_url( '/#about' ) ),
			esc_html( $author_name )
		)
		: sprintf( '<span class="author">%s</span>', esc_html( $author_name ) );

	printf(
		'<span class="post-meta-single__item post-meta-single__author">%s%s</span>',
		$author_icon, // safe: hand-authored inline SVG above.
		$byline // safe: assembled above from escaped parts.
	);

	printf(
		'<span class="post-meta-single__item post-meta-single__date">%s<time datetime="%s">%s</time></span>',
		$date_icon,
		esc_attr( get_the_date( DATE_W3C ) ) . '" data-short="' . esc_attr( get_the_date( 'd F Y' ) ),
		esc_html( get_the_date() )
	);

	// Reading time, in the same words the sidebar and cards use.
	printf(
		'<span class="post-meta-single__item post-meta-single__read">%s<span>%s</span></span>',
		$clock_icon, // safe: hand-authored inline SVG above.
		esc_html( the_alpha_reading_time() )
	);

	echo '</span><span class="post-meta-single__line post-meta-single__line--what">';

	$cats = get_the_category();
	if ( ! empty( $cats ) ) {
		$cat_links = array();
		foreach ( $cats as $c ) {
			$cat_links[] = sprintf(
				'<a href="%s" rel="category">%s</a>',
				esc_url( get_category_link( $c->term_id ) ),
				esc_html( $c->name )
			);
		}
		printf(
			'<span class="post-meta-single__item post-meta-single__cats">%s<span>%s</span></span>',
			$cat_icon, // safe: hand-authored inline SVG above.
			implode( ', ', $cat_links ) // category names already escaped above.
		);
	}

	// The icon lives in the wrapper span, not in the link: the Disqus count
	// script rewrites the link's contents client-side (its own span inside the
	// link is how it finds it), which used to wipe the SVG along with the text.
	if ( comments_open() || get_comments_number() ) {
		echo '<span class="post-meta-single__item post-meta-single__comments">';
		echo $comm_icon; // safe: hand-authored inline SVG above.
		echo '<a href="#comments">';
		comments_number(
			esc_html__( 'No Comments', 'the-alpha' ),
			esc_html__( '1 Comment', 'the-alpha' ),
			esc_html__( '% Comments', 'the-alpha' )
		);
		echo '</a></span>';
	}

	echo '</span></div>';
}

/**
 * Compact post meta line: date · category · reading time.
 */
function the_alpha_post_meta() {
	$cats = get_the_category();
	echo '<div class="post-meta">';
	printf(
		'<time datetime="%s">%s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
	if ( ! empty( $cats ) ) {
		printf(
			'<span class="dot" aria-hidden="true">&middot;</span><a href="%s" rel="category">%s</a>',
			esc_url( get_category_link( $cats[0]->term_id ) ),
			esc_html( $cats[0]->name )
		);
	}
	printf(
		'<span class="dot" aria-hidden="true">&middot;</span><span>%s</span>',
		esc_html( the_alpha_reading_time() )
	);
	echo '</div>';
}

/**
 * Paper's social links, shown with names in Home's card and as bare icons in
 * the footer. Small line icons: 24px box, thin round strokes, no fills.
 *
 * @return array<int,array{0:string,1:string,2:string}> Name, URL, SVG shapes.
 */
function the_alpha_paper_links() {
	return array(
		array( 'GitHub', 'https://github.com/heera', '<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/>' ),
		array( 'Stack Overflow', 'https://stackoverflow.com/users/741747/the-alpha', '<path d="M4 15v5h16v-5"/><path d="M8 16.5h8"/><path d="m8.4 12.8 7.8 1.6"/><path d="m9.7 8.9 7.1 3.6"/><path d="m12.3 5.3 5.8 5.3"/>' ),
		array( 'LinkedIn', 'https://www.linkedin.com/in/sheikh-heera', '<rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M8 10.5V17"/><path d="M8 7.2v.1"/><path d="M12 17v-3.6a2.4 2.4 0 0 1 4.8 0V17"/><path d="M12 10.5V17"/>' ),
		array( 'Twitter', 'https://x.com/heerasheikh', '<path d="M4 4l16 16"/><path d="M20 4l-6.6 6.6"/><path d="M10.6 13.4 4 20"/>' ),
		array( 'Facebook', 'https://www.facebook.com/sheikh.heera', '<path d="M15 3h-2.2A3.8 3.8 0 0 0 9 6.8V10H6.5v3.5H9V21h3.5v-7.5h2.7l.6-3.5h-3.3V7.4c0-.6.4-1 1-1H15z"/>' ),
		array( 'Pinterest', 'https://www.pinterest.com/sheikhheera', '<circle cx="12" cy="12" r="9"/><path d="m10.3 20.5 1.9-8"/><path d="M10.8 14.4c.6.6 1.5.9 2.4.7 2-.4 3.1-2.4 2.7-4.3-.4-1.9-2.3-3-4.3-2.7-2.3.4-3.7 2.5-3 4.6"/>' ),
		array( 'Fragrantica', 'https://www.fragrantica.com/member/1374163', '<rect x="7.5" y="10" width="9" height="11" rx="2.4"/><path d="M10.5 10V7.5h3V10"/><rect x="10" y="4" width="4" height="3.5" rx=".8"/>' ),
	);
}

/**
 * The site's machine-readable files, as label => URL, for the footer row.
 *
 * Read from Agentimus rather than hard-coded: the plugin serves all of these,
 * and two sit behind toggles — a static list would ship footer links that 404
 * the moment the plugin is deactivated or an endpoint is switched off. Returns
 * an empty array when the plugin isn't active, and the footer prints nothing.
 *
 * These links are for PEOPLE. Crawlers already find the same files through the
 * `rel="describedby"` Link header, the matching <link> in <head>, and the
 * conventional root paths — which is why the anchors carry rel="nofollow".
 *
 * @return array<string,string> Visible label => absolute URL.
 */
function the_alpha_machine_links() {
	if ( ! defined( 'AGENTIMUS_VERSION' ) || ! class_exists( '\Agentimus\Settings' ) ) {
		return array();
	}

	$settings = new \Agentimus\Settings();
	$links    = array();

	if ( $settings->enabled( 'enable_llms_txt' ) ) {
		$links['llms.txt'] = home_url( '/llms.txt' );
	}
	if ( $settings->enabled( 'enable_llms_full' ) ) {
		$links['llms-full.txt'] = home_url( '/llms-full.txt' );
	}
	// Served unconditionally while the plugin is active — no toggle to consult.
	$links['openapi.json'] = home_url( '/.well-known/openapi.json' );

	return $links;
}

/**
 * Category pill for the related-post card — the post's primary category as a
 * small outlined link above the title. Prints nothing for an uncategorised
 * post, so the card closes up rather than showing an empty chip.
 */
function the_alpha_card_category() {
	$cats = get_the_category();
	if ( empty( $cats ) ) {
		return;
	}
	printf(
		'<a class="card__cat" href="%s" rel="category">%s</a>',
		esc_url( get_category_link( $cats[0]->term_id ) ),
		esc_html( $cats[0]->name )
	);
}

/**
 * Foot meta for the related-post card: reading time · date. The clock icon
 * matches the stroke weight of the single-post meta bar's icon set.
 */
function the_alpha_card_meta() {
	$clock_icon = the_alpha_meta_icon( 'clock' );

	// Abbreviated on purpose, not the site-wide date_format: this line is card
	// chrome kept to a single row, and a spelled-out month ("September 12,
	// 2026") in mono overruns a 3-up card. The machine-readable datetime
	// attribute below still carries the full W3C date.
	$format = apply_filters( 'the_alpha_card_date_format', 'M j, Y' );

	printf(
		'<div class="card__meta">%s<span>%s</span><span class="dot" aria-hidden="true">&middot;</span><time datetime="%s">%s</time></div>',
		$clock_icon, // safe: hand-authored inline SVG above.
		esc_html( the_alpha_reading_time() ),
		esc_attr( get_the_date( DATE_W3C ) ) . '" data-short="' . esc_attr( get_the_date( 'M d' ) ),
		esc_html( get_the_date( $format ) )
	);
}

/**
 * The four single-page sections used for the sidebar nav + scroll-spy.
 * On non-front views the links jump back to the front page anchor.
 *
 * @return array<string,string> slug => label
 */
function the_alpha_sections() {
	return array(
		'home'    => __( 'Home', 'the-alpha' ),
		'about'   => __( 'About', 'the-alpha' ),
		'blog'    => __( 'Blog', 'the-alpha' ),
		'contact' => __( 'Contact', 'the-alpha' ),
	);
}

/**
 * Leading glyph for a primary-nav item. Same drawing conventions as the
 * single-post meta icons: 24-unit box, no fill, 1.6 stroke in currentColor, so
 * the icon inherits whatever the label is doing (dim at rest, accent on hover).
 *
 * Unknown keys get a neutral ring rather than nothing — a nav where only some
 * rows carry a glyph reads as broken, not as a distinction.
 *
 * @param string $key Section slug, e.g. "home".
 * @return string Inline SVG.
 */
function the_alpha_nav_icon( $key ) {
	$shapes = array(
		'home'    => '<path d="M3.9 10.7 12 4.3l8.1 6.4V19a1.5 1.5 0 0 1-1.5 1.5H5.4A1.5 1.5 0 0 1 3.9 19v-8.3z"/><path d="M9.7 20.5v-6.1h4.6v6.1"/>',
		'about'   => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 19.2c1.4-3.2 4.2-5 7.5-5s6.1 1.8 7.5 5"/>',
		'blog'    => '<rect x="4.8" y="3.4" width="14.4" height="17.2" rx="2"/><path d="M8.4 8.5h7.2M8.4 12h7.2M8.4 15.5h4.6"/>',
		'contact' => '<rect x="3.2" y="5.4" width="17.6" height="13.2" rx="2"/><path d="m3.9 6.7 8.1 5.9 8.1-5.9"/>',
	);

	$shape = isset( $shapes[ $key ] ) ? $shapes[ $key ] : '<circle cx="12" cy="12" r="3.4"/>';

	return '<svg class="nav__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $shape . '</svg>';
}

/**
 * Give a menu-driven primary nav the same anchor class the fallback markup
 * uses, so one set of .nav__link rules dresses both.
 *
 * @param array<string,string> $atts Anchor attributes.
 * @return array<string,string>
 */
function the_alpha_nav_menu_link_class( $atts ) {
	$atts['class'] = isset( $atts['class'] ) ? trim( $atts['class'] . ' nav__link' ) : 'nav__link';
	return $atts;
}

/**
 * Prefix a menu-driven primary-nav item with its icon. The section is read from
 * the link's fragment (#about) where there is one, otherwise from the item's
 * own title — a menu built by hand won't carry our slugs.
 *
 * @param string  $title Item title (already escaped by the walker).
 * @param WP_Post $item  Menu item.
 * @param object  $args  wp_nav_menu args.
 * @param int     $depth Item depth.
 * @return string
 */
function the_alpha_nav_menu_item_icon( $title, $item, $args, $depth ) {
	unset( $args );
	if ( $depth > 0 ) {
		return $title;
	}

	$fragment = wp_parse_url( isset( $item->url ) ? (string) $item->url : '', PHP_URL_FRAGMENT );
	$key      = $fragment ? sanitize_key( $fragment ) : sanitize_key( (string) $item->title );

	return the_alpha_nav_icon( $key ) . '<span class="nav__label">' . $title . '</span>';
}

/**
 * Output the primary navigation. Uses a WP menu if one is assigned to the
 * "primary" location, otherwise falls back to the single-page section anchors.
 */
function the_alpha_primary_nav() {
	if ( has_nav_menu( 'primary' ) ) {
		// Scoped to this one call so a footer or widget menu never picks them up.
		add_filter( 'nav_menu_link_attributes', 'the_alpha_nav_menu_link_class' );
		add_filter( 'nav_menu_item_title', 'the_alpha_nav_menu_item_icon', 10, 4 );

		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'nav__list',
			'fallback_cb'    => false,
			'depth'          => 1,
		) );

		remove_filter( 'nav_menu_item_title', 'the_alpha_nav_menu_item_icon', 10 );
		remove_filter( 'nav_menu_link_attributes', 'the_alpha_nav_menu_link_class' );
		return;
	}

	$on_front = is_front_page();
	$base     = $on_front ? '' : home_url( '/' );

	// Off the front page there is no scroll-spy to light an item, so mark the
	// section the page belongs to here: every post, the blog index, archives
	// and search results all live under Blog. The front page keeps its
	// scroll-spy (theme.js), which owns .is-active there.
	$current = '';
	if ( ! $on_front && ( is_singular( 'post' ) || is_home() || is_page( 'blog' ) || is_page_template( 'page-blog.php' ) || is_archive() || is_search() ) ) {
		$current = 'blog';
	}

	echo '<ul class="nav__list" role="list">';
	foreach ( the_alpha_sections() as $slug => $label ) {
		$is_current = ( $slug === $current );
		printf(
			// The icon is aria-hidden, so the accessible name stays exactly the
			// visible label — WCAG 2.5.3 holds.
			'<li><a class="nav__link%5$s" href="%1$s#%2$s" data-section="%2$s"%6$s>%3$s<span class="nav__label">%4$s</span></a></li>',
			esc_url( $base ),
			esc_attr( $slug ),
			the_alpha_nav_icon( $slug ), // safe: hand-authored inline SVG.
			esc_html( $label ),
			$is_current ? ' is-active' : '',
			$is_current ? ' aria-current="true"' : ''
		);
	}
	echo '</ul>';
}

/**
 * Featured image URL with a graceful theme placeholder fallback.
 *
 * @param string $size Image size.
 * @return string
 */
function the_alpha_thumb_url( $size = 'the_alpha_card' ) {
	if ( has_post_thumbnail() ) {
		$url = get_the_post_thumbnail_url( get_the_ID(), $size );
		if ( $url ) {
			return $url;
		}
	}
	return THE_ALPHA_URI . '/assets/img/placeholder.webp';
}


/**
 * The Agentimus AI-readiness badge, closing the sidebar foot.
 *
 * The mechanics live in the theme: render only while the Agentimus plugin
 * is active AND its scorecard sharing is on — a deactivated plugin or
 * sharing turned off must never leave a broken image in the sidebar. The
 * address follows the plugin's configured public-page path, and the badge
 * links to that page only under the plugin's own embed rule (page on AND
 * "link the badge" on); otherwise it renders as a plain image.
 */
function the_alpha_ai_badge() {
	if ( ! class_exists( '\Agentimus\Settings' ) ) {
		return;
	}
	$settings = new \Agentimus\Settings();
	if ( ! $settings->get( 'share_scorecard', false ) ) {
		return;
	}

	$path  = trim( (string) $settings->get( 'scorecard_path', 'agentimus-ai-readiness' ), '/' );
	$badge = sprintf(
		'<img src="%s" alt="%s" loading="lazy">',
		esc_url( home_url( '/' . $path . '/badge' ) ),
		esc_attr__( 'AI readiness', 'the-alpha' )
	);
	if ( $settings->get( 'scorecard_page_enabled', true ) && $settings->get( 'scorecard_badge_link', true ) ) {
		$badge = sprintf( '<a href="%s">%s</a>', esc_url( home_url( '/' . $path . '/' ) ), $badge );
	}

	echo '<p class="sidebar__ai-badge">' . $badge . '</p>'; // Escaped piecewise above.
}

/**
 * Blog topics: two fixed lists on the Blog page, built in code.
 *
 *   /blog/technology  every post outside Perfumery (no Technology category
 *                     needed: only perfume posts need the right box).
 *   /blog/perfumery   every post in the Perfumery category (and its children).
 *
 * The homepage links here, never to a category archive, so they keep working
 * whatever categories exist: add a real Technology category and nothing
 * changes; remove Perfumery and Technology lists every post while Perfumery
 * lists none. Real category archives (/category/...) work as normal. Each
 * address is a rewrite onto the Blog page (pagename=blog), which works both
 * where /blog is the core posts page (index.php, wpftest) and where it is a
 * plain page using page-blog.php (heera.it).
 *
 * @return array slug => label
 */
function the_alpha_topics() {
	return array(
		'technology' => __( 'Technology', 'the-alpha' ),
		'perfumery'  => __( 'Perfumery', 'the-alpha' ),
	);
}

function the_alpha_tech_rewrite() {
	add_rewrite_tag( '%ta_topic%', '(technology|perfumery)' );
	add_rewrite_rule( '^blog/(technology|perfumery)/page/([0-9]+)/?$', 'index.php?pagename=blog&ta_topic=$matches[1]&paged=$matches[2]', 'top' );
	add_rewrite_rule( '^blog/(technology|perfumery)/?$', 'index.php?pagename=blog&ta_topic=$matches[1]', 'top' );
}
add_action( 'init', 'the_alpha_tech_rewrite' );

/** Flush the rules once when this version of them first loads. */
function the_alpha_tech_rewrite_flush() {
	if ( '3' === get_option( 'the_alpha_tech_rewrite_v' ) ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'the_alpha_tech_rewrite_v', '3', false );
}
add_action( 'init', 'the_alpha_tech_rewrite_flush', 99 );

/**
 * The current topic's slug on a topic list, else ''.
 *
 * @return string
 */
function the_alpha_blog_topic() {
	$slug = (string) get_query_var( 'ta_topic' );
	if ( ! isset( the_alpha_topics()[ $slug ] ) || ! ( is_home() || is_page( 'blog' ) ) ) {
		return '';
	}
	return $slug;
}

/**
 * A topic list's address, page 1.
 *
 * @param string $slug Topic slug.
 * @return string
 */
function the_alpha_topic_url( $slug ) {
	$blog = get_page_by_path( 'blog' );
	$base = $blog ? get_permalink( $blog ) : home_url( '/blog/' );
	return user_trailingslashit( trailingslashit( $base ) . $slug );
}

/** @return string The Technology list's address (homepage link). */
function the_alpha_tech_url() {
	return the_alpha_topic_url( 'technology' );
}

/**
 * Query args that pick a topic's posts.
 *
 * @param string $slug Topic slug.
 * @return array
 */
function the_alpha_topic_query_args( $slug ) {
	$perfumery = get_category_by_slug( 'perfumery' );
	if ( ! $perfumery ) {
		// No Perfumery category: no perfume posts, every post is Technology.
		return 'perfumery' === $slug ? array( 'post__in' => array( 0 ) ) : array();
	}
	return 'perfumery' === $slug
		? array( 'cat' => (int) $perfumery->term_id )
		: array( 'category__not_in' => array( (int) $perfumery->term_id ) );
}

/** @return string The topic's label for headings, <title> and crumbs. */
function the_alpha_topic_label( $slug ) {
	return the_alpha_topics()[ $slug ] ?? '';
}

/** A topic list's heading and standfirst, shared by both Blog templates. */
function the_alpha_topic_head( $slug ) {
	/* translators: %s: topic name, e.g. Technology. */
	echo '<h1 class="page-title page-title--archive">' . sprintf( esc_html__( 'Topic: %s', 'the-alpha' ), '<span>' . esc_html( the_alpha_topic_label( $slug ) ) . '</span>' ) . '</h1>';
	$desc = the_alpha_topic_description( $slug );
	if ( $desc ) {
		echo '<div class="lede page-lede"><p>' . esc_html( $desc ) . '</p></div>';
	}
}

/**
 * A topic's description (page standfirst and meta). Perfumery's is the
 * category's own description, edited in wp-admin.
 *
 * @param string $slug Topic slug.
 * @return string
 */
function the_alpha_topic_description( $slug ) {
	if ( 'perfumery' === $slug ) {
		$term = get_category_by_slug( 'perfumery' );
		return $term ? trim( wp_strip_all_tags( $term->description ) ) : '';
	}
	return __( 'Notes from a developer’s day job: PHP and WordPress deep dives, AI and agent-web essays, and the tech that shapes how we build and work.', 'the-alpha' );
}

/**
 * Narrow the main query to the topic (posts-page installs; page-blog.php runs
 * its own query and applies the same args there).
 */
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) {
		return;
	}
	$slug = (string) $query->get( 'ta_topic' );
	if ( ! isset( the_alpha_topics()[ $slug ] ) ) {
		return;
	}
	foreach ( the_alpha_topic_query_args( $slug ) as $key => $value ) {
		$query->set( $key, $value );
	}
} );

/**
 * The old ?topic=software address (live briefly on 2026-12-15) moves for good
 * to /blog/technology. And core must not "correct" a topic address back to
 * /blog: the rewrite resolves to the Blog page, whose permalink is /blog.
 */
add_action( 'template_redirect', function () {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['topic'] ) && 'software' === sanitize_key( wp_unslash( $_GET['topic'] ) ) && ( is_home() || is_page( 'blog' ) ) ) {
		wp_safe_redirect( the_alpha_tech_url(), 301 );
		exit;
	}
}, 1 );
/**
 * Page N past the end of a Blog-page list is "not found", as on any archive.
 * Only installs where /blog is a plain page (page-blog.php, heera.it) need
 * this: there the main query is
 * the Blog page itself and the list is a second query, so core never sees
 * an empty page. Posts-page installs (index.php) already 404 through core.
 */
add_action( 'template_redirect', function () {
	global $wp_query;
	$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	if ( $paged < 2 || ! is_page( 'blog' ) ) {
		return;
	}
	$topic = the_alpha_blog_topic();
	$args  = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'posts_per_page' ),
		'paged'          => $paged,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	if ( $topic ) {
		$args = array_merge( $args, the_alpha_topic_query_args( $topic ) );
	}
	if ( ! ( new WP_Query( $args ) )->have_posts() ) {
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		// Core would "correct" the address to /blog; a page past the end
		// is simply not there.
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}, 5 );

add_filter( 'redirect_canonical', function ( $url ) {
	return the_alpha_blog_topic() ? false : $url;
} );

/** <title>: the topic's name in place of the Blog page's own title. */
add_filter( 'document_title_parts', function ( $parts ) {
	$slug = the_alpha_blog_topic();
	if ( $slug ) {
		$parts['title'] = the_alpha_topic_label( $slug );
	}
	return $parts;
} );

/**
 * A topic list's canonical address. /blog/perfumery lists the same posts as
 * the Perfumery category archive, so it names the archive as the original
 * (one page in search results, not two); otherwise its own clean URL.
 *
 * @param string $slug Topic slug.
 * @return string
 */
function the_alpha_topic_canonical( $slug ) {
	if ( 'perfumery' === $slug ) {
		$term = get_category_by_slug( 'perfumery' );
		if ( $term ) {
			return get_category_link( $term );
		}
	}
	return the_alpha_topic_url( $slug );
}

/** rel=canonical where core prints it (page-blog.php installs). */
add_filter( 'get_canonical_url', function ( $url ) {
	$slug = the_alpha_blog_topic();
	return ( $url && $slug ) ? the_alpha_topic_canonical( $slug ) : $url;
}, 20 );
