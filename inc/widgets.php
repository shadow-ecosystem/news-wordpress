<?php
/**
 * Reusable theme widgets and widget blocks.
 */

if ( ! function_exists( 'get_collection_widget_choices' ) ) {
	/**
	 * Retrieve all available Collection posts sorted by title for widget/block selectors.
	 *
	 * @return array<int, array{id:int,title:string}>
	 */
	function get_collection_widget_choices() {
		$collections = get_posts(
			array(
				'post_type'      => 'collection',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$choices = array();
		foreach ( $collections as $col ) {
			if ( ! ( $col instanceof WP_Post ) ) {
				continue;
			}
			$title     = wp_strip_all_tags( get_the_title( $col->ID ) );
			$choices[] = array(
				'id'    => (int) $col->ID,
				'title' => '' !== $title ? $title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), (int) $col->ID ),
			);
		}

		return $choices;
	}
}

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

if ( ! function_exists( 'render_embedded_collection_widget' ) ) {
	/**
	 * Render a registered WordPress or theme widget placed inside a Collection.
	 *
	 * @param string $widget_id Registered widget id_base.
	 * @return string
	 */
	function render_embedded_collection_widget( $widget_id ) {
		global $wp_widget_factory;

		$clean_id = sanitize_key( (string) $widget_id );
		if ( 'theme_widget_a' === $clean_id ) {
			return render_widget_a_markup();
		}

		if ( '' === $clean_id || 'theme_collection_widget' === $clean_id ) {
			return '';
		}

		if ( isset( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) && is_array( $wp_widget_factory->widgets ) ) {
			foreach ( $wp_widget_factory->widgets as $class_name => $widget_obj ) {
				if ( $widget_obj instanceof WP_Widget && sanitize_key( (string) $widget_obj->id_base ) === $clean_id ) {
					ob_start();
					the_widget( $class_name );
					return ob_get_clean();
				}
			}
		}

		return '';
	}
}

if ( ! function_exists( 'render_collection_widget_markup' ) ) {
	/**
	 * Render a selected Collection and its ordered items (with cycle protection for nested collections).
	 *
	 * @param int|array<string,mixed> $target      Collection ID or block attributes array.
	 * @param array<int, int>         $visited_ids Recursion guard for nested collections.
	 * @return string
	 */
	function render_collection_widget_markup( $target = 0, $visited_ids = array() ) {
		if ( is_array( $target ) ) {
			$collection_id = isset( $target['collectionId'] ) ? absint( $target['collectionId'] ) : 0;
		} else {
			$collection_id = absint( $target );
		}

		$is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

		if ( $collection_id <= 0 ) {
			ob_start();
			get_template_part(
				'template-parts/widgets/widget',
				'collection',
				array(
					'collection_id' => 0,
					'title'         => '',
					'items'         => array(),
					'visited_ids'   => $visited_ids,
					'is_editor'     => $is_editor,
				)
			);
			return ob_get_clean();
		}

		if ( in_array( $collection_id, $visited_ids, true ) ) {
			return '';
		}

		$col_post = get_post( $collection_id );
		if ( ! ( $col_post instanceof WP_Post ) || 'collection' !== $col_post->post_type || 'trash' === $col_post->post_status ) {
			return '';
		}

		$can_view_collection = 'publish' === $col_post->post_status || current_user_can( 'read_post', $collection_id );
		if ( ! $can_view_collection ) {
			return '';
		}

		$visited_ids[] = $collection_id;
		$items         = function_exists( 'get_saved_collection_items' ) ? get_saved_collection_items( $collection_id ) : array();
		$col_title     = wp_strip_all_tags( get_the_title( $col_post->ID ) );

		ob_start();
		get_template_part(
			'template-parts/widgets/widget',
			'collection',
			array(
				'collection_id' => $collection_id,
				'title'         => $col_title,
				'items'         => $items,
				'visited_ids'   => $visited_ids,
				'is_editor'     => $is_editor,
			)
		);
		return ob_get_clean();
	}
}

if ( ! function_exists( 'register_widget_blocks' ) ) {
	/**
	 * Register custom widget blocks and shared widget stylesheet for the Block Editor and front end.
	 */
	function register_widget_blocks() {
		$style_rel  = '/assets/css/widgets.css';
		$style_path = get_template_directory() . $style_rel;
		$style_ver  = file_exists( $style_path ) ? (string) filemtime( $style_path ) : '1.0.0';

		wp_register_style(
			'theme-widgets',
			get_template_directory_uri() . $style_rel,
			array(),
			$style_ver
		);

		$widget_a_rel  = '/assets/js/widget-a-block.js';
		$widget_a_path = get_template_directory() . $widget_a_rel;
		$widget_a_ver  = file_exists( $widget_a_path ) ? (string) filemtime( $widget_a_path ) : '1.0.0';

		wp_register_script(
			'theme-widget-a-block',
			get_template_directory_uri() . $widget_a_rel,
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-server-side-render',
			),
			$widget_a_ver,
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

		$col_block_rel  = '/assets/js/collection-widget-block.js';
		$col_block_path = get_template_directory() . $col_block_rel;
		$col_block_ver  = file_exists( $col_block_path ) ? (string) filemtime( $col_block_path ) : '1.0.0';

		wp_register_script(
			'theme-collection-widget-block',
			get_template_directory_uri() . $col_block_rel,
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-server-side-render',
			),
			$col_block_ver,
			true
		);

		register_block_type(
			'theme/collection-display',
			array(
				'api_version'     => 2,
				'title'           => __( 'Collection', 'prothom-alo' ),
				'description'     => __( 'Select and display a curated Collection inside pages.', 'prothom-alo' ),
				'category'        => 'widgets',
				'icon'            => 'grid-view',
				'editor_script'   => 'theme-collection-widget-block',
				'style'           => 'theme-widgets',
				'attributes'      => array(
					'collectionId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
				'render_callback' => 'render_collection_widget_markup',
			)
		);
	}
}
add_action( 'init', 'register_widget_blocks', 20 );

if ( ! function_exists( 'localize_collection_widget_block_data' ) ) {
	/**
	 * Pass the latest list of available collections into the Block Editor script cleanly.
	 */
	function localize_collection_widget_block_data() {
		if ( ! wp_script_is( 'theme-collection-widget-block', 'registered' ) ) {
			return;
		}

		wp_localize_script(
			'theme-collection-widget-block',
			'themeCollectionWidgetData',
			array(
				'collections' => get_collection_widget_choices(),
			)
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'localize_collection_widget_block_data' );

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

if ( ! class_exists( 'Collection_Widget' ) ) {
	/**
	 * Classic WordPress widget allowing editors to select and display a Collection.
	 */
	class Collection_Widget extends WP_Widget {

		/**
		 * Initialize widget metadata.
		 */
		public function __construct() {
			parent::__construct(
				'theme_collection_widget',
				__( 'Collection', 'prothom-alo' ),
				array(
					'description' => __( 'Select a curated Collection to display.', 'prothom-alo' ),
				)
			);
		}

		/**
		 * Output the selected Collection markup on the front end.
		 *
		 * @param array $args     Widget area arguments.
		 * @param array $instance Saved widget settings.
		 */
		public function widget( $args, $instance ) {
			$collection_id = ! empty( $instance['collection_id'] ) ? absint( $instance['collection_id'] ) : 0;
			$content       = render_collection_widget_markup( $collection_id );
			if ( '' === $content ) {
				return;
			}

			echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Output the Collection selector dropdown in the widget admin form.
		 *
		 * @param array $instance Current widget settings.
		 */
		public function form( $instance ) {
			$selected_id = ! empty( $instance['collection_id'] ) ? absint( $instance['collection_id'] ) : 0;
			$choices     = get_collection_widget_choices();
			$field_id    = $this->get_field_id( 'collection_id' );
			$field_name  = $this->get_field_name( 'collection_id' );
			?>
			<p>
				<label for="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Collection:', 'prothom-alo' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_name ); ?>">
					<option value="0"><?php esc_html_e( '— Select Collection —', 'prothom-alo' ); ?></option>
					<?php foreach ( $choices as $choice ) : ?>
						<option value="<?php echo esc_attr( (string) $choice['id'] ); ?>" <?php selected( $selected_id, $choice['id'] ); ?>>
							<?php echo esc_html( $choice['title'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php
		}

		/**
		 * Sanitize saved Collection widget settings.
		 *
		 * @param array $new_instance Incoming widget settings.
		 * @param array $old_instance Previous widget settings.
		 * @return array{collection_id:int}
		 */
		public function update( $new_instance, $old_instance ) {
			return array(
				'collection_id' => ! empty( $new_instance['collection_id'] ) ? absint( $new_instance['collection_id'] ) : 0,
			);
		}
	}
}

if ( ! function_exists( 'register_classic_widgets' ) ) {
	/**
	 * Register classic theme widgets.
	 */
	function register_classic_widgets() {
		register_widget( 'Widget_A' );
		register_widget( 'Collection_Widget' );
	}
}
add_action( 'widgets_init', 'register_classic_widgets' );
