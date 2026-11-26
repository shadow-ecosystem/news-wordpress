<?php
/**
 * WordPress Customizer panels, sections, settings, and controls.
 */

if ( ! function_exists( 'sanitize_checkbox' ) ) {
	/**
	 * Sanitize a boolean checkbox value.
	 *
	 * @param mixed $checked Input value from Customizer control.
	 * @return bool
	 */
	function sanitize_checkbox( $checked ) {
		return isset( $checked ) && (bool) filter_var( $checked, FILTER_VALIDATE_BOOLEAN );
	}
}

if ( ! function_exists( 'is_sticky_header_enabled' ) ) {
	/**
	 * Check whether the Customizer "Enable Sticky Header" checkbox is enabled.
	 *
	 * @return bool
	 */
	function is_sticky_header_enabled() {
		return (bool) filter_var( get_theme_mod( 'theme_header_sticky', false ), FILTER_VALIDATE_BOOLEAN );
	}
}

if ( ! function_exists( 'register_customizer_settings' ) ) {
	/**
	 * Register theme Customizer sections and controls.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
	 */
	function register_customizer_settings( $wp_customize ) {
		$wp_customize->add_section(
			'theme_header',
			array(
				'title'       => __( 'Header', 'prothom-alo' ),
				'description' => __( 'Configure site header behavior.', 'prothom-alo' ),
				'priority'    => 30,
			)
		);

		$wp_customize->add_setting(
			'theme_header_sticky',
			array(
				'default'           => false,
				'sanitize_callback' => 'sanitize_checkbox',
			)
		);

		$wp_customize->add_control(
			'theme_header_sticky',
			array(
				'label'    => __( 'Enable Sticky Header', 'prothom-alo' ),
				'section'  => 'theme_header',
				'type'     => 'checkbox',
				'priority' => 10,
			)
		);
	}
}
add_action( 'customize_register', 'register_customizer_settings' );
