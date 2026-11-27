<?php
/**
 * Core WordPress theme supports and setup.
 */

if ( ! function_exists( 'setup_theme_supports' ) ) {
	/**
	 * Register core WordPress theme supports.
	 */
	function setup_theme_supports() {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
			)
		);
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 55,
				'width'       => 230,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
	}
}
add_action( 'after_setup_theme', 'setup_theme_supports' );
