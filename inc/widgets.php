<?php
/**
 * Reusable theme widgets and widget blocks.
 */

if ( ! function_exists( 'render_widget_a_markup' ) ) {
	/**
	 * Render Widget A markup from the reusable template partial.
	 *
	 * @return string
	 */
	function render_widget_a_markup() {
		ob_start();
		get_template_part( 'template-parts/widgets/widget', 'a' );
		return ob_get_clean();
	}
}

if ( ! function_exists( 'register_widget_blocks' ) ) {
	/**
	 * Register custom widget blocks for the Block Editor.
	 */
	function register_widget_blocks() {
		$script_rel  = '/assets/js/widget-a-block.js';
		$script_path = get_template_directory() . $script_rel;
		$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : '1.0.0';

		wp_register_script(
			'theme-widget-a-block',
			get_template_directory_uri() . $script_rel,
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-server-side-render',
			),
			$script_ver,
			true
		);

		register_block_type(
			'theme/widget-a',
			array(
				'api_version'     => 2,
				'title'           => __( 'WIDGET A', 'prothom-alo' ),
				'description'     => __( 'Placeholder widget block (WIDGET A).', 'prothom-alo' ),
				'category'        => 'widgets',
				'icon'            => 'layout',
				'editor_script'   => 'theme-widget-a-block',
				'render_callback' => 'render_widget_a_markup',
			)
		);
	}
}
add_action( 'init', 'register_widget_blocks' );

if ( ! class_exists( 'Widget_A' ) ) {
	/**
	 * Classic WordPress widget for WIDGET A.
	 */
	class Widget_A extends WP_Widget {

		/**
		 * Initialize widget metadata.
		 */
		public function __construct() {
			parent::__construct(
				'theme_widget_a',
				__( 'WIDGET A', 'prothom-alo' ),
				array(
					'description' => __( 'Placeholder widget (WIDGET A).', 'prothom-alo' ),
				)
			);
		}

		/**
		 * Output widget content on the front end.
		 *
		 * @param array $args     Widget area arguments.
		 * @param array $instance Saved widget settings.
		 */
		public function widget( $args, $instance ) {
			echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo render_widget_a_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Output widget settings form in admin.
		 *
		 * @param array $instance Current settings.
		 */
		public function form( $instance ) {
			echo '<p>' . esc_html__( 'WIDGET A placeholder widget. Options will be added later.', 'prothom-alo' ) . '</p>';
		}
	}
}

if ( ! function_exists( 'register_classic_widgets' ) ) {
	/**
	 * Register classic theme widgets.
	 */
	function register_classic_widgets() {
		register_widget( 'Widget_A' );
	}
}
add_action( 'widgets_init', 'register_classic_widgets' );
