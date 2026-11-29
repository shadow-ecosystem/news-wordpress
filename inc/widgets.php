<?php
/**
 * Reusable theme widgets and block-editor blocks.
 */

if ( ! function_exists( 'get_collection_widget_choices' ) ) {
	/**
	 * Retrieve latest Collection posts sorted newest-first, optionally filtered by name or slug.
	 *
	 * @param string $search Optional search term matching collection title or slug.
	 * @param int    $limit  Maximum number of results to return.
	 * @return array<int, array{id:int,title:string,slug:string,date:string,itemCount:int}>
	 */
	function get_collection_widget_choices( $search = '', $limit = 50 ) {
		$trimmed_search = trim( (string) $search );
		$max_items      = max( 1, min( 200, absint( $limit ) ) );

		$collections = get_posts(
			array(
				'post_type'      => 'collection',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => '' !== $trimmed_search ? 200 : $max_items,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$choices = array();
		foreach ( $collections as $col ) {
			if ( ! ( $col instanceof WP_Post ) ) {
				continue;
			}

			$raw_title = wp_strip_all_tags( get_the_title( $col->ID ) );
			$title     = '' !== $raw_title ? $raw_title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), (int) $col->ID );
			$slug      = (string) $col->post_name;

			if ( '' !== $trimmed_search ) {
				$matches_title = false !== stripos( $title, $trimmed_search );
				$matches_slug  = false !== stripos( $slug, $trimmed_search );
				if ( ! $matches_title && ! $matches_slug ) {
					continue;
				}
			}

			$raw_items  = get_post_meta( $col->ID, '_theme_collection_items', true );
			$item_count = is_array( $raw_items ) ? count( $raw_items ) : 0;

			$choices[] = array(
				'id'        => (int) $col->ID,
				'title'     => $title,
				'slug'      => $slug,
				'date'      => get_the_date( 'M j, Y', $col->ID ),
				'itemCount' => $item_count,
			);

			if ( count( $choices ) >= $max_items ) {
				break;
			}
		}

		return $choices;
	}
}

if ( ! function_exists( 'find_registered_widget_by_id' ) ) {
	/**
	 * Locate a registered WP_Widget class name and instance by id_base.
	 *
	 * @param string $widget_id Registered widget id_base slug.
	 * @return array{class:string,widget:WP_Widget}|null
	 */
	function find_registered_widget_by_id( $widget_id ) {
		global $wp_widget_factory;

		$clean_id = sanitize_key( (string) $widget_id );
		if ( '' === $clean_id || 'block' === $clean_id || 'theme_collection_widget' === $clean_id ) {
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

if ( ! function_exists( 'normalize_embedded_collection_sidebar_widget_params' ) ) {
	/**
	 * Ensure child widgets inside an embedded widget area carry the collection-widget-item class.
	 *
	 * @param array<int, array<string, mixed>> $params Dynamic sidebar widget parameters.
	 * @return array<int, array<string, mixed>>
	 */
	function normalize_embedded_collection_sidebar_widget_params( $params ) {
		if ( ! empty( $params[0]['before_widget'] ) ) {
			$before = (string) $params[0]['before_widget'];
			if ( false === strpos( $before, 'collection-widget-item' ) ) {
				if ( preg_match( '/\bclass=(["\'])(.*?)\1/', $before ) ) {
					$before = (string) preg_replace(
						'/\bclass=(["\'])(.*?)\1/',
						'class="$2 collection-widget-item collection-sidebar-widget"',
						$before,
						1
					);
				} else {
					$before = (string) preg_replace(
						'/>$/',
						' class="collection-widget-item collection-sidebar-widget">',
						$before,
						1
					);
				}
				$params[0]['before_widget'] = $before;
			}
		}

		return $params;
	}
}

if ( ! function_exists( 'render_embedded_collection_sidebar' ) ) {
	/**
	 * Render a registered WordPress widget area placed inside a Collection.
	 *
	 * @param string $sidebar_id Registered sidebar ID.
	 * @return string
	 */
	function render_embedded_collection_sidebar( $sidebar_id ) {
		static $active_sidebars = array();

		$clean_id = sanitize_key( (string) $sidebar_id );
		if ( '' === $clean_id || ! is_active_sidebar( $clean_id ) || ! empty( $active_sidebars[ $clean_id ] ) ) {
			return '';
		}

		$active_sidebars[ $clean_id ] = true;
		add_filter( 'dynamic_sidebar_params', 'normalize_embedded_collection_sidebar_widget_params' );
		ob_start();
		try {
			dynamic_sidebar( $clean_id );
		} finally {
			remove_filter( 'dynamic_sidebar_params', 'normalize_embedded_collection_sidebar_widget_params' );
			unset( $active_sidebars[ $clean_id ] );
		}
		return trim( (string) ob_get_clean() );
	}
}

if ( ! function_exists( 'render_embedded_collection_widget' ) ) {
	/**
	 * Render a widget/block item placed inside a Collection via WordPress do_blocks() or legacy the_widget().
	 *
	 * @param string               $widget_id     Registered block name or widget id_base.
	 * @param array<string, mixed> $instance      Optional saved legacy widget configuration array.
	 * @param string               $block_content Optional serialized Gutenberg block markup.
	 * @return string
	 */
	function render_embedded_collection_widget( $widget_id, $instance = array(), $block_content = '' ) {
		$trimmed_content = trim( (string) $block_content );
		if ( '' !== $trimmed_content ) {
			return trim( (string) do_blocks( $trimmed_content ) );
		}

		$found = find_registered_widget_by_id( $widget_id );
		if ( ! $found ) {
			return '';
		}

		ob_start();
		the_widget( $found['class'], is_array( $instance ) ? $instance : array() );
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'get_collection_widget_variants' ) ) {
	/**
	 * Return registered display variant keys mapped to labels for the Collection block and widget.
	 *
	 * @return array<string, string>
	 */
	function get_collection_widget_variants() {
		return array(
			'default'   => __( 'Default', 'prothom-alo' ),
			'variant-a' => __( 'Variant A', 'prothom-alo' ),
			'variant-b' => __( 'Variant B', 'prothom-alo' ),
			'variant-c' => __( 'Variant C', 'prothom-alo' ),
			'variant-d' => __( 'Variant D', 'prothom-alo' ),
			'variant-e' => __( 'Variant E', 'prothom-alo' ),
			'variant-f' => __( 'Variant F', 'prothom-alo' ),
			'variant-g' => __( 'Variant G', 'prothom-alo' ),
			'variant-h' => __( 'Variant H', 'prothom-alo' ),
			'variant-i' => __( 'Variant I', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'get_collection_widget_variant_choices' ) ) {
	/**
	 * Format registered Collection display variants as option objects for the Block Editor.
	 *
	 * @return array<int, array{value:string,label:string}>
	 */
	function get_collection_widget_variant_choices() {
		$choices = array();
		foreach ( get_collection_widget_variants() as $key => $label ) {
			$choices[] = array(
				'value' => (string) $key,
				'label' => (string) $label,
			);
		}

		return $choices;
	}
}

if ( ! function_exists( 'sanitize_collection_widget_variant' ) ) {
	/**
	 * Validate and normalize a Collection display variant key, falling back to 'default'.
	 *
	 * @param string $variant Raw variant slug.
	 * @return string
	 */
	function sanitize_collection_widget_variant( $variant ) {
		$clean    = sanitize_key( (string) $variant );
		$variants = get_collection_widget_variants();
		if ( '' !== $clean && isset( $variants[ $clean ] ) ) {
			return $clean;
		}

		return 'default';
	}
}

if ( ! function_exists( 'render_collection_widget_markup' ) ) {
	/**
	 * Render a selected Collection with optional heading name, URL, limit, variant, and cycle protection.
	 *
	 * @param int                  $collection_id Collection post ID.
	 * @param array<string, mixed> $options       Optional display settings ('sectionName', 'sectionUrl', 'limit', 'variant').
	 * @param array<int, int>      $visited_ids   Recursion guard for nested collections.
	 * @return string
	 */
	function render_collection_widget_markup( $collection_id = 0, $options = array(), $visited_ids = array() ) {
		static $active_collection_ids = array();

		$collection_id = absint( $collection_id );
		if ( ! is_array( $options ) ) {
			$options = array();
		}
		if ( ! is_array( $visited_ids ) ) {
			$visited_ids = array();
		}

		$is_editor       = defined( 'REST_REQUEST' ) && REST_REQUEST;
		$section_name    = isset( $options['sectionName'] ) ? sanitize_text_field( (string) $options['sectionName'] ) : '';
		$section_url     = isset( $options['sectionUrl'] ) ? esc_url_raw( trim( (string) $options['sectionUrl'] ) ) : '';
		$open_in_new_tab = ! empty( $options['openInNewTab'] );
		$limit           = isset( $options['limit'] ) ? absint( $options['limit'] ) : 0;
		$variant         = sanitize_collection_widget_variant( isset( $options['variant'] ) ? (string) $options['variant'] : '' );

		if ( $collection_id <= 0 ) {
			ob_start();
			get_template_part(
				'template-parts/widgets/widget',
				'collection',
				array(
					'collection_id'   => 0,
					'title'           => '',
					'section_name'    => $section_name,
					'section_url'     => $section_url,
					'open_in_new_tab' => $open_in_new_tab,
					'variant'         => $variant,
					'items'           => array(),
					'visited_ids'     => $visited_ids,
					'is_editor'       => $is_editor,
				)
			);
			return ob_get_clean();
		}

		if ( in_array( $collection_id, $visited_ids, true ) || ! empty( $active_collection_ids[ $collection_id ] ) ) {
			return '';
		}

		$col_post = get_post( $collection_id );
		if ( ! ( $col_post instanceof WP_Post ) || 'collection' !== $col_post->post_type || 'trash' === $col_post->post_status ) {
			return '';
		}

		if ( 'publish' !== $col_post->post_status && ! current_user_can( 'read_post', $collection_id ) ) {
			return '';
		}

		$active_collection_ids[ $collection_id ] = true;
		$visited_ids[]                           = $collection_id;

		ob_start();
		try {
			$items = function_exists( 'get_saved_collection_items' ) ? get_saved_collection_items( $collection_id ) : array();
			if ( $limit > 0 && count( $items ) > $limit ) {
				$items = array_slice( $items, 0, $limit );
			}

			$col_title = wp_strip_all_tags( get_the_title( $col_post->ID ) );

			get_template_part(
				'template-parts/widgets/widget',
				'collection',
				array(
					'collection_id'   => $collection_id,
					'title'           => $col_title,
					'section_name'    => $section_name,
					'section_url'     => $section_url,
					'open_in_new_tab' => $open_in_new_tab,
					'variant'         => $variant,
					'items'           => $items,
					'visited_ids'     => $visited_ids,
					'is_editor'       => $is_editor,
				)
			);
		} finally {
			unset( $active_collection_ids[ $collection_id ] );
		}
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'render_collection_widget_block' ) ) {
	/**
	 * Dedicated Gutenberg block render_callback for theme/collection-display.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	function render_collection_widget_block( $attributes ) {
		$attrs         = is_array( $attributes ) ? $attributes : array();
		$collection_id = isset( $attrs['collectionId'] ) ? absint( $attrs['collectionId'] ) : 0;

		return render_collection_widget_markup(
			$collection_id,
			array(
				'sectionName'  => isset( $attrs['sectionName'] ) ? (string) $attrs['sectionName'] : '',
				'sectionUrl'   => isset( $attrs['sectionUrl'] ) ? (string) $attrs['sectionUrl'] : '',
				'openInNewTab' => ! empty( $attrs['openInNewTab'] ),
				'limit'        => isset( $attrs['limit'] ) ? absint( $attrs['limit'] ) : 0,
				'variant'      => isset( $attrs['variant'] ) ? (string) $attrs['variant'] : '',
			),
			array()
		);
	}
}

if ( ! function_exists( 'register_widget_blocks' ) ) {
	/**
	 * Register the Collection block and shared widget stylesheet for the Block Editor and front end.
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

		$variant_b_rel  = '/assets/css/collection-variant-b.css';
		$variant_b_path = get_template_directory() . $variant_b_rel;
		$variant_b_ver  = file_exists( $variant_b_path ) ? (string) filemtime( $variant_b_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-b',
			get_template_directory_uri() . $variant_b_rel,
			array( 'theme-widgets' ),
			$variant_b_ver
		);

		$variant_c_rel  = '/assets/css/collection-variant-c.css';
		$variant_c_path = get_template_directory() . $variant_c_rel;
		$variant_c_ver  = file_exists( $variant_c_path ) ? (string) filemtime( $variant_c_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-c',
			get_template_directory_uri() . $variant_c_rel,
			array( 'theme-widgets' ),
			$variant_c_ver
		);

		$variant_d_rel  = '/assets/css/collection-variant-d.css';
		$variant_d_path = get_template_directory() . $variant_d_rel;
		$variant_d_ver  = file_exists( $variant_d_path ) ? (string) filemtime( $variant_d_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-d',
			get_template_directory_uri() . $variant_d_rel,
			array( 'theme-widgets' ),
			$variant_d_ver
		);

		$variant_e_rel  = '/assets/css/collection-variant-e.css';
		$variant_e_path = get_template_directory() . $variant_e_rel;
		$variant_e_ver  = file_exists( $variant_e_path ) ? (string) filemtime( $variant_e_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-e',
			get_template_directory_uri() . $variant_e_rel,
			array( 'theme-widgets' ),
			$variant_e_ver
		);

		$variant_f_rel  = '/assets/css/collection-variant-f.css';
		$variant_f_path = get_template_directory() . $variant_f_rel;
		$variant_f_ver  = file_exists( $variant_f_path ) ? (string) filemtime( $variant_f_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-f',
			get_template_directory_uri() . $variant_f_rel,
			array( 'theme-widgets' ),
			$variant_f_ver
		);

		$variant_g_rel  = '/assets/css/collection-variant-g.css';
		$variant_g_path = get_template_directory() . $variant_g_rel;
		$variant_g_ver  = file_exists( $variant_g_path ) ? (string) filemtime( $variant_g_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-g',
			get_template_directory_uri() . $variant_g_rel,
			array( 'theme-widgets' ),
			$variant_g_ver
		);

		$variant_h_rel  = '/assets/css/collection-variant-h.css';
		$variant_h_path = get_template_directory() . $variant_h_rel;
		$variant_h_ver  = file_exists( $variant_h_path ) ? (string) filemtime( $variant_h_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-h',
			get_template_directory_uri() . $variant_h_rel,
			array( 'theme-widgets' ),
			$variant_h_ver
		);

		$variant_i_rel  = '/assets/css/collection-variant-i.css';
		$variant_i_path = get_template_directory() . $variant_i_rel;
		$variant_i_ver  = file_exists( $variant_i_path ) ? (string) filemtime( $variant_i_path ) : '1.0.0';

		wp_register_style(
			'theme-collection-variant-i',
			get_template_directory_uri() . $variant_i_rel,
			array( 'theme-widgets' ),
			$variant_i_ver
		);

		$variant_c_js_rel  = '/assets/js/collection-variant-c.js';
		$variant_c_js_path = get_template_directory() . $variant_c_js_rel;
		$variant_c_js_ver  = file_exists( $variant_c_js_path ) ? (string) filemtime( $variant_c_js_path ) : '1.0.0';

		wp_register_script(
			'theme-collection-variant-c',
			get_template_directory_uri() . $variant_c_js_rel,
			array(),
			$variant_c_js_ver,
			true
		);

		$variant_g_js_rel  = '/assets/js/collection-variant-g.js';
		$variant_g_js_path = get_template_directory() . $variant_g_js_rel;
		$variant_g_js_ver  = file_exists( $variant_g_js_path ) ? (string) filemtime( $variant_g_js_path ) : '1.0.0';

		wp_register_script(
			'theme-collection-variant-g',
			get_template_directory_uri() . $variant_g_js_rel,
			array(),
			$variant_g_js_ver,
			true
		);

		$variant_i_js_rel  = '/assets/js/collection-variant-i.js';
		$variant_i_js_path = get_template_directory() . $variant_i_js_rel;
		$variant_i_js_ver  = file_exists( $variant_i_js_path ) ? (string) filemtime( $variant_i_js_path ) : '1.0.0';

		wp_register_script(
			'theme-collection-variant-i',
			get_template_directory_uri() . $variant_i_js_rel,
			array(),
			$variant_i_js_ver,
			true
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
			),
			$col_block_ver,
			true
		);

		register_block_type(
			'theme/collection-display',
			array(
				'api_version'     => 2,
				'title'           => __( 'Collection', 'prothom-alo' ),
				'description'     => __( 'Search and select a Collection to display inside pages.', 'prothom-alo' ),
				'category'        => 'widgets',
				'icon'            => 'grid-view',
				'editor_script'   => 'theme-collection-widget-block',
				'editor_style'    => array( 'theme-widgets', 'theme-collection-variant-b', 'theme-collection-variant-c', 'theme-collection-variant-d', 'theme-collection-variant-e', 'theme-collection-variant-f', 'theme-collection-variant-g', 'theme-collection-variant-h', 'theme-collection-variant-i' ),
				'style'           => array( 'theme-widgets', 'theme-collection-variant-b', 'theme-collection-variant-c', 'theme-collection-variant-d', 'theme-collection-variant-e', 'theme-collection-variant-f', 'theme-collection-variant-g', 'theme-collection-variant-h', 'theme-collection-variant-i' ),
				'view_script'     => array( 'theme-collection-variant-c', 'theme-collection-variant-g', 'theme-collection-variant-i' ),
				'attributes'      => array(
					'collectionId'    => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'collectionLabel' => array(
						'type'    => 'string',
						'default' => '',
					),
					'sectionName'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'sectionUrl'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'openInNewTab'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'limit'           => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'variant'         => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => 'render_collection_widget_block',
			)
		);
	}
}
add_action( 'init', 'register_widget_blocks', 20 );

if ( ! function_exists( 'localize_collection_widget_block_data' ) ) {
	/**
	 * Pass latest collections and search endpoint details into the Page Block Editor cleanly.
	 */
	function localize_collection_widget_block_data() {
		if ( wp_style_is( 'theme-widgets', 'registered' ) ) {
			wp_enqueue_style( 'theme-widgets' );
		}
		if ( wp_style_is( 'theme-collection-variant-b', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-b' );
		}
		if ( wp_style_is( 'theme-collection-variant-c', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-c' );
		}
		if ( wp_style_is( 'theme-collection-variant-d', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-d' );
		}
		if ( wp_style_is( 'theme-collection-variant-e', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-e' );
		}
		if ( wp_style_is( 'theme-collection-variant-f', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-f' );
		}
		if ( wp_style_is( 'theme-collection-variant-g', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-g' );
		}
		if ( wp_style_is( 'theme-collection-variant-h', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-h' );
		}
		if ( wp_style_is( 'theme-collection-variant-i', 'registered' ) ) {
			wp_enqueue_style( 'theme-collection-variant-i' );
		}
		if ( wp_script_is( 'theme-collection-variant-i', 'registered' ) ) {
			wp_enqueue_script( 'theme-collection-variant-i' );
		}

		if ( ! wp_script_is( 'theme-collection-widget-block', 'registered' ) ) {
			return;
		}

		wp_localize_script(
			'theme-collection-widget-block',
			'themeCollectionWidgetData',
			array(
				'collections' => get_collection_widget_choices( '', 50 ),
				'variants'    => get_collection_widget_variant_choices(),
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'theme_collection_widget_search' ),
			)
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'localize_collection_widget_block_data', 20 );

if ( ! function_exists( 'handle_search_widget_collections_ajax' ) ) {
	/**
	 * Handle authenticated AJAX search by collection name or slug for the Collection block picker.
	 */
	function handle_search_widget_collections_ajax() {
		check_ajax_referer( 'theme_collection_widget_search', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ),
				403
			);
		}

		$search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		wp_send_json_success(
			array(
				'collections' => get_collection_widget_choices( $search, 50 ),
			)
		);
	}
}
add_action( 'wp_ajax_search_widget_collections', 'handle_search_widget_collections_ajax' );

if ( ! class_exists( 'Collection_Widget' ) ) {
	/**
	 * Classic WordPress widget allowing editors to select and configure a Collection.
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
					'description' => __( 'Select a curated Collection to display with optional Name, URL, and Limit.', 'prothom-alo' ),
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
			$content       = render_collection_widget_markup(
				$collection_id,
				array(
					'sectionName'  => isset( $instance['section_name'] ) ? (string) $instance['section_name'] : '',
					'sectionUrl'   => isset( $instance['section_url'] ) ? (string) $instance['section_url'] : '',
					'openInNewTab' => ! empty( $instance['open_in_new_tab'] ),
					'limit'        => isset( $instance['limit'] ) ? absint( $instance['limit'] ) : 0,
					'variant'      => isset( $instance['variant'] ) ? (string) $instance['variant'] : '',
				),
				array()
			);
			if ( '' === $content ) {
				return;
			}

			echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Output Collection selector, Variant, Name, URL, and Limit inputs in the widget admin form.
		 *
		 * @param array $instance Current widget settings.
		 */
		public function form( $instance ) {
			$selected_id     = ! empty( $instance['collection_id'] ) ? absint( $instance['collection_id'] ) : 0;
			$selected_var    = sanitize_collection_widget_variant( isset( $instance['variant'] ) ? (string) $instance['variant'] : '' );
			$section_name    = isset( $instance['section_name'] ) ? (string) $instance['section_name'] : '';
			$section_url     = isset( $instance['section_url'] ) ? (string) $instance['section_url'] : '';
			$open_in_new_tab = ! empty( $instance['open_in_new_tab'] );
			$limit           = isset( $instance['limit'] ) ? absint( $instance['limit'] ) : 0;
			$choices         = get_collection_widget_choices( '', 50 );
			$variants        = get_collection_widget_variants();
			?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'collection_id' ) ); ?>"><?php esc_html_e( 'Collection:', 'prothom-alo' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'collection_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'collection_id' ) ); ?>">
					<option value="0"><?php esc_html_e( '— Select Collection —', 'prothom-alo' ); ?></option>
					<?php foreach ( $choices as $choice ) : ?>
						<option value="<?php echo esc_attr( (string) $choice['id'] ); ?>" <?php selected( $selected_id, $choice['id'] ); ?>>
							<?php echo esc_html( $choice['title'] . ' (' . $choice['slug'] . ')' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'variant' ) ); ?>"><?php esc_html_e( 'Variant:', 'prothom-alo' ); ?></label>
				<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'variant' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'variant' ) ); ?>">
					<?php foreach ( $variants as $var_key => $var_label ) : ?>
						<option value="<?php echo esc_attr( $var_key ); ?>" <?php selected( $selected_var, $var_key ); ?>>
							<?php echo esc_html( $var_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'section_name' ) ); ?>"><?php esc_html_e( 'Name:', 'prothom-alo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'section_name' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'section_name' ) ); ?>" type="text" value="<?php echo esc_attr( $section_name ); ?>">
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'section_url' ) ); ?>"><?php esc_html_e( 'URL:', 'prothom-alo' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'section_url' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'section_url' ) ); ?>" type="url" value="<?php echo esc_attr( $section_url ); ?>">
			</p>
			<p>
				<input class="checkbox" type="checkbox" <?php checked( $open_in_new_tab ); ?> id="<?php echo esc_attr( $this->get_field_id( 'open_in_new_tab' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'open_in_new_tab' ) ); ?>">
				<label for="<?php echo esc_attr( $this->get_field_id( 'open_in_new_tab' ) ); ?>"><?php esc_html_e( 'Open in a new tab', 'prothom-alo' ); ?></label>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'Limit (0 = all):', 'prothom-alo' ); ?></label>
				<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="0" step="1" value="<?php echo esc_attr( (string) $limit ); ?>">
			</p>
			<?php
		}

		/**
		 * Sanitize saved Collection widget settings.
		 *
		 * @param array $new_instance Incoming widget settings.
		 * @param array $old_instance Previous widget settings.
		 * @return array{collection_id:int,variant:string,section_name:string,section_url:string,open_in_new_tab:bool,limit:int}
		 */
		public function update( $new_instance, $old_instance ) {
			return array(
				'collection_id'   => ! empty( $new_instance['collection_id'] ) ? absint( $new_instance['collection_id'] ) : 0,
				'variant'         => sanitize_collection_widget_variant( isset( $new_instance['variant'] ) ? (string) $new_instance['variant'] : '' ),
				'section_name'    => isset( $new_instance['section_name'] ) ? sanitize_text_field( (string) $new_instance['section_name'] ) : '',
				'section_url'     => isset( $new_instance['section_url'] ) ? esc_url_raw( trim( (string) $new_instance['section_url'] ) ) : '',
				'open_in_new_tab' => ! empty( $new_instance['open_in_new_tab'] ),
				'limit'           => isset( $new_instance['limit'] ) ? absint( $new_instance['limit'] ) : 0,
			);
		}
	}
}

if ( ! function_exists( 'register_classic_widgets' ) ) {
	/**
	 * Register classic theme widgets.
	 */
	function register_classic_widgets() {
		register_widget( 'Collection_Widget' );
	}
}
add_action( 'widgets_init', 'register_classic_widgets' );
