<?php
/**
 * Frontend stylesheet and script enqueue handlers.
 */

if ( ! function_exists( 'get_theme_asset_version' ) ) {
	/**
	 * Resolve cache-busting version for a theme asset file.
	 *
	 * @param string $relative_path Path relative to theme root.
	 * @return string
	 */
	function get_theme_asset_version( $relative_path ) {
		$full_path = get_template_directory() . $relative_path;
		if ( file_exists( $full_path ) ) {
			return (string) filemtime( $full_path );
		}

		return wp_get_theme()->get( 'Version' ) ? (string) wp_get_theme()->get( 'Version' ) : '1.0.0';
	}
}

if ( ! function_exists( 'enqueue_frontend_assets' ) ) {
	/**
	 * Enqueue frontend fonts, stylesheets, and header scripts.
	 */
	function enqueue_frontend_assets() {
		$theme_uri = get_template_directory_uri();

		wp_enqueue_style(
			'theme-fonts',
			$theme_uri . '/assets/css/fonts.css',
			array(),
			get_theme_asset_version( '/assets/css/fonts.css' )
		);

		wp_enqueue_style(
			'theme-style',
			get_stylesheet_uri(),
			array( 'theme-fonts' ),
			get_theme_asset_version( '/style.css' )
		);

		if ( function_exists( 'is_header_variant_a' ) && is_header_variant_a() ) {
			wp_enqueue_style(
				'theme-header-a',
				$theme_uri . '/assets/css/header-a.css',
				array( 'theme-fonts', 'theme-style' ),
				get_theme_asset_version( '/assets/css/header-a.css' )
			);

			wp_enqueue_style(
				'theme-header-drawer',
				$theme_uri . '/assets/css/header-drawer.css',
				array( 'theme-header-a' ),
				get_theme_asset_version( '/assets/css/header-drawer.css' )
			);

			$highlight_bg = sanitize_hex_color( (string) get_theme_mod( 'theme_action_highlight_bg', '#fbe9e7' ) );
			if ( $highlight_bg && '#fbe9e7' !== strtolower( $highlight_bg ) ) {
				wp_add_inline_style(
					'theme-header-a',
					':root { --version-bg: ' . $highlight_bg . '; }'
				);
			}

			wp_enqueue_script(
				'theme-header-a',
				$theme_uri . '/assets/js/header-a.js',
				array(),
				get_theme_asset_version( '/assets/js/header-a.js' ),
				true
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'enqueue_frontend_assets' );
