<?php
/**
 * Auto & Hybrid Collection query engine, rule sanitization, SQL author filtering,
 * and positioned manual slot merging.
 */

if ( ! function_exists( 'register_collection_auto_meta' ) ) {
	/**
	 * Register collection source mode ('manual' or 'auto') and auto query rules metadata.
	 */
	function register_collection_auto_meta() {
		register_post_meta(
			'collection',
			'_theme_collection_source_mode',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'manual',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'sanitize_collection_source_mode',
			)
		);

		register_post_meta(
			'collection',
			'_theme_collection_auto_rules',
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(),
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'sanitize_collection_auto_rules',
			)
		);
	}
}
add_action( 'init', 'register_collection_auto_meta' );

if ( ! function_exists( 'sanitize_collection_source_mode' ) ) {
	/**
	 * Normalize collection mode key to 'manual' or 'auto'.
	 *
	 * @param mixed $raw_mode Raw source mode string.
	 * @return string
	 */
	function sanitize_collection_source_mode( $raw_mode ) {
		return 'auto' === sanitize_key( (string) $raw_mode ) ? 'auto' : 'manual';
	}
}

if ( ! function_exists( 'get_default_collection_auto_rules' ) ) {
	/**
	 * Return canonical default structure for Auto collection rules.
	 *
	 * @return array<string, mixed>
	 */
	function get_default_collection_auto_rules() {
		return array(
			'include' => array(
				'categories' => array(),
				'tags'       => array(),
				'authors'    => array(),
				'templates'  => array(),
			),
			'exclude' => array(
				'categories' => array(),
				'tags'       => array(),
				'authors'    => array(),
				'templates'  => array(),
			),
			'limit'   => 10,
			'orderby' => 'date',
			'order'   => 'DESC',
		);
	}
}

if ( ! function_exists( 'sanitize_collection_author_ref_list' ) ) {
	/**
	 * Sanitize an array of canonical author references ('user:<id>' or 'term:<id>').
	 *
	 * @param mixed $raw_list Raw array of author reference strings.
	 * @return array<int, string>
	 */
	function sanitize_collection_author_ref_list( $raw_list ) {
		if ( ! is_array( $raw_list ) ) {
			return array();
		}

		$clean = array();
		foreach ( $raw_list as $entry ) {
			$val = trim( sanitize_text_field( (string) $entry ) );
			if ( preg_match( '/^(user|term):([1-9][0-9]*)$/', $val, $matches ) ) {
				$canonical = $matches[1] . ':' . absint( $matches[2] );
				if ( ! in_array( $canonical, $clean, true ) ) {
					$clean[] = $canonical;
				}
			}
		}

		return $clean;
	}
}

if ( ! function_exists( 'sanitize_collection_term_id_list' ) ) {
	/**
	 * Sanitize an array of unique positive taxonomy term IDs.
	 *
	 * @param mixed $raw_list Raw term IDs.
	 * @return array<int, int>
	 */
	function sanitize_collection_term_id_list( $raw_list ) {
		if ( ! is_array( $raw_list ) ) {
			return array();
		}

		$clean = array();
		foreach ( $raw_list as $raw_id ) {
			$tid = absint( $raw_id );
			if ( $tid > 0 && ! in_array( $tid, $clean, true ) ) {
				$clean[] = $tid;
			}
		}

		return $clean;
	}
}

if ( ! function_exists( 'get_collection_post_template_choices' ) ) {
	/**
	 * Return canonical post template slug => label options available for Auto filters.
	 *
	 * @return array<string, string>
	 */
	function get_collection_post_template_choices() {
		$choices = array(
			'default' => __( 'Standard (Default)', 'prothom-alo' ),
		);

		$theme = function_exists( 'wp_get_theme' ) ? wp_get_theme() : null;
		if ( $theme && method_exists( $theme, 'get_page_templates' ) ) {
			$post_templates = $theme->get_page_templates( null, 'post' );
			if ( is_array( $post_templates ) ) {
				foreach ( $post_templates as $slug => $label ) {
					$clean_slug = trim( sanitize_text_field( (string) $slug ) );
					if ( '' !== $clean_slug && 'default' !== $clean_slug && is_scalar( $label ) ) {
						$choices[ $clean_slug ] = wp_strip_all_tags( (string) $label );
					}
				}
			}
		}

		if ( function_exists( 'get_virtual_post_templates' ) ) {
			foreach ( get_virtual_post_templates() as $slug => $label ) {
				$clean_slug = trim( sanitize_text_field( (string) $slug ) );
				if ( '' !== $clean_slug && 'default' !== $clean_slug && ! isset( $choices[ $clean_slug ] ) ) {
					$choices[ $clean_slug ] = wp_strip_all_tags( (string) $label );
				}
			}
		}

		return $choices;
	}
}

if ( ! function_exists( 'sanitize_collection_template_slug_list' ) ) {
	/**
	 * Sanitize an array of registered post template slugs ('default', 'video', 'photo', etc.).
	 *
	 * @param mixed $raw_list Raw template slug values.
	 * @return array<int, string>
	 */
	function sanitize_collection_template_slug_list( $raw_list ) {
		if ( ! is_array( $raw_list ) ) {
			return array();
		}

		$allowed = get_collection_post_template_choices();
		$clean   = array();

		foreach ( $raw_list as $raw_slug ) {
			$slug = trim( sanitize_text_field( (string) $raw_slug ) );
			if ( '' !== $slug && isset( $allowed[ $slug ] ) && ! in_array( $slug, $clean, true ) ) {
				$clean[] = $slug;
			}
		}

		return $clean;
	}
}

if ( ! function_exists( 'sanitize_collection_auto_rules' ) ) {
	/**
	 * Sanitize Include/Exclude filters, limit, orderby, and order direction for Auto collections.
	 *
	 * @param mixed $raw_rules JSON string or array of auto rules.
	 * @return array<string, mixed>
	 */
	function sanitize_collection_auto_rules( $raw_rules ) {
		if ( is_string( $raw_rules ) ) {
			$decoded = json_decode( wp_unslash( $raw_rules ), true );
			$rules   = is_array( $decoded ) ? $decoded : array();
		} elseif ( is_array( $raw_rules ) ) {
			$rules = $raw_rules;
		} else {
			return get_default_collection_auto_rules();
		}

		$raw_inc = isset( $rules['include'] ) && is_array( $rules['include'] ) ? $rules['include'] : array();
		$raw_exc = isset( $rules['exclude'] ) && is_array( $rules['exclude'] ) ? $rules['exclude'] : array();

		$allowed_orderby = array( 'date', 'title', 'read_count', 'comment_count' );
		$raw_orderby     = isset( $rules['orderby'] ) ? sanitize_key( (string) $rules['orderby'] ) : 'date';
		$orderby         = in_array( $raw_orderby, $allowed_orderby, true ) ? $raw_orderby : 'date';
		$order           = isset( $rules['order'] ) && 'ASC' === strtoupper( trim( (string) $rules['order'] ) ) ? 'ASC' : 'DESC';

		$limit = 10;
		if ( array_key_exists( 'limit', $rules ) && '' !== (string) $rules['limit'] && is_numeric( $rules['limit'] ) ) {
			$limit = max( 0, min( 100, (int) $rules['limit'] ) );
		}

		return array(
			'include' => array(
				'categories' => sanitize_collection_term_id_list( $raw_inc['categories'] ?? array() ),
				'tags'       => sanitize_collection_term_id_list( $raw_inc['tags'] ?? array() ),
				'authors'    => sanitize_collection_author_ref_list( $raw_inc['authors'] ?? array() ),
				'templates'  => sanitize_collection_template_slug_list( $raw_inc['templates'] ?? array() ),
			),
			'exclude' => array(
				'categories' => sanitize_collection_term_id_list( $raw_exc['categories'] ?? array() ),
				'tags'       => sanitize_collection_term_id_list( $raw_exc['tags'] ?? array() ),
				'authors'    => sanitize_collection_author_ref_list( $raw_exc['authors'] ?? array() ),
				'templates'  => sanitize_collection_template_slug_list( $raw_exc['templates'] ?? array() ),
			),
			'limit'   => $limit,
			'orderby' => $orderby,
			'order'   => $order,
		);
	}
}

if ( ! function_exists( 'get_collection_source_mode' ) ) {
	/**
	 * Read normalized source mode ('manual' or 'auto') for a Collection.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return string
	 */
	function get_collection_source_mode( $collection_id ) {
		return sanitize_collection_source_mode( get_post_meta( absint( $collection_id ), '_theme_collection_source_mode', true ) );
	}
}

if ( ! function_exists( 'get_collection_auto_rules' ) ) {
	/**
	 * Read sanitized Auto query rules for a Collection.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return array<string, mixed>
	 */
	function get_collection_auto_rules( $collection_id ) {
		$raw = get_post_meta( absint( $collection_id ), '_theme_collection_auto_rules', true );
		return sanitize_collection_auto_rules( $raw );
	}
}

if ( ! function_exists( 'build_author_ref_sql_condition' ) ) {
	/**
	 * Build a SQL condition matching WP User IDs (byline ref or post_author fallback) and Author term refs.
	 *
	 * @param array<int, string> $refs       Canonical references ('user:<id>' or 'term:<id>').
	 * @param string             $meta_alias Joined postmeta table alias.
	 * @return string SQL predicate inside parentheses, or '' if empty.
	 */
	function build_author_ref_sql_condition( $refs, $meta_alias ) {
		global $wpdb;

		$ref_strings = array();
		$user_ids    = array();

		foreach ( $refs as $ref ) {
			if ( preg_match( '/^(user|term):([1-9][0-9]*)$/', $ref, $matches ) ) {
				$ref_strings[] = $ref;
				if ( 'user' === $matches[1] ) {
					$user_ids[] = absint( $matches[2] );
				}
			}
		}

		if ( empty( $ref_strings ) ) {
			return '';
		}

		$placeholders = implode( ', ', array_fill( 0, count( $ref_strings ), '%s' ) );
		$parts        = array(
			$wpdb->prepare( "COALESCE({$meta_alias}.meta_value, '') IN ({$placeholders})", $ref_strings ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( ! empty( $user_ids ) ) {
			$user_placeholders = implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) );
			$parts[]           = $wpdb->prepare(
				"( ( {$meta_alias}.meta_value IS NULL OR {$meta_alias}.meta_value = '' ) AND {$wpdb->posts}.post_author IN ({$user_placeholders}) )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_ids
			);
		}

		return '( ' . implode( ' OR ', $parts ) . ' )';
	}
}

if ( ! function_exists( 'filter_collection_auto_author_clauses' ) ) {
	/**
	 * Filter WP_Query SQL clauses to include/exclude WP Users and Authors taxonomy terms seamlessly.
	 *
	 * @param array<string, string> $clauses Query SQL clauses.
	 * @param WP_Query              $query   WP_Query instance.
	 * @return array<string, string>
	 */
	function filter_collection_auto_author_clauses( $clauses, $query ) {
		if ( ! ( $query instanceof WP_Query ) ) {
			return $clauses;
		}

		$author_filter = $query->get( 'theme_collection_author_filter' );
		if ( ! is_array( $author_filter ) ) {
			return $clauses;
		}

		$inc_refs = sanitize_collection_author_ref_list( $author_filter['include'] ?? array() );
		$exc_refs = sanitize_collection_author_ref_list( $author_filter['exclude'] ?? array() );

		if ( empty( $inc_refs ) && empty( $exc_refs ) ) {
			return $clauses;
		}

		global $wpdb;
		$alias = 'theme_col_bref';

		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS {$alias} ON ({$wpdb->posts}.ID = {$alias}.post_id AND {$alias}.meta_key = 'theme_byline_ref')";

		if ( ! empty( $inc_refs ) ) {
			$inc_sql = build_author_ref_sql_condition( $inc_refs, $alias );
			if ( '' !== $inc_sql ) {
				$clauses['where'] .= ' AND ' . $inc_sql;
			}
		}

		if ( ! empty( $exc_refs ) ) {
			$exc_sql = build_author_ref_sql_condition( $exc_refs, $alias );
			if ( '' !== $exc_sql ) {
				$clauses['where'] .= ' AND NOT ' . $exc_sql;
			}
		}

		if ( false === stripos( (string) $clauses['groupby'], "{$wpdb->posts}.ID" ) ) {
			$clauses['groupby'] = '' !== trim( (string) $clauses['groupby'] )
				? $clauses['groupby'] . ", {$wpdb->posts}.ID"
				: "{$wpdb->posts}.ID";
		}

		return $clauses;
	}
}
add_filter( 'posts_clauses', 'filter_collection_auto_author_clauses', 10, 2 );

if ( ! function_exists( 'filter_collection_auto_template_clauses' ) ) {
	/**
	 * Filter WP_Query SQL clauses to include/exclude post templates cleanly (treating empty/missing meta as 'default').
	 *
	 * @param array<string, string> $clauses Query SQL clauses.
	 * @param WP_Query              $query   WP_Query instance.
	 * @return array<string, string>
	 */
	function filter_collection_auto_template_clauses( $clauses, $query ) {
		if ( ! ( $query instanceof WP_Query ) ) {
			return $clauses;
		}

		$template_filter = $query->get( 'theme_collection_template_filter' );
		if ( ! is_array( $template_filter ) ) {
			return $clauses;
		}

		$inc_templates = sanitize_collection_template_slug_list( $template_filter['include'] ?? array() );
		$exc_templates = sanitize_collection_template_slug_list( $template_filter['exclude'] ?? array() );

		if ( empty( $inc_templates ) && empty( $exc_templates ) ) {
			return $clauses;
		}

		global $wpdb;
		$alias = 'theme_col_tpl';

		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS {$alias} ON ({$wpdb->posts}.ID = {$alias}.post_id AND {$alias}.meta_key = '_wp_page_template')";

		$expr = "COALESCE(NULLIF({$alias}.meta_value, ''), 'default')";

		if ( ! empty( $inc_templates ) ) {
			$inc_placeholders = implode( ', ', array_fill( 0, count( $inc_templates ), '%s' ) );
			$clauses['where'] .= ' AND ' . $wpdb->prepare( "{$expr} IN ({$inc_placeholders})", $inc_templates ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		if ( ! empty( $exc_templates ) ) {
			$exc_placeholders = implode( ', ', array_fill( 0, count( $exc_templates ), '%s' ) );
			$clauses['where'] .= ' AND ' . $wpdb->prepare( "{$expr} NOT IN ({$exc_placeholders})", $exc_templates ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		if ( false === stripos( (string) $clauses['groupby'], "{$wpdb->posts}.ID" ) ) {
			$clauses['groupby'] = '' !== trim( (string) $clauses['groupby'] )
				? $clauses['groupby'] . ", {$wpdb->posts}.ID"
				: "{$wpdb->posts}.ID";
		}

		return $clauses;
	}
}
add_filter( 'posts_clauses', 'filter_collection_auto_template_clauses', 12, 2 );

if ( ! function_exists( 'filter_collection_auto_read_sort_clauses' ) ) {
	/**
	 * Sort Auto Collection WP_Query results by stored read count while keeping unread posts included (as 0).
	 *
	 * @param array<string, string> $clauses Query SQL clauses.
	 * @param WP_Query              $query   WP_Query instance.
	 * @return array<string, string>
	 */
	function filter_collection_auto_read_sort_clauses( $clauses, $query ) {
		if ( ! ( $query instanceof WP_Query ) ) {
			return $clauses;
		}

		$raw_dir = $query->get( 'theme_collection_read_sort' );
		if ( ! is_string( $raw_dir ) || '' === $raw_dir ) {
			return $clauses;
		}

		$direction = 'ASC' === strtoupper( trim( $raw_dir ) ) ? 'ASC' : 'DESC';

		global $wpdb;
		$alias = 'theme_col_reads';

		$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS {$alias} ON ({$wpdb->posts}.ID = {$alias}.post_id AND {$alias}.meta_key = '_theme_post_read_count')";

		if ( false === stripos( (string) $clauses['groupby'], "{$wpdb->posts}.ID" ) ) {
			$clauses['groupby'] = '' !== trim( (string) $clauses['groupby'] )
				? $clauses['groupby'] . ", {$wpdb->posts}.ID"
				: "{$wpdb->posts}.ID";
		}

		$clauses['orderby'] = "MAX(COALESCE(CAST({$alias}.meta_value AS UNSIGNED), 0)) {$direction}, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC";

		return $clauses;
	}
}
add_filter( 'posts_clauses', 'filter_collection_auto_read_sort_clauses', 15, 2 );

if ( ! function_exists( 'resolve_collection_auto_orderby_args' ) ) {
	/**
	 * Map Auto Collection sort keys cleanly onto WP_Query orderby arrays.
	 *
	 * @param string $orderby Sanitized sort field key.
	 * @param string $order   Sanitized sort direction ('ASC' or 'DESC').
	 * @return array<string, string>
	 */
	function resolve_collection_auto_orderby_args( $orderby, $order ) {
		$direction = 'ASC' === strtoupper( trim( (string) $order ) ) ? 'ASC' : 'DESC';
		$mapping   = array(
			'title'         => array(
				'title' => $direction,
				'ID'    => 'DESC',
			),
			'comment_count' => array(
				'comment_count' => $direction,
				'date'          => 'DESC',
				'ID'            => 'DESC',
			),
			'read_count'    => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'date'          => array(
				'date' => $direction,
				'ID'   => $direction,
			),
		);

		return isset( $mapping[ $orderby ] ) ? $mapping[ $orderby ] : $mapping['date'];
	}
}

if ( ! function_exists( 'query_collection_auto_posts' ) ) {
	/**
	 * Fetch and normalize matching auto posts for a Collection while excluding any manually placed post IDs.
	 *
	 * @param array<string, mixed> $rules              Sanitized Auto rules array.
	 * @param array<int, int>      $excluded_post_ids  Post IDs manually positioned inside this collection.
	 * @param int                  $exclude_collection Current Collection ID for cross-usage counts.
	 * @return array<int, array<string, mixed>>
	 */
	function query_collection_auto_posts( $rules, $excluded_post_ids = array(), $exclude_collection = 0 ) {
		$norm      = sanitize_collection_auto_rules( $rules );
		$limit     = isset( $norm['limit'] ) ? absint( $norm['limit'] ) : 10;
		$max_fetch = 0 === $limit ? 100 : max( 1, min( 100, $limit ) );

		$tax_query = array();

		if ( ! empty( $norm['include']['categories'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'category',
				'field'    => 'term_id',
				'terms'    => $norm['include']['categories'],
				'operator' => 'IN',
			);
		}
		if ( ! empty( $norm['exclude']['categories'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'category',
				'field'    => 'term_id',
				'terms'    => $norm['exclude']['categories'],
				'operator' => 'NOT IN',
			);
		}
		if ( ! empty( $norm['include']['tags'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'term_id',
				'terms'    => $norm['include']['tags'],
				'operator' => 'IN',
			);
		}
		if ( ! empty( $norm['exclude']['tags'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'term_id',
				'terms'    => $norm['exclude']['tags'],
				'operator' => 'NOT IN',
			);
		}

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $max_fetch,
			'orderby'             => resolve_collection_auto_orderby_args( $norm['orderby'], $norm['order'] ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		if ( 'read_count' === $norm['orderby'] ) {
			$query_args['theme_collection_read_sort'] = $norm['order'];
		}

		$inc_templates = $norm['include']['templates'];
		$exc_templates = $norm['exclude']['templates'];
		if ( ! empty( $inc_templates ) || ! empty( $exc_templates ) ) {
			$query_args['theme_collection_template_filter'] = array(
				'include' => $inc_templates,
				'exclude' => $exc_templates,
			);
		}

		$clean_excluded_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $excluded_post_ids ) ) ) );
		if ( ! empty( $clean_excluded_ids ) ) {
			$query_args['post__not_in'] = $clean_excluded_ids;
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query_args['tax_query'] = $tax_query;
		}

		$inc_authors = $norm['include']['authors'];
		$exc_authors = $norm['exclude']['authors'];
		if ( ! empty( $inc_authors ) || ! empty( $exc_authors ) ) {
			$query_args['theme_collection_author_filter'] = array(
				'include' => $inc_authors,
				'exclude' => $exc_authors,
			);
		}

		$query        = new WP_Query( $query_args );
		$usage_counts = function_exists( 'get_post_collection_usage_counts' ) ? get_post_collection_usage_counts( $exclude_collection ) : array();
		$results      = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_obj ) {
				if ( ! ( $post_obj instanceof WP_Post ) ) {
					continue;
				}
				$other_cnt          = isset( $usage_counts[ (int) $post_obj->ID ] ) ? $usage_counts[ (int) $post_obj->ID ] : 0;
				$summary            = function_exists( 'format_collection_post_summary' )
					? format_collection_post_summary( $post_obj, array(), null, $other_cnt )
					: array();
				if ( ! empty( $summary ) ) {
					$summary['origin']  = 'auto';
					$summary['pinned']  = false;
					$summary['devices'] = function_exists( 'get_collection_device_options' ) ? get_collection_device_options() : array( 'mobile', 'tablet', 'desktop' );
					$results[]          = $summary;
				}
			}
		}

		return $results;
	}
}

if ( ! function_exists( 'merge_collection_auto_and_manual_items' ) ) {
	/**
	 * Merge ordered Auto posts with positioned Manual items (news, widgets, sidebars, or nested collections).
	 *
	 * @param array<int, array<string, mixed>> $auto_items   Ordered auto post summaries.
	 * @param array<int, array<string, mixed>> $manual_items Enriched manual item summaries with optional 'slot' (1-based).
	 * @return array<int, array<string, mixed>>
	 */
	function merge_collection_auto_and_manual_items( $auto_items, $manual_items ) {
		if ( empty( $manual_items ) ) {
			return array_values( $auto_items );
		}

		$ordered_manual = array_values( $manual_items );
		foreach ( $ordered_manual as $idx => &$entry ) {
			$entry['_sort_order'] = $idx;
			$entry['_target_idx'] = isset( $entry['slot'] ) && absint( $entry['slot'] ) > 0
				? ( absint( $entry['slot'] ) - 1 )
				: $idx;
		}
		unset( $entry );

		usort(
			$ordered_manual,
			static function ( $a, $b ) {
				if ( $a['_target_idx'] !== $b['_target_idx'] ) {
					return $a['_target_idx'] <=> $b['_target_idx'];
				}
				return $a['_sort_order'] <=> $b['_sort_order'];
			}
		);

		$slot_map = array();
		foreach ( $ordered_manual as $entry ) {
			$target = (int) $entry['_target_idx'];
			while ( isset( $slot_map[ $target ] ) ) {
				++$target;
			}
			unset( $entry['_sort_order'], $entry['_target_idx'] );
			$entry['origin']     = 'manual';
			$entry['slot']       = $target + 1;
			$slot_map[ $target ] = $entry;
		}

		$merged     = array();
		$auto_queue = array_values( $auto_items );
		$auto_idx   = 0;
		$auto_total = count( $auto_queue );
		$placed_map = 0;
		$map_total  = count( $slot_map );
		$pos        = 0;

		while ( $auto_idx < $auto_total ) {
			if ( isset( $slot_map[ $pos ] ) ) {
				$merged[] = $slot_map[ $pos ];
				unset( $slot_map[ $pos ] );
				++$placed_map;
			} else {
				$merged[] = $auto_queue[ $auto_idx ];
				++$auto_idx;
			}
			++$pos;
		}

		if ( $placed_map < $map_total && ! empty( $slot_map ) ) {
			ksort( $slot_map );
			foreach ( $slot_map as $remaining_entry ) {
				$merged[] = $remaining_entry;
			}
		}

		return $merged;
	}
}

if ( ! function_exists( 'get_resolved_auto_collection_items' ) ) {
	/**
	 * Resolve full merged feed (Auto query + positioned Manual items, auto-omitting manual posts) for an Auto Collection.
	 *
	 * @param int                             $collection_id  Collection post ID.
	 * @param array<string, mixed>|null       $override_rules Optional unsaved Auto rules for live preview.
	 * @param array<int, array<string, mixed>>|null $override_manual Optional unsaved raw manual items for live preview.
	 * @return array<int, array<string, mixed>>
	 */
	function get_resolved_auto_collection_items( $collection_id, $override_rules = null, $override_manual = null ) {
		$rules  = null !== $override_rules ? sanitize_collection_auto_rules( $override_rules ) : get_collection_auto_rules( $collection_id );
		$manual = null !== $override_manual
			? ( function_exists( 'enrich_sanitized_collection_items' ) ? enrich_sanitized_collection_items( $override_manual, $collection_id ) : array() )
			: ( function_exists( 'get_manual_saved_collection_items' ) ? get_manual_saved_collection_items( $collection_id ) : array() );

		$excluded_post_ids = array();
		foreach ( $manual as $entry ) {
			if ( is_array( $entry ) && isset( $entry['type'] ) && 'post' === $entry['type'] && ! empty( $entry['id'] ) ) {
				$excluded_post_ids[] = absint( $entry['id'] );
			}
		}

		$auto_posts = query_collection_auto_posts( $rules, $excluded_post_ids, $collection_id );
		return merge_collection_auto_and_manual_items( $auto_posts, $manual );
	}
}

if ( ! function_exists( 'get_collection_auto_rule_labels' ) ) {
	/**
	 * Resolve display labels for all selected Include/Exclude term IDs and author references in Auto rules.
	 *
	 * @param array<string, mixed> $rules Sanitized Auto rules array.
	 * @return array<string, array<int, array{id:string|int,label:string,sub:string}>>
	 */
	function get_collection_auto_rule_labels( $rules ) {
		$norm = sanitize_collection_auto_rules( $rules );
		$out  = array(
			'categories' => array(),
			'tags'       => array(),
			'authors'    => array(),
			'templates'  => array(),
		);

		$cat_ids = array_values( array_unique( array_merge( $norm['include']['categories'], $norm['exclude']['categories'] ) ) );
		if ( ! empty( $cat_ids ) ) {
			$cats = get_terms(
				array(
					'taxonomy'   => 'category',
					'include'    => $cat_ids,
					'hide_empty' => false,
				)
			);
			if ( is_array( $cats ) ) {
				foreach ( $cats as $term ) {
					if ( $term instanceof WP_Term ) {
						$out['categories'][ (string) $term->term_id ] = array(
							'id'    => (int) $term->term_id,
							'label' => wp_strip_all_tags( $term->name ),
							'sub'   => $term->slug,
						);
					}
				}
			}
		}

		$tag_ids = array_values( array_unique( array_merge( $norm['include']['tags'], $norm['exclude']['tags'] ) ) );
		if ( ! empty( $tag_ids ) ) {
			$tags = get_terms(
				array(
					'taxonomy'   => 'post_tag',
					'include'    => $tag_ids,
					'hide_empty' => false,
				)
			);
			if ( is_array( $tags ) ) {
				foreach ( $tags as $term ) {
					if ( $term instanceof WP_Term ) {
						$out['tags'][ (string) $term->term_id ] = array(
							'id'    => (int) $term->term_id,
							'label' => wp_strip_all_tags( $term->name ),
							'sub'   => $term->slug,
						);
					}
				}
			}
		}

		$author_refs = array_values( array_unique( array_merge( $norm['include']['authors'], $norm['exclude']['authors'] ) ) );
		foreach ( $author_refs as $ref ) {
			if ( function_exists( 'get_author_profile_by_ref' ) ) {
				$profile = get_author_profile_by_ref( $ref );
				if ( is_array( $profile ) ) {
					$out['authors'][ $ref ] = array(
						'id'    => $ref,
						'label' => (string) $profile['name'],
						'sub'   => 'term' === $profile['type'] ? __( 'Author', 'prothom-alo' ) : __( 'User', 'prothom-alo' ),
					);
				}
			}
		}

		$template_choices = get_collection_post_template_choices();
		$template_slugs   = array_values( array_unique( array_merge( $norm['include']['templates'], $norm['exclude']['templates'] ) ) );
		foreach ( $template_slugs as $tpl_slug ) {
			if ( isset( $template_choices[ $tpl_slug ] ) ) {
				$out['templates'][ $tpl_slug ] = array(
					'id'    => $tpl_slug,
					'label' => $template_choices[ $tpl_slug ],
					'sub'   => __( 'Template', 'prothom-alo' ),
				);
			}
		}

		return $out;
	}
}

if ( ! function_exists( 'handle_search_collection_filter_terms_ajax' ) ) {
	/**
	 * Handle authenticated AJAX search for Categories, Tags, and Authors inside Collection Auto Rules.
	 */
	function handle_search_collection_filter_terms_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$filter_type = isset( $_GET['filter_type'] ) ? sanitize_key( wp_unslash( $_GET['filter_type'] ) ) : 'category';
		$search      = isset( $_GET['search'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['search'] ) ) ) : '';
		$items       = array();

		if ( 'category' === $filter_type || 'tag' === $filter_type ) {
			$taxonomy = 'tag' === $filter_type ? 'post_tag' : 'category';
			$args     = array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 25,
				'orderby'    => 'name',
				'order'      => 'ASC',
			);
			if ( '' !== $search ) {
				$args['search'] = $search;
			}
			$terms = get_terms( $args );
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( $term instanceof WP_Term ) {
						$items[] = array(
							'id'    => (int) $term->term_id,
							'label' => wp_strip_all_tags( $term->name ),
							'sub'   => $term->slug . ' (' . (int) $term->count . ')',
						);
					}
				}
			}
		} elseif ( 'author' === $filter_type ) {
			$user_args = array(
				'number'  => 15,
				'orderby' => 'display_name',
				'order'   => 'ASC',
			);
			if ( '' !== $search ) {
				$user_args['search']         = '*' . $search . '*';
				$user_args['search_columns'] = array( 'display_name', 'user_nicename', 'user_login' );
			}
			$user_query = new WP_User_Query( $user_args );
			foreach ( $user_query->get_results() as $user ) {
				if ( $user instanceof WP_User ) {
					$items[] = array(
						'id'    => 'user:' . (int) $user->ID,
						'label' => (string) $user->display_name,
						'sub'   => __( 'User', 'prothom-alo' ),
					);
				}
			}

			$author_term_args = array(
				'taxonomy'   => 'author_profile',
				'hide_empty' => false,
				'number'     => 15,
				'orderby'    => 'name',
				'order'      => 'ASC',
			);
			if ( '' !== $search ) {
				$author_term_args['search'] = $search;
			}
			$author_terms = get_terms( $author_term_args );
			if ( is_array( $author_terms ) ) {
				foreach ( $author_terms as $term ) {
					if ( $term instanceof WP_Term ) {
						$items[] = array(
							'id'    => 'term:' . (int) $term->term_id,
							'label' => wp_strip_all_tags( $term->name ),
							'sub'   => __( 'Author', 'prothom-alo' ),
						);
					}
				}
			}
		} elseif ( 'template' === $filter_type ) {
			foreach ( get_collection_post_template_choices() as $tpl_slug => $tpl_label ) {
				if ( '' !== $search && false === stripos( $tpl_label, $search ) && false === stripos( $tpl_slug, $search ) ) {
					continue;
				}
				$items[] = array(
					'id'    => $tpl_slug,
					'label' => $tpl_label,
					'sub'   => $tpl_slug,
				);
			}
		}

		wp_send_json_success( array( 'items' => $items ) );
	}
}
add_action( 'wp_ajax_search_collection_filter_terms', 'handle_search_collection_filter_terms_ajax' );

if ( ! function_exists( 'handle_preview_collection_auto_items_ajax' ) ) {
	/**
	 * Handle authenticated AJAX preview requests returning merged Auto + Manual items for Collection Editor.
	 */
	function handle_preview_collection_auto_items_ajax() {
		check_ajax_referer( 'theme_collection_editor_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$collection_id = isset( $_POST['collection_id'] ) ? absint( wp_unslash( $_POST['collection_id'] ) ) : 0;
		$raw_rules     = isset( $_POST['rules'] ) ? (string) $_POST['rules'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_manual    = isset( $_POST['manual_items'] ) ? (string) $_POST['manual_items'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$sanitized_manual = function_exists( 'sanitize_collection_items_payload' )
			? sanitize_collection_items_payload( $raw_manual, $collection_id, false )
			: array();

		$merged = get_resolved_auto_collection_items( $collection_id, $raw_rules, $sanitized_manual );

		wp_send_json_success( array( 'items' => $merged ) );
	}
}
add_action( 'wp_ajax_preview_collection_auto_items', 'handle_preview_collection_auto_items_ajax' );
