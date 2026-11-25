<?php
/**
 * Theme functions and definitions.
 */

if ( ! function_exists( 'theme_setup' ) ) {
	/**
	 * Set up theme defaults and register WordPress features.
	 */
	function theme_setup() {
		add_theme_support( 'title-tag' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 100,
				'width'       => 400,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
	}
}
add_action( 'after_setup_theme', 'theme_setup' );