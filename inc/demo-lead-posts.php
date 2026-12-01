<?php
/**
 * Bundled Prothom Alo Lead Section posts manifest and authenticated batch importer.
 */

if ( ! function_exists( 'load_demo_posts_manifest' ) ) {
	/**
	 * Load an ordered list of Prothom Alo story specs from a bundled JSON file.
	 *
	 * @param string $relative_path Theme-relative JSON manifest path.
	 * @return array<int, array<string, mixed>>
	 */
	function load_demo_posts_manifest( $relative_path ) {
		$path = get_template_directory() . $relative_path;
		if ( ! file_exists( $path ) ) {
			return array();
		}

		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$decoded,
				static function ( $item ) {
					return is_array( $item ) && ! empty( $item['title'] );
				}
			)
		);
	}
}

if ( ! function_exists( 'get_demo_lead_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Lead section story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_lead_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-lead-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_video_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home Video story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_video_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-video-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_world_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home World story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_world_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-world-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_entertainment_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home Entertainment story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_entertainment_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-entertainment-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_lifestyle_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home Lifestyle story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_lifestyle_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-lifestyle-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_video_2_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home Video 2 story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_video_2_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-video-2-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_sports_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Home Sports story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_sports_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-sports-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_header_right_posts_manifest' ) ) {
	/**
	 * Load the ordered list of Prothom Alo Header Right story specs from bundled JSON.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	function get_demo_header_right_posts_manifest() {
		return load_demo_posts_manifest( '/assets/data/demo-header-right-posts.json' );
	}
}

if ( ! function_exists( 'get_demo_collection_dataset_config' ) ) {
	/**
	 * Resolve manifest path and default Collection metadata for a demo dataset key.
	 *
	 * @param string $dataset Dataset key ('header-right', 'lead', 'video', 'video-2', 'world', 'entertainment', 'lifestyle', or 'sports').
	 * @return array{manifest_path:string,default_title:string,default_slug:string}
	 */
	function get_demo_collection_dataset_config( $dataset ) {
		$configs = array(
			'header-right'  => array(
				'manifest_path' => '/assets/data/demo-header-right-posts.json',
				'default_title' => 'Header Pinned',
				'default_slug'  => 'header-pinned',
			),
			'lead'          => array(
				'manifest_path' => '/assets/data/demo-lead-posts.json',
				'default_title' => 'Home Lead',
				'default_slug'  => 'home-lead',
			),
			'video'         => array(
				'manifest_path' => '/assets/data/demo-video-posts.json',
				'default_title' => 'Home Video',
				'default_slug'  => 'home-video',
			),
			'video-2'       => array(
				'manifest_path' => '/assets/data/demo-video-2-posts.json',
				'default_title' => 'Home Video 2',
				'default_slug'  => 'home-video-2',
			),
			'world'         => array(
				'manifest_path' => '/assets/data/demo-world-posts.json',
				'default_title' => 'Home World',
				'default_slug'  => 'home-world',
			),
			'entertainment' => array(
				'manifest_path' => '/assets/data/demo-entertainment-posts.json',
				'default_title' => 'Home Entertainment',
				'default_slug'  => 'home-entertainment',
			),
			'lifestyle'     => array(
				'manifest_path' => '/assets/data/demo-lifestyle-posts.json',
				'default_title' => 'Home Lifestyle',
				'default_slug'  => 'home-lifestyle',
			),
			'sports'        => array(
				'manifest_path' => '/assets/data/demo-sports-posts.json',
				'default_title' => 'Home Sports',
				'default_slug'  => 'home-sports',
			),
		);

		$key = sanitize_key( (string) $dataset );
		return isset( $configs[ $key ] ) ? $configs[ $key ] : $configs['lead'];
	}
}

if ( ! function_exists( 'find_existing_demo_post_by_slug_or_title' ) ) {
	/**
	 * Find an existing post created for a Lead story slug or exact headline match.
	 *
	 * @param string $slug  External story slug.
	 * @param string $title Story headline.
	 * @return int Existing post ID or 0.
	 */
	function find_existing_demo_post_by_slug_or_title( $slug, $title ) {
		$slug = sanitize_text_field( (string) $slug );
		if ( '' !== $slug ) {
			$matched_by_meta = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_theme_source_story_slug',
					'meta_value'     => $slug,
				)
			);
			if ( ! empty( $matched_by_meta ) ) {
				return (int) $matched_by_meta[0];
			}
		}

		$normalized_target = trim( wp_strip_all_tags( (string) $title ) );
		if ( '' === $normalized_target ) {
			return 0;
		}

		$candidates = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 50,
				's'              => $normalized_target,
				'no_found_rows'  => true,
			)
		);

		foreach ( $candidates as $candidate ) {
			if ( $candidate instanceof WP_Post && trim( wp_strip_all_tags( (string) $candidate->post_title ) ) === $normalized_target ) {
				return (int) $candidate->ID;
			}
		}

		return 0;
	}
}

if ( ! function_exists( 'resolve_or_create_demo_post_author' ) ) {
	/**
	 * Find or create a WordPress user account matching a Bengali author byline.
	 *
	 * @param string $author_name Author display name.
	 * @return int WordPress user ID.
	 */
	function resolve_or_create_demo_post_author( $author_name ) {
		$author_name = trim( sanitize_text_field( (string) $author_name ) );
		if ( '' === $author_name ) {
			return get_current_user_id();
		}

		$users_by_meta = get_users(
			array(
				'meta_key'   => '_theme_author_display_key',
				'meta_value' => $author_name,
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		if ( ! empty( $users_by_meta ) ) {
			return (int) $users_by_meta[0];
		}

		$all_authors = get_users(
			array(
				'fields' => array( 'ID', 'display_name' ),
				'number' => 100,
			)
		);
		foreach ( $all_authors as $user_obj ) {
			if ( isset( $user_obj->display_name ) && trim( (string) $user_obj->display_name ) === $author_name ) {
				return (int) $user_obj->ID;
			}
		}

		$user_login = 'author_' . substr( md5( $author_name ), 0, 10 );
		$existing   = get_user_by( 'login', $user_login );
		if ( $existing && isset( $existing->ID ) ) {
			update_user_meta( (int) $existing->ID, '_theme_author_display_key', $author_name );
			return (int) $existing->ID;
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $user_login,
				'user_pass'    => wp_generate_password( 24, true, true ),
				'user_email'   => $user_login . '@example.invalid',
				'display_name' => $author_name,
				'nickname'     => $author_name,
				'first_name'   => $author_name,
				'role'         => 'author',
			)
		);

		if ( is_wp_error( $user_id ) || (int) $user_id <= 0 ) {
			return get_current_user_id();
		}

		update_user_meta( (int) $user_id, '_theme_author_display_key', $author_name );
		return (int) $user_id;
	}
}

if ( ! function_exists( 'detect_downloaded_image_extension' ) ) {
	/**
	 * Determine the true image file extension from downloaded file bytes or HTTP headers.
	 *
	 * Prevents extension/MIME mismatches when CDNs serve JPEG bytes from .avif or .png paths.
	 *
	 * @param string $tmp_file     Temporary local file path.
	 * @param string $content_type HTTP Content-Type header value.
	 * @param string $source_url   Original source URL.
	 * @return string Safe file extension without dot.
	 */
	function detect_downloaded_image_extension( $tmp_file, $content_type, $source_url ) {
		$mime_to_ext = array(
			'image/jpeg' => 'jpg',
			'image/jpg'  => 'jpg',
			'image/png'  => 'png',
			'image/webp' => 'webp',
			'image/gif'  => 'gif',
		);

		$detected_mime = '';
		if ( function_exists( 'wp_get_image_mime' ) && file_exists( $tmp_file ) ) {
			$detected_mime = strtolower( (string) wp_get_image_mime( $tmp_file ) );
		}

		if ( '' === $detected_mime && '' !== $content_type ) {
			$parts         = explode( ';', strtolower( (string) $content_type ) );
			$detected_mime = trim( $parts[0] );
		}

		if ( isset( $mime_to_ext[ $detected_mime ] ) ) {
			return $mime_to_ext[ $detected_mime ];
		}

		$url_path = (string) wp_parse_url( $source_url, PHP_URL_PATH );
		$raw_ext  = strtolower( pathinfo( $url_path, PATHINFO_EXTENSION ) );
		if ( in_array( $raw_ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), true ) ) {
			return 'jpeg' === $raw_ext ? 'jpg' : $raw_ext;
		}

		return 'jpg';
	}
}

if ( ! function_exists( 'sideload_demo_lead_image' ) ) {
	/**
	 * Download a full-sized remote image cleanly into WordPress Media Library with Caption and Source metadata.
	 *
	 * @param string $image_url Full-sized remote image URL (without query parameters).
	 * @param string $title     Attachment title.
	 * @param string $caption   Attachment caption (stored as attachment excerpt).
	 * @param string $source    Attachment source credit (stored in _theme_media_source).
	 * @return int Attachment ID or 0 on failure.
	 */
	function sideload_demo_lead_image( $image_url, $title, $caption = '', $source = '' ) {
		$image_url = esc_url_raw( strtok( (string) $image_url, '?' ) );
		$caption   = trim( sanitize_textarea_field( (string) $caption ) );
		$source    = trim( sanitize_text_field( (string) $source ) );

		if ( '' === $image_url ) {
			return 0;
		}

		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => '_theme_source_image_url',
				'meta_value'     => $image_url,
			)
		);

		if ( ! empty( $existing ) ) {
			$attachment_id = (int) $existing[0];
			wp_update_post(
				array(
					'ID'           => $attachment_id,
					'post_excerpt' => $caption,
				)
			);
			if ( '' !== $source ) {
				update_post_meta( $attachment_id, '_theme_media_source', $source );
			} else {
				delete_post_meta( $attachment_id, '_theme_media_source' );
			}
			return $attachment_id;
		}

		$response = wp_remote_get(
			$image_url,
			array(
				'timeout'    => 25,
				'user-agent' => 'Mozilla/5.0 WordPress-Theme-Importer',
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return 0;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === $body ) {
			return 0;
		}

		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$tmp_path = wp_tempnam( $image_url );
		if ( ! $tmp_path ) {
			return 0;
		}

		$bytes_written = file_put_contents( $tmp_path, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === $bytes_written ) {
			@unlink( $tmp_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return 0;
		}

		$content_type = (string) wp_remote_retrieve_header( $response, 'content-type' );
		$extension    = detect_downloaded_image_extension( $tmp_path, $content_type, $image_url );
		$url_path     = rawurldecode( (string) wp_parse_url( $image_url, PHP_URL_PATH ) );
		$base_name    = pathinfo( $url_path, PATHINFO_FILENAME );
		$base_name    = sanitize_file_name( '' !== $base_name ? $base_name : 'lead-image' );

		$file_array = array(
			'name'     => $base_name . '.' . $extension,
			'tmp_name' => $tmp_path,
		);

		$attachment_id = media_handle_sideload( $file_array, 0, $title );
		if ( is_wp_error( $attachment_id ) || (int) $attachment_id <= 0 ) {
			@unlink( $tmp_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return 0;
		}

		wp_update_post(
			array(
				'ID'           => (int) $attachment_id,
				'post_title'   => sanitize_text_field( (string) $title ),
				'post_excerpt' => $caption,
			)
		);

		if ( '' !== $source ) {
			update_post_meta( (int) $attachment_id, '_theme_media_source', $source );
		}
		update_post_meta( (int) $attachment_id, '_theme_source_image_url', $image_url );

		return (int) $attachment_id;
	}
}

if ( ! function_exists( 'resolve_demo_post_category_ids' ) ) {
	/**
	 * Match a story section slug to an existing WordPress category term ID.
	 *
	 * @param string $category_slug Candidate category slug.
	 * @return array<int, int>
	 */
	function resolve_demo_post_category_ids( $category_slug ) {
		$slug = sanitize_title( (string) $category_slug );
		if ( '' === $slug ) {
			return array();
		}

		$term = get_term_by( 'slug', $slug, 'category' );
		if ( $term && ! is_wp_error( $term ) && isset( $term->term_id ) ) {
			return array( (int) $term->term_id );
		}

		return array();
	}
}

if ( ! function_exists( 'import_single_demo_lead_post' ) ) {
	/**
	 * Create or update a single WordPress post from a Prothom Alo Lead story specification.
	 *
	 * @param array<string, mixed> $spec Story specification record.
	 * @return array{post_id:int,image_id:int,title:string,status:string}
	 */
	function import_single_demo_lead_post( $spec ) {
		$slug        = isset( $spec['slug'] ) ? sanitize_text_field( (string) $spec['slug'] ) : '';
		$title       = isset( $spec['title'] ) ? sanitize_text_field( (string) $spec['title'] ) : '';
		$shoulder    = isset( $spec['shoulder'] ) ? sanitize_text_field( (string) $spec['shoulder'] ) : '';
		$excerpt     = isset( $spec['excerpt'] ) ? sanitize_textarea_field( (string) $spec['excerpt'] ) : '';
		$author_name = isset( $spec['author'] ) ? sanitize_text_field( (string) $spec['author'] ) : '';
		$image_url   = isset( $spec['image_url'] ) ? (string) $spec['image_url'] : '';
		$caption     = isset( $spec['image_caption'] ) ? (string) $spec['image_caption'] : '';
		$source      = isset( $spec['image_source'] ) ? (string) $spec['image_source'] : '';
		$template    = isset( $spec['template'] ) ? sanitize_key( (string) $spec['template'] ) : '';
		$cat_slug    = isset( $spec['category_slug'] ) ? (string) $spec['category_slug'] : '';
		$pub_gmt     = isset( $spec['published_at_gmt'] ) ? sanitize_text_field( (string) $spec['published_at_gmt'] ) : '';

		if ( '' === $title ) {
			return array(
				'post_id'  => 0,
				'image_id' => 0,
				'title'    => '',
				'status'   => 'skipped',
			);
		}

		$existing_id  = find_existing_demo_post_by_slug_or_title( $slug, $title );
		$author_id    = get_current_user_id();
		$image_id     = sideload_demo_lead_image( $image_url, $title, $caption, $source );
		$category_ids = resolve_demo_post_category_ids( $cat_slug );

		$paragraphs = array();
		if ( ! empty( $spec['paragraphs'] ) && is_array( $spec['paragraphs'] ) ) {
			foreach ( $spec['paragraphs'] as $raw_paragraph ) {
				$clean_paragraph = trim( sanitize_textarea_field( (string) $raw_paragraph ) );
				if ( '' !== $clean_paragraph ) {
					$paragraphs[] = "<!-- wp:paragraph -->\n<p>" . esc_html( $clean_paragraph ) . "</p>\n<!-- /wp:paragraph -->";
				}
			}
		}

		if ( ! empty( $paragraphs ) ) {
			$post_content = implode( "\n\n", $paragraphs );
		} else {
			$body_text    = '' !== trim( $excerpt ) ? $excerpt : $title;
			$post_content = "<!-- wp:paragraph -->\n<p>" . esc_html( $body_text ) . "</p>\n<!-- /wp:paragraph -->";
		}

		$post_args = array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_excerpt' => $excerpt,
			'post_content' => $post_content,
			'post_author'  => $author_id,
		);

		if ( '' !== $pub_gmt && function_exists( 'get_date_from_gmt' ) ) {
			$post_args['post_date_gmt'] = $pub_gmt;
			$post_args['post_date']     = get_date_from_gmt( $pub_gmt );
			$post_args['edit_date']     = true;
		}

		if ( ! empty( $category_ids ) ) {
			$post_args['post_category'] = $category_ids;
		}

		$status = 'created';
		if ( $existing_id > 0 ) {
			$post_args['ID'] = $existing_id;
			$result_id       = wp_update_post( $post_args, true );
			$status          = 'updated';
		} else {
			$result_id = wp_insert_post( $post_args, true );
		}

		if ( is_wp_error( $result_id ) || (int) $result_id <= 0 ) {
			return array(
				'post_id'  => 0,
				'image_id' => $image_id,
				'title'    => $title,
				'status'   => 'failed',
			);
		}

		$post_id = (int) $result_id;
		if ( '' !== $slug ) {
			update_post_meta( $post_id, '_theme_source_story_slug', $slug );
		}

		if ( '' !== $shoulder ) {
			update_post_meta( $post_id, 'theme_story_kicker', $shoulder );
		} else {
			delete_post_meta( $post_id, 'theme_story_kicker' );
		}

		if ( '' !== $author_name ) {
			update_post_meta( $post_id, 'theme_byline_mode', 'plain' );
			update_post_meta( $post_id, 'theme_byline_text', $author_name );
		}

		if ( $image_id > 0 ) {
			set_post_thumbnail( $post_id, $image_id );
		}

		if ( in_array( $template, array( 'video', 'photo' ), true ) ) {
			update_post_meta( $post_id, '_wp_page_template', $template );
		} else {
			delete_post_meta( $post_id, '_wp_page_template' );
		}

		return array(
			'post_id'  => $post_id,
			'image_id' => $image_id,
			'title'    => $title,
			'status'   => $status,
		);
	}
}

if ( ! function_exists( 'sync_demo_lead_collection' ) ) {
	/**
	 * Populate or update the target Collection with imported story post IDs in display order.
	 *
	 * @param array<int, int> $post_ids             Ordered WordPress post IDs.
	 * @param int             $target_collection_id Optional existing collection ID; creates fallback collection when 0.
	 * @param string          $default_title        Default collection title when creating.
	 * @param string          $default_slug         Default collection slug when creating/matching.
	 * @return array{collection_id:int,collection_title:string,count:int}
	 */
	function sync_demo_lead_collection( $post_ids, $target_collection_id = 0, $default_title = 'Home Lead', $default_slug = 'home-lead' ) {
		$clean_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $post_ids ) ) ) );
		$target_id = absint( $target_collection_id );

		if ( $target_id > 0 && 'collection' !== get_post_type( $target_id ) ) {
			$target_id = 0;
		}

		if ( $target_id <= 0 ) {
			$existing = get_posts(
				array(
					'post_type'      => 'collection',
					'name'           => sanitize_title( (string) $default_slug ),
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			if ( ! empty( $existing ) ) {
				$target_id = (int) $existing[0];
			} else {
				$created_id = wp_insert_post(
					array(
						'post_type'    => 'collection',
						'post_title'   => sanitize_text_field( (string) $default_title ),
						'post_name'    => sanitize_title( (string) $default_slug ),
						'post_status'  => 'publish',
						'post_content' => '',
					),
					true
				);
				if ( ! is_wp_error( $created_id ) && $created_id > 0 ) {
					$target_id = (int) $created_id;
				}
			}
		}

		if ( $target_id <= 0 ) {
			return array(
				'collection_id'    => 0,
				'collection_title' => '',
				'count'            => 0,
			);
		}

		$existing_items = get_post_meta( $target_id, '_theme_collection_items', true );
		$preserved_ads  = array();
		if ( is_array( $existing_items ) ) {
			foreach ( $existing_items as $pos => $item ) {
				if ( is_array( $item ) && isset( $item['type'] ) && in_array( $item['type'], array( 'widget', 'sidebar' ), true ) ) {
					$preserved_ads[] = array(
						'position' => (int) $pos,
						'item'     => $item,
					);
				}
			}
		}

		$new_items = array();
		foreach ( $clean_ids as $pid ) {
			$new_items[] = array(
				'type'           => 'post',
				'id'             => $pid,
				'pinned'         => false,
				'global_version' => 0,
			);
		}

		foreach ( $preserved_ads as $ad_entry ) {
			$insert_at = min( count( $new_items ), max( 0, $ad_entry['position'] ) );
			array_splice( $new_items, $insert_at, 0, array( $ad_entry['item'] ) );
		}

		update_post_meta( $target_id, '_theme_collection_items', wp_slash( $new_items ) );

		return array(
			'collection_id'    => $target_id,
			'collection_title' => (string) get_the_title( $target_id ),
			'count'            => count( $clean_ids ),
		);
	}
}

if ( ! function_exists( 'handle_import_demo_lead_post_ajax' ) ) {
	/**
	 * Handle authenticated AJAX import of one Prothom Alo Lead section post by manifest index.
	 */
	function handle_import_demo_lead_post_ajax() {
		check_ajax_referer( 'theme_import_lead_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$raw_index = isset( $_POST['index'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['index'] ) ) ) : '';
		if ( '' === $raw_index || ! ctype_digit( $raw_index ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid story index.', 'prothom-alo' ) ), 400 );
		}

		$dataset        = isset( $_POST['dataset'] ) ? sanitize_key( wp_unslash( $_POST['dataset'] ) ) : 'lead';
		$index          = (int) $raw_index;
		$dataset_config = get_demo_collection_dataset_config( $dataset );
		$manifest       = load_demo_posts_manifest( $dataset_config['manifest_path'] );
		if ( ! isset( $manifest[ $index ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid story index.', 'prothom-alo' ) ), 400 );
		}

		$result = import_single_demo_lead_post( $manifest[ $index ] );
		if ( empty( $result['post_id'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to import story.', 'prothom-alo' ) ), 500 );
		}

		wp_send_json_success( $result );
	}
}
add_action( 'wp_ajax_import_demo_lead_post', 'handle_import_demo_lead_post_ajax' );

if ( ! function_exists( 'handle_sync_demo_lead_collection_ajax' ) ) {
	/**
	 * Handle authenticated AJAX synchronization of imported post IDs into a target Collection.
	 */
	function handle_sync_demo_lead_collection_ajax() {
		check_ajax_referer( 'theme_import_lead_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$raw_ids        = isset( $_POST['post_ids'] ) && is_array( $_POST['post_ids'] ) ? wp_unslash( $_POST['post_ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$collection_id  = isset( $_POST['collection_id'] ) ? absint( wp_unslash( $_POST['collection_id'] ) ) : 0;
		$dataset        = isset( $_POST['dataset'] ) ? sanitize_key( wp_unslash( $_POST['dataset'] ) ) : 'lead';
		$dataset_config = get_demo_collection_dataset_config( $dataset );

		$sync_result = sync_demo_lead_collection(
			array_map( 'absint', $raw_ids ),
			$collection_id,
			$dataset_config['default_title'],
			$dataset_config['default_slug']
		);

		if ( 'header-right' === $dataset && ! empty( $sync_result['collection_id'] ) && function_exists( 'ensure_header_right_collection_widget' ) ) {
			ensure_header_right_collection_widget( (int) $sync_result['collection_id'] );
		}

		wp_send_json_success( $sync_result );
	}
}
add_action( 'wp_ajax_sync_demo_lead_collection', 'handle_sync_demo_lead_collection_ajax' );

if ( ! function_exists( 'ensure_header_right_collection_widget' ) ) {
	/**
	 * Ensure the Header Right widget area renders the target Collection as Variant A when currently empty.
	 *
	 * @param int $collection_id Target Collection post ID.
	 */
	function ensure_header_right_collection_widget( $collection_id ) {
		$collection_id = absint( $collection_id );
		if ( $collection_id <= 0 ) {
			return;
		}

		$sidebars = wp_get_sidebars_widgets();
		if ( is_array( $sidebars ) && ! empty( $sidebars['header-right'] ) ) {
			return;
		}

		$widget_blocks = get_option( 'widget_block', array() );
		if ( ! is_array( $widget_blocks ) ) {
			$widget_blocks = array();
		}

		$next_index = 2;
		foreach ( array_keys( $widget_blocks ) as $key ) {
			if ( is_int( $key ) && $key >= $next_index ) {
				$next_index = $key + 1;
			}
		}

		$widget_blocks[ $next_index ] = array(
			'content' => sprintf(
				'<!-- wp:theme/collection-display {"collectionId":%d,"variant":"variant-a"} /-->',
				$collection_id
			),
		);
		$widget_blocks['_multiwidget'] = 1;
		update_option( 'widget_block', $widget_blocks );

		if ( ! is_array( $sidebars ) ) {
			$sidebars = array();
		}
		$sidebars['header-right'] = array( 'block-' . $next_index );
		wp_set_sidebars_widgets( $sidebars );
	}
}

if ( ! function_exists( 'enqueue_demo_setup_assets' ) ) {
	/**
	 * Enqueue the batched Prothom Alo Lead & Video section importer script on Appearance -> Demo Setup.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	function enqueue_demo_setup_assets( $hook_suffix ) {
		if ( 'appearance_page_theme-demo-setup' !== $hook_suffix ) {
			return;
		}

		$rel_path = '/assets/js/demo-setup.js';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_script(
			'theme-demo-setup',
			get_template_directory_uri() . $rel_path,
			array(),
			(string) filemtime( $abs_path ),
			true
		);

		$header_right_manifest  = get_demo_header_right_posts_manifest();
		$lead_manifest          = get_demo_lead_posts_manifest();
		$video_manifest         = get_demo_video_posts_manifest();
		$world_manifest         = get_demo_world_posts_manifest();
		$entertainment_manifest = get_demo_entertainment_posts_manifest();
		$lifestyle_manifest     = get_demo_lifestyle_posts_manifest();
		$video_2_manifest       = get_demo_video_2_posts_manifest();
		$sports_manifest        = get_demo_sports_posts_manifest();
		$extract_titles         = static function ( $item ) {
			return isset( $item['title'] ) ? (string) $item['title'] : '';
		};

		wp_localize_script(
			'theme-demo-setup',
			'themeDemoLeadConfig',
			array(
				'ajaxUrl'             => admin_url( 'admin-ajax.php' ),
				'nonce'               => wp_create_nonce( 'theme_import_lead_nonce' ),
				'headerRightCount'    => count( $header_right_manifest ),
				'headerRightTitles'   => array_map( $extract_titles, $header_right_manifest ),
				'count'               => count( $lead_manifest ),
				'titles'              => array_map( $extract_titles, $lead_manifest ),
				'videoCount'          => count( $video_manifest ),
				'videoTitles'         => array_map( $extract_titles, $video_manifest ),
				'worldCount'          => count( $world_manifest ),
				'worldTitles'         => array_map( $extract_titles, $world_manifest ),
				'entertainmentCount'  => count( $entertainment_manifest ),
				'entertainmentTitles' => array_map( $extract_titles, $entertainment_manifest ),
				'lifestyleCount'      => count( $lifestyle_manifest ),
				'lifestyleTitles'     => array_map( $extract_titles, $lifestyle_manifest ),
				'video2Count'         => count( $video_2_manifest ),
				'video2Titles'        => array_map( $extract_titles, $video_2_manifest ),
				'sportsCount'         => count( $sports_manifest ),
				'sportsTitles'        => array_map( $extract_titles, $sports_manifest ),
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_demo_setup_assets' );
