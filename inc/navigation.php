<?php
/**
 * Navigation menu registration and helpers.
 */

if ( ! function_exists( 'register_navigation_menus' ) ) {
	/**
	 * Register theme navigation menu locations.
	 */
	function register_navigation_menus() {
		register_nav_menus(
			array(
				'primary'   => __( 'Main Menu', 'prothom-alo' ),
				'hamburger' => __( 'Hamburger Menu', 'prothom-alo' ),
			)
		);
	}
}
add_action( 'after_setup_theme', 'register_navigation_menus' );
