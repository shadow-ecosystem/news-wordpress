<?php
/**
 * Collection editor UI for searching, dragging, reordering, and pinning posts inside WordPress Block Editor.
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

if ( ! function_exists( 'sanitize_collection_items_payload' ) ) {
	/**
	 * Sanitize and deduplicate ordered collection items as an array of {id, pinned}.
	 *
	 * @param mixed $raw_items Raw JSON string or array of collection items.
	 * @return array<int, array{id:int,pinned:bool}>
	 */
	function sanitize_collection_items_payload( $raw_items ) {
		if ( is_string( $raw_items ) ) {
			$decoded = json_decode( wp_unslash( $raw_items ), true );
			$items   = is_array( $decoded ) ? $decoded : array();
		} elseif ( is_array( $raw_items ) ) {
			$items = $raw_items;
		} else {
			return array();
		}

		$sanitized = array();
		$seen_ids  = array();

		foreach ( $items as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['id'] ) ) {
				continue;
			}

			$post_id = absint( $entry['id'] );
			if ( $post_id <= 0 || isset( $seen_ids[ $post_id ] ) ) {
				continue;
			}

			if ( 'post' !== get_post_type( $post_id ) ) {
				continue;
			}

			$seen_ids[ $post_id ] = true;
			$sanitized[]          = array(
				'id'     => $post_id,
				'pinned' => ! empty( $entry['pinned'] ),
			);
		}

		return $sanitized;
	}
}

if ( ! function_exists( 'format_collection_post_summary' ) ) {
	/**
	 * Format a standard WordPress post object for the Collection curator UI.
	 *
	 * @param WP_Post $post_obj Post instance to format.
	 * @return array{id:int,title:string,date:string,category:string,thumbnail:string,status:string}
	 */
	function format_collection_post_summary( $post_obj ) {
		$post_id    = (int) $post_obj->ID;
		$title      = wp_strip_all_tags( get_the_title( $post_id ) );
		$categories = get_the_category( $post_id );
		$cat_name   = ! empty( $categories ) && ! is_wp_error( $categories ) ? $categories[0]->name : __( 'News', 'prothom-alo' );
		$thumb_url  = get_the_post_thumbnail_url( $post_id, 'thumbnail' );

		return array(
			'id'        => $post_id,
			'title'     => '' !== $title ? $title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), $post_id ),
			'date'      => get_the_date( 'M j, Y', $post_id ),
			'category'  => $cat_name,
			'thumbnail' => $thumb_url ? esc_url_raw( $thumb_url ) : '',
			'status'    => (string) $post_obj->post_status,
		);
	}
}

if ( ! function_exists( 'query_collection_available_posts' ) ) {
	/**
	 * Query latest published posts for the left-hand source box with optional search and pagination.
	 *
	 * @param string $search   Optional search query.
	 * @param int    $page     1-based page index.
	 * @param int    $per_page Results per page.
	 * @return array{posts:array<int,array<string,mixed>>,page:int,maxPages:int,foundPosts:int,hasMore:bool}
	 */
	function query_collection_available_posts( $search = '', $page = 1, $per_page = 12 ) {
		$current_page = max( 1, absint( $page ) );
		$limit        = max( 1, min( 50, absint( $per_page ) ) );

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'orderby'             => 'date',
			'order'               => 'DESC',
			'paged'               => $current_page,
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
		);

		$trimmed_search = trim( (string) $search );
		if ( '' !== $trimmed_search ) {
			$query_args['s'] = $trimmed_search;
		}

		$query = new WP_Query( $query_args );
		$posts = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_obj ) {
				if ( $post_obj instanceof WP_Post ) {
					$posts[] = format_collection_post_summary( $post_obj );
				}
			}
		}

		$max_pages = max( 1, (int) $query->max_num_pages );

		return array(
			'posts'      => $posts,
			'page'       => $current_page,
			'maxPages'   => $max_pages,
			'foundPosts' => (int) $query->found_posts,
			'hasMore'    => $current_page < $max_pages && (int) $query->found_posts > 0,
		);
	}
}

if ( ! function_exists( 'get_saved_collection_items' ) ) {
	/**
	 * Retrieve saved collection items enriched with post summaries.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return array<int, array<string, mixed>>
	 */
	function get_saved_collection_items( $collection_id ) {
		$raw_meta = get_post_meta( $collection_id, '_theme_collection_items', true );
		$items    = sanitize_collection_items_payload( $raw_meta );
		$enriched = array();

		foreach ( $items as $item ) {
			$post_obj = get_post( $item['id'] );
			if ( ! ( $post_obj instanceof WP_Post ) || 'trash' === $post_obj->post_status ) {
				continue;
			}

			$summary           = format_collection_post_summary( $post_obj );
			$summary['pinned'] = (bool) $item['pinned'];
			$enriched[]        = $summary;
		}

		return $enriched;
	}
}

if ( ! function_exists( 'register_collection_curator_metabox' ) ) {
	/**
	 * Register the Collection Stories curator metabox inside the Collection post editor.
	 */
	function register_collection_curator_metabox() {
		add_meta_box(
			'collection-curator-metabox',
			__( 'Collection Stories', 'prothom-alo' ),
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
		$selected_items = get_saved_collection_items( (int) $post->ID );
		$stored_value   = array_map(
			function ( $item ) {
				return array(
					'id'     => (int) $item['id'],
					'pinned' => ! empty( $item['pinned'] ),
				);
			},
			$selected_items
		);

		$config = array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'theme_collection_editor_nonce' ),
			'initialQuery' => query_collection_available_posts( '', 1, 12 ),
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
	 * Persist ordered and pinned stories when a Collection post is saved or updated.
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

		$sanitized = sanitize_collection_items_payload( $_POST['theme_collection_items'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_post_meta( $post_id, '_theme_collection_items', $sanitized );
	}
}
add_action( 'save_post_collection', 'save_collection_items_meta' );

if ( ! function_exists( 'handle_search_collection_posts_ajax' ) ) {
	/**
	 * Handle authenticated AJAX requests for searching and paginating latest posts.
	 */
	function handle_search_collection_posts_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ),
				403
			);
		}

		$search   = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		$page     = isset( $_GET['page'] ) ? absint( wp_unslash( $_GET['page'] ) ) : 1;
		$per_page = isset( $_GET['per_page'] ) ? absint( wp_unslash( $_GET['per_page'] ) ) : 12;

		wp_send_json_success( query_collection_available_posts( $search, $page, $per_page ) );
	}
}
add_action( 'wp_ajax_search_collection_posts', 'handle_search_collection_posts_ajax' );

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
