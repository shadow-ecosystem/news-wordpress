<?php
/**
 * Helper functions and renderers for Collection Variant I (Tabbed Top-5 Ranked List).
 */

if ( ! function_exists( 'get_collection_display_title' ) ) {
	/**
	 * Retrieve optional display/tab label for a Collection post, falling back to post title.
	 *
	 * @param int $collection_id Collection post ID.
	 * @return string
	 */
	function get_collection_display_title( $collection_id ) {
		$collection_id = absint( $collection_id );
		if ( $collection_id <= 0 ) {
			return '';
		}

		$custom_label = trim( (string) get_post_meta( $collection_id, '_theme_collection_display_title', true ) );
		if ( '' !== $custom_label ) {
			return $custom_label;
		}

		return trim( wp_strip_all_tags( (string) get_the_title( $collection_id ) ) );
	}
}

if ( ! function_exists( 'parse_collection_tab_label_overrides' ) ) {
	/**
	 * Parse optional slash- or pipe-separated tab labels from block Name attribute when >= 2 labels are supplied.
	 *
	 * @param string $section_name Raw block Name attribute.
	 * @return array<int, string>
	 */
	function parse_collection_tab_label_overrides( $section_name ) {
		$trimmed = trim( (string) $section_name );
		if ( '' === $trimmed || ! preg_match( '/[\/|]/', $trimmed ) ) {
			return array();
		}

		$parts  = preg_split( '/\s*[\/|]+\s*/u', $trimmed );
		$labels = array();
		if ( is_array( $parts ) ) {
			foreach ( $parts as $part ) {
				$clean = trim( (string) $part );
				if ( '' !== $clean ) {
					$labels[] = $clean;
				}
			}
		}

		return count( $labels ) >= 2 ? $labels : array();
	}
}

if ( ! function_exists( 'resolve_collection_tabbed_panels' ) ) {
	/**
	 * Resolve nested Collections (or flat fallback stories) into up to 5-item ranked tabs.
	 *
	 * @param int                             $collection_id Parent collection post ID.
	 * @param array<int, array<string, mixed>> $items         Resolved parent collection items.
	 * @param array<int, int>                 $visited_ids   Recursion guard collection IDs.
	 * @param string                          $section_name  Optional block Name attribute.
	 * @param string                          $fallback_name Fallback tab label for flat collections.
	 * @return array<int, array{id: int, label: string, stories: array<int, array<string, mixed>>}>
	 */
	function resolve_collection_tabbed_panels( $collection_id, $items, $visited_ids = array(), $section_name = '', $fallback_name = '' ) {
		if ( ! function_exists( 'partition_collection_hero_items' ) ) {
			return array();
		}

		$tab_overrides = parse_collection_tab_label_overrides( $section_name );
		$tabs          = array();
		$tab_index     = 0;

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || 'collection' !== ( isset( $item['type'] ) ? (string) $item['type'] : '' ) ) {
				continue;
			}

			$nested_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $nested_id <= 0 || in_array( $nested_id, $visited_ids, true ) ) {
				continue;
			}

			$nested_post = get_post( $nested_id );
			if ( ! ( $nested_post instanceof WP_Post ) || 'collection' !== $nested_post->post_type || 'trash' === $nested_post->post_status ) {
				continue;
			}

			if ( 'publish' !== $nested_post->post_status && ! current_user_can( 'read_post', $nested_id ) ) {
				continue;
			}

			$nested_visited = array_merge( $visited_ids, array( $nested_id ) );
			$nested_items   = function_exists( 'get_saved_collection_items' ) ? get_saved_collection_items( $nested_id ) : array();
			$partitioned    = partition_collection_hero_items( $nested_items, $nested_visited );
			$stories        = array_slice( $partitioned['stories'], 0, 5 );

			$label = isset( $tab_overrides[ $tab_index ] )
				? $tab_overrides[ $tab_index ]
				: get_collection_display_title( $nested_id );

			if ( '' === $label ) {
				$label = sprintf( __( 'Tab %d', 'prothom-alo' ), $tab_index + 1 );
			}

			$tabs[] = array(
				'id'      => $nested_id,
				'label'   => $label,
				'stories' => $stories,
			);
			++$tab_index;
		}

		if ( ! empty( $tabs ) ) {
			return $tabs;
		}

		$flat_partition = partition_collection_hero_items( $items, $visited_ids );
		$flat_stories   = array_slice( $flat_partition['stories'], 0, 5 );
		if ( empty( $flat_stories ) ) {
			return array();
		}

		$single_label = trim( (string) $section_name );
		if ( '' === $single_label ) {
			$single_label = get_collection_display_title( $collection_id );
		}
		if ( '' === $single_label ) {
			$single_label = trim( (string) $fallback_name );
		}

		return array(
			array(
				'id'      => absint( $collection_id ),
				'label'   => $single_label,
				'stories' => $flat_stories,
			),
		);
	}
}

if ( ! function_exists( 'render_collection_ranked_story_row' ) ) {
	/**
	 * Render a single ranked headline row with Bengali numeral (১–৫) for Variant I.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param int                  $rank_number 1-based item rank.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_ranked_story_row( $story, $rank_number, $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$title     = isset( $story['title'] ) ? trim( (string) $story['title'] ) : '';
		$permalink = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		if ( '' === $title ) {
			return '';
		}

		$numeral = function_exists( 'convert_digits_to_bengali' )
			? convert_digits_to_bengali( absint( $rank_number ) )
			: (string) absint( $rank_number );

		$headline_inner = '<span class="vi-headline-text">' . esc_html( $title ) . '</span>';
		$title_link     = '' !== $permalink
			? '<a class="vi-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vi-title-link">' . $headline_inner . '</span>';

		return '<div class="vi-story-row">'
			. '<div class="vi-story-inner">'
			. '<span class="vi-rank-num" aria-hidden="true">' . esc_html( $numeral ) . '</span>'
			. '<h3 class="vi-headline">' . $title_link . '</h3>'
			. '</div>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_ranked_tabs_section' ) ) {
	/**
	 * Render the complete Variant I tabbed top-5 section markup.
	 *
	 * @param array<int, array{id: int, label: string, stories: array<int, array<string, mixed>>}> $tabs          Resolved tabs.
	 * @param int                                                                                  $collection_id Parent collection ID.
	 * @param string                                                                               $variant       Variant slug.
	 * @param string                                                                               $link_target   Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_ranked_tabs_section( $tabs, $collection_id, $variant = 'variant-i', $link_target = '' ) {
		if ( empty( $tabs ) ) {
			return '';
		}

		static $instance_seq = 0;
		++$instance_seq;
		$uid = 'vi-tabs-' . absint( $collection_id ) . '-' . $instance_seq;

		$tab_buttons = '';
		$tab_panels  = '';

		foreach ( array_values( $tabs ) as $index => $tab ) {
			$is_active  = 0 === $index;
			$tab_id     = $uid . '-tab-' . $index;
			$panel_id   = $uid . '-panel-' . $index;
			$tab_label  = isset( $tab['label'] ) ? (string) $tab['label'] : '';
			$stories    = isset( $tab['stories'] ) && is_array( $tab['stories'] ) ? $tab['stories'] : array();
			$btn_class  = 'vi-tab-btn' . ( $is_active ? ' is-active' : '' );
			$pane_class = 'vi-tab-panel' . ( $is_active ? ' is-active' : '' );

			if ( '' !== $tab_label ) {
				$tab_buttons .= '<h2 class="vi-tab-heading">'
					. '<button type="button"'
					. ' class="' . esc_attr( $btn_class ) . '"'
					. ' role="tab"'
					. ' id="' . esc_attr( $tab_id ) . '"'
					. ' aria-controls="' . esc_attr( $panel_id ) . '"'
					. ' aria-selected="' . ( $is_active ? 'true' : 'false' ) . '"'
					. ' tabindex="' . ( $is_active ? '0' : '-1' ) . '">'
					. esc_html( $tab_label )
					. '</button>'
					. '</h2>';
			}

			$rows_html = '';
			foreach ( array_values( $stories ) as $rank_index => $story ) {
				$rows_html .= render_collection_ranked_story_row( $story, $rank_index + 1, $link_target );
			}

			if ( '' === $rows_html ) {
				$rows_html = '<p class="vi-empty-tab">' . esc_html__( 'No stories in this tab yet.', 'prothom-alo' ) . '</p>';
			}

			$tab_panels .= '<div'
				. ' class="' . esc_attr( $pane_class ) . '"'
				. ' role="tabpanel"'
				. ' id="' . esc_attr( $panel_id ) . '"'
				. ( '' !== $tab_label ? ' aria-labelledby="' . esc_attr( $tab_id ) . '"' : '' )
				. ( ! $is_active ? ' hidden' : '' )
				. '>'
				. '<div class="vi-stories-list">' . $rows_html . '</div>'
				. '</div>';
		}

		$header_html = '' !== $tab_buttons
			? '<div class="vi-tabs-bar" role="tablist">' . $tab_buttons . '</div>'
			: '';

		return '<section class="theme-widget theme-widget-collection is-variant-i ranked-tabs-root"'
			. ' data-collection-id="' . esc_attr( (string) absint( $collection_id ) ) . '"'
			. ' data-variant="' . esc_attr( $variant ) . '"'
			. ' data-vi-tabs>'
			. $header_html
			. '<div class="vi-panels">' . $tab_panels . '</div>'
			. '</section>';
	}
}
