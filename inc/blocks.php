<?php
/**
 * Custom Gutenberg blocks and shortcodes for embedding content in pages.
 */

if ( ! function_exists( 'register_collection_block' ) ) {
	/**
	 * Register the Collection block and matching shortcode.
	 */
	function register_collection_block() {
		$script_rel  = '/assets/js/collection-block.js';
		$script_path = get_template_directory() . $script_rel;
		$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : '1.0.0';

		wp_register_script(
			'theme-collection-block',
			get_template_directory_uri() . $script_rel,
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-data',
				'wp-server-side-render',
			),
			$script_ver,
			true
		);

		register_block_type(
			'theme/collection',
			array(
				'api_version'     => 2,
				'title'           => __( 'Collection', 'prothom-alo' ),
				'description'     => __( 'Display a Collection inside any page.', 'prothom-alo' ),
				'category'        => 'widgets',
				'icon'            => 'portfolio',
				'editor_script'   => 'theme-collection-block',
				'render_callback' => 'render_collection_block',
				'attributes'      => array(
					'collectionId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'showImage'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showExcerpt'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
			)
		);

		add_shortcode( 'theme_collection', 'render_collection_shortcode' );
	}
}
add_action( 'init', 'register_collection_block' );

if ( ! function_exists( 'render_collection_shortcode' ) ) {
	/**
	 * Render the [theme_collection] shortcode using the shared block renderer.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	function render_collection_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'           => 0,
				'show_image'   => 'true',
				'show_excerpt' => 'true',
			),
			$atts,
			'theme_collection'
		);

		return render_collection_block(
			array(
				'collectionId' => absint( $atts['id'] ),
				'showImage'    => filter_var( $atts['show_image'], FILTER_VALIDATE_BOOLEAN ),
				'showExcerpt'  => filter_var( $atts['show_excerpt'], FILTER_VALIDATE_BOOLEAN ),
			)
		);
	}
}

if ( ! function_exists( 'render_collection_block' ) ) {
	/**
	 * Render a selected Collection post via the reusable template partial.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	function render_collection_block( $attributes ) {
		$collection_id = isset( $attributes['collectionId'] ) ? absint( $attributes['collectionId'] ) : 0;
		if ( 0 === $collection_id ) {
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return '<p>' . esc_html__( 'Select a Collection from the block settings.', 'prothom-alo' ) . '</p>';
			}
			return '';
		}

		$collection = get_post( $collection_id );
		if ( ! $collection instanceof WP_Post || 'collection' !== $collection->post_type || 'publish' !== $collection->post_status ) {
			return '';
		}

		$show_image   = ! isset( $attributes['showImage'] ) || (bool) $attributes['showImage'];
		$show_excerpt = ! isset( $attributes['showExcerpt'] ) || (bool) $attributes['showExcerpt'];

		ob_start();
		get_template_part(
			'template-parts/collection',
			'embed',
			array(
				'collection'   => $collection,
				'show_image'   => $show_image,
				'show_excerpt' => $show_excerpt,
			)
		);
		return ob_get_clean();
	}
}
