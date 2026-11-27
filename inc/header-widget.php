<?php
/**
 * Header right-side widget area and WordPress Customizer widget selector & options handler.
 */

if ( ! function_exists( 'get_registered_header_widget_choices' ) ) {
	/**
	 * Retrieve all registered WordPress widgets available for placement in the header widget area.
	 *
	 * @return array<int, array{id:string,class:string,name:string,description:string}>
	 */
	function get_registered_header_widget_choices() {
		global $wp_widget_factory;

		$priority_widgets = array();
		$other_widgets    = array();

		if ( isset( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) && is_array( $wp_widget_factory->widgets ) ) {
			foreach ( $wp_widget_factory->widgets as $class_name => $widget_obj ) {
				if ( ! ( $widget_obj instanceof WP_Widget ) ) {
					continue;
				}

				$id_base = sanitize_key( (string) $widget_obj->id_base );
				if ( '' === $id_base || 'block' === $id_base ) {
					continue;
				}

				$entry = array(
					'id'          => $id_base,
					'class'       => (string) $class_name,
					'name'        => wp_strip_all_tags( (string) $widget_obj->name ),
					'description' => ! empty( $widget_obj->widget_options['description'] )
						? wp_strip_all_tags( (string) $widget_obj->widget_options['description'] )
						: '',
				);

				if ( 'theme_collection_widget' === $id_base ) {
					$priority_widgets[] = $entry;
				} else {
					$other_widgets[] = $entry;
				}
			}
		}

		usort(
			$other_widgets,
			function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return array_merge( $priority_widgets, $other_widgets );
	}
}

if ( ! function_exists( 'find_header_widget_object' ) ) {
	/**
	 * Locate the registered WP_Widget instance and class name for a widget id_base.
	 *
	 * @param string $widget_id Widget id_base slug.
	 * @return array{class:string,widget:WP_Widget}|null
	 */
	function find_header_widget_object( $widget_id ) {
		global $wp_widget_factory;

		$clean_id = sanitize_key( (string) $widget_id );
		if ( '' === $clean_id || 'block' === $clean_id ) {
			return null;
		}

		if ( isset( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) && is_array( $wp_widget_factory->widgets ) ) {
			foreach ( $wp_widget_factory->widgets as $class_name => $widget_obj ) {
				if ( $widget_obj instanceof WP_Widget && sanitize_key( (string) $widget_obj->id_base ) === $clean_id ) {
					return array(
						'class'  => (string) $class_name,
						'widget' => $widget_obj,
					);
				}
			}
		}

		return null;
	}
}

if ( ! function_exists( 'sanitize_header_right_widget' ) ) {
	/**
	 * Sanitize the selected header widget ID and its instance configuration array.
	 *
	 * @param mixed $raw_value Raw Customizer value (array or JSON string).
	 * @return array{widget_id:string,instance:array<string,mixed>}
	 */
	function sanitize_header_right_widget( $raw_value ) {
		if ( is_string( $raw_value ) ) {
			$decoded = json_decode( $raw_value, true );
			$value   = is_array( $decoded ) ? $decoded : array();
		} elseif ( is_array( $raw_value ) ) {
			$value = $raw_value;
		} else {
			$value = array();
		}

		$widget_id = isset( $value['widget_id'] ) ? sanitize_key( (string) $value['widget_id'] ) : '';
		if ( '' === $widget_id ) {
			return array(
				'widget_id' => '',
				'instance'  => array(),
			);
		}

		$found = find_header_widget_object( $widget_id );
		if ( ! $found ) {
			return array(
				'widget_id' => '',
				'instance'  => array(),
			);
		}

		$raw_instance = isset( $value['instance'] ) && is_array( $value['instance'] ) ? $value['instance'] : array();
		$sanitized    = $found['widget']->update( $raw_instance, array() );

		return array(
			'widget_id' => $widget_id,
			'instance'  => is_array( $sanitized ) ? $sanitized : array(),
		);
	}
}

if ( ! function_exists( 'get_header_right_widget_config' ) ) {
	/**
	 * Retrieve the sanitized active header right widget configuration from theme mods.
	 *
	 * @return array{widget_id:string,instance:array<string,mixed>}
	 */
	function get_header_right_widget_config() {
		$value = get_theme_mod( 'theme_header_right_widget', array() );

		if ( ! is_array( $value ) ) {
			return array(
				'widget_id' => '',
				'instance'  => array(),
			);
		}

		$widget_id = isset( $value['widget_id'] ) ? sanitize_key( (string) $value['widget_id'] ) : '';
		if ( '' === $widget_id || ! find_header_widget_object( $widget_id ) ) {
			return array(
				'widget_id' => '',
				'instance'  => array(),
			);
		}

		return array(
			'widget_id' => $widget_id,
			'instance'  => isset( $value['instance'] ) && is_array( $value['instance'] ) ? $value['instance'] : array(),
		);
	}
}

if ( ! function_exists( 'render_header_right_widget_slot' ) ) {
	/**
	 * Render the desktop Row-1 or mobile sibling header widget slot.
	 *
	 * @param string $variant Either 'desktop' (.header-right-widget-area) or 'mobile' (.header-mobile-widget-strip).
	 * @return string
	 */
	function render_header_right_widget_slot( $variant = 'desktop' ) {
		$config     = get_header_right_widget_config();
		$widget_id  = $config['widget_id'];
		$instance   = $config['instance'];
		$is_preview = is_customize_preview();
		$class_attr = 'mobile' === $variant ? 'header-mobile-widget-strip' : 'header-right-widget-area';
		$markup     = '';

		if ( '' !== $widget_id ) {
			$found = find_header_widget_object( $widget_id );
			if ( $found ) {
				ob_start();
				the_widget(
					$found['class'],
					$instance,
					array(
						'before_widget' => '',
						'after_widget'  => '',
						'before_title'  => '<h3 class="header-widget-title">',
						'after_title'   => '</h3>',
					)
				);
				$markup = trim( (string) ob_get_clean() );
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
		$html = render_header_right_widget_slot( 'desktop' );
		if ( '' === $html ) {
			echo '<div class="header-right-widget-area" hidden></div>';
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

if ( ! function_exists( 'render_header_right_widget_mobile_partial' ) ) {
	/**
	 * Selective-refresh render callback for the mobile sibling header widget strip.
	 */
	function render_header_right_widget_mobile_partial() {
		$html = render_header_right_widget_slot( 'mobile' );
		if ( '' === $html ) {
			echo '<div class="header-mobile-widget-strip" hidden></div>';
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'Header_Widget_Customize_Control' ) ) {
	/**
	 * Customizer control providing widget selection, searchable Collection chooser, and live widget options.
	 */
	class Header_Widget_Customize_Control extends WP_Customize_Control {

		/**
		 * Control type identifier.
		 *
		 * @var string
		 */
		public $type = 'theme_header_widget_picker';

		/**
		 * Enqueue handled explicitly via customize_controls_enqueue_scripts.
		 */
		public function enqueue() {}

		/**
		 * Render the control markup container bootstrapped by header-widget-control.js.
		 */
		protected function render_content() {
			$current = sanitize_header_right_widget( $this->value() );
			$payload = array(
				'value'       => $current,
				'widgets'     => get_registered_header_widget_choices(),
				'collections' => function_exists( 'get_collection_widget_choices' ) ? get_collection_widget_choices( '', 50 ) : array(),
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'theme_header_widget_customizer' ),
				'colNonce'    => wp_create_nonce( 'theme_collection_widget_search' ),
			);
			?>
			<?php if ( ! empty( $this->label ) ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $this->description ) ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div
				class="header-widget-customizer-root"
				data-config="<?php echo esc_attr( wp_json_encode( $payload ) ); ?>"
			></div>
			<?php
		}
	}
}

if ( ! function_exists( 'register_header_widget_customizer' ) ) {
	/**
	 * Register the Header Right Widget setting, control, and selective refresh partials in Customize -> Header.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
	 */
	function register_header_widget_customizer( $wp_customize ) {
		$wp_customize->add_setting(
			'theme_header_right_widget',
			array(
				'default'           => array(
					'widget_id' => '',
					'instance'  => array(),
				),
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_header_right_widget',
			)
		);

		if ( class_exists( 'Header_Widget_Customize_Control' ) ) {
			$wp_customize->add_control(
				new Header_Widget_Customize_Control(
					$wp_customize,
					'theme_header_right_widget',
					array(
						'label'       => __( 'Header Right Widget', 'prothom-alo' ),
						'description' => __( 'Select any widget to display on the right side of the header (and configure its options below).', 'prothom-alo' ),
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
					'settings'            => array( 'theme_header_right_widget' ),
					'selector'            => '.header-right-widget-area',
					'container_inclusive' => true,
					'render_callback'     => 'render_header_right_widget_desktop_partial',
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'theme_header_right_widget_mobile',
				array(
					'settings'            => array( 'theme_header_right_widget' ),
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
	 * Enqueue Customizer JS/CSS and core WordPress widget scripts for dynamic widget configuration.
	 */
	function enqueue_header_widget_customizer_assets() {
		$theme_uri = get_template_directory_uri();
		$theme_dir = get_template_directory();

		wp_enqueue_media();
		wp_enqueue_editor();
		if ( function_exists( 'wp_enqueue_code_editor' ) ) {
			wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		}

		if ( ! did_action( 'admin_print_styles-widgets.php' ) ) {
			wp_enqueue_style( 'widgets' );
			do_action( 'admin_print_styles-widgets.php' );
		}

		if ( ! did_action( 'admin_print_scripts-widgets.php' ) ) {
			do_action( 'admin_print_scripts-widgets.php' );
		}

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
				array( 'customize-controls', 'jquery' ),
				(string) filemtime( $theme_dir . $js_rel ),
				true
			);
		}
	}
}
add_action( 'customize_controls_enqueue_scripts', 'enqueue_header_widget_customizer_assets', 25 );

if ( ! function_exists( 'print_header_widget_control_templates' ) ) {
	/**
	 * Output core WordPress widget JS Underscore templates when Customizer has no registered sidebars.
	 */
	function print_header_widget_control_templates() {
		if ( ! did_action( 'admin_footer-widgets.php' ) ) {
			do_action( 'admin_footer-widgets.php' );
		}
	}
}
add_action( 'customize_controls_print_footer_scripts', 'print_header_widget_control_templates', 25 );

if ( ! function_exists( 'handle_header_widget_form_ajax' ) ) {
	/**
	 * Return the native WP_Widget::form() HTML for any selected widget in the Customizer Header section.
	 */
	function handle_header_widget_form_ajax() {
		check_ajax_referer( 'theme_header_widget_customizer', 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ),
				403
			);
		}

		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( (string) wp_unslash( $_POST['widget_id'] ) ) : '';
		$found     = find_header_widget_object( $widget_id );
		if ( ! $found ) {
			wp_send_json_error( array( 'message' => __( 'Widget not found.', 'prothom-alo' ) ), 404 );
		}

		$raw_instance = array();
		if ( isset( $_POST['instance'] ) ) {
			$decoded = json_decode( (string) wp_unslash( $_POST['instance'] ), true );
			if ( is_array( $decoded ) ) {
				$raw_instance = $decoded;
			}
		}

		$instance_num = isset( $_POST['number'] ) ? max( 1, absint( wp_unslash( $_POST['number'] ) ) ) : 1;
		$widget_obj   = $found['widget'];
		$widget_obj->_set( $instance_num );

		ob_start();
		$form_return = $widget_obj->form( $raw_instance );
		$form_html   = ob_get_clean();

		if ( 'noform' === $form_return && '' === trim( $form_html ) ) {
			$form_html = '<p class="no-options-widget">' . esc_html__( 'There are no options for this widget.', 'prothom-alo' ) . '</p>';
		}

		wp_send_json_success(
			array(
				'idBase'   => $widget_obj->id_base,
				'widgetId' => $widget_obj->id_base . '-' . $instance_num,
				'number'   => $instance_num,
				'html'     => $form_html,
			)
		);
	}
}
add_action( 'wp_ajax_render_header_widget_form', 'handle_header_widget_form_ajax' );

if ( ! function_exists( 'handle_header_widget_sanitize_ajax' ) ) {
	/**
	 * Sanitize posted WP_Widget form fields through the widget's native update() method.
	 */
	function handle_header_widget_sanitize_ajax() {
		check_ajax_referer( 'theme_header_widget_customizer', 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ),
				403
			);
		}

		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( (string) wp_unslash( $_POST['widget_id'] ) ) : '';
		$found     = find_header_widget_object( $widget_id );
		if ( ! $found ) {
			wp_send_json_error( array( 'message' => __( 'Widget not found.', 'prothom-alo' ) ), 404 );
		}

		$field_key    = 'widget-' . $found['widget']->id_base;
		$raw_instance = array();
		if ( isset( $_POST[ $field_key ] ) && is_array( $_POST[ $field_key ] ) ) {
			$posted_instances = wp_unslash( $_POST[ $field_key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$first_instance   = reset( $posted_instances );
			if ( is_array( $first_instance ) ) {
				$raw_instance = $first_instance;
			}
		}

		$sanitized = $found['widget']->update( $raw_instance, array() );

		wp_send_json_success(
			array(
				'widget_id' => $widget_id,
				'instance'  => is_array( $sanitized ) ? $sanitized : array(),
			)
		);
	}
}
add_action( 'wp_ajax_sanitize_header_widget_instance', 'handle_header_widget_sanitize_ajax' );
