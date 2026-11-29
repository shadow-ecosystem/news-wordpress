<?php
/**
 * Custom post byline resolution, Authors taxonomy, shared /author/[slug] routing,
 * and backend writer audit tracking.
 */

if ( ! function_exists( 'register_author_profile_taxonomy' ) ) {
	/**
	 * Register non-hierarchical Authors taxonomy for scalable writer profiles under Posts -> Authors.
	 */
	function register_author_profile_taxonomy() {
		$labels = array(
			'name'                       => _x( 'Authors', 'taxonomy general name', 'prothom-alo' ),
			'singular_name'              => _x( 'Author', 'taxonomy singular name', 'prothom-alo' ),
			'menu_name'                  => __( 'Authors', 'prothom-alo' ),
			'all_items'                  => __( 'All Authors', 'prothom-alo' ),
			'edit_item'                  => __( 'Edit Author', 'prothom-alo' ),
			'view_item'                  => __( 'View Author Profile', 'prothom-alo' ),
			'update_item'                => __( 'Update Author', 'prothom-alo' ),
			'add_new_item'               => __( 'Add New Author', 'prothom-alo' ),
			'new_item_name'              => __( 'New Author Name', 'prothom-alo' ),
			'search_items'               => __( 'Search Authors', 'prothom-alo' ),
			'popular_items'              => __( 'Frequent Authors', 'prothom-alo' ),
			'separate_items_with_commas' => __( 'Separate authors with commas', 'prothom-alo' ),
			'add_or_remove_items'        => __( 'Add or remove authors', 'prothom-alo' ),
			'choose_from_most_used'      => __( 'Choose from frequent authors', 'prothom-alo' ),
			'not_found'                  => __( 'No authors found.', 'prothom-alo' ),
		);

		register_taxonomy(
			'author_profile',
			array( 'post' ),
			array(
				'labels'             => $labels,
				'hierarchical'       => false,
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => true,
				'show_tagcloud'      => false,
				'show_in_quick_edit' => false,
				'show_admin_column'  => false,
				'meta_box_cb'        => false,
				'show_in_rest'       => false,
				'query_var'          => false,
				'rewrite'            => false,
			)
		);

		$rewrite_version = 'author-taxonomy-1';
		if ( get_option( 'theme_author_rewrite_version' ) !== $rewrite_version ) {
			flush_rewrite_rules( false );
			update_option( 'theme_author_rewrite_version', $rewrite_version );
		}
	}
}
add_action( 'init', 'register_author_profile_taxonomy' );

if ( ! function_exists( 'register_byline_meta_fields' ) ) {
	/**
	 * Register structured post byline meta and author profile term meta.
	 */
	function register_byline_meta_fields() {
		register_post_meta(
			'post',
			'theme_byline_ref',
			array(
				'type'              => 'string',
				'description'       => __( 'Internal author reference (user:<id> or term:<id>).', 'prothom-alo' ),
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

		register_term_meta(
			'author_profile',
			'_theme_author_designation',
			array(
				'type'              => 'string',
				'description'       => __( 'Default designation displayed on author profiles and masked reports.', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		register_term_meta(
			'author_profile',
			'_theme_author_avatar_id',
			array(
				'type'              => 'integer',
				'description'       => __( 'Attachment ID for Author profile avatar.', 'prothom-alo' ),
				'single'            => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);

		register_term_meta(
			'author_profile',
			'_theme_author_avatar_url',
			array(
				'type'              => 'string',
				'description'       => __( 'External or fallback avatar image URL for Author profile.', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
	}
}
add_action( 'init', 'register_byline_meta_fields' );

if ( ! function_exists( 'sanitize_byline_author_ref' ) ) {
	/**
	 * Validate canonical author reference strings ('user:<id>' or 'term:<id>').
	 *
	 * @param mixed $raw Raw reference value.
	 * @return string
	 */
	function sanitize_byline_author_ref( $raw ) {
		$value = trim( sanitize_text_field( (string) $raw ) );
		if ( preg_match( '/^(user|term):([1-9][0-9]*)$/', $value, $matches ) ) {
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

if ( ! function_exists( 'prevent_author_term_slug_collision' ) ) {
	/**
	 * Prevent Authors taxonomy slugs from colliding with existing WP user_nicename slugs on /author/[slug].
	 *
	 * @param string $slug     Unique slug candidate from WP.
	 * @param object $term     Term object being inserted or updated.
	 * @param string $original Desired original slug.
	 * @return string
	 */
	function prevent_author_term_slug_collision( $slug, $term, $original ) {
		$taxonomy = isset( $term->taxonomy ) ? (string) $term->taxonomy : '';
		if ( 'author_profile' !== $taxonomy || '' === $slug ) {
			return $slug;
		}

		if ( ! get_user_by( 'slug', $slug ) ) {
			return $slug;
		}

		$current_term_id = isset( $term->term_id ) ? absint( $term->term_id ) : 0;
		$candidate       = $slug . '-author';
		$suffix          = 2;

		while ( true ) {
			if ( ! get_user_by( 'slug', $candidate ) ) {
				$existing = get_term_by( 'slug', $candidate, 'author_profile' );
				if ( ! ( $existing instanceof WP_Term ) || (int) $existing->term_id === $current_term_id ) {
					break;
				}
			}
			$candidate = $slug . '-author-' . $suffix;
			++$suffix;
		}

		return $candidate;
	}
}
add_filter( 'wp_unique_term_slug', 'prevent_author_term_slug_collision', 10, 3 );

if ( ! function_exists( 'filter_author_term_permalink' ) ) {
	/**
	 * Route Authors taxonomy term URLs cleanly through shared /author/[slug]/.
	 *
	 * @param string  $termlink Generated term permalink.
	 * @param WP_Term $term     Term object.
	 * @param string  $taxonomy Taxonomy slug.
	 * @return string
	 */
	function filter_author_term_permalink( $termlink, $term, $taxonomy ) {
		if ( 'author_profile' === $taxonomy && $term instanceof WP_Term && '' !== $term->slug ) {
			return home_url( user_trailingslashit( 'author/' . $term->slug ) );
		}

		return $termlink;
	}
}
add_filter( 'term_link', 'filter_author_term_permalink', 10, 3 );

if ( ! function_exists( 'register_author_profile_query_vars' ) ) {
	/**
	 * Register internal query var used to render taxonomy Author profiles on /author/[slug]/.
	 *
	 * @param array<int, string> $vars Public query variables.
	 * @return array<int, string>
	 */
	function register_author_profile_query_vars( $vars ) {
		$vars[] = 'theme_author_term_slug';
		return $vars;
	}
}
add_filter( 'query_vars', 'register_author_profile_query_vars' );

if ( ! function_exists( 'route_shared_author_profile_request' ) ) {
	/**
	 * Route shared /author/[slug]/ requests for Authors taxonomy terms when no matching WP User owns the slug.
	 *
	 * @param array<string, mixed> $query_vars Parsed WordPress request variables.
	 * @return array<string, mixed>
	 */
	function route_shared_author_profile_request( $query_vars ) {
		if ( empty( $query_vars['author_name'] ) ) {
			return $query_vars;
		}

		$slug = sanitize_title( (string) $query_vars['author_name'] );
		if ( '' === $slug ) {
			return $query_vars;
		}

		if ( get_user_by( 'slug', $slug ) instanceof WP_User ) {
			return $query_vars;
		}

		$author_term = get_term_by( 'slug', $slug, 'author_profile' );
		if ( $author_term instanceof WP_Term ) {
			unset( $query_vars['author_name'] );
			$query_vars['theme_author_term_slug'] = $author_term->slug;
		}

		return $query_vars;
	}
}
add_filter( 'request', 'route_shared_author_profile_request' );

if ( ! function_exists( 'get_queried_author_term' ) ) {
	/**
	 * Return the active Authors taxonomy WP_Term when viewing a taxonomy /author/[slug]/ profile.
	 *
	 * @return WP_Term|null
	 */
	function get_queried_author_term() {
		$slug = sanitize_title( (string) get_query_var( 'theme_author_term_slug' ) );
		if ( '' === $slug ) {
			return null;
		}

		$term = get_term_by( 'slug', $slug, 'author_profile' );
		return ( $term instanceof WP_Term ) ? $term : null;
	}
}

if ( ! function_exists( 'filter_author_profile_main_query' ) ) {
	/**
	 * Configure public WP_Query for Authors taxonomy /author/[slug]/ archives.
	 *
	 * @param WP_Query $query Main or secondary WP_Query instance.
	 */
	function filter_author_profile_main_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$term_slug = sanitize_title( (string) $query->get( 'theme_author_term_slug' ) );
		if ( '' === $term_slug ) {
			return;
		}

		$term = get_term_by( 'slug', $term_slug, 'author_profile' );
		if ( ! ( $term instanceof WP_Term ) ) {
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
					'value' => 'term:' . (int) $term->term_id,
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
add_action( 'pre_get_posts', 'filter_author_profile_main_query' );

if ( ! function_exists( 'prevent_empty_author_term_404' ) ) {
	/**
	 * Keep valid Authors taxonomy /author/[slug]/ profile pages accessible (HTTP 200) even with 0 posts yet.
	 *
	 * @param bool     $preempt Whether to short-circuit WP 404 handling.
	 * @param WP_Query $query   Main WP_Query instance.
	 * @return bool
	 */
	function prevent_empty_author_term_404( $preempt, $query ) {
		if ( ! ( $query instanceof WP_Query ) || ! $query->is_main_query() || $query->is_paged() ) {
			return $preempt;
		}

		if ( get_queried_author_term() instanceof WP_Term ) {
			return true;
		}

		return $preempt;
	}
}
add_filter( 'pre_handle_404', 'prevent_empty_author_term_404', 10, 2 );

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

if ( ! function_exists( 'load_author_term_archive_template' ) ) {
	/**
	 * Load author.php cleanly for Authors taxonomy /author/[slug]/ requests.
	 *
	 * @param string $template Resolved template file path.
	 * @return string
	 */
	function load_author_term_archive_template( $template ) {
		if ( get_queried_author_term() ) {
			$author_template = locate_template( 'author.php' );
			if ( '' !== $author_template ) {
				return $author_template;
			}
		}

		return $template;
	}
}
add_filter( 'template_include', 'load_author_term_archive_template' );

if ( ! function_exists( 'filter_author_term_document_title' ) ) {
	/**
	 * Populate the document <title> cleanly for Authors taxonomy profiles.
	 *
	 * @param array<string, string> $title_parts Document title segments.
	 * @return array<string, string>
	 */
	function filter_author_term_document_title( $title_parts ) {
		$term = get_queried_author_term();
		if ( $term instanceof WP_Term ) {
			$title_parts['title'] = wp_strip_all_tags( $term->name );
		}

		return $title_parts;
	}
}
add_filter( 'document_title_parts', 'filter_author_term_document_title' );

if ( ! function_exists( 'get_author_profile_by_ref' ) ) {
	/**
	 * Resolve normalized author profile metadata for a WP User ('user:<id>') or Authors taxonomy term ('term:<id>').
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

		if ( 'term' === $type ) {
			$term = get_term( $target_id, 'author_profile' );
			if ( ! ( $term instanceof WP_Term ) ) {
				return null;
			}

			$designation = trim( (string) get_term_meta( $target_id, '_theme_author_designation', true ) );
			$avatar_id   = absint( get_term_meta( $target_id, '_theme_author_avatar_id', true ) );
			$avatar_url  = trim( (string) get_term_meta( $target_id, '_theme_author_avatar_url', true ) );
			$avatar_html = '';

			if ( $avatar_id > 0 ) {
				$avatar_html = wp_get_attachment_image(
					$avatar_id,
					'thumbnail',
					false,
					array(
						'class' => 'author-profile-avatar-img',
						'alt'   => $term->name,
					)
				);
			} elseif ( '' !== $avatar_url ) {
				$avatar_html = '<img class="author-profile-avatar-img" src="' . esc_url( $avatar_url ) . '" alt="' . esc_attr( $term->name ) . '">';
			}

			return array(
				'ref'         => $clean_ref,
				'type'        => 'term',
				'id'          => $target_id,
				'name'        => wp_strip_all_tags( (string) $term->name ),
				'slug'        => (string) $term->slug,
				'url'         => home_url( user_trailingslashit( 'author/' . $term->slug ) ),
				'designation' => $designation,
				'bio'         => (string) $term->description,
				'avatar_html' => is_string( $avatar_html ) ? $avatar_html : '',
			);
		}

		return null;
	}
}

if ( ! function_exists( 'get_active_archive_author_profile' ) ) {
	/**
	 * Resolve the active author profile array for either an Authors taxonomy request or WP_User author archive.
	 *
	 * @return array{ref: string, type: string, id: int, name: string, slug: string, url: string, designation: string, bio: string, avatar_html: string}|null
	 */
	function get_active_archive_author_profile() {
		$term = get_queried_author_term();
		if ( $term instanceof WP_Term ) {
			return get_author_profile_by_ref( 'term:' . (int) $term->term_id );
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

if ( ! function_exists( 'sync_post_author_profile_terms' ) ) {
	/**
	 * Sync unmasked Authors taxonomy assignment with post meta while leaving masked posts out of public term queries.
	 *
	 * @param int $post_id Post ID.
	 */
	function sync_post_author_profile_terms( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
			return;
		}

		$ref  = sanitize_byline_author_ref( get_post_meta( $post_id, 'theme_byline_ref', true ) );
		$mode = sanitize_byline_display_mode( get_post_meta( $post_id, 'theme_byline_mode', true ) );

		if ( 'designation_only' !== $mode && 'plain' !== $mode && 0 === strpos( $ref, 'term:' ) ) {
			$term_id = absint( substr( $ref, 5 ) );
			if ( $term_id > 0 && term_exists( $term_id, 'author_profile' ) ) {
				wp_set_object_terms( $post_id, array( $term_id ), 'author_profile', false );
				return;
			}
		}

		wp_set_object_terms( $post_id, array(), 'author_profile', false );
	}
}
add_action( 'save_post_post', 'sync_post_author_profile_terms', 20 );
add_action( 'rest_after_insert_post', function ( $post ) {
	if ( $post instanceof WP_Post ) {
		sync_post_author_profile_terms( (int) $post->ID );
	}
}, 20 );

if ( ! function_exists( 'get_author_backend_credited_posts' ) ) {
	/**
	 * Query all posts credited to a WP User or Author term in backend (including masked articles).
	 *
	 * @param string $ref   Canonical reference ('user:<id>' or 'term:<id>').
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
							'key'     => 'theme_byline_ref',
							'value'   => '',
							'compare' => '=',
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
	 * @param string $ref Canonical reference ('user:<id>' or 'term:<id>').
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

if ( ! function_exists( 'enqueue_author_term_media_assets' ) ) {
	/**
	 * Load WordPress media uploader on Posts -> Authors taxonomy add/edit screens.
	 */
	function enqueue_author_term_media_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! ( $screen instanceof WP_Screen ) || 'author_profile' !== $screen->taxonomy ) {
			return;
		}

		wp_enqueue_media();
		$inline_js = <<<'JS'
document.addEventListener('DOMContentLoaded', function () {
	var pickBtn = document.getElementById('theme-author-avatar-pick');
	var clearBtn = document.getElementById('theme-author-avatar-clear');
	var idInput = document.getElementById('theme-author-avatar-id');
	var urlInput = document.getElementById('theme-author-avatar-url');
	var preview = document.getElementById('theme-author-avatar-preview');
	if (!pickBtn || !idInput || !urlInput) {
		return;
	}
	var frame = null;
	pickBtn.addEventListener('click', function (e) {
		e.preventDefault();
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}
		if (!frame) {
			frame = wp.media({
				title: 'Select Author Photo',
				button: { text: 'Use Photo' },
				library: { type: 'image' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				idInput.value = att.id || '';
				urlInput.value = att.url || '';
				if (preview && att.url) {
					preview.textContent = '';
					var img = document.createElement('img');
					img.src = att.url;
					img.alt = '';
					img.style.cssText = 'max-width:80px;height:80px;object-fit:cover;border-radius:50%;display:block;margin-top:8px;';
					preview.appendChild(img);
				}
				if (clearBtn) {
					clearBtn.style.display = '';
				}
			});
		}
		frame.open();
	});
	if (clearBtn) {
		clearBtn.addEventListener('click', function (e) {
			e.preventDefault();
			idInput.value = '';
			urlInput.value = '';
			if (preview) {
				preview.innerHTML = '';
			}
			clearBtn.style.display = 'none';
		});
	}
});
JS;
		wp_add_inline_script( 'media-editor', $inline_js );
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_author_term_media_assets' );

if ( ! function_exists( 'render_author_term_add_fields' ) ) {
	/**
	 * Render custom designation and avatar fields on the Add New Author taxonomy screen.
	 */
	function render_author_term_add_fields() {
		wp_nonce_field( 'save_author_term_meta_action', 'theme_author_term_nonce' );
		?>
		<div class="form-field">
			<label for="theme-author-designation"><?php esc_html_e( 'Default Designation', 'prothom-alo' ); ?></label>
			<input type="text" name="theme_author_designation" id="theme-author-designation" value="" placeholder="<?php esc_attr_e( 'e.g. বিশেষ প্রতিনিধি or Special Correspondent', 'prothom-alo' ); ?>">
			<p class="description"><?php esc_html_e( 'Displayed on this author’s /author/[slug]/ profile page and available when masking serious reports.', 'prothom-alo' ); ?></p>
		</div>
		<div class="form-field">
			<label for="theme-author-avatar-url"><?php esc_html_e( 'Author Photo', 'prothom-alo' ); ?></label>
			<input type="hidden" name="theme_author_avatar_id" id="theme-author-avatar-id" value="">
			<input type="url" name="theme_author_avatar_url" id="theme-author-avatar-url" value="" placeholder="https://...">
			<p style="margin-top:6px;">
				<button type="button" class="button" id="theme-author-avatar-pick"><?php esc_html_e( 'Select Photo', 'prothom-alo' ); ?></button>
				<button type="button" class="button-link-delete" id="theme-author-avatar-clear" style="display:none;margin-left:8px;"><?php esc_html_e( 'Remove', 'prothom-alo' ); ?></button>
			</p>
			<div id="theme-author-avatar-preview"></div>
		</div>
		<?php
	}
}
add_action( 'author_profile_add_form_fields', 'render_author_term_add_fields' );

if ( ! function_exists( 'render_author_term_edit_fields' ) ) {
	/**
	 * Render custom designation and avatar fields on the Edit Author taxonomy screen.
	 *
	 * @param WP_Term $term Edited Author term object.
	 */
	function render_author_term_edit_fields( $term ) {
		if ( ! ( $term instanceof WP_Term ) ) {
			return;
		}

		$designation = (string) get_term_meta( $term->term_id, '_theme_author_designation', true );
		$avatar_id   = absint( get_term_meta( $term->term_id, '_theme_author_avatar_id', true ) );
		$avatar_url  = (string) get_term_meta( $term->term_id, '_theme_author_avatar_url', true );
		$preview_src = $avatar_id > 0 ? (string) wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) : $avatar_url;
		wp_nonce_field( 'save_author_term_meta_action', 'theme_author_term_nonce' );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="theme-author-designation"><?php esc_html_e( 'Default Designation', 'prothom-alo' ); ?></label>
			</th>
			<td>
				<input type="text" name="theme_author_designation" id="theme-author-designation" class="regular-text" value="<?php echo esc_attr( $designation ); ?>" placeholder="<?php esc_attr_e( 'e.g. বিশেষ প্রতিনিধি or Special Correspondent', 'prothom-alo' ); ?>">
				<p class="description"><?php esc_html_e( 'Displayed on this author’s /author/[slug]/ profile page and pre-filled when masking serious reports.', 'prothom-alo' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="theme-author-avatar-url"><?php esc_html_e( 'Author Photo', 'prothom-alo' ); ?></label>
			</th>
			<td>
				<input type="hidden" name="theme_author_avatar_id" id="theme-author-avatar-id" value="<?php echo esc_attr( $avatar_id ? (string) $avatar_id : '' ); ?>">
				<input type="url" name="theme_author_avatar_url" id="theme-author-avatar-url" class="regular-text" value="<?php echo esc_attr( $avatar_url ); ?>" placeholder="https://...">
				<p style="margin-top:6px;">
					<button type="button" class="button" id="theme-author-avatar-pick"><?php esc_html_e( 'Select Photo', 'prothom-alo' ); ?></button>
					<button type="button" class="button-link-delete" id="theme-author-avatar-clear" style="<?php echo '' === $preview_src ? 'display:none;' : ''; ?>margin-left:8px;"><?php esc_html_e( 'Remove', 'prothom-alo' ); ?></button>
				</p>
				<div id="theme-author-avatar-preview">
					<?php if ( '' !== $preview_src ) : ?>
						<img src="<?php echo esc_url( $preview_src ); ?>" alt="" style="max-width:80px;height:80px;object-fit:cover;border-radius:50%;display:block;margin-top:8px;">
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}
}
add_action( 'author_profile_edit_form_fields', 'render_author_term_edit_fields' );

if ( ! function_exists( 'save_author_term_meta' ) ) {
	/**
	 * Persist custom designation and avatar metadata for Authors taxonomy terms.
	 *
	 * @param int $term_id Saved term ID.
	 */
	function save_author_term_meta( $term_id ) {
		if ( ! isset( $_POST['theme_author_term_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['theme_author_term_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'save_author_term_meta_action' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		if ( isset( $_POST['theme_author_designation'] ) ) {
			$designation = trim( sanitize_text_field( wp_unslash( $_POST['theme_author_designation'] ) ) );
			if ( '' !== $designation ) {
				update_term_meta( $term_id, '_theme_author_designation', $designation );
			} else {
				delete_term_meta( $term_id, '_theme_author_designation' );
			}
		}

		if ( isset( $_POST['theme_author_avatar_id'] ) ) {
			$avatar_id = absint( wp_unslash( $_POST['theme_author_avatar_id'] ) );
			if ( $avatar_id > 0 ) {
				update_term_meta( $term_id, '_theme_author_avatar_id', $avatar_id );
			} else {
				delete_term_meta( $term_id, '_theme_author_avatar_id' );
			}
		}

		if ( isset( $_POST['theme_author_avatar_url'] ) ) {
			$avatar_url = trim( esc_url_raw( wp_unslash( $_POST['theme_author_avatar_url'] ) ) );
			if ( '' !== $avatar_url ) {
				update_term_meta( $term_id, '_theme_author_avatar_url', $avatar_url );
			} else {
				delete_term_meta( $term_id, '_theme_author_avatar_url' );
			}
		}
	}
}
add_action( 'created_author_profile', 'save_author_term_meta' );
add_action( 'edited_author_profile', 'save_author_term_meta' );

if ( ! function_exists( 'render_author_term_audit_section' ) ) {
	/**
	 * Output the Tracked Articles backend audit table below the Edit Author taxonomy form.
	 *
	 * @param WP_Term $term Edited Author term object.
	 */
	function render_author_term_audit_section( $term ) {
		if ( ! ( $term instanceof WP_Term ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<div class="wrap" style="margin-top:24px;max-width:860px;">
			<h2><?php esc_html_e( 'Tracked Articles (Backend Audit)', 'prothom-alo' ); ?></h2>
			<?php render_backend_credited_posts_table( 'term:' . (int) $term->term_id ); ?>
		</div>
		<?php
	}
}
add_action( 'author_profile_edit_form', 'render_author_term_audit_section' );

if ( ! function_exists( 'add_author_term_list_columns' ) ) {
	/**
	 * Add Designation and Tracked Articles columns to the Posts -> Authors list table.
	 *
	 * @param array<string, string> $columns Existing taxonomy list columns.
	 * @return array<string, string>
	 */
	function add_author_term_list_columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			if ( 'posts' === $key ) {
				$updated['theme_author_designation'] = __( 'Designation', 'prothom-alo' );
				$updated['theme_author_tracked']     = __( 'Tracked Articles', 'prothom-alo' );
			}
			$updated[ $key ] = $label;
		}

		return $updated;
	}
}
add_filter( 'manage_edit-author_profile_columns', 'add_author_term_list_columns' );

if ( ! function_exists( 'render_author_term_list_column' ) ) {
	/**
	 * Populate custom columns on Posts -> Authors taxonomy table.
	 *
	 * @param string $content     Default cell content.
	 * @param string $column_name Column identifier.
	 * @param int    $term_id     Term ID.
	 * @return string
	 */
	function render_author_term_list_column( $content, $column_name, $term_id ) {
		if ( 'theme_author_designation' === $column_name ) {
			$designation = trim( (string) get_term_meta( $term_id, '_theme_author_designation', true ) );
			return '' !== $designation ? esc_html( $designation ) : '—';
		}

		if ( 'theme_author_tracked' === $column_name ) {
			$count_query = new WP_Query(
				array(
					'post_type'      => 'post',
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => false,
					'meta_key'       => 'theme_byline_ref',
					'meta_value'     => 'term:' . (int) $term_id,
				)
			);
			return esc_html( (string) (int) $count_query->found_posts );
		}

		return $content;
	}
}
add_filter( 'manage_author_profile_custom_column', 'render_author_term_list_column', 10, 3 );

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
			$type_tag = 'term' === $byline['backend_author']['type']
				? __( 'Author', 'prothom-alo' )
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
	 * Scalable server-side typeahead search returning matching WP Users and Authors taxonomy terms.
	 */
	function handle_search_post_byline_authors_ajax() {
		check_ajax_referer( 'theme_post_byline_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$search = isset( $_GET['search'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['search'] ) ) ) : '';
		if ( '' === $search ) {
			wp_send_json_success( array( 'authors' => array() ) );
		}

		$results = array();

		$user_query = new WP_User_Query(
			array(
				'number'         => 10,
				'orderby'        => 'display_name',
				'order'          => 'ASC',
				'search'         => '*' . $search . '*',
				'search_columns' => array( 'display_name', 'user_nicename', 'user_login', 'user_email' ),
			)
		);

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

		$terms = get_terms(
			array(
				'taxonomy'   => 'author_profile',
				'hide_empty' => false,
				'number'     => 10,
				'search'     => $search,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( ! ( $term instanceof WP_Term ) ) {
					continue;
				}
				$results[] = array(
					'ref'         => 'term:' . (int) $term->term_id,
					'type'        => 'term',
					'id'          => (int) $term->term_id,
					'name'        => wp_strip_all_tags( (string) $term->name ),
					'slug'        => (string) $term->slug,
					'designation' => trim( (string) get_term_meta( $term->term_id, '_theme_author_designation', true ) ),
				);
			}
		}

		wp_send_json_success( array( 'authors' => $results ) );
	}
}
add_action( 'wp_ajax_search_post_byline_authors', 'handle_search_post_byline_authors_ajax' );

if ( ! function_exists( 'handle_create_author_term_quick_ajax' ) ) {
	/**
	 * Quickly add a new Authors taxonomy term from the post editor typeahead bar when no match exists.
	 */
	function handle_create_author_term_quick_ajax() {
		check_ajax_referer( 'theme_post_byline_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$name        = isset( $_POST['name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['name'] ) ) ) : '';
		$designation = isset( $_POST['designation'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['designation'] ) ) ) : '';

		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Author name is required.', 'prothom-alo' ) ), 400 );
		}

		$inserted = wp_insert_term( $name, 'author_profile' );
		if ( is_wp_error( $inserted ) ) {
			if ( 'term_exists' === $inserted->get_error_code() ) {
				$existing_id = absint( $inserted->get_error_data() );
				if ( $existing_id > 0 ) {
					$profile = get_author_profile_by_ref( 'term:' . $existing_id );
					if ( $profile ) {
						wp_send_json_success( array( 'author' => $profile ) );
					}
				}
			}
			wp_send_json_error( array( 'message' => $inserted->get_error_message() ), 500 );
		}

		$term_id = is_array( $inserted ) && isset( $inserted['term_id'] ) ? absint( $inserted['term_id'] ) : 0;
		if ( $term_id > 0 && '' !== $designation ) {
			update_term_meta( $term_id, '_theme_author_designation', $designation );
		}

		$profile = $term_id > 0 ? get_author_profile_by_ref( 'term:' . $term_id ) : null;
		if ( ! $profile ) {
			wp_send_json_error( array( 'message' => __( 'Created author could not be loaded.', 'prothom-alo' ) ), 500 );
		}

		wp_send_json_success( array( 'author' => $profile ) );
	}
}
add_action( 'wp_ajax_create_author_term_quick', 'handle_create_author_term_quick_ajax' );
