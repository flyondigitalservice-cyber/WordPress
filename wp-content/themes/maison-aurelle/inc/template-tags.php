<?php
/**
 * Template tags for posts and sections.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post meta line: category and date, plus reading time.
 */
function maison_aurelle_entry_meta(): void {
	$categories = get_the_category();
	echo '<div class="ma-entry-meta">';
	if ( $categories ) {
		echo '<a class="ma-entry-meta__cat" href="' . esc_url( get_category_link( $categories[0] ) ) . '">' . esc_html( $categories[0]->name ) . '</a>';
	}
	printf(
		'<time datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
	$words   = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', get_the_ID() ) ) );
	$minutes = max( 1, (int) ceil( $words / 220 ) );
	/* translators: %d: minutes. */
	echo '<span>' . esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'maison-aurelle' ), $minutes ) ) . '</span>';
	echo '</div>';
}

/**
 * Section heading with optional eyebrow and link.
 *
 * @param string $title    Heading.
 * @param string $eyebrow  Small label above.
 * @param string $link     Optional link URL.
 * @param string $label    Link label.
 * @param string $tag      Heading tag.
 */
function maison_aurelle_section_heading( string $title, string $eyebrow = '', string $link = '', string $label = '', string $tag = 'h2' ): void {
	$tag = in_array( $tag, array( 'h1', 'h2', 'h3' ), true ) ? $tag : 'h2';
	echo '<header class="ma-section-head">';
	echo '<div>';
	if ( $eyebrow ) {
		echo '<p class="ma-eyebrow">' . esc_html( $eyebrow ) . '</p>';
	}
	echo '<' . $tag . ' class="ma-section-title">' . esc_html( $title ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag is whitelisted.
	echo '</div>';
	if ( $link ) {
		echo '<a class="ma-link-arrow" href="' . esc_url( $link ) . '">' . esc_html( $label ? $label : __( 'View all', 'maison-aurelle' ) ) . maison_aurelle_icon( 'arrow' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</header>';
}

/**
 * Numeric pagination for archives.
 */
function maison_aurelle_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'  => 1,
			'prev_text' => maison_aurelle_icon( 'arrow-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous', 'maison-aurelle' ) . '</span>',
			'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next', 'maison-aurelle' ) . '</span>' . maison_aurelle_icon( 'arrow' ),
		)
	);
}

/**
 * Post card used in the Journal and search results.
 */
function maison_aurelle_post_card(): void {
	get_template_part( 'template-parts/content/card', get_post_type() === 'post' ? 'post' : 'generic' );
}
