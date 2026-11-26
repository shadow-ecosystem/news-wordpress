<?php
/**
 * Custom post type registrations.
 */

if ( ! function_exists( 'register_collections_post_type' ) ) {
	/**
	 * Register the Collections custom post type and ensure rewrite rules are flushed once.
	 */
	function register_collections_post_type() {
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
			'featured_image'        => _x( 'Collection Cover Image', 'Overrides the Featured Image phrase', 'prothom-alo' ),
			'set_featured_image'    => _x( 'Set cover image', 'Overrides the Set featured image phrase', 'prothom-alo' ),
			'remove_featured_image' => _x( 'Remove cover image', 'Overrides the Remove featured image phrase', 'prothom-alo' ),
			'use_featured_image'    => _x( 'Use as cover image', 'Overrides the Use as featured image phrase', 'prothom-alo' ),
			'archives'              => _x( 'Collection archives', 'The post type archive label', 'prothom-alo' ),
			'insert_into_item'      => _x( 'Insert into collection', 'Overrides the Insert into post phrase', 'prothom-alo' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this collection', 'Overrides the Uploaded to this post phrase', 'prothom-alo' ),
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
				'slug'       => 'collections',
				'with_front' => false,
			),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 5,
			'menu_icon'          => 'dashicons-grid-view',
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author' ),
		);

		register_post_type( 'collections', $args );

		$rewrite_version = 'collections-1';
		if ( get_option( 'theme_post_types_rewrite_version' ) !== $rewrite_version ) {
			flush_rewrite_rules( false );
			update_option( 'theme_post_types_rewrite_version', $rewrite_version );
		}
	}
}
add_action( 'init', 'register_collections_post_type' );

if ( ! function_exists( 'flush_post_types_rewrite_rules' ) ) {
	/**
	 * Flush rewrite rules when switching to this theme.
	 */
	function flush_post_types_rewrite_rules() {
		register_collections_post_type();
		flush_rewrite_rules( false );
	}
}
add_action( 'after_switch_theme', 'flush_post_types_rewrite_rules' );
