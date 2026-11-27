<?php
/**
 * Custom sidebar (widget area) registration, Appearance admin screen, and AJAX management.
 */

if ( ! function_exists( 'get_custom_sidebar_definitions' ) ) {
	/**
	 * Retrieve saved custom sidebar definitions from WordPress options.
	 *
	 * @return array<int, array{id:string,name:string,description:string}>
	 */
	function get_custom_sidebar_definitions() {
		$raw = get_option( 'theme_custom_sidebars', array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$normalized = array();
		$seen_ids   = array();

		foreach ( $raw as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$id   = isset( $entry['id'] ) ? sanitize_key( (string) $entry['id'] ) : '';
			$name = isset( $entry['name'] ) ? sanitize_text_field( (string) $entry['name'] ) : '';
			$desc = isset( $entry['description'] ) ? sanitize_text_field( (string) $entry['description'] ) : '';

			if ( '' === $id || '' === $name || isset( $seen_ids[ $id ] ) ) {
				continue;
			}

			$seen_ids[ $id ] = true;
			$normalized[]    = array(
				'id'          => $id,
				'name'        => $name,
				'description' => $desc,
			);
		}

		return $normalized;
	}
}

if ( ! function_exists( 'build_unique_custom_sidebar_id' ) ) {
	/**
	 * Generate a unique WordPress sidebar ID prefixed with theme_sidebar_.
	 *
	 * @param string        $name         Human-readable sidebar name.
	 * @param array<string> $existing_ids Already registered sidebar IDs.
	 * @return string
	 */
	function build_unique_custom_sidebar_id( $name, $existing_ids = array() ) {
		$slug = sanitize_title( $name );
		if ( '' === $slug ) {
			$slug = 'custom';
		}

		$base      = 'theme_sidebar_' . str_replace( '-', '_', sanitize_key( $slug ) );
		$candidate = $base;
		$suffix    = 2;

		while ( in_array( $candidate, $existing_ids, true ) || 'header-right' === $candidate ) {
			$candidate = $base . '_' . $suffix;
			++$suffix;
		}

		return $candidate;
	}
}

if ( ! function_exists( 'register_custom_sidebars' ) ) {
	/**
	 * Register all user-created custom sidebars so they appear in Appearance -> Widgets and Customizer.
	 */
	function register_custom_sidebars() {
		foreach ( get_custom_sidebar_definitions() as $sidebar ) {
			register_sidebar(
				array(
					'name'          => $sidebar['name'],
					'id'            => $sidebar['id'],
					'description'   => '' !== $sidebar['description']
						? $sidebar['description']
						: __( 'Custom widget area usable inside Collections and layouts.', 'prothom-alo' ),
					'before_widget' => '<div id="%1$s" class="collection-widget-item collection-sidebar-widget %2$s">',
					'after_widget'  => '</div>',
					'before_title'  => '<h3 class="collection-widget-subheading">',
					'after_title'   => '</h3>',
				)
			);
		}
	}
}
add_action( 'widgets_init', 'register_custom_sidebars', 20 );

if ( ! function_exists( 'format_registered_sidebar_summary' ) ) {
	/**
	 * Format a registered WordPress sidebar for the Collection Editor and admin listings.
	 *
	 * @param array<string, mixed> $sidebar_args Registered sidebar args from $wp_registered_sidebars.
	 * @param bool                 $is_custom    Whether created via Custom Sidebars.
	 * @param int                  $widget_count Number of active widgets in the sidebar.
	 * @return array<string, mixed>
	 */
	function format_registered_sidebar_summary( $sidebar_args, $is_custom, $widget_count ) {
		$sidebar_id = sanitize_key( (string) ( $sidebar_args['id'] ?? '' ) );
		$title      = wp_strip_all_tags( (string) ( $sidebar_args['name'] ?? $sidebar_id ) );
		$count      = max( 0, (int) $widget_count );

		return array(
			'key'         => 'sidebar:' . $sidebar_id,
			'type'        => 'sidebar',
			'sidebarId'   => $sidebar_id,
			'title'       => $title,
			'description' => wp_strip_all_tags( (string) ( $sidebar_args['description'] ?? '' ) ),
			'meta'        => sprintf(
				/* translators: %d: active widget count */
				_n( '%d widget', '%d widgets', $count, 'prothom-alo' ),
				$count
			),
			'badge'       => $is_custom ? __( 'Custom Widget', 'prothom-alo' ) : __( 'Widget', 'prothom-alo' ),
			'widgetCount' => $count,
			'isCustom'    => (bool) $is_custom,
			'widgetsUrl'  => admin_url( 'widgets.php' ),
			'thumbnail'   => '',
		);
	}
}

if ( ! function_exists( 'get_registered_custom_sidebar_summaries' ) ) {
	/**
	 * List all registered sidebars (custom sidebars first), optionally filtered by search text.
	 *
	 * @param string $search Optional search term.
	 * @return array<int, array<string, mixed>>
	 */
	function get_registered_custom_sidebar_summaries( $search = '' ) {
		global $wp_registered_sidebars;

		$custom_defs  = get_custom_sidebar_definitions();
		$custom_ids   = array();
		foreach ( $custom_defs as $def ) {
			$custom_ids[ $def['id'] ] = true;
		}

		$sidebars_widgets = wp_get_sidebars_widgets();
		$trimmed          = trim( (string) $search );
		$custom_list      = array();
		$theme_list       = array();

		if ( is_array( $wp_registered_sidebars ) ) {
			foreach ( $wp_registered_sidebars as $sidebar_id => $sidebar_args ) {
				if ( ! is_array( $sidebar_args ) ) {
					continue;
				}
				$clean_id = sanitize_key( (string) $sidebar_id );
				if ( '' === $clean_id || 'wp_inactive_widgets' === $clean_id ) {
					continue;
				}

				$is_custom    = isset( $custom_ids[ $clean_id ] );
				$widget_count = ( is_array( $sidebars_widgets ) && isset( $sidebars_widgets[ $clean_id ] ) && is_array( $sidebars_widgets[ $clean_id ] ) )
					? count( $sidebars_widgets[ $clean_id ] )
					: 0;

				$summary = format_registered_sidebar_summary( $sidebar_args, $is_custom, $widget_count );

				if ( '' !== $trimmed ) {
					$matches = false !== stripos( $summary['title'], $trimmed )
						|| false !== stripos( $summary['sidebarId'], $trimmed )
						|| false !== stripos( $summary['description'], $trimmed );
					if ( ! $matches ) {
						continue;
					}
				}

				if ( $is_custom ) {
					$custom_list[] = $summary;
				} else {
					$theme_list[] = $summary;
				}
			}
		}

		return array_merge( $custom_list, $theme_list );
	}
}

if ( ! function_exists( 'create_custom_sidebar_definition' ) ) {
	/**
	 * Persist and register a new custom sidebar widget area.
	 *
	 * @param string $name        Display name of the sidebar.
	 * @param string $description Optional description.
	 * @return array<string, mixed>|WP_Error
	 */
	function create_custom_sidebar_definition( $name, $description = '' ) {
		global $wp_registered_sidebars;

		$clean_name = trim( sanitize_text_field( (string) $name ) );
		$clean_desc = trim( sanitize_text_field( (string) $description ) );

		if ( '' === $clean_name ) {
			return new WP_Error( 'empty_name', __( 'Please enter a widget name.', 'prothom-alo' ) );
		}

		$existing_defs = get_custom_sidebar_definitions();
		$existing_ids  = is_array( $wp_registered_sidebars ) ? array_keys( $wp_registered_sidebars ) : array();
		foreach ( $existing_defs as $def ) {
			$existing_ids[] = $def['id'];
		}
		$existing_ids = array_values( array_unique( $existing_ids ) );

		$new_id   = build_unique_custom_sidebar_id( $clean_name, $existing_ids );
		$new_item = array(
			'id'          => $new_id,
			'name'        => $clean_name,
			'description' => $clean_desc,
		);

		$existing_defs[] = $new_item;
		update_option( 'theme_custom_sidebars', $existing_defs, false );

		register_sidebar(
			array(
				'name'          => $new_item['name'],
				'id'            => $new_item['id'],
				'description'   => '' !== $new_item['description']
					? $new_item['description']
					: __( 'Custom widget area usable inside Collections and layouts.', 'prothom-alo' ),
				'before_widget' => '<div id="%1$s" class="collection-widget-item collection-sidebar-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="collection-widget-subheading">',
				'after_title'   => '</h3>',
			)
		);

		return format_registered_sidebar_summary( $new_item, true, 0 );
	}
}

if ( ! function_exists( 'delete_custom_sidebar_definition' ) ) {
	/**
	 * Delete a user-created custom sidebar from theme options and unregister it.
	 *
	 * @param string $sidebar_id Custom sidebar ID.
	 * @return bool
	 */
	function delete_custom_sidebar_definition( $sidebar_id ) {
		$clean_id      = sanitize_key( (string) $sidebar_id );
		$existing_defs = get_custom_sidebar_definitions();
		$next_defs     = array();
		$removed       = false;

		foreach ( $existing_defs as $def ) {
			if ( $def['id'] === $clean_id ) {
				$removed = true;
				continue;
			}
			$next_defs[] = $def;
		}

		if ( ! $removed ) {
			return false;
		}

		update_option( 'theme_custom_sidebars', $next_defs, false );
		unregister_sidebar( $clean_id );

		$sidebars_widgets = wp_get_sidebars_widgets();
		if ( is_array( $sidebars_widgets ) && isset( $sidebars_widgets[ $clean_id ] ) ) {
			unset( $sidebars_widgets[ $clean_id ] );
			wp_set_sidebars_widgets( $sidebars_widgets );
		}

		return true;
	}
}

if ( ! function_exists( 'handle_create_custom_sidebar_ajax' ) ) {
	/**
	 * Handle authenticated AJAX requests to register a new custom sidebar from Collection Editor.
	 */
	function handle_create_custom_sidebar_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to register widgets.', 'prothom-alo' ) ),
				403
			);
		}

		$name        = isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$description = isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$created = create_custom_sidebar_definition( (string) $name, (string) $description );
		if ( is_wp_error( $created ) ) {
			wp_send_json_error( array( 'message' => $created->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'sidebar' => $created,
			)
		);
	}
}
add_action( 'wp_ajax_create_custom_sidebar', 'handle_create_custom_sidebar_ajax' );

if ( ! function_exists( 'handle_delete_custom_sidebar_ajax' ) ) {
	/**
	 * Handle authenticated AJAX requests to delete a custom sidebar from Collection Editor.
	 */
	function handle_delete_custom_sidebar_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to delete custom widgets.', 'prothom-alo' ) ),
				403
			);
		}

		$sidebar_id = isset( $_POST['sidebar_id'] ) ? sanitize_key( (string) wp_unslash( $_POST['sidebar_id'] ) ) : '';
		if ( '' === $sidebar_id || ! delete_custom_sidebar_definition( $sidebar_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Custom widget could not be deleted.', 'prothom-alo' ) ),
				400
			);
		}

		wp_send_json_success(
			array(
				'sidebarId' => $sidebar_id,
			)
		);
	}
}
add_action( 'wp_ajax_delete_custom_sidebar', 'handle_delete_custom_sidebar_ajax' );
