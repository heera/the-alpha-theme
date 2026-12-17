<?php
/**
 * Paper look: the Contact page. Phone and email stay encoded until a person is
 * there, exactly as in section-contact.php (theme.js reveals them).
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ta_tel  = static function ( $code ) {
	return '<a class="js-tel" data-p="' . esc_attr( $code ) . '" href="#" aria-label="' . esc_attr__( 'Reveal phone number', 'the-alpha' ) . '">' . esc_html__( 'Tap to call', 'the-alpha' ) . '</a>';
};
$ta_mail = static function ( $code ) {
	return '<a class="js-mail" data-m="' . esc_attr( $code ) . '" href="#" aria-label="' . esc_attr__( 'Reveal email address', 'the-alpha' ) . '">' . esc_html__( 'Tap to email', 'the-alpha' ) . '</a>';
};
$ta_ext  = static function ( $url, $text ) {
	return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
};
$ta_rows = static function ( $rows ) {
	echo '<ul class="paper-rows">';
	foreach ( $rows as $label => $value ) {
		echo '<li><span>' . esc_html( $label ) . '</span><span>' . $value . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helpers above.
	}
	echo '</ul>';
};
?>
<div class="paper-page">
	<h1><?php esc_html_e( 'Get in touch', 'the-alpha' ); ?></h1>

	<section class="paper-chapter">
		<h2 class="paper-lab"><b aria-hidden="true">I</b><?php esc_html_e( 'Want to connect? Just saying.', 'the-alpha' ); ?></h2>
		<p class="paper-kick"><?php esc_html_e( 'I’m kind of an introvert, but not always, though!', 'the-alpha' ); ?></p>
		<p><?php esc_html_e( 'Outside of work stuff, you’re welcome to reach out, but fair warning, I run on my own clock. A quick call first is a good idea. Dropping by is fine too, just don’t expect military precision. Punctuality? Not exactly my superpower.', 'the-alpha' ); ?></p>
		<?php
		$ta_rows( array(
			__( 'Dial', 'the-alpha' )     => $ta_tel( 'Kzg4MCAxNzE3IDU0MjYwOA==' ),
			__( 'Personal', 'the-alpha' ) => $ta_mail( 'bWFpbEBoZWVyYS5pdA==' ),
			__( 'Company', 'the-alpha' )  => $ta_mail( 'aGVlcmFAYXV0aGxhYi5pbw==' ),
			__( 'Public', 'the-alpha' )   => $ta_mail( 'aGVlcmEuc2hlaWtoNzdAZ21haWwuY29t' ),
			__( 'Hideout', 'the-alpha' )  => $ta_ext( 'https://maps.app.goo.gl/Lfb2kVSmxukend5f7', __( '14 Duel, Masimpur (Modern Bari), Sylhet, 3100', 'the-alpha' ) ),
		) );
		?>
		<p class="paper-note"><?php esc_html_e( 'I live by mood, not the clock — calls may go unanswered.', 'the-alpha' ); ?></p>
	</section>

	<section class="paper-chapter">
		<h2 class="paper-lab"><b aria-hidden="true">II</b><?php esc_html_e( 'The “office” side of things', 'the-alpha' ); ?></h2>
		<p class="paper-kick"><?php esc_html_e( 'Up for business, or just coffee with startups!', 'the-alpha' ); ?></p>
		<p><?php esc_html_e( 'This is where the real stuff happens (or at least where we pretend it does). Whether you’re looking to discuss a project, collaborate on something cool, or just curious about the space we call “work”, here’s how to reach us.', 'the-alpha' ); ?></p>
		<?php
		$ta_rows( array(
			__( 'Dial', 'the-alpha' )     => $ta_tel( 'Kzg4MCAxOTc5IDc5MTAwMQ==' ),
			__( 'Web', 'the-alpha' )      => $ta_ext( 'https://authlab.io/', 'authlab.io' ),
			__( 'Social', 'the-alpha' )   => $ta_ext( 'https://www.facebook.com/authLab', 'authLab on Facebook' ),
			__( 'WP Brand', 'the-alpha' ) => $ta_ext( 'https://x.com/WPManageNinja', 'WPManageNinja on X' ),
			__( 'HQ', 'the-alpha' )       => $ta_ext( 'https://goo.gl/maps/sarZNHkiQtkrXtf5A', '24/A Shah Farid Rd, Sylhet' ),
		) );
		?>
		<p class="paper-note"><?php the_alpha_office_status(); ?> · <?php esc_html_e( 'Mon–Fri, 9 AM–6 PM (hopefully)', 'the-alpha' ); ?></p>
	</section>
</div>
