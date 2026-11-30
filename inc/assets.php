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

		wp_enqueue_style(
			'theme-header',
			$theme_uri . '/assets/css/header.css',
			array( 'theme-fonts', 'theme-style' ),
			get_theme_asset_version( '/assets/css/header.css' )
		);

		wp_enqueue_style(
			'theme-header-drawer',
			$theme_uri . '/assets/css/header-drawer.css',
			array( 'theme-header' ),
			get_theme_asset_version( '/assets/css/header-drawer.css' )
		);

		wp_enqueue_style(
			'theme-widgets',
			$theme_uri . '/assets/css/widgets.css',
			array( 'theme-style' ),
			get_theme_asset_version( '/assets/css/widgets.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-b',
			$theme_uri . '/assets/css/collection-variant-b.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-b.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-c',
			$theme_uri . '/assets/css/collection-variant-c.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-c.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-d',
			$theme_uri . '/assets/css/collection-variant-d.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-d.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-e',
			$theme_uri . '/assets/css/collection-variant-e.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-e.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-f',
			$theme_uri . '/assets/css/collection-variant-f.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-f.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-g',
			$theme_uri . '/assets/css/collection-variant-g.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-g.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-h',
			$theme_uri . '/assets/css/collection-variant-h.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-h.css' )
		);

		wp_enqueue_style(
			'theme-collection-variant-i',
			$theme_uri . '/assets/css/collection-variant-i.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/collection-variant-i.css' )
		);

		wp_enqueue_style(
			'theme-split-layout',
			$theme_uri . '/assets/css/split-layout.css',
			array( 'theme-widgets' ),
			get_theme_asset_version( '/assets/css/split-layout.css' )
		);

		wp_enqueue_style(
			'theme-footer',
			$theme_uri . '/assets/css/footer.css',
			array( 'theme-fonts', 'theme-style', 'theme-header' ),
			get_theme_asset_version( '/assets/css/footer.css' )
		);

		$is_author_term = function_exists( 'get_queried_author_term' ) && null !== get_queried_author_term();
		if ( is_author() || $is_author_term || is_single() ) {
			wp_enqueue_style(
				'theme-author-profile',
				$theme_uri . '/assets/css/author-profile.css',
				array( 'theme-style' ),
				get_theme_asset_version( '/assets/css/author-profile.css' )
			);
		}

		if ( is_singular( 'post' ) ) {
			wp_enqueue_style(
				'theme-single-post',
				$theme_uri . '/assets/css/single-post.css',
				array( 'theme-header' ),
				get_theme_asset_version( '/assets/css/single-post.css' )
			);

			wp_enqueue_script(
				'theme-single-post',
				$theme_uri . '/assets/js/single-post.js',
				array(),
				get_theme_asset_version( '/assets/js/single-post.js' ),
				true
			);
		}

		if ( ! $is_author_term && ! is_author() && ( is_category() || is_tag() || is_archive() ) ) {
			wp_enqueue_style(
				'theme-category-archive',
				$theme_uri . '/assets/css/category-archive.css',
				array( 'theme-header' ),
				get_theme_asset_version( '/assets/css/category-archive.css' )
			);

			wp_enqueue_script(
				'theme-category-archive',
				$theme_uri . '/assets/js/category-archive.js',
				array(),
				get_theme_asset_version( '/assets/js/category-archive.js' ),
				true
			);

			wp_localize_script(
				'theme-category-archive',
				'themeCategoryArchiveConfig',
				array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'theme_category_load_more' ),
					'defaultLabel' => __( 'আরও', 'prothom-alo' ),
					'loadingLabel' => __( 'লোড হচ্ছে...', 'prothom-alo' ),
					'errorLabel'   => __( 'সংবাদ লোড করা যায়নি। আবার চেষ্টা করুন।', 'prothom-alo' ),
				)
			);
		}

		wp_enqueue_script(
			'theme-header',
			$theme_uri . '/assets/js/header.js',
			array(),
			get_theme_asset_version( '/assets/js/header.js' ),
			true
		);

		wp_enqueue_script(
			'theme-collection-variant-c',
			$theme_uri . '/assets/js/collection-variant-c.js',
			array(),
			get_theme_asset_version( '/assets/js/collection-variant-c.js' ),
			true
		);

		wp_enqueue_script(
			'theme-collection-variant-g',
			$theme_uri . '/assets/js/collection-variant-g.js',
			array(),
			get_theme_asset_version( '/assets/js/collection-variant-g.js' ),
			true
		);

		wp_enqueue_script(
			'theme-collection-variant-i',
			$theme_uri . '/assets/js/collection-variant-i.js',
			array(),
			get_theme_asset_version( '/assets/js/collection-variant-i.js' ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'enqueue_frontend_assets' );
