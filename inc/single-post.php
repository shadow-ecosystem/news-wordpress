<?php
/**
 * Helpers, widgets, and SVGs for the Prothom Alo default single-post news details template.
 */

if ( ! function_exists( 'register_single_story_sidebars' ) ) {
	/**
	 * Register optional widget areas for single article sidebars and bottom banner slot.
	 */
	function register_single_story_sidebars() {
		$areas = array(
			array(
				'id'          => 'single-story-right-top',
				'name'        => __( 'Single Story Right Top', 'prothom-alo' ),
				'description' => __( 'Optional widget or banner rendered at the top of the single article right sidebar.', 'prothom-alo' ),
			),
			array(
				'id'          => 'single-story-right-sticky',
				'name'        => __( 'Single Story Right Sticky', 'prothom-alo' ),
				'description' => __( 'Optional sticky widget rendered between related story groups in the single article right sidebar.', 'prothom-alo' ),
			),
			array(
				'id'          => 'single-story-bottom-banner',
				'name'        => __( 'Single Story Bottom Banner', 'prothom-alo' ),
				'description' => __( 'Optional full-width widget rendered above bottom related stories on article pages.', 'prothom-alo' ),
			),
		);

		foreach ( $areas as $area ) {
			register_sidebar(
				array(
					'name'          => $area['name'],
					'id'            => $area['id'],
					'description'   => $area['description'],
					'before_widget' => '<div id="%1$s" class="story-widget-slot %2$s">',
					'after_widget'  => '</div>',
					'before_title'  => '<h3 class="story-widget-title">',
					'after_title'   => '</h3>',
				)
			);
		}
	}
}
add_action( 'widgets_init', 'register_single_story_sidebars' );

if ( ! function_exists( 'format_story_bengali_datetime' ) ) {
	/**
	 * Format a Unix timestamp as Prothom Alo Bengali date and 24-hour time (e.g. '২৯ নভেম্বর ২০২৬, ২৩:২০').
	 *
	 * @param int  $timestamp Unix timestamp (site timezone adjusted or GMT).
	 * @param bool $date_only Whether to omit the time portion.
	 * @return string
	 */
	function format_story_bengali_datetime( $timestamp, $date_only = false ) {
		$ts = (int) $timestamp;
		if ( $ts <= 0 ) {
			return '';
		}

		$months = array(
			1  => 'জানুয়ারি',
			2  => 'ফেব্রুয়ারি',
			3  => 'মার্চ',
			4  => 'এপ্রিল',
			5  => 'মে',
			6  => 'জুন',
			7  => 'জুলাই',
			8  => 'আগস্ট',
			9  => 'সেপ্টেম্বর',
			10 => 'অক্টোবর',
			11 => 'নভেম্বর',
			12 => 'ডিসেম্বর',
		);

		$day   = (int) wp_date( 'j', $ts );
		$month = (int) wp_date( 'n', $ts );
		$year  = wp_date( 'Y', $ts );
		$hm    = wp_date( 'H:i', $ts );

		$to_bn = static function ( $val ) {
			if ( function_exists( 'convert_digits_to_bengali' ) ) {
				return convert_digits_to_bengali( (string) $val );
			}
			return strtr(
				(string) $val,
				array(
					'0' => '০',
					'1' => '১',
					'2' => '২',
					'3' => '৩',
					'4' => '৪',
					'5' => '৫',
					'6' => '৬',
					'7' => '৭',
					'8' => '৮',
					'9' => '৯',
				)
			);
		};

		$month_name = isset( $months[ $month ] ) ? $months[ $month ] : wp_date( 'F', $ts );
		$date_part  = $to_bn( $day ) . ' ' . $month_name . ' ' . $to_bn( $year );

		if ( $date_only ) {
			return $date_part;
		}

		return $date_part . ', ' . $to_bn( $hm );
	}
}

if ( ! function_exists( 'get_story_primary_category' ) ) {
	/**
	 * Retrieve primary category name, link, and term ID for an article post.
	 *
	 * @param int $post_id Post ID.
	 * @return array{id:int,name:string,url:string}|null
	 */
	function get_story_primary_category( $post_id ) {
		$categories = get_the_category( absint( $post_id ) );
		if ( empty( $categories ) || ! is_array( $categories ) ) {
			return null;
		}

		$chosen = null;
		foreach ( $categories as $cat ) {
			if ( ! ( $cat instanceof WP_Term ) ) {
				continue;
			}
			if ( null === $chosen ) {
				$chosen = $cat;
			}
			if ( 'uncategorized' !== $cat->slug ) {
				$chosen = $cat;
				break;
			}
		}

		if ( ! ( $chosen instanceof WP_Term ) ) {
			return null;
		}

		$cat_link = get_category_link( $chosen->term_id );
		return array(
			'id'   => (int) $chosen->term_id,
			'name' => wp_strip_all_tags( $chosen->name ),
			'url'  => is_string( $cat_link ) ? $cat_link : '',
		);
	}
}

if ( ! function_exists( 'get_story_detail_context' ) ) {
	/**
	 * Build normalized display metadata for the single news details template.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	function get_story_detail_context( $post_id ) {
		$post_id          = absint( $post_id );
		$primary_category = get_story_primary_category( $post_id );
		$shoulder         = trim( (string) get_post_meta( $post_id, 'theme_story_kicker', true ) );
		$title            = get_the_title( $post_id );
		$permalink        = (string) get_permalink( $post_id );
		$byline           = function_exists( 'get_post_byline_data' ) ? get_post_byline_data( $post_id ) : array();
		$backend_author   = isset( $byline['backend_author'] ) && is_array( $byline['backend_author'] ) ? $byline['backend_author'] : null;

		$has_custom_avatar = false;
		if ( ! empty( $byline ) && empty( $byline['is_masked'] ) && 'plain' !== ( $byline['mode'] ?? '' ) && $backend_author ) {
			if ( 'term' === $backend_author['type'] && '' !== trim( (string) ( $backend_author['avatar_html'] ?? '' ) ) ) {
				$has_custom_avatar = true;
			} elseif ( '' !== trim( wp_strip_all_tags( (string) ( $backend_author['bio'] ?? '' ) ) ) && '' !== trim( (string) ( $backend_author['avatar_html'] ?? '' ) ) ) {
				$has_custom_avatar = true;
			}
		}

		$pub_ts       = (int) get_post_time( 'U', true, $post_id );
		$mod_ts       = (int) get_post_modified_time( 'U', true, $post_id );
		$has_update   = $mod_ts > ( $pub_ts + 60 );
		$published_bn = format_story_bengali_datetime( $pub_ts, false );
		$updated_bn   = $has_update ? format_story_bengali_datetime( $mod_ts, false ) : $published_bn;

		$image_id      = get_post_thumbnail_id( $post_id );
		$caption_parts = array(
			'text'   => '',
			'credit' => '',
		);
		if ( $image_id > 0 ) {
			if ( function_exists( 'resolve_collection_hero_caption_parts' ) ) {
				$caption_parts = resolve_collection_hero_caption_parts( $image_id, '' );
			} else {
				$caption_parts['text'] = trim( (string) wp_get_attachment_caption( $image_id ) );
			}
		}

		$raw_tags = get_the_tags( $post_id );
		$tags     = array();
		if ( is_array( $raw_tags ) ) {
			foreach ( $raw_tags as $tag ) {
				if ( $tag instanceof WP_Term ) {
					$tag_link = get_tag_link( $tag->term_id );
					if ( is_string( $tag_link ) && '' !== $tag_link ) {
						$tags[] = array(
							'name' => wp_strip_all_tags( $tag->name ),
							'url'  => $tag_link,
						);
					}
				}
			}
		}

		$encoded_url   = rawurlencode( $permalink );
		$encoded_title = rawurlencode( wp_strip_all_tags( $title ) );

		return array(
			'post_id'           => $post_id,
			'primary_category'  => $primary_category,
			'shoulder'          => $shoulder,
			'title'             => $title,
			'permalink'         => $permalink,
			'byline'            => $byline,
			'backend_author'    => $backend_author,
			'has_author_card'   => $has_custom_avatar,
			'published_iso'     => (string) get_the_date( 'c', $post_id ),
			'updated_iso'       => (string) get_the_modified_date( 'c', $post_id ),
			'published_bn'      => $published_bn,
			'updated_bn'        => $updated_bn,
			'has_update'        => $has_update,
			'image_id'          => (int) $image_id,
			'caption_text'      => $caption_parts['text'],
			'caption_credit'    => $caption_parts['credit'],
			'tags'              => $tags,
			'share_urls'        => array(
				'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url,
				'x'        => 'https://twitter.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title,
				'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url,
				'whatsapp' => 'https://wa.me/?text=' . $encoded_title . '%20' . $encoded_url,
				'email'    => 'mailto:?subject=' . $encoded_title . '&body=' . $encoded_url,
			),
		);
	}
}

if ( ! function_exists( 'get_story_related_posts' ) ) {
	/**
	 * Fetch related published posts prioritized by primary category and backfilled with recent news.
	 *
	 * @param int $post_id         Current post ID to exclude.
	 * @param int $primary_cat_id  Primary category ID.
	 * @param int $total           Desired number of related posts.
	 * @return array<int, WP_Post>
	 */
	function get_story_related_posts( $post_id, $primary_cat_id = 0, $total = 8 ) {
		$post_id        = absint( $post_id );
		$primary_cat_id = absint( $primary_cat_id );
		$total          = max( 1, min( 16, absint( $total ) ) );
		$collected      = array();
		$exclude_ids    = array( $post_id );

		if ( $primary_cat_id > 0 ) {
			$cat_posts = get_posts(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $total,
					'post__not_in'        => $exclude_ids,
					'category__in'        => array( $primary_cat_id ),
					'orderby'             => 'date',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			foreach ( $cat_posts as $cp ) {
				if ( $cp instanceof WP_Post ) {
					$collected[]   = $cp;
					$exclude_ids[] = (int) $cp->ID;
				}
			}
		}

		if ( count( $collected ) < $total ) {
			$needed       = $total - count( $collected );
			$recent_posts = get_posts(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $needed,
					'post__not_in'        => $exclude_ids,
					'orderby'             => 'date',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			foreach ( $recent_posts as $rp ) {
				if ( $rp instanceof WP_Post ) {
					$collected[] = $rp;
				}
			}
		}

		return $collected;
	}
}

if ( ! function_exists( 'get_story_detail_svg_icon' ) ) {
	/**
	 * Render inline SVG icons used on Prothom Alo's article header utility/share controls.
	 *
	 * @param string $name Icon identifier.
	 * @return string
	 */
	function get_story_detail_svg_icon( $name ) {
		switch ( $name ) {
			case 'time-toggle':
				return '<svg class="story-time-toggle-svg" width="8" height="10" viewBox="0 0 8 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path d="M4 0L7.2 3.8H0.8L4 0ZM4 10L0.8 6.2H7.2L4 10Z" fill="#000000" fill-opacity="0.38"/>'
					. '</svg>';

			case 'facebook':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#1877F2"/>'
					. '<path fill="#FFFFFF" d="M13.3 18.5v-5.8h1.95l.3-2.25H13.3V9c0-.65.18-1.1 1.12-1.1h1.2V5.88c-.2-.03-.91-.09-1.73-.09-1.71 0-2.89 1.05-2.89 2.97v1.69H9v2.25h2v5.8h2.3z"/>'
					. '</svg>';

			case 'x':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#0F1419"/>'
					. '<path fill="#FFFFFF" d="M13.15 11.15L16.85 6.85h-.88l-3.21 3.74-2.57-3.74H7.23l3.88 5.65-3.88 4.51h.88l3.39-3.95 2.71 3.95h2.96l-4.02-5.86zm-1.2 1.4l-.4-.56L8.43 7.51h1.35l2.53 3.62.4.56 3.29 4.71h-1.35l-2.7-3.85z"/>'
					. '</svg>';

			case 'share-more':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#FFCDD2"/>'
					. '<path fill="#D60000" d="M13.2 8.2V6.3l4.6 4.1-4.6 4.1v-1.95c-3.15 0-5.25 1.05-6.6 3.35.63-3.45 2.65-6.95 6.6-7.7z"/>'
					. '</svg>';

			case 'font-increase':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#3681CF"/>'
					. '<text x="12" y="15.2" text-anchor="middle" fill="#FFFFFF" font-family="Shurjo, Siyam Rupali, sans-serif" font-size="9.5" font-weight="700">অ+</text>'
					. '</svg>';

			case 'font-decrease':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#3681CF"/>'
					. '<text x="12" y="15.2" text-anchor="middle" fill="#FFFFFF" font-family="Shurjo, Siyam Rupali, sans-serif" font-size="9.5" font-weight="700">অ−</text>'
					. '</svg>';

			case 'print':
				return '<svg viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle cx="12" cy="12" r="10" fill="#000000" fill-opacity="0.54"/>'
					. '<path fill="#FFFFFF" d="M8.5 7.5h7v2h-7v-2zm-1 3h9c.83 0 1.5.67 1.5 1.5v3h-2.2v2H8.2v-2H6v-3c0-.83.67-1.5 1.5-1.5zm1.7 5.5h5.6v-2.2H9.2V16zm6.3-3.9c.33 0 .6-.27.6-.6s-.27-.6-.6-.6-.6.27-.6.6.27.6.6.6z"/>'
					. '</svg>';

			case 'bookmark':
				return '<svg class="story-bookmark-svg" viewBox="0 0 24 24" width="32" height="32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<circle class="story-bookmark-bg" cx="12" cy="12" r="10" fill="#E0E0E0"/>'
					. '<path class="story-bookmark-path" fill="#000000" fill-opacity="0.87" d="M9 7.2c0-.44.36-.8.8-.8h4.4c.44 0 .8.36.8.8v10.2l-3-1.85-3 1.85V7.2zm1.3.5v7.45l1.7-1.05 1.7 1.05V7.7h-3.4z"/>'
					. '</svg>';

			case 'copy-link':
				return '<svg viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path fill="currentColor" d="M16 1H6a2 2 0 0 0-2 2v12h2V3h10V1zm3 4H10a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm0 16H10V7h9v14z"/>'
					. '</svg>';

			case 'whatsapp':
				return '<svg viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.46 15.05L2 22l5.1-1.34A9.92 9.92 0 1 0 12.04 2zm5.77 14.08c-.24.68-1.42 1.3-1.97 1.38-.52.08-1.18.11-1.91-.12-.44-.14-1-.33-1.72-.64-3.03-1.31-5-4.38-5.15-4.58-.15-.21-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.61-.38.81-.38h.58c.19 0 .44-.07.69.53.25.6.85 2.08.93 2.23.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.46.54-.15.15-.31.32-.13.63.18.31.79 1.31 1.7 2.12 1.17 1.04 2.16 1.37 2.47 1.52.31.15.49.13.67-.08.18-.21.77-.9.98-1.21.2-.31.41-.26.69-.15.28.1 1.78.84 2.08.99.31.15.51.23.59.35.08.13.08.73-.16 1.41z"/>'
					. '</svg>';

			case 'linkedin':
				return '<svg viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path fill="currentColor" d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5a1.96 1.96 0 1 0 0 3.92 1.96 1.96 0 0 0 0-3.92ZM20.44 13.02c0-3.06-1.63-4.78-4.08-4.78-1.88 0-2.72 1.03-3.19 1.76V8.5H9.81c.04.95 0 11 0 11h3.36v-6.14c0-.33.02-.66.12-.89.26-.66.86-1.34 1.87-1.34 1.32 0 1.85 1 1.85 2.48v5.89h3.43v-6.48Z"/>'
					. '</svg>';

			case 'email':
				return '<svg viewBox="0 0 24 24" width="18" height="18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/>'
					. '</svg>';
		}

		return '';
	}
}
