<?php
/**
 * Two-column Side-by-Side Split Section Gutenberg blocks (Left & Right unrestricted widget slots).
 */

if ( ! function_exists( 'sanitize_split_layout_ratio' ) ) {
	/**
	 * Validate a Split Section desktop column ratio key.
	 *
	 * @param string $ratio Raw ratio attribute value.
	 * @return string
	 */
	function sanitize_split_layout_ratio( $ratio ) {
		$allowed = array( '3-9', '4-8', '6-6', '8-4', '9-3' );
		$clean   = trim( sanitize_text_field( (string) $ratio ) );
		return in_array( $clean, $allowed, true ) ? $clean : '3-9';
	}
}

if ( ! function_exists( 'render_split_section_block' ) ) {
	/**
	 * Render the outer Side-by-Side Split Section grid container.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Rendered child split-column markup.
	 * @return string
	 */
	function render_split_section_block( $attributes, $content ) {
		$attrs        = is_array( $attributes ) ? $attributes : array();
		$ratio        = sanitize_split_layout_ratio( isset( $attrs['ratio'] ) ? (string) $attrs['ratio'] : '3-9' );
		$show_divider = ! array_key_exists( 'showDivider', $attrs ) || ! empty( $attrs['showDivider'] );

		$classes = array(
			'theme-split-section',
			'is-ratio-' . $ratio,
		);
		if ( $show_divider ) {
			$classes[] = 'has-divider';
		}

		return '<section class="' . esc_attr( implode( ' ', $classes ) ) . '">'
			. '<div class="split-section-grid">' . (string) $content . '</div>'
			. '</section>';
	}
}

if ( ! function_exists( 'render_split_column_block' ) ) {
	/**
	 * Render a Left or Right column slot inside a Side-by-Side Split Section.
	 *
	 * Keeps content trimmed cleanly so empty columns on mobile can collapse via CSS :empty.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Rendered child blocks placed in this side.
	 * @return string
	 */
	function render_split_column_block( $attributes, $content ) {
		$attrs = is_array( $attributes ) ? $attributes : array();
		$slot  = isset( $attrs['slot'] ) && 'right' === (string) $attrs['slot'] ? 'right' : 'left';
		return '<div class="split-col is-' . esc_attr( $slot ) . '">' . trim( (string) $content ) . '</div>';
	}
}

if ( ! function_exists( 'register_split_layout_blocks' ) ) {
	/**
	 * Register Side-by-Side Split Section & Column Gutenberg blocks and stylesheets.
	 */
	function register_split_layout_blocks() {
		$css_rel  = '/assets/css/split-layout.css';
		$css_path = get_template_directory() . $css_rel;
		$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0';

		wp_register_style(
			'theme-split-layout',
			get_template_directory_uri() . $css_rel,
			array( 'theme-widgets' ),
			$css_ver
		);

		$js_rel  = '/assets/js/split-layout-block.js';
		$js_path = get_template_directory() . $js_rel;
		$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0';

		wp_register_script(
			'theme-split-layout-block',
			get_template_directory_uri() . $js_rel,
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components' ),
			$js_ver,
			true
		);

		register_block_type(
			'theme/split-column',
			array(
				'api_version'     => 2,
				'title'           => __( 'Split Column', 'prothom-alo' ),
				'category'        => 'widgets',
				'parent'          => array( 'theme/split-section' ),
				'attributes'      => array(
					'slot' => array(
						'type'    => 'string',
						'default' => 'left',
					),
				),
				'render_callback' => 'render_split_column_block',
			)
		);

		register_block_type(
			'theme/split-section',
			array(
				'api_version'     => 2,
				'title'           => __( 'Side by Side Split', 'prothom-alo' ),
				'description'     => __( 'Two side-by-side columns where any widget or block can be placed on the left or right.', 'prothom-alo' ),
				'category'        => 'widgets',
				'icon'            => 'columns',
				'editor_script'   => 'theme-split-layout-block',
				'editor_style'    => 'theme-split-layout',
				'style'           => 'theme-split-layout',
				'attributes'      => array(
					'ratio'       => array(
						'type'    => 'string',
						'default' => '3-9',
					),
					'showDivider' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => 'render_split_section_block',
			)
		);
	}
}
add_action( 'init', 'register_split_layout_blocks', 20 );

if ( ! function_exists( 'enqueue_split_layout_editor_assets' ) ) {
	/**
	 * Ensure Split Layout styles are enqueued cleanly inside the Block Editor.
	 */
	function enqueue_split_layout_editor_assets() {
		if ( wp_style_is( 'theme-split-layout', 'registered' ) ) {
			wp_enqueue_style( 'theme-split-layout' );
		}
	}
}
add_action( 'enqueue_block_editor_assets', 'enqueue_split_layout_editor_assets', 20 );
