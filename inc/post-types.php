<?php
/**
 * Custom post type registrations.
 */

if ( ! function_exists( 'register_custom_post_types' ) ) {
	/**
	 * Register theme custom post types.
	 */
	function register_custom_post_types() {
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
			'all_items'             => __( 'All Collections', 'prothom-alo' ),
			'search_items'          => __( 'Search Collections', 'prothom-alo' ),
			'not_found'             => __( 'No collections found.', 'prothom-alo' ),
			'not_found_in_trash'    => __( 'No collections found in Trash.', 'prothom-alo' ),
			'archives'              => __( 'Collection Archives', 'prothom-alo' ),
			'filter_items_list'     => __( 'Filter collections list', 'prothom-alo' ),
			'items_list_navigation' => __( 'Collections list navigation', 'prothom-alo' ),
			'items_list'            => __( 'Collections list', 'prothom-alo' ),
		);

		register_post_type(
			'collection',
			array(
				'labels'       => $labels,
				'public'       => true,
				'has_archive'  => true,
				'show_in_rest' => true,
				'menu_position'=> 6,
				'menu_icon'    => 'dashicons-portfolio',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				'rewrite'      => array(
					'slug'       => 'collections',
					'with_front' => false,
				),
			)
		);
	}
}
add_action( 'init', 'register_custom_post_types' );

if ( ! function_exists( 'flush_theme_rewrite_rules' ) ) {
	/**
	 * Flush rewrite rules after registering post types on theme activation.
	 */
	function flush_theme_rewrite_rules() {
		register_custom_post_types();
		flush_rewrite_rules();
	}
}
add_action( 'after_switch_theme', 'flush_theme_rewrite_rules' );
