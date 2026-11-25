<?php
/**
 * Navigation menu registration and helpers.
 */

if ( ! function_exists( 'is_header_variant_a' ) ) {
	/**
	 * Check whether Header Variant A is currently selected.
	 *
	 * @return bool
	 */
	function is_header_variant_a() {
		return 'variant-a' === get_theme_mod( 'theme_header_variant', 'variant-a' );
	}
}

if ( ! function_exists( 'register_navigation_menus' ) ) {
	/**
	 * Register theme navigation menu locations.
	 */
	function register_navigation_menus() {
		$locations = array(
			'primary'   => __( 'Main Menu', 'prothom-alo' ),
			'hamburger' => __( 'Hamburger Menu', 'prothom-alo' ),
		);

		if ( is_header_variant_a() ) {
			$locations['header-actions'] = __( 'Header Actions', 'prothom-alo' );
		}

		register_nav_menus( $locations );
	}
}
add_action( 'after_setup_theme', 'register_navigation_menus' );

if ( ! function_exists( 'sync_navigation_customizer_visibility' ) ) {
	/**
	 * Keep the Header Actions menu location active in Customizer only for Variant A.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
	 */
	function sync_navigation_customizer_visibility( $wp_customize ) {
		$control = $wp_customize->get_control( 'nav_menu_locations[header-actions]' );
		if ( $control ) {
			$control->active_callback = 'is_header_variant_a';
		}
	}
}
add_action( 'customize_register', 'sync_navigation_customizer_visibility', 20 );
