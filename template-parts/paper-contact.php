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
// Line icons, the same hand as the social ones: 24px box, thin round strokes.
$ta_icons = array(
	'phone' => '<path fill="currentColor" d="M6.8 3.9 9.3 3.5l1.9 4.4-2 1.7a11.5 11.5 0 0 0 5.2 5.2l1.7-2 4.4 1.9-.4 2.5c-.2 1.5-1.5 2.5-3 2.4C10.4 19.1 4.9 13.6 4.4 6.9c-.1-1.5.9-2.8 2.4-3z"/>',
	'mail'  => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4.5 7.5 7.5 5.5 7.5-5.5"/>',
	'at'    => '<circle cx="12" cy="12" r="3.6"/><path d="M15.6 8.4v4.8a2.4 2.4 0 0 0 4.8 0V12a8.4 8.4 0 1 0-3.3 6.7"/>',
	'pin'   => '<path fill="currentColor" fill-rule="evenodd" stroke="none" d="M12 2.5a7 7 0 0 0-7 7c0 5 7 12 7 12s7-7 7-12a7 7 0 0 0-7-7zm0 4.6a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z"/>',
	'web'   => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.5 2.4 3.6 5.3 3.6 8.5s-1.1 6.1-3.6 8.5c-2.5-2.4-3.6-5.3-3.6-8.5s1.1-6.1 3.6-8.5z"/>',
	'fb'    => '<path fill="currentColor" stroke="none" d="M16 2.5h-2.7C10.6 2.5 9 4.2 9 7v2.5H6.3v3.7H9v8.3h3.9v-8.3h2.9l.5-3.7h-3.4V7.6c0-.9.4-1.5 1.5-1.5H16z"/>',
	'x'     => '<path d="M5 5l14 14"/><path d="M19 5l-5.8 5.8"/><path d="M10.8 13.2 5 19"/>',
	'work'  => '<rect x="2.5" y="7" width="19" height="13" rx="1.8"/><path d="M8.5 7V5.3c0-.7.6-1.3 1.3-1.3h4.4c.7 0 1.3.6 1.3 1.3V7"/><path d="M2.5 12.5h7.7m3.6 0h7.7"/><rect x="10.2" y="11.2" width="3.6" height="2.8" rx=".6"/>',
);
$ta_icon  = static function ( $name ) use ( $ta_icons ) {
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ta_icons[ $name ] . '</svg>';
};

$ta_cards = array(
	array(
		'01',
		__( 'Personal', 'the-alpha' ),
		__( 'The person behind the screen.', 'the-alpha' ),
		__( 'For conversations, friendships and everything outside work.', 'the-alpha' ),
		array(
			array( 'phone', __( 'Dial', 'the-alpha' ), $ta_tel( 'Kzg4MCAxNzE3IDU0MjYwOA==' ) ),
			array( 'mail', __( 'Personal', 'the-alpha' ), $ta_mail( 'bWFpbEBoZWVyYS5pdA==' ) ),
			array( 'work', __( 'Company', 'the-alpha' ), $ta_mail( 'aGVlcmFAYXV0aGxhYi5pbw==' ) ),
			array( 'at', __( 'Public', 'the-alpha' ), $ta_mail( 'aGVlcmEuc2hlaWtoNzdAZ21haWwuY29t' ) ),
			array( 'pin', __( 'Hideout', 'the-alpha' ), $ta_ext( 'https://maps.app.goo.gl/Lfb2kVSmxukend5f7', __( '14 Duel, Masimpur (Modern Bari), Sylhet, 3100', 'the-alpha' ) ) ),
		),
	),
	array(
		'02',
		__( 'Professional', 'the-alpha' ),
		__( 'Let’s build something.', 'the-alpha' ),
		__( 'For projects, collaborations, business enquiries and technical discussions.', 'the-alpha' ),
		array(
			array( 'phone', __( 'Dial', 'the-alpha' ), $ta_tel( 'Kzg4MCAxOTc5IDc5MTAwMQ==' ) ),
			array( 'web', __( 'Web', 'the-alpha' ), $ta_ext( 'https://authlab.io/', 'authlab.io' ) ),
			array( 'fb', __( 'Social', 'the-alpha' ), $ta_ext( 'https://www.facebook.com/authLab', __( 'authLab on Facebook', 'the-alpha' ) ) ),
			array( 'x', __( 'WP Brand', 'the-alpha' ), $ta_ext( 'https://x.com/WPManageNinja', __( 'WPManageNinja on X', 'the-alpha' ) ) ),
			array( 'pin', __( 'HQ', 'the-alpha' ), $ta_ext( 'https://goo.gl/maps/sarZNHkiQtkrXtf5A', __( '24/A Shah Farid Rd, Sylhet', 'the-alpha' ) ) ),
		),
	),
);
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- hand-written SVG and links escaped by the helpers above.
?>
<div class="paper-page paper-page--contact">
	<section class="paper-talk">
		<div class="paper-talk__text">
			<p class="paper-cap"><?php esc_html_e( 'Let’s talk', 'the-alpha' ); ?></p>
			<h1><?php esc_html_e( 'Let’s have a conversation.', 'the-alpha' ); ?></h1>
			<p class="paper-talk__lede"><?php esc_html_e( 'I’m not always behind a keyboard. But I’m usually happy to hear from interesting people, good ideas, and unexpected conversations.', 'the-alpha' ); ?></p>
			<p class="paper-talk__more"><?php esc_html_e( 'I’m kind of an introvert, but not always, though!', 'the-alpha' ); ?> <?php esc_html_e( 'Outside of work stuff, you’re welcome to reach out, but fair warning, I run on my own clock. A quick call first is a good idea. Dropping by is fine too, just don’t expect military precision. Punctuality? Not exactly my superpower.', 'the-alpha' ); ?></p>
		</div>
	</section>

	<div class="paper-ways">
		<?php foreach ( $ta_cards as list( $ta_no, $ta_label, $ta_title, $ta_for, $ta_list ) ) : ?>
			<section class="paper-way">
				<p class="paper-cap"><span><?php echo esc_html( $ta_no ); ?> —</span> <?php echo esc_html( $ta_label ); ?></p>
				<h2><?php echo esc_html( $ta_title ); ?></h2>
				<p class="paper-way__for"><?php echo esc_html( $ta_for ); ?></p>
				<ul>
					<?php foreach ( $ta_list as list( $ta_i, $ta_name, $ta_link ) ) : ?>
						<li><span class="paper-way__icon"><?php echo $ta_icon( $ta_i ); ?></span><small><?php echo esc_html( $ta_name ); ?></small><?php echo $ta_link; ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>

	<div class="paper-strip">
		<p class="paper-strip__now"><?php the_alpha_office_status( __( 'Currently online', 'the-alpha' ), __( 'Currently offline', 'the-alpha' ) ); ?></p>
		<p class="paper-strip__mood"><?php esc_html_e( 'I live by mood, not the clock.', 'the-alpha' ); ?></p>
		<p class="paper-strip__note"><?php esc_html_e( 'Calls may go unanswered.', 'the-alpha' ); ?></p>
	</div>
</div>
<?php // phpcs:enable ?>
