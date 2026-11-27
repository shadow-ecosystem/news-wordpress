<?php
/**
 * Custom post type registrations.
 */

if ( ! function_exists( 'register_collection_post_type' ) ) {
	/**
	 * Register the Collection custom post type and ensure rewrite rules are flushed once.
	 */
	function register_collection_post_type() {
		$labels = array(
			'name'                  => _x( 'Collections', 'Post type general name', 'prothom-alo' ),
			'singular_name'         => _x( 'Collection', 'Post type singular name', 'prothom-alo' ),
			'menu_name'             => _x( 'Collections', 'Admin Menu text', 'prothom-alo' ),
			'name_admin_bar'        => _x( 'Collection', 'Add New on Toolbar', 'prothom-alo' ),
			'add_new'               => __( 'Add New', 'prothom-alo' ),
			'add_new_item'          => __( 'Add New Collection', 'prothom-alo' ),
			'new_item'              => __( 'New Collection', 'prothom-alo' ),
			'edit_item'             => __( 'Edit Collection', 'prothom-alo' ),
			'view_item'             => __( 'View Collection', 'prothom-alo' ),
			'view_items'            => __( 'View Collections', 'prothom-alo' ),
			'all_items'             => __( 'All Collections', 'prothom-alo' ),
			'search_items'          => __( 'Search Collections', 'prothom-alo' ),
			'parent_item_colon'     => __( 'Parent Collections:', 'prothom-alo' ),
			'not_found'             => __( 'No collections found.', 'prothom-alo' ),
			'not_found_in_trash'    => __( 'No collections found in Trash.', 'prothom-alo' ),
			'archives'              => _x( 'Collection archives', 'The post type archive label', 'prothom-alo' ),
			'filter_items_list'     => _x( 'Filter collections list', 'Screen reader text for the filter links heading', 'prothom-alo' ),
			'items_list_navigation' => _x( 'Collections list navigation', 'Screen reader text for the pagination heading', 'prothom-alo' ),
			'items_list'            => _x( 'Collections list', 'Screen reader text for the items list heading', 'prothom-alo' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_admin_bar'  => true,
			'show_in_rest'       => true,
			'query_var'          => true,
			'rewrite'            => array(
				'slug'       => 'collection',
				'with_front' => false,
			),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 5,
			'menu_icon'          => 'dashicons-grid-view',
			'supports'           => array( 'title', 'editor' ),
			'template'           => array(),
			'template_lock'      => 'all',
		);

		register_post_type( 'collection', $args );

		$rewrite_version = 'collection-1';
		if ( get_option( 'theme_post_types_rewrite_version' ) !== $rewrite_version ) {
			flush_rewrite_rules( false );
			update_option( 'theme_post_types_rewrite_version', $rewrite_version );
		}
	}
}
add_action( 'init', 'register_collection_post_type' );

if ( ! function_exists( 'is_collection_editor_screen' ) ) {
	/**
	 * Determine whether the current admin request is editing a Collection post.
	 *
	 * @return bool
	 */
	function is_collection_editor_screen() {
		if ( ! is_admin() ) {
			return false;
		}

		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( $screen instanceof WP_Screen ) {
				return 'post' === $screen->base && 'collection' === $screen->post_type;
			}
		}

		global $pagenow, $post;
		if ( ! empty( $pagenow ) && ! in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
			return false;
		}

		if ( $post instanceof WP_Post ) {
			return 'collection' === $post->post_type;
		}

		if ( isset( $_GET['post_type'] ) && 'collection' === sanitize_key( wp_unslash( $_GET['post_type'] ) ) ) {
			return true;
		}

		if ( isset( $_GET['post'] ) ) {
			$post_id = absint( $_GET['post'] );
			return $post_id > 0 && 'collection' === get_post_type( $post_id );
		}

		return false;
	}
}

if ( ! function_exists( 'restrict_collection_allowed_blocks' ) ) {
	/**
	 * Restrict Collection editor to the core default paragraph block while keeping template_lock => 'all'.
	 *
	 * Keeping core/paragraph registered avoids Gutenberg default-block lookup errors on empty templates.
	 *
	 * @param bool|string[]           $allowed_block_types  Allowed block type names or true/false.
	 * @param WP_Block_Editor_Context $block_editor_context Block editor context object.
	 * @return bool|string[]
	 */
	function restrict_collection_allowed_blocks( $allowed_block_types, $block_editor_context ) {
		if ( ! empty( $block_editor_context->post ) && 'collection' === $block_editor_context->post->post_type ) {
			return array( 'core/paragraph' );
		}

		return $allowed_block_types;
	}
}
add_filter( 'allowed_block_types_all', 'restrict_collection_allowed_blocks', 10, 2 );

if ( ! function_exists( 'enqueue_collection_editor_assets' ) ) {
	/**
	 * Enqueue the lightweight Block Editor stylesheet that hides the body block canvas on Collection.
	 */
	function enqueue_collection_editor_assets() {
		if ( ! is_collection_editor_screen() ) {
			return;
		}

		$rel_path = '/assets/css/collection-editor.css';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_style(
			'theme-collection-editor',
			get_template_directory_uri() . $rel_path,
			array(),
			(string) filemtime( $abs_path )
		);
	}
}
add_action( 'enqueue_block_assets', 'enqueue_collection_editor_assets' );
add_action( 'admin_enqueue_scripts', 'enqueue_collection_editor_assets' );

if ( ! function_exists( 'seed_default_collections' ) ) {
	/**
	 * Seed default Collection posts once when the collection seed version advances.
	 */
	function seed_default_collections() {
		if ( ! post_type_exists( 'collection' ) ) {
			return;
		}

		$seed_version = 'collection-seed-1';
		if ( get_option( 'theme_collection_seed_version' ) === $seed_version ) {
			return;
		}

		$default_collections = array(
			array(
				'title' => 'Header Pinned',
				'slug'  => 'header-pinned',
			),
		);

		foreach ( $default_collections as $collection_data ) {
			$existing = get_posts(
				array(
					'post_type'      => 'collection',
					'name'           => $collection_data['slug'],
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);

			if ( ! empty( $existing ) ) {
				continue;
			}

			$inserted_id = wp_insert_post(
				array(
					'post_type'    => 'collection',
					'post_title'   => $collection_data['title'],
					'post_name'    => $collection_data['slug'],
					'post_status'  => 'publish',
					'post_content' => '',
				),
				true
			);

			if ( is_wp_error( $inserted_id ) ) {
				return;
			}
		}

		update_option( 'theme_collection_seed_version', $seed_version );
	}
}
add_action( 'init', 'seed_default_collections', 20 );

if ( ! function_exists( 'flush_post_types_rewrite_rules' ) ) {
	/**
	 * Flush rewrite rules when switching to this theme.
	 */
	function flush_post_types_rewrite_rules() {
		register_collection_post_type();
		flush_rewrite_rules( false );
	}
}
add_action( 'after_switch_theme', 'flush_post_types_rewrite_rules' );
