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
		return isset( $checked ) && true === (bool) $checked;
	}
}

if ( ! function_exists( 'sanitize_select_option' ) ) {
	/**
	 * Sanitize a Customizer select control value against its registered choices.
	 *
	 * @param string               $input   Selected option key.
	 * @param WP_Customize_Setting $setting Customizer setting instance.
	 * @return string
	 */
	function sanitize_select_option( $input, $setting ) {
		$key     = sanitize_key( $input );
		$control = $setting->manager->get_control( $setting->id );
		$choices = ( $control && is_array( $control->choices ) ) ? $control->choices : array();

		return array_key_exists( $key, $choices ) ? $key : $setting->default;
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
				'description' => __( 'Configure site header appearance and behavior.', 'prothom-alo' ),
				'priority'    => 30,
			)
		);

		$wp_customize->add_setting(
			'theme_header_variant',
			array(
				'default'           => 'variant-a',
				'sanitize_callback' => 'sanitize_select_option',
			)
		);

		$wp_customize->add_control(
			'theme_header_variant',
			array(
				'label'    => __( 'Variant', 'prothom-alo' ),
				'section'  => 'theme_header',
				'type'     => 'select',
				'priority' => 10,
				'choices'  => array(
					'variant-a' => __( 'Variant A', 'prothom-alo' ),
				),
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
				'priority' => 20,
			)
		);

		$wp_customize->add_setting(
			'theme_action_highlight_bg',
			array(
				'default'           => '#fbe9e7',
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'theme_action_highlight_bg',
				array(
					'label'           => __( 'Default Language Action Background', 'prothom-alo' ),
					'section'         => 'theme_header',
					'priority'        => 30,
					'active_callback' => 'is_header_variant_a',
				)
			)
		);
	}
}
add_action( 'customize_register', 'register_customizer_settings' );
