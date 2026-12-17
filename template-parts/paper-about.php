<?php
/**
 * Paper look: the About page.
 *
 * @package TheAlpha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="paper-page">
	<h1><?php esc_html_e( 'About', 'the-alpha' ); ?></h1>
	<p class="paper-page__lede"><?php esc_html_e( 'Programming since 1995. In love with scent since childhood.', 'the-alpha' ); ?></p>

	<section class="paper-chapter paper-chapter--drop">
		<h2 class="paper-lab"><?php esc_html_e( 'Building tech', 'the-alpha' ); ?></h2>
		<p><?php echo wp_kses_post( __( 'I am Heera (Sheikh Heera, sometimes spelled Hira), aka “The Alpha”, a programmer and system architect with a deep-rooted passion for building scalable, high-performance applications. I currently serve as CTO of <a href="https://authlab.io/" target="_blank" rel="noopener">authLab</a>, where I lead the company’s technical vision and oversee the infrastructure behind next-generation solutions.', 'the-alpha' ) ); ?></p>
		<p><?php echo wp_kses_post( __( 'I began learning programming in 1995, and over the decades my work has spanned everything from architecting complex systems to mentoring emerging developers. As one of the top contributors from Bangladesh on <a href="https://stackoverflow.com/users/741747/the-alpha" target="_blank" rel="noopener">Stack Overflow</a>, I’ve stayed active sharing knowledge with the global developer community.', 'the-alpha' ) ); ?></p>
	</section>

	<section class="paper-chapter paper-chapter--drop">
		<h2 class="paper-lab"><?php esc_html_e( 'Chasing scents', 'the-alpha' ); ?></h2>
		<p><?php esc_html_e( 'Outside the screens, I bring the same architectural attention to scent, layering oud, smoke, and memory the way I’d layer systems.', 'the-alpha' ); ?></p>
		<p><?php esc_html_e( 'Fragrance became another form of architecture for me, built not with frameworks and servers, but with smoke, wood, resin, and memory. What started in childhood, sparked by my father, became a long-running ritual: burning bakhoor, layering oils, returning to the same notes the way I return to the same systems.', 'the-alpha' ); ?></p>
		<p><?php esc_html_e( 'My world leans toward deep, cold-weather compositions: patchouli, vanilla, leather, wood, tobacco, oud, whiskey, layered with incense, drifting smoke, and the kind of resin that hangs in a room long after you leave it.', 'the-alpha' ); ?></p>
		<p class="paper-epigraph"><span aria-hidden="true">“</span><?php esc_html_e( 'Fragrance is the silent poetry of soul.', 'the-alpha' ); ?></p>
	</section>
</div>
