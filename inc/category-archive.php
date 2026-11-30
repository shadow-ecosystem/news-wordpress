<?php
/**
 * Helper functions, card renderers, sidebars, and AJAX Load More handler for Category & Archive pages.
 */

if ( ! function_exists( 'adjust_category_archive_query' ) ) {
	/**
	 * Load 20 posts per category/archive page (5 top lead cards + 15 initial feed items).
	 *
	 * @param WP_Query $query Main WP_Query instance.
	 */
	function adjust_category_archive_query( $query ) {
		if ( is_admin() || ! ( $query instanceof WP_Query ) || ! $query->is_main_query() ) {
			return;
		}

		$is_author_term = function_exists( 'get_queried_author_term' ) && null !== get_queried_author_term();
		if ( $is_author_term || $query->is_author() ) {
			return;
		}

		if ( $query->is_archive() ) {
			$query->set( 'posts_per_page', 20 );
			$query->set( 'ignore_sticky_posts', true );
		}
	}
}
add_action( 'pre_get_posts', 'adjust_category_archive_query' );

if ( ! function_exists( 'register_category_archive_sidebars' ) ) {
	/**
	 * Register optional widget areas for Category page top and feed right rails.
	 */
	function register_category_archive_sidebars() {
		register_sidebar(
			array(
				'name'          => __( 'Category Lead Sidebar', 'prothom-alo' ),
				'id'            => 'category-lead-sidebar',
				'description'   => __( 'Optional widgets displayed on the right side of the top Category lead block.', 'prothom-alo' ),
				'before_widget' => '<div id="%1$s" class="cat-sidebar-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="cat-sidebar-widget-title">',
				'after_title'   => '</h3>',
			)
		);

		register_sidebar(
			array(
				'name'          => __( 'Category Feed Sidebar', 'prothom-alo' ),
				'id'            => 'category-feed-sidebar',
				'description'   => __( 'Optional sticky widgets displayed alongside the "আরও" Category feed.', 'prothom-alo' ),
				'before_widget' => '<div id="%1$s" class="cat-sidebar-widget %2$s">',
				'after_widget'  => '</div>',
				'before_title'  => '<h3 class="cat-sidebar-widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'register_category_archive_sidebars' );

if ( ! function_exists( 'get_category_archive_subcategories' ) ) {
	/**
	 * Retrieve direct child category terms for display beneath the Category heading.
	 *
	 * @param int $category_id Parent category ID.
	 * @return array<int, WP_Term>
	 */
	function get_category_archive_subcategories( $category_id ) {
		$category_id = absint( $category_id );
		if ( $category_id <= 0 ) {
			return array();
		}

		$terms = get_categories(
			array(
				'parent'     => $category_id,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);

		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$terms,
				static function ( $term ) {
					return $term instanceof WP_Term;
				}
			)
		);
	}
}

if ( ! function_exists( 'format_category_story_item' ) ) {
	/**
	 * Normalize a WP_Post object into canonical Category card fields.
	 *
	 * @param WP_Post $post_obj WordPress post object.
	 * @return array<string, mixed>
	 */
	function format_category_story_item( $post_obj ) {
		$post_id     = (int) $post_obj->ID;
		$kicker      = trim( (string) get_post_meta( $post_id, 'theme_story_kicker', true ) );
		$raw_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt( $post_id ) ) );
		if ( '' === $raw_excerpt && ! post_password_required( $post_id ) ) {
			$raw_excerpt = trim( wp_strip_all_tags( (string) $post_obj->post_content ) );
		}
		$excerpt    = '' !== $raw_excerpt ? wp_trim_words( $raw_excerpt, 24, '...' ) : '';
		$time_label = function_exists( 'format_collection_hero_relative_time' )
			? format_collection_hero_relative_time( $post_id, '' )
			: '';
		if ( '' === $time_label ) {
			$time_label = (string) get_the_date( 'j F Y', $post_id );
		}
		$badge_meta = function_exists( 'get_post_template_badge_meta' ) ? get_post_template_badge_meta( $post_id ) : null;

		return array(
			'post_id'      => $post_id,
			'title'        => trim( wp_strip_all_tags( (string) get_the_title( $post_id ) ) ),
			'kicker'       => $kicker,
			'excerpt'      => $excerpt,
			'permalink'    => (string) get_permalink( $post_id ),
			'image_id'     => (int) get_post_thumbnail_id( $post_id ),
			'time'         => $time_label,
			'datetime_iso' => (string) get_the_date( 'c', $post_id ),
			'media_type'   => is_array( $badge_meta ) ? (string) $badge_meta['template'] : '',
		);
	}
}

if ( ! function_exists( 'render_category_story_media' ) ) {
	/**
	 * Render a 3:2 story image frame with optional Video/Photo badge overlay.
	 *
	 * @param array<string, mixed> $story      Normalized story data.
	 * @param string               $image_size WordPress attachment size slug.
	 * @param bool                 $eager      Whether image loading should be eager.
	 * @return string
	 */
	function render_category_story_media( $story, $image_size = 'medium_large', $eager = false ) {
		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';
		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';

		$img_html = '';
		if ( $image_id > 0 ) {
			$img_html = (string) wp_get_attachment_image(
				$image_id,
				$image_size,
				false,
				array(
					'class'   => 'cat-card-img',
					'loading' => $eager ? 'eager' : 'lazy',
				)
			);
		}

		return '<div class="cat-image-frame">'
			. $img_html
			. $badge_html
			. '</div>';
	}
}

if ( ! function_exists( 'render_category_headline_markup' ) ) {
	/**
	 * Render optional red kicker dot prefix plus clean headline span/link.
	 *
	 * @param array<string, mixed> $story Normalized story data.
	 * @return string
	 */
	function render_category_headline_markup( $story ) {
		$kicker = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$title  = isset( $story['title'] ) ? (string) $story['title'] : '';

		$inner = '';
		if ( '' !== $kicker ) {
			$inner .= '<span class="cat-card-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$inner .= '<span class="cat-card-title-text">' . esc_html( $title ) . '</span>';

		return '<h3 class="cat-card-headline">'
			. '<a class="cat-card-link" href="' . esc_url( $story['permalink'] ) . '">' . $inner . '</a>'
			. '</h3>';
	}
}

if ( ! function_exists( 'render_category_hero_overlay_card' ) ) {
	/**
	 * Render the featured Category lead overlay card (Card 1 with bottom gradient scrim and white text).
	 *
	 * @param array<string, mixed> $story Normalized story data.
	 * @return string
	 */
	function render_category_hero_overlay_card( $story ) {
		$time_html = '' !== $story['time']
			? '<time class="cat-card-time" datetime="' . esc_attr( $story['datetime_iso'] ) . '">' . esc_html( $story['time'] ) . '</time>'
			: '';

		return '<article class="cat-lead-hero-card">'
			. '<div class="cat-lead-hero-aspect">'
			. '<a class="cat-lead-hero-media-link" href="' . esc_url( $story['permalink'] ) . '" aria-label="' . esc_attr( $story['title'] ) . '">'
			. render_category_story_media( $story, 'large', true )
			. '<span class="cat-lead-hero-scrim" aria-hidden="true"></span>'
			. '</a>'
			. '<div class="cat-lead-hero-overlay">'
			. render_category_headline_markup( $story )
			. $time_html
			. '</div>'
			. '</div>'
			. '</article>';
	}
}

if ( ! function_exists( 'render_category_grid_card' ) ) {
	/**
	 * Render a standard 3:2 grid card with headline, excerpt, and timestamp (Lead Cards 2–5).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $extra_class Optional wrapper CSS classes.
	 * @return string
	 */
	function render_category_grid_card( $story, $extra_class = '' ) {
		$excerpt_html = '' !== $story['excerpt']
			? '<a class="cat-card-excerpt" href="' . esc_url( $story['permalink'] ) . '">' . esc_html( $story['excerpt'] ) . '</a>'
			: '';
		$time_html    = '' !== $story['time']
			? '<div class="cat-card-meta"><time class="cat-card-time" datetime="' . esc_attr( $story['datetime_iso'] ) . '">' . esc_html( $story['time'] ) . '</time></div>'
			: '';

		$thumb_html = '';
		if ( ! empty( $story['image_id'] ) ) {
			$thumb_html = '<a class="cat-grid-thumb-link" href="' . esc_url( $story['permalink'] ) . '">'
				. render_category_story_media( $story, 'medium_large', false )
				. '</a>';
		}

		$classes = trim( 'cat-grid-card ' . $extra_class );

		return '<article class="' . esc_attr( $classes ) . '">'
			. $thumb_html
			. '<div class="cat-grid-card-body">'
			. render_category_headline_markup( $story )
			. $excerpt_html
			. $time_html
			. '</div>'
			. '</article>';
	}
}

if ( ! function_exists( 'render_category_feed_card' ) ) {
	/**
	 * Render a horizontal Category feed row with right-floated 40% 3:2 thumbnail, headline, excerpt, and time.
	 *
	 * @param array<string, mixed> $story Normalized story data.
	 * @return string
	 */
	function render_category_feed_card( $story ) {
		$excerpt_html = '' !== $story['excerpt']
			? '<a class="cat-card-excerpt" href="' . esc_url( $story['permalink'] ) . '">' . esc_html( $story['excerpt'] ) . '</a>'
			: '';
		$time_html    = '' !== $story['time']
			? '<div class="cat-card-meta"><time class="cat-card-time" datetime="' . esc_attr( $story['datetime_iso'] ) . '">' . esc_html( $story['time'] ) . '</time></div>'
			: '';

		$thumb_html = '';
		if ( ! empty( $story['image_id'] ) ) {
			$thumb_html = '<div class="cat-feed-thumb">'
				. '<a class="cat-feed-thumb-link" href="' . esc_url( $story['permalink'] ) . '">'
				. render_category_story_media( $story, 'medium_large', false )
				. '</a>'
				. '</div>';
		}

		return '<article class="cat-feed-card">'
			. '<div class="cat-feed-card-inner">'
			. $thumb_html
			. '<div class="cat-feed-content">'
			. render_category_headline_markup( $story )
			. $excerpt_html
			. $time_html
			. '</div>'
			. '</div>'
			. '</article>';
	}
}

if ( ! function_exists( 'handle_load_more_category_posts_ajax' ) ) {
	/**
	 * Handle authenticated and public AJAX pagination requests for Category/Tag "আরও" feed loading.
	 */
	function handle_load_more_category_posts_ajax() {
		check_ajax_referer( 'theme_category_load_more', 'nonce' );

		$taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : 'category';
		$term_id  = isset( $_POST['term_id'] ) ? absint( wp_unslash( $_POST['term_id'] ) ) : 0;
		$offset   = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
		$per_page = 15;

		$is_valid_term = ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) && 'author' !== $taxonomy && is_taxonomy_viewable( $taxonomy ) && $term_id > 0 );
		if ( ! $is_valid_term || ! ( get_term( $term_id, $taxonomy ) instanceof WP_Term ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid archive request.', 'prothom-alo' ) ), 400 );
		}

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page + 1,
			'offset'              => $offset,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'tax_query'           => array(
				array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => array( $term_id ),
				),
			),
		);

		$posts    = get_posts( $query_args );
		$has_more = count( $posts ) > $per_page;
		if ( $has_more ) {
			$posts = array_slice( $posts, 0, $per_page );
		}

		$html = '';
		foreach ( $posts as $post_obj ) {
			if ( $post_obj instanceof WP_Post ) {
				$story = format_category_story_item( $post_obj );
				$html .= render_category_feed_card( $story );
			}
		}

		wp_send_json_success(
			array(
				'html'       => $html,
				'count'      => count( $posts ),
				'nextOffset' => $offset + count( $posts ),
				'hasMore'    => $has_more,
			)
		);
	}
}
add_action( 'wp_ajax_load_more_category_posts', 'handle_load_more_category_posts_ajax' );
add_action( 'wp_ajax_nopriv_load_more_category_posts', 'handle_load_more_category_posts_ajax' );
