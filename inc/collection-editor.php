<?php
/**
 * Collection editor UI for searching, dragging, reordering, and pinning posts, collections, and widgets.
 */

if ( ! function_exists( 'register_collection_items_meta' ) ) {
	/**
	 * Register the _theme_collection_items post meta key on the collection post type.
	 */
	function register_collection_items_meta() {
		register_post_meta(
			'collection',
			'_theme_collection_items',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'sanitize_collection_items_payload',
			)
		);
	}
}
add_action( 'init', 'register_collection_items_meta' );

if ( ! function_exists( 'get_available_collection_widgets' ) ) {
	/**
	 * Return registered widgets usable inside a Collection, prioritizing theme widgets first.
	 *
	 * @return array<string, array{key:string,type:string,widgetId:string,title:string,description:string,isTheme:bool}>
	 */
	function get_available_collection_widgets() {
		global $wp_widget_factory;

		$theme_widgets = array();
		$core_widgets  = array();

		if ( isset( $wp_widget_factory ) && ! empty( $wp_widget_factory->widgets ) && is_array( $wp_widget_factory->widgets ) ) {
			foreach ( $wp_widget_factory->widgets as $class_name => $widget_obj ) {
				if ( ! ( $widget_obj instanceof WP_Widget ) ) {
					continue;
				}

				$widget_id = sanitize_key( (string) $widget_obj->id_base );
				if ( '' === $widget_id || 'block' === $widget_id ) {
					continue;
				}

				$is_theme = 0 !== strpos( (string) $class_name, 'WP_Widget_' );
				$desc     = ! empty( $widget_obj->widget_options['description'] )
					? wp_strip_all_tags( (string) $widget_obj->widget_options['description'] )
					: __( 'WordPress widget', 'prothom-alo' );

				$entry = array(
					'key'         => 'widget:' . $widget_id,
					'type'        => 'widget',
					'widgetId'    => $widget_id,
					'title'       => wp_strip_all_tags( (string) $widget_obj->name ),
					'description' => $desc,
					'isTheme'     => $is_theme,
				);

				if ( $is_theme ) {
					$theme_widgets[ $widget_id ] = $entry;
				} else {
					$core_widgets[ $widget_id ] = $entry;
				}
			}
		}

		return array_merge( $theme_widgets, $core_widgets );
	}
}

if ( ! function_exists( 'sanitize_collection_items_payload' ) ) {
	/**
	 * Sanitize and deduplicate ordered collection items (posts, other collections, and widgets).
	 *
	 * @param mixed $raw_items          Raw JSON string or array of collection items.
	 * @param int   $current_collection Optional ID of the Collection being saved to prevent self-nesting.
	 * @return array<int, array<string, mixed>>
	 */
	function sanitize_collection_items_payload( $raw_items, $current_collection = 0 ) {
		if ( is_string( $raw_items ) ) {
			$decoded = json_decode( wp_unslash( $raw_items ), true );
			$items   = is_array( $decoded ) ? $decoded : array();
		} elseif ( is_array( $raw_items ) ) {
			$items = $raw_items;
		} else {
			return array();
		}

		$available_widgets = get_available_collection_widgets();
		$sanitized         = array();
		$seen_keys         = array();
		$widget_seq        = 0;

		foreach ( $items as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$item_type = isset( $entry['type'] ) ? sanitize_key( (string) $entry['type'] ) : 'post';
			$pinned    = ! empty( $entry['pinned'] );

			if ( 'widget' === $item_type ) {
				$raw_widget_id = isset( $entry['widgetId'] ) ? $entry['widgetId'] : ( isset( $entry['widget_id'] ) ? $entry['widget_id'] : '' );
				$widget_id     = sanitize_key( (string) $raw_widget_id );
				if ( '' === $widget_id || ! isset( $available_widgets[ $widget_id ] ) ) {
					continue;
				}

				$raw_instance = isset( $entry['instanceId'] ) ? $entry['instanceId'] : ( isset( $entry['instance_id'] ) ? $entry['instance_id'] : '' );
				$instance_id  = sanitize_key( (string) $raw_instance );
				if ( '' === $instance_id || isset( $seen_keys[ 'widget:' . $instance_id ] ) ) {
					++$widget_seq;
					$instance_id = $widget_id . '_' . $widget_seq;
					while ( isset( $seen_keys[ 'widget:' . $instance_id ] ) ) {
						++$widget_seq;
						$instance_id = $widget_id . '_' . $widget_seq;
					}
				}

				$seen_keys[ 'widget:' . $instance_id ] = true;
				$sanitized[]                           = array(
					'type'        => 'widget',
					'widget_id'   => $widget_id,
					'instance_id' => $instance_id,
					'pinned'      => $pinned,
				);
				continue;
			}

			if ( ! isset( $entry['id'] ) ) {
				continue;
			}

			$target_id = absint( $entry['id'] );
			if ( $target_id <= 0 ) {
				continue;
			}

			if ( 'collection' === $item_type ) {
				if ( $current_collection > 0 && $target_id === (int) $current_collection ) {
					continue;
				}
				if ( 'collection' !== get_post_type( $target_id ) ) {
					continue;
				}
				$dedupe_key = 'collection:' . $target_id;
			} else {
				$item_type = 'post';
				if ( 'post' !== get_post_type( $target_id ) ) {
					continue;
				}
				$dedupe_key = 'post:' . $target_id;
			}

			if ( isset( $seen_keys[ $dedupe_key ] ) ) {
				continue;
			}

			$seen_keys[ $dedupe_key ] = true;
			$sanitized[]              = array(
				'type'   => $item_type,
				'id'     => $target_id,
				'pinned' => $pinned,
			);
		}

		return $sanitized;
	}
}

if ( ! function_exists( 'format_collection_post_summary' ) ) {
	/**
	 * Format a WordPress post or collection object for the Collection curator UI.
	 *
	 * @param WP_Post $post_obj Post or Collection instance to format.
	 * @return array<string, mixed>
	 */
	function format_collection_post_summary( $post_obj ) {
		$post_id   = (int) $post_obj->ID;
		$post_type = (string) $post_obj->post_type;
		$title     = wp_strip_all_tags( get_the_title( $post_id ) );
		$safe_title = '' !== $title ? $title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), $post_id );

		if ( 'collection' === $post_type ) {
			$nested_raw   = get_post_meta( $post_id, '_theme_collection_items', true );
			$nested_count = is_array( $nested_raw ) ? count( $nested_raw ) : 0;

			return array(
				'key'       => 'collection:' . $post_id,
				'type'      => 'collection',
				'id'        => $post_id,
				'title'     => $safe_title,
				'meta'      => sprintf(
					/* translators: 1: item count inside the nested collection, 2: publish date */
					_n( '%1$d item • %2$s', '%1$d items • %2$s', $nested_count, 'prothom-alo' ),
					$nested_count,
					get_the_date( 'M j, Y', $post_id )
				),
				'badge'     => __( 'Collection', 'prothom-alo' ),
				'thumbnail' => '',
			);
		}

		$categories = get_the_category( $post_id );
		$cat_name   = ! empty( $categories ) && ! is_wp_error( $categories ) ? $categories[0]->name : __( 'News', 'prothom-alo' );
		$thumb_url  = get_the_post_thumbnail_url( $post_id, 'thumbnail' );

		return array(
			'key'       => 'post:' . $post_id,
			'type'      => 'post',
			'id'        => $post_id,
			'title'     => $safe_title,
			'meta'      => $cat_name . ' • ' . get_the_date( 'M j, Y', $post_id ),
			'badge'     => __( 'Post', 'prothom-alo' ),
			'thumbnail' => $thumb_url ? esc_url_raw( $thumb_url ) : '',
		);
	}
}

if ( ! function_exists( 'query_collection_source_items' ) ) {
	/**
	 * Query posts, other collections, or registered widgets for the left-hand source panel.
	 *
	 * @param string $source_type Source tab ('post', 'collection', or 'widget').
	 * @param string $search      Optional search query.
	 * @param int    $page        1-based page index.
	 * @param int    $per_page    Items per page.
	 * @param int    $exclude_id  Collection post ID currently being edited (excluded from Collections).
	 * @return array{items:array<int,array<string,mixed>>,page:int,maxPages:int,total:int,hasMore:bool,sourceType:string}
	 */
	function query_collection_source_items( $source_type = 'post', $search = '', $page = 1, $per_page = 12, $exclude_id = 0 ) {
		$allowed_types = array( 'post', 'collection', 'widget' );
		$type          = in_array( $source_type, $allowed_types, true ) ? $source_type : 'post';
		$current_page  = max( 1, absint( $page ) );
		$limit         = max( 1, min( 50, absint( $per_page ) ) );
		$trimmed       = trim( (string) $search );

		if ( 'widget' === $type ) {
			$all_widgets = array_values( get_available_collection_widgets() );
			if ( '' !== $trimmed ) {
				$all_widgets = array_values(
					array_filter(
						$all_widgets,
						function ( $widget ) use ( $trimmed ) {
							return false !== stripos( $widget['title'], $trimmed )
								|| false !== stripos( $widget['description'], $trimmed )
								|| false !== stripos( $widget['widgetId'], $trimmed );
						}
					)
				);
			}

			$total     = count( $all_widgets );
			$max_pages = max( 1, (int) ceil( $total / $limit ) );
			$offset    = ( $current_page - 1 ) * $limit;
			$slice     = array_slice( $all_widgets, $offset, $limit );

			$items = array_map(
				function ( $widget ) {
					return array(
						'key'       => $widget['key'],
						'type'      => 'widget',
						'widgetId'  => $widget['widgetId'],
						'title'     => $widget['title'],
						'meta'      => $widget['description'],
						'badge'     => $widget['isTheme'] ? __( 'Theme Widget', 'prothom-alo' ) : __( 'Widget', 'prothom-alo' ),
						'thumbnail' => '',
					);
				},
				$slice
			);

			return array(
				'items'      => $items,
				'page'       => $current_page,
				'maxPages'   => $max_pages,
				'total'      => $total,
				'hasMore'    => $current_page < $max_pages && $total > 0,
				'sourceType' => 'widget',
			);
		}

		$query_args = array(
			'post_type'           => $type,
			'post_status'         => 'publish',
			'orderby'             => 'date',
			'order'               => 'DESC',
			'paged'               => $current_page,
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
		);

		if ( 'collection' === $type && $exclude_id > 0 ) {
			$query_args['post__not_in'] = array( absint( $exclude_id ) );
		}

		if ( '' !== $trimmed ) {
			$query_args['s'] = $trimmed;
		}

		$query = new WP_Query( $query_args );
		$items = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_obj ) {
				if ( $post_obj instanceof WP_Post ) {
					$items[] = format_collection_post_summary( $post_obj );
				}
			}
		}

		$total     = (int) $query->found_posts;
		$max_pages = max( 1, (int) $query->max_num_pages );

		return array(
			'items'      => $items,
			'page'       => $current_page,
			'maxPages'   => $max_pages,
			'total'      => $total,
			'hasMore'    => $current_page < $max_pages && $total > 0,
			'sourceType' => $type,
		);
	}
}

if ( ! function_exists( 'get_saved_collection_items' ) ) {
	/**
	 * Retrieve saved collection items enriched with post, collection, or widget display details.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return array<int, array<string, mixed>>
	 */
	function get_saved_collection_items( $collection_id ) {
		$raw_meta          = get_post_meta( $collection_id, '_theme_collection_items', true );
		$items             = sanitize_collection_items_payload( $raw_meta, $collection_id );
		$available_widgets = get_available_collection_widgets();
		$enriched          = array();

		foreach ( $items as $item ) {
			$item_type = isset( $item['type'] ) ? $item['type'] : 'post';

			if ( 'widget' === $item_type ) {
				$widget_id = isset( $item['widget_id'] ) ? $item['widget_id'] : '';
				if ( '' === $widget_id || ! isset( $available_widgets[ $widget_id ] ) ) {
					continue;
				}
				$widget     = $available_widgets[ $widget_id ];
				$enriched[] = array(
					'key'        => 'widget:' . $item['instance_id'],
					'type'       => 'widget',
					'widgetId'   => $widget_id,
					'instanceId' => $item['instance_id'],
					'title'      => $widget['title'],
					'meta'       => $widget['description'],
					'badge'      => $widget['isTheme'] ? __( 'Theme Widget', 'prothom-alo' ) : __( 'Widget', 'prothom-alo' ),
					'thumbnail'  => '',
					'pinned'     => ! empty( $item['pinned'] ),
				);
				continue;
			}

			$post_obj = get_post( $item['id'] );
			if ( ! ( $post_obj instanceof WP_Post ) || 'trash' === $post_obj->post_status ) {
				continue;
			}

			$summary           = format_collection_post_summary( $post_obj );
			$summary['pinned'] = ! empty( $item['pinned'] );
			$enriched[]        = $summary;
		}

		return $enriched;
	}
}

if ( ! function_exists( 'register_collection_curator_metabox' ) ) {
	/**
	 * Register the Collection Items curator metabox inside the Collection post editor.
	 */
	function register_collection_curator_metabox() {
		add_meta_box(
			'collection-curator-metabox',
			__( 'Collection Items', 'prothom-alo' ),
			'render_collection_curator_metabox',
			'collection',
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'register_collection_curator_metabox' );

if ( ! function_exists( 'render_collection_curator_metabox' ) ) {
	/**
	 * Render the hidden persistence field and two-column Collection curator app container.
	 *
	 * @param WP_Post $post Current Collection post object.
	 */
	function render_collection_curator_metabox( $post ) {
		$collection_id  = (int) $post->ID;
		$selected_items = get_saved_collection_items( $collection_id );
		$stored_value   = array_map(
			function ( $item ) {
				if ( 'widget' === $item['type'] ) {
					return array(
						'type'        => 'widget',
						'widget_id'   => $item['widgetId'],
						'instance_id' => $item['instanceId'],
						'pinned'      => ! empty( $item['pinned'] ),
					);
				}

				return array(
					'type'   => $item['type'],
					'id'     => (int) $item['id'],
					'pinned' => ! empty( $item['pinned'] ),
				);
			},
			$selected_items
		);

		$config = array(
			'collectionId' => $collection_id,
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'theme_collection_editor_nonce' ),
			'initialQuery' => query_collection_source_items( 'post', '', 1, 12, $collection_id ),
			'selected'     => $selected_items,
		);
		?>
		<div class="collection-curator-wrap">
			<?php wp_nonce_field( 'save_collection_items_action', 'theme_collection_curator_nonce' ); ?>
			<textarea
				id="collection-items-input"
				name="theme_collection_items"
				class="collection-items-state-field"
				aria-hidden="true"
				tabindex="-1"
			><?php echo esc_textarea( wp_json_encode( $stored_value ) ); ?></textarea>
			<div
				id="collection-curator-root"
				class="collection-curator"
				data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
			></div>
		</div>
		<?php
	}
}

if ( ! function_exists( 'save_collection_items_meta' ) ) {
	/**
	 * Persist ordered and pinned items when a Collection post is saved or updated.
	 *
	 * @param int $post_id Saved post ID.
	 */
	function save_collection_items_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_collection_curator_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['theme_collection_curator_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'save_collection_items_action' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_collection_items'] ) ) {
			return;
		}

		$sanitized = sanitize_collection_items_payload( $_POST['theme_collection_items'], (int) $post_id ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_post_meta( $post_id, '_theme_collection_items', $sanitized );
	}
}
add_action( 'save_post_collection', 'save_collection_items_meta' );

if ( ! function_exists( 'handle_query_collection_sources_ajax' ) ) {
	/**
	 * Handle authenticated AJAX requests for searching and paginating posts, collections, and widgets.
	 */
	function handle_query_collection_sources_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ),
				403
			);
		}

		$source_type = isset( $_GET['source_type'] ) ? sanitize_key( wp_unslash( $_GET['source_type'] ) ) : 'post';
		$search      = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		$page        = isset( $_GET['page'] ) ? absint( wp_unslash( $_GET['page'] ) ) : 1;
		$per_page    = isset( $_GET['per_page'] ) ? absint( wp_unslash( $_GET['per_page'] ) ) : 12;
		$exclude_id  = isset( $_GET['exclude_id'] ) ? absint( wp_unslash( $_GET['exclude_id'] ) ) : 0;

		wp_send_json_success( query_collection_source_items( $source_type, $search, $page, $per_page, $exclude_id ) );
	}
}
add_action( 'wp_ajax_query_collection_sources', 'handle_query_collection_sources_ajax' );

if ( ! function_exists( 'enqueue_collection_curator_script' ) ) {
	/**
	 * Enqueue the vanilla JS script for the Collection curator on Collection edit screens.
	 */
	function enqueue_collection_curator_script() {
		if ( ! function_exists( 'is_collection_editor_screen' ) || ! is_collection_editor_screen() ) {
			return;
		}

		$rel_path = '/assets/js/collection-editor.js';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_script(
			'theme-collection-curator',
			get_template_directory_uri() . $rel_path,
			array(),
			(string) filemtime( $abs_path ),
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_collection_curator_script' );
