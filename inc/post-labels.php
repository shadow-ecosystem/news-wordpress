<?php
/**
 * Rename the built-in WordPress "Posts" post type labels to "News".
 */

if ( ! function_exists( 'get_news_post_type_labels' ) ) {
	/**
	 * Return the complete label map for the renamed News post type.
	 *
	 * @return array<string, string>
	 */
	function get_news_post_type_labels() {
		return array(
			'name'                     => _x( 'News', 'post type general name', 'prothom-alo' ),
			'singular_name'            => _x( 'News', 'post type singular name', 'prothom-alo' ),
			'add_new'                  => _x( 'Add News', 'news', 'prothom-alo' ),
			'add_new_item'             => __( 'Add News', 'prothom-alo' ),
			'edit_item'                => __( 'Edit News', 'prothom-alo' ),
			'new_item'                 => __( 'New News', 'prothom-alo' ),
			'view_item'                => __( 'View News', 'prothom-alo' ),
			'view_items'               => __( 'View News', 'prothom-alo' ),
			'search_items'             => __( 'Search News', 'prothom-alo' ),
			'not_found'                => __( 'No news found.', 'prothom-alo' ),
			'not_found_in_trash'       => __( 'No news found in Trash.', 'prothom-alo' ),
			'all_items'                => __( 'All News', 'prothom-alo' ),
			'archives'                 => __( 'News Archives', 'prothom-alo' ),
			'attributes'               => __( 'News Attributes', 'prothom-alo' ),
			'insert_into_item'         => __( 'Insert into news', 'prothom-alo' ),
			'uploaded_to_this_item'    => __( 'Uploaded to this news', 'prothom-alo' ),
			'filter_items_list'        => __( 'Filter news list', 'prothom-alo' ),
			'items_list_navigation'    => __( 'News list navigation', 'prothom-alo' ),
			'items_list'               => __( 'News list', 'prothom-alo' ),
			'item_published'           => __( 'News published.', 'prothom-alo' ),
			'item_published_privately' => __( 'News published privately.', 'prothom-alo' ),
			'item_reverted_to_draft'   => __( 'News reverted to draft.', 'prothom-alo' ),
			'item_trashed'             => __( 'News trashed.', 'prothom-alo' ),
			'item_scheduled'           => __( 'News scheduled.', 'prothom-alo' ),
			'item_updated'             => __( 'News updated.', 'prothom-alo' ),
			'item_link'                => __( 'News Link', 'prothom-alo' ),
			'item_link_description'    => __( 'A link to a news item.', 'prothom-alo' ),
			'menu_name'                => __( 'News', 'prothom-alo' ),
			'name_admin_bar'           => _x( 'News', 'add new from admin bar', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'rename_post_labels_to_news' ) ) {
	/**
	 * Filter default post type labels to use News.
	 *
	 * @param object $labels Post type labels object.
	 * @return object
	 */
	function rename_post_labels_to_news( $labels ) {
		foreach ( get_news_post_type_labels() as $key => $value ) {
			$labels->$key = $value;
		}
		return $labels;
	}
}
add_filter( 'post_type_labels_post', 'rename_post_labels_to_news' );

if ( ! function_exists( 'rename_post_object_to_news' ) ) {
	/**
	 * Update the registered post object label properties to News.
	 */
	function rename_post_object_to_news() {
		$post_type = get_post_type_object( 'post' );
		if ( ! $post_type ) {
			return;
		}

		$post_type->label = __( 'News', 'prothom-alo' );
		foreach ( get_news_post_type_labels() as $key => $value ) {
			$post_type->labels->$key = $value;
		}
	}
}
add_action( 'init', 'rename_post_object_to_news' );

if ( ! function_exists( 'rename_posts_admin_menu' ) ) {
	/**
	 * Rename Posts menu and submenu labels in the WordPress admin sidebar.
	 */
	function rename_posts_admin_menu() {
		global $menu, $submenu;

		if ( isset( $menu[5][0] ) ) {
			$menu[5][0] = __( 'News', 'prothom-alo' );
		}
		if ( isset( $submenu['edit.php'][5][0] ) ) {
			$submenu['edit.php'][5][0] = __( 'All News', 'prothom-alo' );
		}
		if ( isset( $submenu['edit.php'][10][0] ) ) {
			$submenu['edit.php'][10][0] = __( 'Add News', 'prothom-alo' );
		}
	}
}
add_action( 'admin_menu', 'rename_posts_admin_menu' );

if ( ! function_exists( 'rename_post_updated_messages' ) ) {
	/**
	 * Replace classic editor status messages for Posts with News.
	 *
	 * @param array $messages Post updated messages keyed by post type.
	 * @return array
	 */
	function rename_post_updated_messages( $messages ) {
		global $post;

		if ( ! $post instanceof WP_Post ) {
			return $messages;
		}

		$permalink = get_permalink( $post->ID );
		$preview   = get_preview_post_link( $post );

		$view_link    = $permalink ? sprintf( ' <a href="%s">%s</a>', esc_url( $permalink ), esc_html__( 'View news', 'prothom-alo' ) ) : '';
		$preview_link = $preview ? sprintf( ' <a target="_blank" href="%s">%s</a>', esc_url( $preview ), esc_html__( 'Preview news', 'prothom-alo' ) ) : '';

		$scheduled_date = date_i18n( __( 'M j, Y @ H:i', 'prothom-alo' ), strtotime( $post->post_date ) );

		$messages['post'] = array(
			0  => '',
			1  => __( 'News updated.', 'prothom-alo' ) . $view_link,
			2  => __( 'Custom field updated.', 'prothom-alo' ),
			3  => __( 'Custom field deleted.', 'prothom-alo' ),
			4  => __( 'News updated.', 'prothom-alo' ),
			/* translators: %s: date and time of the revision */
			5  => isset( $_GET['revision'] ) ? sprintf( __( 'News restored to revision from %s.', 'prothom-alo' ), wp_post_revision_title( (int) $_GET['revision'], false ) ) : false,
			6  => __( 'News published.', 'prothom-alo' ) . $view_link,
			7  => __( 'News saved.', 'prothom-alo' ),
			8  => __( 'News submitted.', 'prothom-alo' ) . $preview_link,
			/* translators: %s: scheduled date and time */
			9  => sprintf( __( 'News scheduled for: %s.', 'prothom-alo' ), '<strong>' . esc_html( $scheduled_date ) . '</strong>' ) . $preview_link,
			10 => __( 'News draft updated.', 'prothom-alo' ) . $preview_link,
		);

		return $messages;
	}
}
add_filter( 'post_updated_messages', 'rename_post_updated_messages' );

if ( ! function_exists( 'rename_bulk_post_updated_messages' ) ) {
	/**
	 * Replace bulk action notices for Posts with News.
	 *
	 * @param array $bulk_messages Bulk update messages keyed by post type.
	 * @param array $bulk_counts   Counts for each bulk action.
	 * @return array
	 */
	function rename_bulk_post_updated_messages( $bulk_messages, $bulk_counts ) {
		$bulk_messages['post'] = array(
			/* translators: %s: number of news items */
			'updated'   => _n( '%s news item updated.', '%s news items updated.', $bulk_counts['updated'], 'prothom-alo' ),
			'locked'    => ( 1 === $bulk_counts['locked'] ) ? __( '1 news item not updated, somebody is editing it.', 'prothom-alo' ) : _n( '%s news item not updated, somebody is editing it.', '%s news items not updated, somebody is editing them.', $bulk_counts['locked'], 'prothom-alo' ),
			/* translators: %s: number of news items */
			'deleted'   => _n( '%s news item permanently deleted.', '%s news items permanently deleted.', $bulk_counts['deleted'], 'prothom-alo' ),
			/* translators: %s: number of news items */
			'trashed'   => _n( '%s news item moved to the Trash.', '%s news items moved to the Trash.', $bulk_counts['trashed'], 'prothom-alo' ),
			/* translators: %s: number of news items */
			'untrashed' => _n( '%s news item restored from the Trash.', '%s news items restored from the Trash.', $bulk_counts['untrashed'], 'prothom-alo' ),
		);

		return $bulk_messages;
	}
}
add_filter( 'bulk_post_updated_messages', 'rename_bulk_post_updated_messages', 10, 2 );
