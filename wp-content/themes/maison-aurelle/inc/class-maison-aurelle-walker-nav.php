<?php
/**
 * Primary navigation walker producing an accessible mega menu.
 *
 * Top-level items with children get a disclosure button and a full-width panel.
 * Second-level items become columns; third-level items are listed beneath them.
 * Add the CSS class "ma-feature" to a top-level menu item to show the feature
 * card configured in Customizer › Maison Aurelle › Header.
 *
 * @package Maison_Aurelle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mega menu walker.
 */
class Maison_Aurelle_Walker_Nav extends Walker_Nav_Menu {

	/**
	 * The top-level item currently being rendered.
	 *
	 * @var WP_Post|null
	 */
	private ?WP_Post $current_parent = null;

	/**
	 * Start a sub level.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth && $this->current_parent ) {
			$id      = 'ma-mega-' . (int) $this->current_parent->ID;
			$output .= '<div class="ma-mega" id="' . esc_attr( $id ) . '"><div class="ma-mega__inner ma-container">';
			$output .= '<ul class="sub-menu ma-mega__cols">';
			return;
		}
		$output .= '<ul class="sub-menu">';
	}

	/**
	 * End a sub level.
	 *
	 * @param string   $output Output.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Args.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul>';
		if ( 0 === $depth && $this->current_parent ) {
			if ( in_array( 'ma-feature', (array) $this->current_parent->classes, true ) ) {
				$output .= $this->feature_card();
			}
			$output .= '</div></div>';
		}
	}

	/**
	 * Start an element.
	 *
	 * @param string   $output            Output.
	 * @param WP_Post  $data_object       Menu item.
	 * @param int      $depth             Depth.
	 * @param stdClass $args              Args.
	 * @param int      $current_object_id Current object.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item         = $data_object;
		$has_children = in_array( 'menu-item-has-children', (array) $item->classes, true );

		if ( 0 === $depth ) {
			$this->current_parent = $has_children ? $item : null;
		}

		$item_output = '';
		parent::start_el( $item_output, $item, $depth, $args, $current_object_id );

		if ( 0 === $depth && $has_children ) {
			$button = sprintf(
				'<button class="ma-mega-toggle" type="button" aria-expanded="false" aria-controls="%1$s"><span class="screen-reader-text">%2$s</span>%3$s</button>',
				esc_attr( 'ma-mega-' . (int) $item->ID ),
				/* translators: %s: menu item title. */
				esc_html( sprintf( __( 'Show %s submenu', 'maison-aurelle' ), wp_strip_all_tags( $item->title ) ) ),
				maison_aurelle_icon( 'chevron' )
			);
			$item_output .= $button;
		}

		$output .= $item_output;
	}

	/**
	 * Feature card markup for the mega panel.
	 */
	private function feature_card(): string {
		$title = (string) maison_aurelle_mod( 'mega_title' );
		$url   = maison_aurelle_url( 'mega_url', maison_aurelle_term_url( 'lumiere', array( 'pa_collection', 'product_cat' ) ) );
		$image = maison_aurelle_get_image(
			'mega_image',
			'mega-feature.webp',
			'maison-aurelle-portrait',
			array( 'alt' => '', 'sizes' => '320px' )
		);

		return '<a class="ma-mega__feature" href="' . esc_url( $url ) . '"><span class="ma-mega__feature-media">' . $image . '</span><span class="ma-mega__feature-title">' . esc_html( $title ) . '</span><span class="ma-link-arrow">' . esc_html__( 'Discover', 'maison-aurelle' ) . maison_aurelle_icon( 'arrow' ) . '</span></a>';
	}
}
