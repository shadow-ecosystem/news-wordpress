<?php
/**
 * Custom post byline resolution, Guest Author CPT, shared /author/[slug] routing,
 * and backend writer audit tracking.
 */

if ( ! function_exists( 'register_guest_author_post_type' ) ) {
	/**
	 * Register Guest Author custom post type under Users menu with shared /author/[slug] routing.
	 */
	function register_guest_author_post_type() {
		$labels = array(
			'name'               => _x( 'Guest Authors', 'Post type general name', 'prothom-alo' ),
			'singular_name'      => _x( 'Guest Author', 'Post type singular name', 'prothom-alo' ),
			'menu_name'          => _x( 'Guest Authors', 'Admin Menu text', 'prothom-alo' ),
			'add_new'            => __( 'Add New', 'prothom-alo' ),
			'add_new_item'       => __( 'Add New Guest Author', 'prothom-alo' ),
			'new_item'           => __( 'New Guest Author', 'prothom-alo' ),
			'edit_item'          => __( 'Edit Guest Author', 'prothom-alo' ),
			'view_item'          => __( 'View Author Profile', 'prothom-alo' ),
			'all_items'          => __( 'Guest Authors', 'prothom-alo' ),
			'search_items'       => __( 'Search Guest Authors', 'prothom-alo' ),
			'not_found'          => __( 'No guest authors found.', 'prothom-alo' ),
			'not_found_in_trash' => __( 'No guest authors found in Trash.', 'prothom-alo' ),
		);

		register_post_type(
			'guest_author',
			array(
				'labels'              => $labels,
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => false,
				'show_ui'             => true,
				'show_in_menu'        => 'users.php',
				'show_in_admin_bar'   => false,
				'show_in_rest'        => true,
				'query_var'           => false,
				'rewrite'             => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'has_archive'         => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'thumbnail' ),
			)
		);

		$rewrite_version = 'author-profiles-1';
		if ( get_option( 'theme_author_rewrite_version' ) !== $rewrite_version ) {
			flush_rewrite_rules( false );
			update_option( 'theme_author_rewrite_version', $rewrite_version );
		}
	}
}
add_action( 'init', 'register_guest_author_post_type' );

if ( ! function_exists( 'register_byline_meta_fields' ) ) {
	/**
	 * Register structured post byline meta and author profile designation meta.
	 */
	function register_byline_meta_fields() {
		register_post_meta(
			'post',
			'theme_byline_ref',
			array(
				'type'              => 'string',
				'description'       => __( 'Internal author reference (user:<id> or guest:<id>).', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_byline_author_ref',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'post',
			'theme_byline_mode',
			array(
				'type'              => 'string',
				'description'       => __( 'Byline display mode (linked, designation_only, or plain).', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_byline_display_mode',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'post',
			'theme_byline_text',
			array(
				'type'              => 'string',
				'description'       => __( 'Plain writer text or masked designation label.', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'guest_author',
			'_theme_author_designation',
			array(
				'type'              => 'string',
				'description'       => __( 'Default designation displayed on author profiles and masked reports.', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'register_byline_meta_fields' );

if ( ! function_exists( 'sanitize_byline_author_ref' ) ) {
	/**
	 * Validate canonical author reference strings ('user:<id>' or 'guest:<id>').
	 *
	 * @param mixed $raw Raw reference value.
	 * @return string
	 */
	function sanitize_byline_author_ref( $raw ) {
		$value = trim( sanitize_text_field( (string) $raw ) );
		if ( preg_match( '/^(user|guest):([1-9][0-9]*)$/', $value, $matches ) ) {
			return $matches[1] . ':' . absint( $matches[2] );
		}

		return '';
	}
}

if ( ! function_exists( 'sanitize_byline_display_mode' ) ) {
	/**
	 * Validate public byline display modes.
	 *
	 * @param mixed $raw Raw display mode value.
	 * @return string
	 */
	function sanitize_byline_display_mode( $raw ) {
		$mode    = sanitize_key( (string) $raw );
		$allowed = array( '', 'linked', 'designation_only', 'plain' );
		return in_array( $mode, $allowed, true ) ? $mode : '';
	}
}

if ( ! function_exists( 'prevent_guest_author_slug_collision' ) ) {
	/**
	 * Prevent Guest Author slugs from colliding with existing WordPress user_nicename slugs on /author/[slug].
	 *
	 * @param string $slug          Desired post slug.
	 * @param int    $post_id       Post ID.
	 * @param string $post_status   Post status.
	 * @param string $post_type     Post type.
	 * @param int    $post_parent   Post parent ID.
	 * @param string $original_slug Unsanitized original slug.
	 * @return string
	 */
	function prevent_guest_author_slug_collision( $slug, $post_id, $post_status, $post_type, $post_parent, $original_slug ) {
		if ( 'guest_author' !== $post_type || '' === $slug ) {
			return $slug;
		}

		if ( ! get_user_by( 'slug', $slug ) ) {
			return $slug;
		}

		$candidate = $slug . '-guest';
		$suffix    = 2;
		while ( true ) {
			if ( ! get_user_by( 'slug', $candidate ) ) {
				$existing = get_page_by_path( $candidate, OBJECT, 'guest_author' );
				if ( ! ( $existing instanceof WP_Post ) || (int) $existing->ID === (int) $post_id ) {
					break;
				}
			}
			$candidate = $slug . '-guest-' . $suffix;
			++$suffix;
		}

		return $candidate;
	}
}
add_filter( 'wp_unique_post_slug', 'prevent_guest_author_slug_collision', 10, 6 );

if ( ! function_exists( 'filter_guest_author_permalink' ) ) {
	/**
	 * Route Guest Author permalinks cleanly through the shared /author/[slug]/ URL space.
	 *
	 * @param string  $post_link Generated permalink.
	 * @param WP_Post $post      Post object.
	 * @return string
	 */
	function filter_guest_author_permalink( $post_link, $post ) {
		if ( $post instanceof WP_Post && 'guest_author' === $post->post_type && '' !== $post->post_name ) {
			return home_url( user_trailingslashit( 'author/' . $post->post_name ) );
		}

		return $post_link;
	}
}
add_filter( 'post_type_link', 'filter_guest_author_permalink', 10, 2 );

if ( ! function_exists( 'register_author_profile_query_vars' ) ) {
	/**
	 * Register the query variable used when routing /author/[slug]/ to a Guest Author profile.
	 *
	 * @param array<int, string> $vars Existing query vars.
	 * @return array<int, string>
	 */
	function register_author_profile_query_vars( $vars ) {
		$vars[] = 'theme_guest_author_slug';
		return $vars;
	}
}
add_filter( 'query_vars', 'register_author_profile_query_vars' );

if ( ! function_exists( 'route_shared_author_profile_request' ) ) {
	/**
	 * Route /author/[slug]/ cleanly to either an existing WP_User or a published guest_author post.
	 *
	 * @param array<string, mixed> $query_vars Parsed WordPress request variables.
	 * @return array<string, mixed>
	 */
	function route_shared_author_profile_request( $query_vars ) {
		if ( is_admin() || empty( $query_vars['author_name'] ) ) {
			return $query_vars;
		}

		$slug = sanitize_title( (string) $query_vars['author_name'] );
		if ( '' === $slug ) {
			return $query_vars;
		}

		if ( get_user_by( 'slug', $slug ) ) {
			return $query_vars;
		}

		$guest = get_page_by_path( $slug, OBJECT, 'guest_author' );
		if ( $guest instanceof WP_Post && 'publish' === $guest->post_status ) {
			unset( $query_vars['author_name'] );
			$query_vars['theme_guest_author_slug'] = $slug;
			$query_vars['post_type']               = 'post';
		}

		return $query_vars;
	}
}
add_filter( 'request', 'route_shared_author_profile_request' );

if ( ! function_exists( 'get_queried_guest_author' ) ) {
	/**
	 * Return the active WP_Post for a Guest Author archive request, or null.
	 *
	 * @return WP_Post|null
	 */
	function get_queried_guest_author() {
		$slug = sanitize_title( (string) get_query_var( 'theme_guest_author_slug' ) );
		if ( '' === $slug ) {
			return null;
		}

		$guest = get_page_by_path( $slug, OBJECT, 'guest_author' );
		if ( $guest instanceof WP_Post && 'publish' === $guest->post_status ) {
			return $guest;
		}

		return null;
	}
}

if ( ! function_exists( 'filter_author_profile_main_query' ) ) {
	/**
	 * Configure public WP_Query for Guest Author /author/[slug]/ archives.
	 *
	 * @param WP_Query $query Main or secondary WP_Query instance.
	 */
	function filter_author_profile_main_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$guest_slug = sanitize_title( (string) $query->get( 'theme_guest_author_slug' ) );
		if ( '' !== $guest_slug ) {
			$guest = get_page_by_path( $guest_slug, OBJECT, 'guest_author' );
			if ( ! ( $guest instanceof WP_Post ) || 'publish' !== $guest->post_status ) {
				$query->set_404();
				return;
			}

			$query->set( 'post_type', 'post' );
			$query->set( 'post_status', 'publish' );
			$query->set(
				'meta_query',
				array(
					'relation' => 'AND',
					array(
						'key'   => 'theme_byline_ref',
						'value' => 'guest:' . (int) $guest->ID,
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => 'theme_byline_mode',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => 'theme_byline_mode',
							'value'   => array( 'designation_only', 'plain' ),
							'compare' => 'NOT IN',
						),
					),
				)
			);
			$query->is_archive = true;
			$query->is_home    = false;
			$query->is_author  = false;
		}
	}
}
add_action( 'pre_get_posts', 'filter_author_profile_main_query' );

if ( ! function_exists( 'prevent_empty_guest_author_404' ) ) {
	/**
	 * Keep published Guest Author profile pages accessible even before any posts are published for them.
	 *
	 * @param bool     $preempt Whether to short-circuit WP 404 handling.
	 * @param WP_Query $query   Main WP_Query instance.
	 * @return bool
	 */
	function prevent_empty_guest_author_404( $preempt, $query ) {
		if ( ! ( $query instanceof WP_Query ) || ! $query->is_main_query() || $query->is_paged() ) {
			return $preempt;
		}

		if ( get_queried_guest_author() instanceof WP_Post ) {
			return true;
		}

		return $preempt;
	}
}
add_filter( 'pre_handle_404', 'prevent_empty_guest_author_404', 10, 2 );

if ( ! function_exists( 'filter_wp_user_author_archive_clauses' ) ) {
	/**
	 * Include fallback posts created by the WP User and posts explicitly credited to them,
	 * while excluding masked ('designation_only'), plain-text, and reassigned posts.
	 *
	 * @param array<string, string> $clauses Query SQL clauses.
	 * @param WP_Query              $query   WP_Query instance.
	 * @return array<string, string>
	 */
	function filter_wp_user_author_archive_clauses( $clauses, $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_author() ) {
			return $clauses;
		}

		$author_obj = $query->get_queried_object();
		$author_id  = ( $author_obj instanceof WP_User ) ? (int) $author_obj->ID : absint( $query->get( 'author' ) );
		if ( $author_id <= 0 ) {
			return $clauses;
		}

		global $wpdb;

		$ref_alias  = 'theme_bref';
		$mode_alias = 'theme_bmode';

		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS {$ref_alias} ON ({$wpdb->posts}.ID = {$ref_alias}.post_id AND {$ref_alias}.meta_key = 'theme_byline_ref')";
		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS {$mode_alias} ON ({$wpdb->posts}.ID = {$mode_alias}.post_id AND {$mode_alias}.meta_key = 'theme_byline_mode')";

		$replacement = $wpdb->prepare(
			" AND (
				( {$ref_alias}.meta_value = %s AND ( {$mode_alias}.meta_value IS NULL OR {$mode_alias}.meta_value NOT IN ('designation_only', 'plain') ) )
				OR
				( {$wpdb->posts}.post_author = %d AND ( {$ref_alias}.meta_value IS NULL OR {$ref_alias}.meta_value = '' ) AND ( {$mode_alias}.meta_value IS NULL OR {$mode_alias}.meta_value NOT IN ('designation_only', 'plain') ) )
			)",
			'user:' . $author_id,
			$author_id
		);

		$pattern = '/\bAND\s*\(?\s*' . preg_quote( $wpdb->posts, '/' ) . '\.post_author\s*(?:=\s*' . $author_id . '(?![0-9])|IN\s*\(\s*' . $author_id . '(?![0-9])\s*\))\s*\)?/i';
		if ( preg_match( $pattern, $clauses['where'] ) ) {
			$clauses['where'] = (string) preg_replace( $pattern, $replacement, $clauses['where'], 1 );
		} else {
			$clauses['where'] .= $replacement;
		}

		if ( false === stripos( (string) $clauses['groupby'], "{$wpdb->posts}.ID" ) ) {
			$clauses['groupby'] = '' !== trim( (string) $clauses['groupby'] )
				? $clauses['groupby'] . ", {$wpdb->posts}.ID"
				: "{$wpdb->posts}.ID";
		}

		return $clauses;
	}
}
add_filter( 'posts_clauses', 'filter_wp_user_author_archive_clauses', 10, 2 );

if ( ! function_exists( 'load_guest_author_archive_template' ) ) {
	/**
	 * Load author.php cleanly for Guest Author /author/[slug]/ requests.
	 *
	 * @param string $template Resolved template file path.
	 * @return string
	 */
	function load_guest_author_archive_template( $template ) {
		if ( get_queried_guest_author() ) {
			$author_template = locate_template( 'author.php' );
			if ( '' !== $author_template ) {
				return $author_template;
			}
		}

		return $template;
	}
}
add_filter( 'template_include', 'load_guest_author_archive_template' );

if ( ! function_exists( 'filter_guest_author_document_title' ) ) {
	/**
	 * Populate the document <title> cleanly for Guest Author profiles.
	 *
	 * @param array<string, string> $title_parts Document title segments.
	 * @return array<string, string>
	 */
	function filter_guest_author_document_title( $title_parts ) {
		$guest = get_queried_guest_author();
		if ( $guest instanceof WP_Post ) {
			$title_parts['title'] = wp_strip_all_tags( $guest->post_title );
		}

		return $title_parts;
	}
}
add_filter( 'document_title_parts', 'filter_guest_author_document_title' );

if ( ! function_exists( 'get_author_profile_by_ref' ) ) {
	/**
	 * Resolve normalized author profile metadata for a WP User ('user:<id>') or Guest Author ('guest:<id>').
	 *
	 * @param string $ref Canonical reference string.
	 * @return array{ref: string, type: string, id: int, name: string, slug: string, url: string, designation: string, bio: string, avatar_html: string}|null
	 */
	function get_author_profile_by_ref( $ref ) {
		$clean_ref = sanitize_byline_author_ref( $ref );
		if ( '' === $clean_ref ) {
			return null;
		}

		list( $type, $raw_id ) = explode( ':', $clean_ref, 2 );
		$target_id             = absint( $raw_id );

		if ( 'user' === $type ) {
			$user = get_userdata( $target_id );
			if ( ! ( $user instanceof WP_User ) ) {
				return null;
			}

			$slug        = (string) $user->user_nicename;
			$designation = trim( (string) get_user_meta( $target_id, '_theme_author_designation', true ) );
			$avatar_html = get_avatar( $target_id, 96, '', $user->display_name, array( 'class' => 'author-profile-avatar-img' ) );

			return array(
				'ref'         => $clean_ref,
				'type'        => 'user',
				'id'          => $target_id,
				'name'        => (string) $user->display_name,
				'slug'        => $slug,
				'url'         => get_author_posts_url( $target_id ),
				'designation' => $designation,
				'bio'         => (string) get_user_meta( $target_id, 'description', true ),
				'avatar_html' => is_string( $avatar_html ) ? $avatar_html : '',
			);
		}

		if ( 'guest' === $type ) {
			$guest = get_post( $target_id );
			if ( ! ( $guest instanceof WP_Post ) || 'guest_author' !== $guest->post_type || 'trash' === $guest->post_status ) {
				return null;
			}

			$designation = trim( (string) get_post_meta( $target_id, '_theme_author_designation', true ) );
			$avatar_html = '';
			if ( has_post_thumbnail( $target_id ) ) {
				$avatar_html = get_the_post_thumbnail(
					$target_id,
					'thumbnail',
					array( 'class' => 'author-profile-avatar-img' )
				);
			}

			return array(
				'ref'         => $clean_ref,
				'type'        => 'guest',
				'id'          => $target_id,
				'name'        => wp_strip_all_tags( (string) $guest->post_title ),
				'slug'        => (string) $guest->post_name,
				'url'         => 'publish' === $guest->post_status ? home_url( user_trailingslashit( 'author/' . $guest->post_name ) ) : '',
				'designation' => $designation,
				'bio'         => (string) $guest->post_content,
				'avatar_html' => is_string( $avatar_html ) ? $avatar_html : '',
			);
		}

		return null;
	}
}

if ( ! function_exists( 'get_active_archive_author_profile' ) ) {
	/**
	 * Resolve the author profile array for either a Guest Author request or WP_User author archive.
	 *
	 * @return array{ref: string, type: string, id: int, name: string, slug: string, url: string, designation: string, bio: string, avatar_html: string}|null
	 */
	function get_active_archive_author_profile() {
		$guest = get_queried_guest_author();
		if ( $guest instanceof WP_Post ) {
			return get_author_profile_by_ref( 'guest:' . (int) $guest->ID );
		}

		if ( is_author() ) {
			$author = get_queried_object();
			if ( $author instanceof WP_User ) {
				return get_author_profile_by_ref( 'user:' . (int) $author->ID );
			}
		}

		return null;
	}
}

if ( ! function_exists( 'get_post_byline_data' ) ) {
	/**
	 * Resolve public byline text, link, and backend audit identity for a post.
	 *
	 * @param int $post_id Optional post ID; defaults to current post.
	 * @return array{name: string, url: string, designation: string, mode: string, is_masked: bool, is_linked: bool, backend_author: array<string, mixed>|null}
	 */
	function get_post_byline_data( $post_id = 0 ) {
		$target_id = absint( $post_id ) > 0 ? absint( $post_id ) : ( function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0 );
		if ( $target_id <= 0 ) {
			return array(
				'name'           => '',
				'url'            => '',
				'designation'    => '',
				'mode'           => '',
				'is_masked'      => false,
				'is_linked'      => false,
				'backend_author' => null,
			);
		}

		$ref  = sanitize_byline_author_ref( get_post_meta( $target_id, 'theme_byline_ref', true ) );
		$mode = sanitize_byline_display_mode( get_post_meta( $target_id, 'theme_byline_mode', true ) );
		$text = trim( (string) get_post_meta( $target_id, 'theme_byline_text', true ) );

		$profile = '' !== $ref ? get_author_profile_by_ref( $ref ) : null;

		// Plain writer / desk string with no author profile link.
		if ( 'plain' === $mode || ( null === $profile && '' !== $text ) ) {
			return array(
				'name'           => '' !== $text ? $text : __( 'Staff Correspondent', 'prothom-alo' ),
				'url'            => '',
				'designation'    => '',
				'mode'           => 'plain',
				'is_masked'      => false,
				'is_linked'      => false,
				'backend_author' => $profile,
			);
		}

		// Masked serious report: backend identity preserved, public displays unlinked designation only.
		if ( null !== $profile && 'designation_only' === $mode ) {
			$public_label = '' !== $text
				? $text
				: ( '' !== $profile['designation'] ? $profile['designation'] : __( 'Special Correspondent', 'prothom-alo' ) );

			return array(
				'name'           => $public_label,
				'url'            => '',
				'designation'    => $public_label,
				'mode'           => 'designation_only',
				'is_masked'      => true,
				'is_linked'      => false,
				'backend_author' => $profile,
			);
		}

		// Explicit WP User or Guest Author byline.
		if ( null !== $profile ) {
			return array(
				'name'           => $profile['name'],
				'url'            => $profile['url'],
				'designation'    => '' !== $text ? $text : $profile['designation'],
				'mode'           => 'linked',
				'is_masked'      => false,
				'is_linked'      => '' !== $profile['url'],
				'backend_author' => $profile,
			);
		}

		// Fallback to whoever created the post (WordPress core post_author).
		$creator_id      = (int) get_post_field( 'post_author', $target_id );
		$creator_profile = $creator_id > 0 ? get_author_profile_by_ref( 'user:' . $creator_id ) : null;
		if ( null !== $creator_profile ) {
			return array(
				'name'           => $creator_profile['name'],
				'url'            => $creator_profile['url'],
				'designation'    => $creator_profile['designation'],
				'mode'           => 'fallback',
				'is_masked'      => false,
				'is_linked'      => '' !== $creator_profile['url'],
				'backend_author' => $creator_profile,
			);
		}

		return array(
			'name'           => '',
			'url'            => '',
			'designation'    => '',
			'mode'           => '',
			'is_masked'      => false,
			'is_linked'      => false,
			'backend_author' => null,
		);
	}
}

if ( ! function_exists( 'render_post_byline_markup' ) ) {
	/**
	 * Render clean frontend HTML for a post's public byline.
	 *
	 * @param int $post_id Optional post ID.
	 * @return string
	 */
	function render_post_byline_markup( $post_id = 0 ) {
		$byline = get_post_byline_data( $post_id );
		if ( '' === $byline['name'] ) {
			return '';
		}

		$name_html = $byline['is_linked'] && '' !== $byline['url']
			? '<a class="entry-byline-link" href="' . esc_url( $byline['url'] ) . '">' . esc_html( $byline['name'] ) . '</a>'
			: '<span class="entry-byline-name">' . esc_html( $byline['name'] ) . '</span>';

		$designation_html = '';
		if ( ! $byline['is_masked'] && '' !== $byline['designation'] ) {
			$designation_html = '<span class="entry-byline-designation">' . esc_html( $byline['designation'] ) . '</span>';
		}

		return '<div class="entry-byline">' . $name_html . $designation_html . '</div>';
	}
}

if ( ! function_exists( 'get_author_backend_credited_posts' ) ) {
	/**
	 * Query all posts credited to a WP User or Guest Author in backend (including masked articles).
	 *
	 * @param string $ref Canonical reference ('user:<id>' or 'guest:<id>').
	 * @param int    $limit Max rows to fetch.
	 * @return array<int, WP_Post>
	 */
	function get_author_backend_credited_posts( $ref, $limit = 30 ) {
		$clean_ref = sanitize_byline_author_ref( $ref );
		if ( '' === $clean_ref ) {
			return array();
		}

		$explicit_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => max( 1, absint( $limit ) ),
				'meta_key'       => 'theme_byline_ref',
				'meta_value'     => $clean_ref,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		list( $type, $raw_id ) = explode( ':', $clean_ref, 2 );
		if ( 'user' !== $type ) {
			return $explicit_posts;
		}

		$fallback_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => max( 1, absint( $limit ) ),
				'author'         => absint( $raw_id ),
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'relation' => 'OR',
						array(
							'key'     => 'theme_byline_ref',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'   => 'theme_byline_ref',
							'value' => '',
						),
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => 'theme_byline_mode',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => 'theme_byline_mode',
							'value'   => array( 'designation_only', 'plain' ),
							'compare' => 'NOT IN',
						),
					),
				),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$by_id = array();
		foreach ( array_merge( $explicit_posts, $fallback_posts ) as $post_obj ) {
			if ( $post_obj instanceof WP_Post ) {
				$by_id[ (int) $post_obj->ID ] = $post_obj;
			}
		}

		usort(
			$by_id,
			function ( $a, $b ) {
				$cmp = strcmp( (string) $b->post_date, (string) $a->post_date );
				return 0 !== $cmp ? $cmp : ( (int) $b->ID <=> (int) $a->ID );
			}
		);

		return array_slice( array_values( $by_id ), 0, max( 1, absint( $limit ) ) );
	}
}

if ( ! function_exists( 'render_backend_credited_posts_table' ) ) {
	/**
	 * Output an admin audit table listing all articles tracked to a writer (including masked articles).
	 *
	 * @param string $ref Canonical reference ('user:<id>' or 'guest:<id>').
	 */
	function render_backend_credited_posts_table( $ref ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$posts = get_author_backend_credited_posts( $ref, 40 );
		if ( empty( $posts ) ) {
			echo '<p class="description">' . esc_html__( 'No credited articles yet.', 'prothom-alo' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped" style="margin-top:8px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Article', 'prothom-alo' ); ?></th>
					<th><?php esc_html_e( 'Public Display', 'prothom-alo' ); ?></th>
					<th><?php esc_html_e( 'Status', 'prothom-alo' ); ?></th>
					<th><?php esc_html_e( 'Date', 'prothom-alo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $posts as $post_obj ) : ?>
					<?php
					$byline     = get_post_byline_data( $post_obj->ID );
					$edit_url   = get_edit_post_link( $post_obj->ID );
					$raw_title  = get_the_title( $post_obj->ID );
					$item_title = '' !== trim( (string) $raw_title ) ? $raw_title : __( '(no title)', 'prothom-alo' );
					$badge      = $byline['is_masked']
						? sprintf( __( 'Masked (%s)', 'prothom-alo' ), $byline['name'] )
						: __( 'Linked Profile', 'prothom-alo' );
					?>
					<tr>
						<td>
							<?php if ( $edit_url ) : ?>
								<a href="<?php echo esc_url( $edit_url ); ?>"><strong><?php echo esc_html( $item_title ); ?></strong></a>
							<?php else : ?>
								<strong><?php echo esc_html( $item_title ); ?></strong>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $badge ); ?></td>
						<td><?php echo esc_html( ucfirst( (string) $post_obj->post_status ) ); ?></td>
						<td><?php echo esc_html( get_the_date( '', $post_obj->ID ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}

if ( ! function_exists( 'register_guest_author_metaboxes' ) ) {
	/**
	 * Register designation and tracked-articles metaboxes on Guest Author screens.
	 */
	function register_guest_author_metaboxes() {
		add_meta_box(
			'theme-guest-author-details',
			__( 'Author Profile Details', 'prothom-alo' ),
			'render_guest_author_details_metabox',
			'guest_author',
			'normal',
			'high'
		);

		add_meta_box(
			'theme-guest-author-articles',
			__( 'Tracked Articles (Backend Audit)', 'prothom-alo' ),
			'render_guest_author_articles_metabox',
			'guest_author',
			'normal',
			'default'
		);
	}
}
add_action( 'add_meta_boxes_guest_author', 'register_guest_author_metaboxes' );

if ( ! function_exists( 'render_guest_author_details_metabox' ) ) {
	/**
	 * Render default designation input for a Guest Author.
	 *
	 * @param WP_Post $post Guest Author post object.
	 */
	function render_guest_author_details_metabox( $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}

		$designation = (string) get_post_meta( $post->ID, '_theme_author_designation', true );
		wp_nonce_field( 'save_guest_author_details_action', 'theme_guest_author_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="theme-author-designation"><?php esc_html_e( 'Default Designation', 'prothom-alo' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="theme-author-designation"
						name="theme_author_designation"
						class="regular-text"
						value="<?php echo esc_attr( $designation ); ?>"
						placeholder="<?php esc_attr_e( 'e.g. বিশেষ প্রতিনিধি or Special Correspondent', 'prothom-alo' ); ?>"
					>
					<p class="description">
						<?php esc_html_e( 'Shown on this guest author’s /author/[slug]/ profile page and pre-filled when masking serious reports.', 'prothom-alo' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}
}

if ( ! function_exists( 'render_guest_author_articles_metabox' ) ) {
	/**
	 * Render backend audit article list inside Guest Author editor.
	 *
	 * @param WP_Post $post Guest Author post object.
	 */
	function render_guest_author_articles_metabox( $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}

		render_backend_credited_posts_table( 'guest:' . (int) $post->ID );
	}
}

if ( ! function_exists( 'save_guest_author_details_meta' ) ) {
	/**
	 * Save Guest Author default designation securely.
	 *
	 * @param int $post_id Guest Author post ID.
	 */
	function save_guest_author_details_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_guest_author_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['theme_guest_author_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'save_guest_author_details_action' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['theme_author_designation'] ) ) {
			$designation = trim( sanitize_text_field( wp_unslash( $_POST['theme_author_designation'] ) ) );
			if ( '' !== $designation ) {
				update_post_meta( $post_id, '_theme_author_designation', $designation );
			} else {
				delete_post_meta( $post_id, '_theme_author_designation' );
			}
		}
	}
}
add_action( 'save_post_guest_author', 'save_guest_author_details_meta' );

if ( ! function_exists( 'render_user_profile_designation_and_audit' ) ) {
	/**
	 * Render Default Designation field and Backend Credited Articles table on WP User profile pages.
	 *
	 * @param WP_User $user Profile WP_User instance.
	 */
	function render_user_profile_designation_and_audit( $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return;
		}

		$designation = (string) get_user_meta( $user->ID, '_theme_author_designation', true );
		?>
		<h2><?php esc_html_e( 'Editorial Byline & Tracking', 'prothom-alo' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th>
					<label for="theme-user-designation"><?php esc_html_e( 'Default Designation', 'prothom-alo' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="theme-user-designation"
						name="theme_author_designation"
						class="regular-text"
						value="<?php echo esc_attr( $designation ); ?>"
						placeholder="<?php esc_attr_e( 'e.g. নিজস্ব প্রতিবেদক or Senior Reporter', 'prothom-alo' ); ?>"
					>
					<p class="description">
						<?php esc_html_e( 'Displayed on this writer’s /author/[slug]/ profile page and available when masking serious reports.', 'prothom-alo' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<h3><?php esc_html_e( 'Tracked Articles (Backend Audit)', 'prothom-alo' ); ?></h3>
			<?php render_backend_credited_posts_table( 'user:' . (int) $user->ID ); ?>
		<?php endif; ?>
		<?php
	}
}
add_action( 'show_user_profile', 'render_user_profile_designation_and_audit' );
add_action( 'edit_user_profile', 'render_user_profile_designation_and_audit' );

if ( ! function_exists( 'save_user_profile_designation_meta' ) ) {
	/**
	 * Persist Default Designation on WP User profile updates.
	 *
	 * @param int $user_id Updated WP_User ID.
	 */
	function save_user_profile_designation_meta( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['theme_author_designation'] ) ) {
			return;
		}

		$designation = trim( sanitize_text_field( wp_unslash( $_POST['theme_author_designation'] ) ) );
		if ( '' !== $designation ) {
			update_user_meta( $user_id, '_theme_author_designation', $designation );
		} else {
			delete_user_meta( $user_id, '_theme_author_designation' );
		}
	}
}
add_action( 'personal_options_update', 'save_user_profile_designation_meta' );
add_action( 'edit_user_profile_update', 'save_user_profile_designation_meta' );

if ( ! function_exists( 'add_post_byline_audit_column' ) ) {
	/**
	 * Add Byline / Writer audit column to WP Admin All Posts list.
	 *
	 * @param array<string, string> $columns Existing table columns.
	 * @return array<string, string>
	 */
	function add_post_byline_audit_column( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'author' === $key ) {
				$updated['theme_writer_audit'] = __( 'Byline / Actual Writer', 'prothom-alo' );
			}
		}
		if ( ! isset( $updated['theme_writer_audit'] ) ) {
			$updated['theme_writer_audit'] = __( 'Byline / Actual Writer', 'prothom-alo' );
		}

		return $updated;
	}
}
add_filter( 'manage_post_posts_columns', 'add_post_byline_audit_column' );

if ( ! function_exists( 'render_post_byline_audit_column' ) ) {
	/**
	 * Populate Byline / Actual Writer audit column in All Posts admin screen.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Row post ID.
	 */
	function render_post_byline_audit_column( $column, $post_id ) {
		if ( 'theme_writer_audit' !== $column ) {
			return;
		}

		$byline = get_post_byline_data( $post_id );
		if ( '' === $byline['name'] ) {
			echo '—';
			return;
		}

		if ( $byline['is_masked'] && is_array( $byline['backend_author'] ) ) {
			printf(
				'<strong>%s</strong> <span class="description">(%s)</span><br><span class="description">%s %s</span>',
				esc_html( $byline['name'] ),
				esc_html__( 'Designation Only', 'prothom-alo' ),
				esc_html__( 'Writer:', 'prothom-alo' ),
				esc_html( $byline['backend_author']['name'] )
			);
			return;
		}

		if ( 'plain' === $byline['mode'] ) {
			printf(
				'<strong>%s</strong> <span class="description">(%s)</span>',
				esc_html( $byline['name'] ),
				esc_html__( 'Text only', 'prothom-alo' )
			);
			return;
		}

		if ( is_array( $byline['backend_author'] ) ) {
			$type_tag = 'guest' === $byline['backend_author']['type']
				? __( 'Guest', 'prothom-alo' )
				: __( 'User', 'prothom-alo' );
			printf(
				'<strong>%s</strong> <span class="description">(%s)</span>',
				esc_html( $byline['name'] ),
				esc_html( $type_tag )
			);
			if ( 'fallback' === $byline['mode'] ) {
				echo '<br><span class="description">' . esc_html__( 'Default creator', 'prothom-alo' ) . '</span>';
			}
		}
	}
}
add_action( 'manage_post_posts_custom_column', 'render_post_byline_audit_column', 10, 2 );

if ( ! function_exists( 'handle_search_post_byline_authors_ajax' ) ) {
	/**
	 * Handle authenticated AJAX queries returning matching WP Users and Guest Authors.
	 */
	function handle_search_post_byline_authors_ajax() {
		check_ajax_referer( 'theme_post_byline_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$search  = isset( $_GET['search'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['search'] ) ) ) : '';
		$results = array();

		$user_args = array(
			'number'  => 10,
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);
		if ( '' !== $search ) {
			$user_args['search']         = '*' . $search . '*';
			$user_args['search_columns'] = array( 'display_name', 'user_nicename', 'user_login', 'user_email' );
		}

		$user_query = new WP_User_Query( $user_args );
		foreach ( $user_query->get_results() as $user ) {
			if ( ! ( $user instanceof WP_User ) ) {
				continue;
			}
			$results[] = array(
				'ref'         => 'user:' . (int) $user->ID,
				'type'        => 'user',
				'id'          => (int) $user->ID,
				'name'        => (string) $user->display_name,
				'slug'        => (string) $user->user_nicename,
				'designation' => trim( (string) get_user_meta( $user->ID, '_theme_author_designation', true ) ),
			);
		}

		$guest_args = array(
			'post_type'      => 'guest_author',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( '' !== $search ) {
			$guest_args['s'] = $search;
		}

		foreach ( get_posts( $guest_args ) as $guest ) {
			if ( ! ( $guest instanceof WP_Post ) ) {
				continue;
			}
			$results[] = array(
				'ref'         => 'guest:' . (int) $guest->ID,
				'type'        => 'guest',
				'id'          => (int) $guest->ID,
				'name'        => wp_strip_all_tags( (string) $guest->post_title ),
				'slug'        => (string) $guest->post_name,
				'designation' => trim( (string) get_post_meta( $guest->ID, '_theme_author_designation', true ) ),
			);
		}

		wp_send_json_success( array( 'authors' => $results ) );
	}
}
add_action( 'wp_ajax_search_post_byline_authors', 'handle_search_post_byline_authors_ajax' );

if ( ! function_exists( 'handle_create_guest_author_quick_ajax' ) ) {
	/**
	 * Quickly create a published Guest Author CPT entry from the post editor autocomplete bar.
	 */
	function handle_create_guest_author_quick_ajax() {
		check_ajax_referer( 'theme_post_byline_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$name        = isset( $_POST['name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['name'] ) ) ) : '';
		$designation = isset( $_POST['designation'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['designation'] ) ) ) : '';

		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Author name is required.', 'prothom-alo' ) ), 400 );
		}

		$created_id = wp_insert_post(
			array(
				'post_type'   => 'guest_author',
				'post_title'  => $name,
				'post_status' => 'publish',
			),
			true
		);

		if ( is_wp_error( $created_id ) ) {
			wp_send_json_error( array( 'message' => $created_id->get_error_message() ), 500 );
		}

		if ( '' !== $designation ) {
			update_post_meta( (int) $created_id, '_theme_author_designation', $designation );
		}

		$profile = get_author_profile_by_ref( 'guest:' . (int) $created_id );
		if ( ! $profile ) {
			wp_send_json_error( array( 'message' => __( 'Created guest author could not be loaded.', 'prothom-alo' ) ), 500 );
		}

		wp_send_json_success( array( 'author' => $profile ) );
	}
}
add_action( 'wp_ajax_create_guest_author_quick', 'handle_create_guest_author_quick_ajax' );
