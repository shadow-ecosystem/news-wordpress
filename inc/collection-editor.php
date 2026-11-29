<?php
/**
 * Collection editor UI for searching, dragging, reordering, pinning, and customizing collection items.
 */

if ( ! function_exists( 'register_collection_items_meta' ) ) {
	/**
	 * Register collection items and global post override metadata.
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

		register_post_meta(
			'collection',
			'_theme_collection_display_title',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		register_post_meta(
			'post',
			'_theme_collection_global_override',
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(),
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'sanitize_global_collection_override_meta',
			)
		);

		register_post_meta(
			'post',
			'_theme_collection_global_history',
			array(
				'type'          => 'object',
				'single'        => true,
				'default'       => array(),
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'register_collection_items_meta' );

if ( ! function_exists( 'sanitize_collection_override_fields' ) ) {
	/**
	 * Sanitize title, image attachment ID, and excerpt override values.
	 *
	 * @param mixed $raw_override Raw override array.
	 * @return array{title:string,image_id:int,excerpt:string}
	 */
	function sanitize_collection_override_fields( $raw_override ) {
		if ( ! is_array( $raw_override ) ) {
			return array(
				'title'    => '',
				'image_id' => 0,
				'excerpt'  => '',
			);
		}

		$title    = isset( $raw_override['title'] ) ? sanitize_text_field( (string) $raw_override['title'] ) : '';
		$image_id = isset( $raw_override['image_id'] ) ? absint( $raw_override['image_id'] ) : 0;
		$excerpt  = isset( $raw_override['excerpt'] ) ? sanitize_textarea_field( (string) $raw_override['excerpt'] ) : '';

		if ( $image_id > 0 && ( 'attachment' !== get_post_type( $image_id ) || ! wp_attachment_is_image( $image_id ) ) ) {
			$image_id = 0;
		}

		return array(
			'title'    => trim( $title ),
			'image_id' => $image_id,
			'excerpt'  => trim( $excerpt ),
		);
	}
}

if ( ! function_exists( 'sanitize_global_collection_override_meta' ) ) {
	/**
	 * Sanitize the post-level global override meta while preserving its version integer.
	 *
	 * @param mixed $raw_override Raw global override meta value.
	 * @return array{version:int,title:string,image_id:int,excerpt:string}
	 */
	function sanitize_global_collection_override_meta( $raw_override ) {
		$fields  = sanitize_collection_override_fields( $raw_override );
		$version = is_array( $raw_override ) && isset( $raw_override['version'] ) ? absint( $raw_override['version'] ) : 0;

		return array(
			'version'  => $version,
			'title'    => $fields['title'],
			'image_id' => $fields['image_id'],
			'excerpt'  => $fields['excerpt'],
		);
	}
}

if ( ! function_exists( 'has_non_empty_override_fields' ) ) {
	/**
	 * Check whether any override field contains a non-empty value.
	 *
	 * @param array{title:string,image_id:int,excerpt:string} $override Sanitized override fields.
	 * @return bool
	 */
	function has_non_empty_override_fields( $override ) {
		return '' !== $override['title'] || $override['image_id'] > 0 || '' !== $override['excerpt'];
	}
}

if ( ! function_exists( 'get_attachment_preview_url' ) ) {
	/**
	 * Resolve a crisp preview URL for an attachment ID.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return string
	 */
	function get_attachment_preview_url( $attachment_id ) {
		if ( $attachment_id <= 0 ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'medium_large' );
		if ( ! $url ) {
			$url = wp_get_attachment_image_url( $attachment_id, 'medium' );
		}
		if ( ! $url ) {
			$url = wp_get_attachment_url( $attachment_id );
		}

		return $url ? esc_url_raw( $url ) : '';
	}
}

if ( ! function_exists( 'get_post_global_collection_override' ) ) {
	/**
	 * Retrieve either the latest shared override or a specific version snapshot for a post.
	 *
	 * @param int      $post_id Standard post ID.
	 * @param int|null $version Null for latest version, 0 for original (none), or >= 1 for a snapshot version.
	 * @return array{version:int,title:string,imageId:int,imageUrl:string,excerpt:string}
	 */
	function get_post_global_collection_override( $post_id, $version = null ) {
		if ( 0 === $version ) {
			return array(
				'version'  => 0,
				'title'    => '',
				'imageId'  => 0,
				'imageUrl' => '',
				'excerpt'  => '',
			);
		}

		$latest_raw     = get_post_meta( $post_id, '_theme_collection_global_override', true );
		$latest_version = is_array( $latest_raw ) && ! empty( $latest_raw['version'] )
			? absint( $latest_raw['version'] )
			: ( has_non_empty_override_fields( sanitize_collection_override_fields( $latest_raw ) ) ? 1 : 0 );

		$target_data    = $latest_raw;
		$target_version = $latest_version;

		if ( null !== $version && $version > 0 ) {
			$history = get_post_meta( $post_id, '_theme_collection_global_history', true );
			if ( is_array( $history ) && isset( $history[ $version ] ) && is_array( $history[ $version ] ) ) {
				$target_data    = $history[ $version ];
				$target_version = (int) $version;
			} elseif ( $version === $latest_version ) {
				$target_data    = $latest_raw;
				$target_version = $latest_version;
			} else {
				$target_data    = array();
				$target_version = 0;
			}
		}

		$normalized = sanitize_collection_override_fields( $target_data );

		return array(
			'version'  => $target_version,
			'title'    => $normalized['title'],
			'imageId'  => $normalized['image_id'],
			'imageUrl' => get_attachment_preview_url( $normalized['image_id'] ),
			'excerpt'  => $normalized['excerpt'],
		);
	}
}

if ( ! function_exists( 'get_post_collection_usage_counts' ) ) {
	/**
	 * Count how many collections (excluding one optional collection) contain each post ID.
	 *
	 * @param int $exclude_collection_id Optional collection ID to exclude from counts.
	 * @return array<int, int> Map of post_id => count of other collections.
	 */
	function get_post_collection_usage_counts( $exclude_collection_id = 0 ) {
		$collection_ids = get_posts(
			array(
				'post_type'      => 'collection',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$counts = array();
		foreach ( $collection_ids as $cid ) {
			if ( $exclude_collection_id > 0 && (int) $cid === (int) $exclude_collection_id ) {
				continue;
			}

			$raw_items = get_post_meta( (int) $cid, '_theme_collection_items', true );
			if ( ! is_array( $raw_items ) ) {
				continue;
			}

			$seen_in_col = array();
			foreach ( $raw_items as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$type = isset( $item['type'] ) ? $item['type'] : 'post';
				if ( 'post' !== $type || empty( $item['id'] ) ) {
					continue;
				}
				$pid = absint( $item['id'] );
				if ( $pid > 0 && ! isset( $seen_in_col[ $pid ] ) ) {
					$seen_in_col[ $pid ] = true;
					$counts[ $pid ]      = isset( $counts[ $pid ] ) ? $counts[ $pid ] + 1 : 1;
				}
			}
		}

		return $counts;
	}
}

if ( ! function_exists( 'save_versioned_global_post_override' ) ) {
	/**
	 * Save a new global override snapshot on a post and optionally update earlier collection placements.
	 *
	 * @param int                                          $post_id               Target post ID.
	 * @param array{title:string,image_id:int,excerpt:string} $new_fields         Submitted override fields.
	 * @param int                                          $current_collection_id Collection currently being saved.
	 * @param bool                                         $update_previous       Whether to update earlier collections too.
	 * @return int Newly assigned global override version number.
	 */
	function save_versioned_global_post_override( $post_id, $new_fields, $current_collection_id, $update_previous ) {
		$prev_latest = get_post_global_collection_override( $post_id, null );
		$history     = get_post_meta( $post_id, '_theme_collection_global_history', true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}

		if ( $prev_latest['version'] > 0 && ! isset( $history[ $prev_latest['version'] ] ) ) {
			$history[ $prev_latest['version'] ] = array(
				'title'    => $prev_latest['title'],
				'image_id' => $prev_latest['imageId'],
				'excerpt'  => $prev_latest['excerpt'],
			);
		}

		$merged = array(
			'title'    => '' !== $new_fields['title'] ? $new_fields['title'] : $prev_latest['title'],
			'image_id' => $new_fields['image_id'] > 0 ? $new_fields['image_id'] : $prev_latest['imageId'],
			'excerpt'  => '' !== $new_fields['excerpt'] ? $new_fields['excerpt'] : $prev_latest['excerpt'],
		);

		$next_version             = $prev_latest['version'] + 1;
		$history[ $next_version ] = $merged;

		update_post_meta( $post_id, '_theme_collection_global_history', $history );
		update_post_meta(
			$post_id,
			'_theme_collection_global_override',
			array_merge( $merged, array( 'version' => $next_version ) )
		);

		if ( $update_previous ) {
			$other_collections = get_posts(
				array(
					'post_type'      => 'collection',
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'post__not_in'   => $current_collection_id > 0 ? array( (int) $current_collection_id ) : array(),
					'posts_per_page' => 200,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);

			foreach ( $other_collections as $other_cid ) {
				$raw_items = get_post_meta( (int) $other_cid, '_theme_collection_items', true );
				if ( ! is_array( $raw_items ) ) {
					continue;
				}

				$changed = false;
				foreach ( $raw_items as &$entry ) {
					if ( ! is_array( $entry ) ) {
						continue;
					}
					$type = isset( $entry['type'] ) ? $entry['type'] : 'post';
					if ( 'post' === $type && isset( $entry['id'] ) && (int) $entry['id'] === (int) $post_id ) {
						$entry['global_version'] = $next_version;
						$changed                 = true;
					}
				}
				unset( $entry );

				if ( $changed ) {
					update_post_meta( (int) $other_cid, '_theme_collection_items', $raw_items );
				}
			}
		}

		return $next_version;
	}
}

if ( ! function_exists( 'resolve_collection_post_display_data' ) ) {
	/**
	 * Resolve final post title, image, and excerpt using hierarchy: Local Override -> Bound Global Version -> Original Post.
	 *
	 * @param WP_Post              $post_obj              Post instance.
	 * @param array<string, mixed> $local_data            Optional per-collection override fields.
	 * @param int|null             $bound_global_version  Optional collection-bound global version (null = latest).
	 * @param int                  $other_collection_count Count of other collections containing this post.
	 * @return array<string, mixed>
	 */
	function resolve_collection_post_display_data( $post_obj, $local_data = array(), $bound_global_version = null, $other_collection_count = 0 ) {
		$post_id      = (int) $post_obj->ID;
		$orig_title   = wp_strip_all_tags( get_the_title( $post_id ) );
		$orig_title   = '' !== $orig_title ? $orig_title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), $post_id );
		$orig_img_id  = (int) get_post_thumbnail_id( $post_id );
		$orig_img_url = $orig_img_id > 0 ? get_attachment_preview_url( $orig_img_id ) : '';
		$orig_excerpt = wp_strip_all_tags( (string) $post_obj->post_excerpt );
		if ( '' === trim( $orig_excerpt ) ) {
			$orig_excerpt = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post_obj->post_content ) ), 24 );
		}

		$latest_global   = get_post_global_collection_override( $post_id, null );
		$effective_ver   = null !== $bound_global_version ? (int) $bound_global_version : $latest_global['version'];
		$global_override = get_post_global_collection_override( $post_id, $effective_ver );
		$local_norm      = sanitize_collection_override_fields( $local_data );
		$local_override  = array(
			'title'    => $local_norm['title'],
			'imageId'  => $local_norm['image_id'],
			'imageUrl' => get_attachment_preview_url( $local_norm['image_id'] ),
			'excerpt'  => $local_norm['excerpt'],
		);

		$resolved_title = '' !== $local_override['title']
			? $local_override['title']
			: ( '' !== $global_override['title'] ? $global_override['title'] : $orig_title );

		if ( $local_override['imageId'] > 0 && '' !== $local_override['imageUrl'] ) {
			$resolved_img_id  = $local_override['imageId'];
			$resolved_img_url = $local_override['imageUrl'];
		} elseif ( $global_override['imageId'] > 0 && '' !== $global_override['imageUrl'] ) {
			$resolved_img_id  = $global_override['imageId'];
			$resolved_img_url = $global_override['imageUrl'];
		} else {
			$resolved_img_id  = $orig_img_id;
			$resolved_img_url = $orig_img_url;
		}

		$resolved_excerpt = '' !== $local_override['excerpt']
			? $local_override['excerpt']
			: ( '' !== $global_override['excerpt'] ? $global_override['excerpt'] : $orig_excerpt );

		$resolved_kicker = trim( (string) get_post_meta( $post_id, 'theme_story_kicker', true ) );

		return array(
			'key'                  => 'post:' . $post_id,
			'type'                 => 'post',
			'id'                   => $post_id,
			'kicker'               => $resolved_kicker,
			'title'                => $resolved_title,
			'excerpt'              => $resolved_excerpt,
			'imageId'              => $resolved_img_id,
			'thumbnail'            => $resolved_img_url,
			'meta'                 => get_the_date( 'M j, Y', $post_id ) . ' • ' . get_the_time( '', $post_id ),
			'badge'                => __( 'Post', 'prothom-alo' ),
			'globalVersion'        => $global_override['version'],
			'latestGlobalVersion'  => $latest_global['version'],
			'otherCollectionCount' => (int) $other_collection_count,
			'original'             => array(
				'title'    => $orig_title,
				'imageId'  => $orig_img_id,
				'imageUrl' => $orig_img_url,
				'excerpt'  => $orig_excerpt,
			),
			'globalOverride'       => $global_override,
			'localOverride'        => $local_override,
		);
	}
}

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
				if ( '' === $widget_id || 'block' === $widget_id || 'theme_collection_widget' === $widget_id ) {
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

if ( ! function_exists( 'sanitize_collection_widget_type' ) ) {
	/**
	 * Sanitize a Gutenberg block name (e.g. core/html) or classic widget id_base.
	 *
	 * @param mixed $raw Raw widget or block identifier.
	 * @return string
	 */
	function sanitize_collection_widget_type( $raw ) {
		return (string) preg_replace( '/[^a-z0-9_\/-]/', '', strtolower( (string) $raw ) );
	}
}

if ( ! function_exists( 'is_allowed_collection_widget_type' ) ) {
	/**
	 * Check whether a widget/block type identifier is registered and safe to embed inside a Collection.
	 *
	 * @param string               $widget_id         Sanitized block name or classic widget id_base.
	 * @param array<string, mixed> $available_widgets Classic widget map.
	 * @return bool
	 */
	function is_allowed_collection_widget_type( $widget_id, $available_widgets = array() ) {
		if ( '' === $widget_id || 'theme/collection-display' === $widget_id || 'theme_collection_widget' === $widget_id || 'core/widget-group' === $widget_id ) {
			return false;
		}

		if ( false !== strpos( $widget_id, '/' ) ) {
			if ( class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( $widget_id ) ) {
				return true;
			}
			// Allow core client-registered blocks matching WordPress namespace.
			return 0 === strpos( $widget_id, 'core/' );
		}

		return isset( $available_widgets[ $widget_id ] );
	}
}

if ( ! function_exists( 'get_collection_device_options' ) ) {
	/**
	 * Return canonical viewport device keys allowed for per-item visibility selection.
	 *
	 * @return array<int, string>
	 */
	function get_collection_device_options() {
		return array( 'mobile', 'tablet', 'desktop' );
	}
}

if ( ! function_exists( 'sanitize_collection_item_devices' ) ) {
	/**
	 * Normalize per-item viewport visibility devices, defaulting to all viewports when unset.
	 *
	 * @param mixed $raw_devices Raw device array or null/unset value.
	 * @return array<int, string>
	 */
	function sanitize_collection_item_devices( $raw_devices ) {
		$allowed = get_collection_device_options();
		if ( ! is_array( $raw_devices ) ) {
			return $allowed;
		}

		$clean = array();
		foreach ( $raw_devices as $entry ) {
			$key = sanitize_key( (string) $entry );
			if ( in_array( $key, $allowed, true ) && ! in_array( $key, $clean, true ) ) {
				$clean[] = $key;
			}
		}

		return $clean;
	}
}

if ( ! function_exists( 'is_collection_item_visible_on_device' ) ) {
	/**
	 * Check whether a collection item is configured to display on the given viewport device.
	 *
	 * @param array<string, mixed> $item   Collection item array.
	 * @param string               $device Target device slug ('mobile', 'tablet', 'desktop').
	 * @return bool
	 */
	function is_collection_item_visible_on_device( $item, $device ) {
		$target = sanitize_key( (string) $device );
		if ( ! in_array( $target, get_collection_device_options(), true ) ) {
			return true;
		}

		$devices = sanitize_collection_item_devices( is_array( $item ) && array_key_exists( 'devices', $item ) ? $item['devices'] : null );
		return in_array( $target, $devices, true );
	}
}

if ( ! function_exists( 'get_collection_item_visibility_classes' ) ) {
	/**
	 * Return responsive CSS hiding classes for viewports where a collection item is disabled.
	 *
	 * @param array<string, mixed> $item Collection item array.
	 * @return string
	 */
	function get_collection_item_visibility_classes( $item ) {
		$devices = sanitize_collection_item_devices( is_array( $item ) && array_key_exists( 'devices', $item ) ? $item['devices'] : null );
		$classes = array();

		foreach ( get_collection_device_options() as $device ) {
			if ( ! in_array( $device, $devices, true ) ) {
				$classes[] = 'is-hide-' . $device;
			}
		}

		return implode( ' ', $classes );
	}
}

if ( ! function_exists( 'sanitize_collection_items_payload' ) ) {
	/**
	 * Sanitize and deduplicate ordered collection items, optionally applying global post overrides on save.
	 *
	 * @param mixed $raw_items          Raw JSON string or array of collection items.
	 * @param int   $current_collection Optional ID of the Collection being saved.
	 * @param bool  $apply_global_sync  When true (on save), write flagged global overrides onto each post.
	 * @return array<int, array<string, mixed>>
	 */
	function sanitize_collection_items_payload( $raw_items, $current_collection = 0, $apply_global_sync = false ) {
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
			$slot      = isset( $entry['slot'] ) && absint( $entry['slot'] ) > 0 ? absint( $entry['slot'] ) : 0;
			$devices   = sanitize_collection_item_devices( array_key_exists( 'devices', $entry ) ? $entry['devices'] : null );

			if ( 'sidebar' === $item_type ) {
				global $wp_registered_sidebars;

				$raw_sidebar_id = isset( $entry['sidebarId'] ) ? $entry['sidebarId'] : ( isset( $entry['sidebar_id'] ) ? $entry['sidebar_id'] : '' );
				$sidebar_id     = sanitize_key( (string) $raw_sidebar_id );
				if ( '' === $sidebar_id ) {
					continue;
				}

				$is_registered = is_array( $wp_registered_sidebars ) && isset( $wp_registered_sidebars[ $sidebar_id ] );
				if ( ! $is_registered && function_exists( 'get_custom_sidebar_definitions' ) ) {
					foreach ( get_custom_sidebar_definitions() as $def ) {
						if ( $def['id'] === $sidebar_id ) {
							$is_registered = true;
							break;
						}
					}
				}
				if ( ! $is_registered ) {
					continue;
				}

				$dedupe_key = 'sidebar:' . $sidebar_id;
				if ( isset( $seen_keys[ $dedupe_key ] ) ) {
					continue;
				}
				$seen_keys[ $dedupe_key ] = true;
				$saved_sidebar            = array(
					'type'       => 'sidebar',
					'sidebar_id' => $sidebar_id,
					'pinned'     => $pinned,
					'devices'    => $devices,
				);
				if ( $slot > 0 ) {
					$saved_sidebar['slot'] = $slot;
				}
				$sanitized[] = $saved_sidebar;
				continue;
			}

			if ( 'widget' === $item_type ) {
				$raw_widget_id = isset( $entry['widgetId'] ) ? $entry['widgetId'] : ( isset( $entry['widget_id'] ) ? $entry['widget_id'] : '' );
				$widget_id     = sanitize_collection_widget_type( $raw_widget_id );
				if ( ! is_allowed_collection_widget_type( $widget_id, $available_widgets ) ) {
					continue;
				}

				$raw_instance = isset( $entry['instanceId'] ) ? $entry['instanceId'] : ( isset( $entry['instance_id'] ) ? $entry['instance_id'] : '' );
				$instance_id  = sanitize_key( (string) $raw_instance );
				if ( '' === $instance_id || isset( $seen_keys[ 'widget:' . $instance_id ] ) ) {
					++$widget_seq;
					$prefix      = sanitize_key( str_replace( '/', '_', $widget_id ) );
					$instance_id = $prefix . '_' . $widget_seq;
					while ( isset( $seen_keys[ 'widget:' . $instance_id ] ) ) {
						++$widget_seq;
						$instance_id = $prefix . '_' . $widget_seq;
					}
				}

				$raw_content = isset( $entry['content'] ) ? (string) $entry['content'] : '';
				if ( $apply_global_sync && '' !== $raw_content && ! current_user_can( 'unfiltered_html' ) ) {
					$raw_content = wp_kses_post( $raw_content );
				}

				$raw_instance_data = isset( $entry['instance'] ) && is_array( $entry['instance'] ) ? $entry['instance'] : array();
				if ( $apply_global_sync && '' === $raw_content && function_exists( 'find_registered_widget_by_id' ) ) {
					$found_widget = find_registered_widget_by_id( $widget_id );
					if ( $found_widget && $found_widget['widget'] instanceof WP_Widget ) {
						$updated_inst      = $found_widget['widget']->update( $raw_instance_data, array() );
						$raw_instance_data = is_array( $updated_inst ) ? $updated_inst : array();
					}
				}

				$label     = isset( $entry['label'] ) ? sanitize_text_field( (string) $entry['label'] ) : '';
				$legacy_id = isset( $entry['legacyId'] ) ? sanitize_key( (string) $entry['legacyId'] ) : ( isset( $entry['legacy_id'] ) ? sanitize_key( (string) $entry['legacy_id'] ) : '' );

				$seen_keys[ 'widget:' . $instance_id ] = true;
				$saved_widget                          = array(
					'type'        => 'widget',
					'widget_id'   => $widget_id,
					'instance_id' => $instance_id,
					'pinned'      => $pinned,
					'devices'     => $devices,
				);
				if ( $slot > 0 ) {
					$saved_widget['slot'] = $slot;
				}
				if ( '' !== $raw_content ) {
					$saved_widget['content'] = $raw_content;
				}
				if ( '' !== $label ) {
					$saved_widget['label'] = $label;
				}
				if ( '' !== $legacy_id ) {
					$saved_widget['legacy_id'] = $legacy_id;
				}
				if ( ! empty( $raw_instance_data ) ) {
					$saved_widget['instance'] = $raw_instance_data;
				}
				$sanitized[] = $saved_widget;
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
				if ( isset( $seen_keys[ $dedupe_key ] ) ) {
					continue;
				}
				$seen_keys[ $dedupe_key ] = true;
				$saved_col                = array(
					'type'    => 'collection',
					'id'      => $target_id,
					'pinned'  => $pinned,
					'devices' => $devices,
				);
				if ( $slot > 0 ) {
					$saved_col['slot'] = $slot;
				}
				$sanitized[] = $saved_col;
				continue;
			}

			$item_type = 'post';
			if ( 'post' !== get_post_type( $target_id ) ) {
				continue;
			}
			$dedupe_key = 'post:' . $target_id;
			if ( isset( $seen_keys[ $dedupe_key ] ) ) {
				continue;
			}
			$seen_keys[ $dedupe_key ] = true;

			$raw_override    = isset( $entry['override'] ) && is_array( $entry['override'] ) ? $entry['override'] : array();
			$local_override  = sanitize_collection_override_fields( $raw_override );
			$has_bound_ver   = array_key_exists( 'global_version', $entry );
			$bound_version   = $has_bound_ver ? absint( $entry['global_version'] ) : null;
			$save_global     = ! empty( $entry['save_global'] );
			$update_previous = ! empty( $entry['update_previous'] );
			$clear_global    = ! empty( $entry['clear_global'] );

			if ( $apply_global_sync && current_user_can( 'edit_post', $target_id ) ) {
				if ( $clear_global ) {
					delete_post_meta( $target_id, '_theme_collection_global_override' );
					delete_post_meta( $target_id, '_theme_collection_global_history' );
					$bound_version = 0;
				} elseif ( $save_global && has_non_empty_override_fields( $local_override ) ) {
					$bound_version  = save_versioned_global_post_override( $target_id, $local_override, $current_collection, $update_previous );
					$local_override = array(
						'title'    => '',
						'image_id' => 0,
						'excerpt'  => '',
					);
				}
			}

			$saved_entry = array(
				'type'    => 'post',
				'id'      => $target_id,
				'pinned'  => $pinned,
				'devices' => $devices,
			);
			if ( $slot > 0 ) {
				$saved_entry['slot'] = $slot;
			}
			if ( null !== $bound_version ) {
				$saved_entry['global_version'] = (int) $bound_version;
			}
			if ( has_non_empty_override_fields( $local_override ) ) {
				$saved_entry['override'] = $local_override;
			}

			$sanitized[] = $saved_entry;
		}

		return $sanitized;
	}
}

if ( ! function_exists( 'format_collection_post_summary' ) ) {
	/**
	 * Format a WordPress post or collection object for the Collection curator UI.
	 *
	 * @param WP_Post              $post_obj   Post or Collection instance to format.
	 * @param array<string, mixed> $local_data Optional per-collection override fields.
	 * @return array<string, mixed>
	 */
	function format_collection_post_summary( $post_obj, $local_data = array(), $bound_global_version = null, $other_collection_count = 0 ) {
		$post_id   = (int) $post_obj->ID;
		$post_type = (string) $post_obj->post_type;

		if ( 'collection' === $post_type ) {
			$title        = wp_strip_all_tags( get_the_title( $post_id ) );
			$safe_title   = '' !== $title ? $title : sprintf( __( '(Untitled #%d)', 'prothom-alo' ), $post_id );
			$nested_raw   = get_post_meta( $post_id, '_theme_collection_items', true );
			$nested_count = is_array( $nested_raw ) ? count( $nested_raw ) : 0;

			return array(
				'key'       => 'collection:' . $post_id,
				'type'      => 'collection',
				'id'        => $post_id,
				'title'     => $safe_title,
				'meta'      => sprintf(
					/* translators: 1: item count inside the nested collection, 2: publish date and time */
					_n( '%1$d item • %2$s', '%1$d items • %2$s', $nested_count, 'prothom-alo' ),
					$nested_count,
					get_the_date( 'M j, Y', $post_id ) . ' • ' . get_the_time( '', $post_id )
				),
				'badge'     => __( 'Collection', 'prothom-alo' ),
				'thumbnail' => '',
			);
		}

		return resolve_collection_post_display_data( $post_obj, $local_data, $bound_global_version, $other_collection_count );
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
		$allowed_types = array( 'post', 'collection', 'sidebar' );
		$type          = in_array( $source_type, $allowed_types, true ) ? $source_type : 'post';
		$current_page  = max( 1, absint( $page ) );
		$limit         = max( 1, min( 50, absint( $per_page ) ) );
		$trimmed       = trim( (string) $search );

		if ( 'sidebar' === $type ) {
			$all_sidebars = function_exists( 'get_registered_custom_sidebar_summaries' )
				? get_registered_custom_sidebar_summaries( $trimmed )
				: array();

			$total     = count( $all_sidebars );
			$max_pages = max( 1, (int) ceil( $total / $limit ) );
			$offset    = ( $current_page - 1 ) * $limit;
			$slice     = array_slice( $all_sidebars, $offset, $limit );

			return array(
				'items'      => $slice,
				'page'       => $current_page,
				'maxPages'   => $max_pages,
				'total'      => $total,
				'hasMore'    => $current_page < $max_pages && $total > 0,
				'sourceType' => 'sidebar',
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

		$query        = new WP_Query( $query_args );
		$usage_counts = 'post' === $type ? get_post_collection_usage_counts( $exclude_id ) : array();
		$items        = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_obj ) {
				if ( $post_obj instanceof WP_Post ) {
					$other_cnt = isset( $usage_counts[ (int) $post_obj->ID ] ) ? $usage_counts[ (int) $post_obj->ID ] : 0;
					$items[]   = format_collection_post_summary( $post_obj, array(), null, $other_cnt );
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

if ( ! function_exists( 'enrich_sanitized_collection_items' ) ) {
	/**
	 * Enrich an array of sanitized collection items with resolved display fields, widgets, and overrides.
	 *
	 * @param array<int, array<string, mixed>> $items         Sanitized item entries.
	 * @param int                              $collection_id Collection post ID.
	 * @return array<int, array<string, mixed>>
	 */
	function enrich_sanitized_collection_items( $items, $collection_id = 0 ) {
		$available_widgets = get_available_collection_widgets();
		$usage_counts      = get_post_collection_usage_counts( $collection_id );
		$enriched          = array();

		foreach ( (array) $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$item_type = isset( $item['type'] ) ? $item['type'] : 'post';
			$slot_num  = isset( $item['slot'] ) && absint( $item['slot'] ) > 0 ? absint( $item['slot'] ) : 0;

			if ( 'sidebar' === $item_type ) {
				global $wp_registered_sidebars;

				$sidebar_id = isset( $item['sidebar_id'] ) ? sanitize_key( (string) $item['sidebar_id'] ) : '';
				if ( '' === $sidebar_id || ! is_array( $wp_registered_sidebars ) || ! isset( $wp_registered_sidebars[ $sidebar_id ] ) ) {
					continue;
				}

				$sb_args          = $wp_registered_sidebars[ $sidebar_id ];
				$sidebars_widgets = wp_get_sidebars_widgets();
				$widget_count     = ( is_array( $sidebars_widgets ) && isset( $sidebars_widgets[ $sidebar_id ] ) && is_array( $sidebars_widgets[ $sidebar_id ] ) )
					? count( $sidebars_widgets[ $sidebar_id ] )
					: 0;

				$custom_ids = function_exists( 'get_custom_sidebar_definitions' )
					? array_column( get_custom_sidebar_definitions(), 'id' )
					: array();
				$is_custom  = in_array( $sidebar_id, $custom_ids, true );

				$summary           = function_exists( 'format_registered_sidebar_summary' )
					? format_registered_sidebar_summary( $sb_args, $is_custom, $widget_count )
					: array(
						'key'        => 'sidebar:' . $sidebar_id,
						'type'       => 'sidebar',
						'sidebarId'  => $sidebar_id,
						'title'      => wp_strip_all_tags( (string) ( $sb_args['name'] ?? $sidebar_id ) ),
						'meta'       => sprintf(
							/* translators: %d: active widget count */
							_n( '%d widget', '%d widgets', $widget_count, 'prothom-alo' ),
							$widget_count
						),
						'badge'      => __( 'Widget', 'prothom-alo' ),
						'widgetsUrl' => admin_url( 'widgets.php' ),
						'thumbnail'  => '',
					);
				$summary['pinned']  = ! empty( $item['pinned'] );
				$summary['devices'] = sanitize_collection_item_devices( array_key_exists( 'devices', $item ) ? $item['devices'] : null );
				if ( $slot_num > 0 ) {
					$summary['slot'] = $slot_num;
				}
				$enriched[] = $summary;
				continue;
			}

			if ( 'widget' === $item_type ) {
				$widget_id = isset( $item['widget_id'] ) ? (string) $item['widget_id'] : '';
				if ( '' === $widget_id || ! is_allowed_collection_widget_type( $widget_id, $available_widgets ) ) {
					continue;
				}

				$is_block = false !== strpos( $widget_id, '/' );
				$block_reg = ( $is_block && class_exists( 'WP_Block_Type_Registry' ) )
					? WP_Block_Type_Registry::get_instance()->get_registered( $widget_id )
					: null;
				$legacy_w = ( ! $is_block && isset( $available_widgets[ $widget_id ] ) ) ? $available_widgets[ $widget_id ] : null;

				$resolved_label = ! empty( $item['label'] )
					? (string) $item['label']
					: ( ( $block_reg && ! empty( $block_reg->title ) )
						? wp_strip_all_tags( (string) $block_reg->title )
						: ( $legacy_w ? $legacy_w['title'] : $widget_id ) );
				$resolved_desc  = ( $block_reg && ! empty( $block_reg->description ) )
					? wp_strip_all_tags( (string) $block_reg->description )
					: ( $legacy_w ? $legacy_w['description'] : __( 'WordPress Widget Block', 'prothom-alo' ) );

				$w_entry = array(
					'key'        => 'widget:' . $item['instance_id'],
					'type'       => 'widget',
					'widgetId'   => $widget_id,
					'blockName'  => $is_block ? $widget_id : 'core/legacy-widget',
					'legacyId'   => ! empty( $item['legacy_id'] ) ? (string) $item['legacy_id'] : ( ! $is_block ? $widget_id : '' ),
					'instanceId' => $item['instance_id'],
					'title'      => $resolved_label,
					'label'      => $resolved_label,
					'meta'       => $resolved_desc,
					'badge'      => ( $legacy_w && ! empty( $legacy_w['isTheme'] ) ) ? __( 'Theme Widget', 'prothom-alo' ) : __( 'Widget', 'prothom-alo' ),
					'thumbnail'  => '',
					'pinned'     => ! empty( $item['pinned'] ),
					'devices'    => sanitize_collection_item_devices( array_key_exists( 'devices', $item ) ? $item['devices'] : null ),
					'content'    => isset( $item['content'] ) ? (string) $item['content'] : '',
					'instance'   => isset( $item['instance'] ) && is_array( $item['instance'] ) ? $item['instance'] : array(),
				);
				if ( $slot_num > 0 ) {
					$w_entry['slot'] = $slot_num;
				}
				$enriched[] = $w_entry;
				continue;
			}

			$post_obj = get_post( $item['id'] );
			if ( ! ( $post_obj instanceof WP_Post ) || 'trash' === $post_obj->post_status ) {
				continue;
			}

			$local_data         = isset( $item['override'] ) && is_array( $item['override'] ) ? $item['override'] : array();
			$bound_ver          = array_key_exists( 'global_version', $item ) ? (int) $item['global_version'] : null;
			$other_cnt          = isset( $usage_counts[ (int) $post_obj->ID ] ) ? $usage_counts[ (int) $post_obj->ID ] : 0;
			$summary            = format_collection_post_summary( $post_obj, $local_data, $bound_ver, $other_cnt );
			$summary['pinned']  = ! empty( $item['pinned'] );
			$summary['devices'] = sanitize_collection_item_devices( array_key_exists( 'devices', $item ) ? $item['devices'] : null );
			if ( $slot_num > 0 ) {
				$summary['slot'] = $slot_num;
			}
			$enriched[] = $summary;
		}

		return $enriched;
	}
}

if ( ! function_exists( 'get_manual_saved_collection_items' ) ) {
	/**
	 * Retrieve enriched manually curated collection items stored in _theme_collection_items.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return array<int, array<string, mixed>>
	 */
	function get_manual_saved_collection_items( $collection_id ) {
		$raw_meta = get_post_meta( $collection_id, '_theme_collection_items', true );
		$items    = sanitize_collection_items_payload( $raw_meta, $collection_id, false );
		return enrich_sanitized_collection_items( $items, $collection_id );
	}
}

if ( ! function_exists( 'get_saved_collection_items' ) ) {
	/**
	 * Retrieve collection items cleanly across Manual and Auto (with positioned Manual overrides) modes.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return array<int, array<string, mixed>>
	 */
	function get_saved_collection_items( $collection_id ) {
		if ( function_exists( 'get_collection_source_mode' ) && 'auto' === get_collection_source_mode( $collection_id ) && function_exists( 'get_resolved_auto_collection_items' ) ) {
			return get_resolved_auto_collection_items( $collection_id );
		}

		return get_manual_saved_collection_items( $collection_id );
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
		$display_title  = (string) get_post_meta( $collection_id, '_theme_collection_display_title', true );
		$selected_items = get_manual_saved_collection_items( $collection_id );
		$source_mode    = function_exists( 'get_collection_source_mode' ) ? get_collection_source_mode( $collection_id ) : 'manual';
		$auto_rules     = function_exists( 'get_collection_auto_rules' ) ? get_collection_auto_rules( $collection_id ) : array();
		$rule_labels    = function_exists( 'get_collection_auto_rule_labels' ) ? get_collection_auto_rule_labels( $auto_rules ) : array();
		$auto_preview   = ( 'auto' === $source_mode && function_exists( 'get_resolved_auto_collection_items' ) )
			? get_resolved_auto_collection_items( $collection_id, $auto_rules )
			: array();

		$stored_value = array_map(
			function ( $item ) {
				$item_devices = sanitize_collection_item_devices( array_key_exists( 'devices', $item ) ? $item['devices'] : null );
				$slot_num     = isset( $item['slot'] ) && absint( $item['slot'] ) > 0 ? absint( $item['slot'] ) : 0;

				if ( 'sidebar' === $item['type'] ) {
					$out = array(
						'type'       => 'sidebar',
						'sidebar_id' => $item['sidebarId'],
						'pinned'     => ! empty( $item['pinned'] ),
						'devices'    => $item_devices,
					);
					if ( $slot_num > 0 ) {
						$out['slot'] = $slot_num;
					}
					return $out;
				}

				if ( 'widget' === $item['type'] ) {
					$widget_payload = array(
						'type'        => 'widget',
						'widget_id'   => $item['widgetId'],
						'instance_id' => $item['instanceId'],
						'pinned'      => ! empty( $item['pinned'] ),
						'devices'     => $item_devices,
					);
					if ( $slot_num > 0 ) {
						$widget_payload['slot'] = $slot_num;
					}
					if ( ! empty( $item['content'] ) ) {
						$widget_payload['content'] = (string) $item['content'];
					}
					if ( ! empty( $item['label'] ) ) {
						$widget_payload['label'] = (string) $item['label'];
					}
					if ( ! empty( $item['legacyId'] ) ) {
						$widget_payload['legacy_id'] = (string) $item['legacyId'];
					}
					if ( ! empty( $item['instance'] ) && is_array( $item['instance'] ) ) {
						$widget_payload['instance'] = $item['instance'];
					}
					return $widget_payload;
				}

				if ( 'collection' === $item['type'] ) {
					$out = array(
						'type'    => 'collection',
						'id'      => (int) $item['id'],
						'pinned'  => ! empty( $item['pinned'] ),
						'devices' => $item_devices,
					);
					if ( $slot_num > 0 ) {
						$out['slot'] = $slot_num;
					}
					return $out;
				}

				$entry = array(
					'type'           => 'post',
					'id'             => (int) $item['id'],
					'pinned'         => ! empty( $item['pinned'] ),
					'devices'        => $item_devices,
					'global_version' => isset( $item['globalVersion'] ) ? (int) $item['globalVersion'] : 0,
				);
				if ( $slot_num > 0 ) {
					$entry['slot'] = $slot_num;
				}
				if ( ! empty( $item['localOverride'] ) ) {
					$local = $item['localOverride'];
					if ( '' !== $local['title'] || $local['imageId'] > 0 || '' !== $local['excerpt'] ) {
						$entry['override'] = array(
							'title'    => $local['title'],
							'image_id' => (int) $local['imageId'],
							'excerpt'  => $local['excerpt'],
						);
					}
				}
				return $entry;
			},
			$selected_items
		);

		$config = array(
			'collectionId'       => $collection_id,
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'nonce'              => wp_create_nonce( 'theme_collection_editor_nonce' ),
			'canManageSidebars'  => current_user_can( 'edit_theme_options' ),
			'widgetsUrl'         => admin_url( 'widgets.php' ),
			'mode'               => $source_mode,
			'autoRules'          => $auto_rules,
			'autoRuleLabels'     => $rule_labels,
			'initialAutoPreview' => $auto_preview,
			'initialQuery'       => query_collection_source_items( 'post', '', 1, 12, $collection_id ),
			'selected'           => $selected_items,
		);
		?>
		<div class="collection-curator-wrap">
			<?php wp_nonce_field( 'save_collection_items_action', 'theme_collection_curator_nonce' ); ?>
			<div class="collection-display-title-row">
				<label for="collection-display-title-input" class="collection-display-title-label">
					<?php esc_html_e( 'Display / Tab Label (Optional)', 'prothom-alo' ); ?>
				</label>
				<input
					type="text"
					id="collection-display-title-input"
					name="theme_collection_display_title"
					class="regular-text collection-display-title-input"
					value="<?php echo esc_attr( $display_title ); ?>"
					placeholder="<?php esc_attr_e( 'Optional frontend or tab title (e.g. পঠিত)', 'prothom-alo' ); ?>"
				>
				<span class="collection-display-title-hint">
					<?php esc_html_e( 'Used as the tab label when this collection is nested inside a Tabbed Collection.', 'prothom-alo' ); ?>
				</span>
			</div>
			<input
				type="hidden"
				id="collection-mode-input"
				name="theme_collection_source_mode"
				value="<?php echo esc_attr( $source_mode ); ?>"
			>
			<textarea
				id="collection-auto-rules-input"
				name="theme_collection_auto_rules"
				class="collection-items-state-field"
				aria-hidden="true"
				tabindex="-1"
			><?php echo esc_textarea( wp_json_encode( $auto_rules ) ); ?></textarea>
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
	 * Persist source mode, auto query rules, ordered manual items, and post overrides when saved.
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

		if ( isset( $_POST['theme_collection_display_title'] ) ) {
			$display_title = sanitize_text_field( wp_unslash( $_POST['theme_collection_display_title'] ) );
			update_post_meta( $post_id, '_theme_collection_display_title', $display_title );
		}

		if ( isset( $_POST['theme_collection_source_mode'] ) && function_exists( 'sanitize_collection_source_mode' ) ) {
			$mode = sanitize_collection_source_mode( wp_unslash( $_POST['theme_collection_source_mode'] ) );
			update_post_meta( $post_id, '_theme_collection_source_mode', $mode );
		}

		if ( isset( $_POST['theme_collection_auto_rules'] ) && function_exists( 'sanitize_collection_auto_rules' ) ) {
			$rules = sanitize_collection_auto_rules( $_POST['theme_collection_auto_rules'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			update_post_meta( $post_id, '_theme_collection_auto_rules', $rules );
		}

		if ( isset( $_POST['theme_collection_items'] ) ) {
			$sanitized = sanitize_collection_items_payload( $_POST['theme_collection_items'], (int) $post_id, true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			update_post_meta( $post_id, '_theme_collection_items', wp_slash( $sanitized ) );
		}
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
	 * Enqueue the WordPress Media Library and vanilla JS curator script on Collection edit screens.
	 */
	function enqueue_collection_curator_script() {
		if ( ! function_exists( 'is_collection_editor_screen' ) || ! is_collection_editor_screen() ) {
			return;
		}

		wp_enqueue_media();

		$auto_js_rel = '/assets/js/collection-auto-panel.js';
		$auto_js_abs = get_template_directory() . $auto_js_rel;
		$script_deps = array();
		if ( file_exists( $auto_js_abs ) ) {
			wp_enqueue_script(
				'theme-collection-auto-panel',
				get_template_directory_uri() . $auto_js_rel,
				array(),
				(string) filemtime( $auto_js_abs ),
				true
			);
			$script_deps[] = 'theme-collection-auto-panel';
		}

		$rel_path = '/assets/js/collection-editor.js';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_script(
			'theme-collection-curator',
			get_template_directory_uri() . $rel_path,
			$script_deps,
			(string) filemtime( $abs_path ),
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_collection_curator_script' );
