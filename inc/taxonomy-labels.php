<?php
/**
 * Rename built-in WordPress "Tags" (post_tag) taxonomy labels to "Topics".
 */

if ( ! function_exists( 'get_topic_taxonomy_labels' ) ) {
	/**
	 * Return the complete label map for the renamed Topics taxonomy.
	 *
	 * @return array<string, string>
	 */
	function get_topic_taxonomy_labels() {
		return array(
			'name'                       => _x( 'Topics', 'taxonomy general name', 'prothom-alo' ),
			'singular_name'              => _x( 'Topic', 'taxonomy singular name', 'prothom-alo' ),
			'search_items'               => __( 'Search Topics', 'prothom-alo' ),
			'popular_items'              => __( 'Popular Topics', 'prothom-alo' ),
			'all_items'                  => __( 'All Topics', 'prothom-alo' ),
			'edit_item'                  => __( 'Edit Topic', 'prothom-alo' ),
			'view_item'                  => __( 'View Topic', 'prothom-alo' ),
			'update_item'                => __( 'Update Topic', 'prothom-alo' ),
			'add_new_item'               => __( 'Add Topic', 'prothom-alo' ),
			'new_item_name'              => __( 'New Topic Name', 'prothom-alo' ),
			'separate_items_with_commas' => __( 'Separate topics with commas', 'prothom-alo' ),
			'add_or_remove_items'        => __( 'Add or remove topics', 'prothom-alo' ),
			'choose_from_most_used'      => __( 'Choose from the most used topics', 'prothom-alo' ),
			'not_found'                  => __( 'No topics found.', 'prothom-alo' ),
			'no_terms'                   => __( 'No topics', 'prothom-alo' ),
			'filter_by_item'             => __( 'Filter by topic', 'prothom-alo' ),
			'items_list_navigation'      => __( 'Topics list navigation', 'prothom-alo' ),
			'items_list'                 => __( 'Topics list', 'prothom-alo' ),
			'most_used'                  => _x( 'Most Used', 'topics', 'prothom-alo' ),
			'back_to_items'              => __( '&larr; Go to Topics', 'prothom-alo' ),
			'item_link'                  => _x( 'Topic Link', 'navigation link block title', 'prothom-alo' ),
			'item_link_description'      => _x( 'A link to a topic.', 'navigation link block description', 'prothom-alo' ),
			'menu_name'                  => __( 'Topics', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'rename_tag_labels_to_topics' ) ) {
	/**
	 * Filter post_tag taxonomy labels to use Topics.
	 *
	 * @param object $labels Taxonomy labels object.
	 * @return object
	 */
	function rename_tag_labels_to_topics( $labels ) {
		foreach ( get_topic_taxonomy_labels() as $key => $value ) {
			$labels->$key = $value;
		}
		return $labels;
	}
}
add_filter( 'taxonomy_labels_post_tag', 'rename_tag_labels_to_topics' );

if ( ! function_exists( 'rename_tag_taxonomy_to_topics' ) ) {
	/**
	 * Update the registered post_tag taxonomy object properties to Topics.
	 */
	function rename_tag_taxonomy_to_topics() {
		$taxonomy = get_taxonomy( 'post_tag' );
		if ( ! $taxonomy ) {
			return;
		}

		$taxonomy->label = __( 'Topics', 'prothom-alo' );
		foreach ( get_topic_taxonomy_labels() as $key => $value ) {
			$taxonomy->labels->$key = $value;
		}
	}
}
add_action( 'init', 'rename_tag_taxonomy_to_topics' );

if ( ! function_exists( 'rename_tags_admin_submenu' ) ) {
	/**
	 * Rename the Tags submenu item under News to Topics.
	 */
	function rename_tags_admin_submenu() {
		global $submenu;

		if ( empty( $submenu['edit.php'] ) || ! is_array( $submenu['edit.php'] ) ) {
			return;
		}

		foreach ( $submenu['edit.php'] as $index => $item ) {
			if ( isset( $item[2] ) && 'edit-tags.php?taxonomy=post_tag' === $item[2] ) {
				$submenu['edit.php'][ $index ][0] = __( 'Topics', 'prothom-alo' );
				break;
			}
		}
	}
}
add_action( 'admin_menu', 'rename_tags_admin_submenu' );

if ( ! function_exists( 'rename_tag_updated_messages' ) ) {
	/**
	 * Replace term update notices for post_tag with Topic labels.
	 *
	 * @param array $messages Term updated messages keyed by taxonomy.
	 * @return array
	 */
	function rename_tag_updated_messages( $messages ) {
		$messages['post_tag'] = array(
			0 => '',
			1 => __( 'Topic added.', 'prothom-alo' ),
			2 => __( 'Topic deleted.', 'prothom-alo' ),
			3 => __( 'Topic updated.', 'prothom-alo' ),
			4 => __( 'Topic not added.', 'prothom-alo' ),
			5 => __( 'Topic not updated.', 'prothom-alo' ),
			6 => __( 'Topics deleted.', 'prothom-alo' ),
		);

		return $messages;
	}
}
add_filter( 'term_updated_messages', 'rename_tag_updated_messages' );
