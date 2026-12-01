<?php
/**
 * Header right-side widget area registration, Customizer shortcut control, and frontend slot rendering.
 */

if ( ! function_exists( 'register_header_right_widget_area' ) ) {
	/**
	 * Register the native WordPress Header Right widget area.
	 */
	function register_header_right_widget_area() {
		register_sidebar(
			array(
				'name'          => __( 'Header Right', 'prothom-alo' ),
				'id'            => 'header-right',
				'description'   => __( 'Widgets or blocks placed here appear in the right side of the header on desktop/tablet and in the strip below the header on mobile.', 'prothom-alo' ),
				'before_widget' => '<div id="%1$s" class="header-widget-item %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="header-widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'register_header_right_widget_area' );

if ( ! function_exists( 'get_header_right_widget_count' ) ) {
	/**
	 * Count how many active widgets are currently placed inside the Header Right widget area.
	 *
	 * @return int
	 */
	function get_header_right_widget_count() {
		$sidebars = wp_get_sidebars_widgets();
		if ( ! is_array( $sidebars ) || empty( $sidebars['header-right'] ) || ! is_array( $sidebars['header-right'] ) ) {
			return 0;
		}

		return count( $sidebars['header-right'] );
	}
}

if ( ! function_exists( 'strip_duplicate_mobile_header_widget_id' ) ) {
	/**
	 * Replace the DOM id attribute with a data attribute on mobile clones to prevent duplicate element IDs.
	 *
	 * @param array<int, array<string, mixed>> $params Dynamic sidebar parameters.
	 * @return array<int, array<string, mixed>>
	 */
	function strip_duplicate_mobile_header_widget_id( $params ) {
		if ( ! empty( $params[0]['before_widget'] ) ) {
			$params[0]['before_widget'] = (string) preg_replace(
				'/\sid=(["\'])([^"\']*)\1/',
				' data-widget-id="$2"',
				(string) $params[0]['before_widget'],
				1
			);
		}

		return $params;
	}
}

if ( ! function_exists( 'is_rendering_header_right_area' ) ) {
	/**
	 * Check whether the Header Right widget area is currently being rendered.
	 *
	 * @return bool
	 */
	function is_rendering_header_right_area() {
		return ! empty( $GLOBALS['theme_ActiveHeaderRightSlot'] );
	}
}

if ( ! function_exists( 'is_rendering_header_right_mobile_slot' ) ) {
	/**
	 * Check whether the mobile-only Header Right strip (.header-mobile-widget-strip) is currently being rendered.
	 *
	 * @return bool
	 */
	function is_rendering_header_right_mobile_slot() {
		return isset( $GLOBALS['theme_ActiveHeaderRightSlot'] ) && 'mobile' === $GLOBALS['theme_ActiveHeaderRightSlot'];
	}
}

if ( ! function_exists( 'render_header_right_widget_slot' ) ) {
	/**
	 * Render the desktop Row-1 or mobile sibling Header Right widget area slot.
	 *
	 * @param string $variant Either 'desktop' (.header-right-widget-area) or 'mobile' (.header-mobile-widget-strip).
	 * @return string
	 */
	function render_header_right_widget_slot( $variant = 'desktop' ) {
		$is_mobile  = 'mobile' === $variant;
		$is_preview = is_customize_preview();
		$has_active = is_active_sidebar( 'header-right' );
		$class_attr = $is_mobile ? 'header-mobile-widget-strip' : 'header-right-widget-area';
		$markup     = '';

		if ( $has_active ) {
			$prev_slot = isset( $GLOBALS['theme_ActiveHeaderRightSlot'] ) ? $GLOBALS['theme_ActiveHeaderRightSlot'] : null;
			$GLOBALS['theme_ActiveHeaderRightSlot'] = $is_mobile ? 'mobile' : 'desktop';

			if ( $is_mobile ) {
				add_filter( 'dynamic_sidebar_params', 'strip_duplicate_mobile_header_widget_id' );
			}

			ob_start();
			try {
				dynamic_sidebar( 'header-right' );
				$markup = trim( (string) ob_get_clean() );
			} finally {
				if ( $is_mobile ) {
					remove_filter( 'dynamic_sidebar_params', 'strip_duplicate_mobile_header_widget_id' );
				}
				if ( null === $prev_slot ) {
					unset( $GLOBALS['theme_ActiveHeaderRightSlot'] );
				} else {
					$GLOBALS['theme_ActiveHeaderRightSlot'] = $prev_slot;
				}
			}
		}

		if ( '' === $markup && ! $is_preview ) {
			return '';
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class_attr . ( '' === $markup ? ' is-customizer-empty' : '' ) ); ?>">
			<?php if ( '' !== $markup ) : ?>
				<?php echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php elseif ( $is_preview ) : ?>
				<div class="header-widget-preview-placeholder">
					<?php esc_html_e( 'Header Right Widget Area', 'prothom-alo' ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'render_header_right_widget_desktop_partial' ) ) {
	/**
	 * Selective-refresh render callback for the desktop Row-1 header widget slot.
	 */
	function render_header_right_widget_desktop_partial() {
		echo render_header_right_widget_slot( 'desktop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

if ( ! function_exists( 'render_header_right_widget_mobile_partial' ) ) {
	/**
	 * Selective-refresh render callback for the mobile sibling header widget strip.
	 */
	function render_header_right_widget_mobile_partial() {
		echo render_header_right_widget_slot( 'mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'Header_Widget_Area_Control' ) ) {
	/**
	 * Customizer control inside Customize -> Header linking directly to the native Header Right widget area.
	 */
	class Header_Widget_Area_Control extends WP_Customize_Control {

		/**
		 * Control type identifier.
		 *
		 * @var string
		 */
		public $type = 'theme_header_widget_area_link';

		/**
		 * Enqueue handled explicitly via customize_controls_enqueue_scripts.
		 */
		public function enqueue() {}

		/**
		 * Render status summary and shortcut button opening sidebar-widgets-header-right.
		 */
		protected function render_content() {
			$count = get_header_right_widget_count();
			?>
			<?php if ( ! empty( $this->label ) ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $this->description ) ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="header-widget-customizer-root" data-target-section="sidebar-widgets-header-right">
				<p class="header-widget-area-status" data-widget-count="<?php echo esc_attr( (string) $count ); ?>">
					<?php
					echo esc_html(
						$count > 0
							? sprintf(
								/* translators: %d: number of placed widgets */
								_n( '%d widget placed in Header Right.', '%d widgets placed in Header Right.', $count, 'prothom-alo' ),
								$count
							)
							: __( 'No widgets placed in Header Right yet.', 'prothom-alo' )
					);
					?>
				</p>
				<button type="button" class="button button-secondary header-widget-open-btn">
					<?php esc_html_e( 'Configure Header Right Widgets', 'prothom-alo' ); ?>
				</button>
			</div>
			<?php
		}
	}
}

if ( ! function_exists( 'register_header_widget_customizer' ) ) {
	/**
	 * Register the Customizer Header shortcut control and mobile sidebar selective-refresh partial.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
	 */
	function register_header_widget_customizer( $wp_customize ) {
		$wp_customize->add_setting(
			'theme_header_right_widget_shortcut',
			array(
				'default'           => '',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		if ( class_exists( 'Header_Widget_Area_Control' ) ) {
			$wp_customize->add_control(
				new Header_Widget_Area_Control(
					$wp_customize,
					'theme_header_right_widget_shortcut',
					array(
						'label'       => __( 'Header Right Widget Area', 'prothom-alo' ),
						'description' => __( 'Add and configure any widget or block (Collection, Custom HTML, Text, Audio, Search, etc.) inside the Header Right widget area.', 'prothom-alo' ),
						'section'     => 'theme_header',
						'priority'    => 20,
					)
				)
			);
		}

		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				'theme_header_right_widget_desktop',
				array(
					'settings'            => array( 'sidebars_widgets[header-right]' ),
					'selector'            => '.header-right-widget-area',
					'container_inclusive' => true,
					'render_callback'     => 'render_header_right_widget_desktop_partial',
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'theme_header_right_widget_mobile',
				array(
					'settings'            => array( 'sidebars_widgets[header-right]' ),
					'selector'            => '.header-mobile-widget-strip',
					'container_inclusive' => true,
					'render_callback'     => 'render_header_right_widget_mobile_partial',
				)
			);
		}
	}
}
add_action( 'customize_register', 'register_header_widget_customizer', 20 );

if ( ! function_exists( 'enqueue_header_widget_customizer_assets' ) ) {
	/**
	 * Enqueue the lightweight Customizer shortcut script and style for the Header section.
	 */
	function enqueue_header_widget_customizer_assets() {
		$theme_uri = get_template_directory_uri();
		$theme_dir = get_template_directory();

		$css_rel = '/assets/css/header-widget-control.css';
		if ( file_exists( $theme_dir . $css_rel ) ) {
			wp_enqueue_style(
				'theme-header-widget-control',
				$theme_uri . $css_rel,
				array(),
				(string) filemtime( $theme_dir . $css_rel )
			);
		}

		$js_rel = '/assets/js/header-widget-control.js';
		if ( file_exists( $theme_dir . $js_rel ) ) {
			wp_enqueue_script(
				'theme-header-widget-control',
				$theme_uri . $js_rel,
				array( 'customize-controls' ),
				(string) filemtime( $theme_dir . $js_rel ),
				true
			);
		}
	}
}
add_action( 'customize_controls_enqueue_scripts', 'enqueue_header_widget_customizer_assets' );
