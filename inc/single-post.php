<?php
/**
 * Helper functions, Bengali date/time formatting, inline share icons, and related queries for News Details.
 */

if ( ! function_exists( 'format_single_post_bengali_datetime' ) ) {
	/**
	 * Format a Unix timestamp into Prothom Alo Bengali date/time format (e.g. ২৯ নভেম্বর ২০২৬, ২০:৪৪).
	 *
	 * @param int $timestamp Unix timestamp (local site time or GMT adjusted via wp_date).
	 * @return string
	 */
	function format_single_post_bengali_datetime( $timestamp ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '';
		}

		$months = array(
			1  => 'জানুয়ারি',
			2  => 'ফেব্রুয়ারি',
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

		$day   = (int) wp_date( 'j', $timestamp );
		$month = (int) wp_date( 'n', $timestamp );
		$year  = wp_date( 'Y', $timestamp );
		$time  = wp_date( 'H:i', $timestamp );

		$bn_digits = function_exists( 'convert_digits_to_bengali' )
			? static function ( $val ) {
				return convert_digits_to_bengali( $val );
			}
			: static function ( $val ) {
				return (string) $val;
			};

		$month_label = isset( $months[ $month ] ) ? $months[ $month ] : wp_date( 'F', $timestamp );

		return $bn_digits( $day ) . ' ' . $month_label . ' ' . $bn_digits( $year ) . ', ' . $bn_digits( $time );
	}
}

if ( ! function_exists( 'get_single_post_timestamps' ) ) {
	/**
	 * Build published and optional updated timestamp metadata for a single news post.
	 *
	 * @param int $post_id Post ID.
	 * @return array{published_label: string, published_iso: string, updated_label: string, updated_iso: string, is_updated: bool}
	 */
	function get_single_post_timestamps( $post_id ) {
		$post_id      = absint( $post_id );
		$pub_ts       = (int) get_post_time( 'U', true, $post_id );
		$mod_ts       = (int) get_post_modified_time( 'U', true, $post_id );
		$pub_text     = format_single_post_bengali_datetime( $pub_ts );
		$is_updated   = $mod_ts > ( $pub_ts + 60 );
		$updated_text = $is_updated ? format_single_post_bengali_datetime( $mod_ts ) : '';

		return array(
			'published_label' => '' !== $pub_text ? 'প্রকাশ: ' . $pub_text : '',
			'published_iso'   => (string) get_the_date( 'c', $post_id ),
			'updated_label'   => '' !== $updated_text ? 'আপডেট: ' . $updated_text : '',
			'updated_iso'     => $is_updated ? (string) get_the_modified_date( 'c', $post_id ) : '',
			'is_updated'      => $is_updated && '' !== $updated_text,
		);
	}
}

if ( ! function_exists( 'get_single_post_primary_category' ) ) {
	/**
	 * Resolve the primary WP_Term category for a single post (skipping Uncategorized when possible).
	 *
	 * @param int $post_id Post ID.
	 * @return WP_Term|null
	 */
	function get_single_post_primary_category( $post_id ) {
		$terms = get_the_category( absint( $post_id ) );
		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return null;
		}

		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term && 'uncategorized' !== $term->slug ) {
				return $term;
			}
		}

		return $terms[0] instanceof WP_Term ? $terms[0] : null;
	}
}

if ( ! function_exists( 'get_single_post_byline_display' ) ) {
	/**
	 * Resolve author name, link, designation, and optional avatar image HTML for a single post header.
	 *
	 * @param int $post_id Post ID.
	 * @return array{name: string, url: string, designation: string, avatar_html: string, has_avatar: bool}
	 */
	function get_single_post_byline_display( $post_id ) {
		$post_id = absint( $post_id );
		$byline  = function_exists( 'get_post_byline_data' )
			? get_post_byline_data( $post_id )
			: array(
				'name'           => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ),
				'url'            => get_author_posts_url( (int) get_post_field( 'post_author', $post_id ) ),
				'designation'    => '',
				'is_masked'      => false,
				'is_linked'      => true,
				'backend_author' => null,
			);

		$avatar_html = '';
		if ( empty( $byline['is_masked'] ) && ! empty( $byline['backend_author'] ) && is_array( $byline['backend_author'] ) ) {
			$backend = $byline['backend_author'];
			if ( 'term' === ( $backend['type'] ?? '' ) && ! empty( $backend['avatar_html'] ) ) {
				$avatar_html = (string) $backend['avatar_html'];
			} elseif ( 'user' === ( $backend['type'] ?? '' ) && ! empty( $backend['id'] ) ) {
				$user_avatar_id = absint( get_user_meta( absint( $backend['id'] ), '_theme_author_avatar_id', true ) );
				if ( $user_avatar_id > 0 ) {
					$avatar_html = (string) wp_get_attachment_image(
						$user_avatar_id,
						array( 96, 96 ),
						false,
						array(
							'class'   => 'sn-author-avatar-img',
							'alt'     => (string) ( $byline['name'] ?? '' ),
							'loading' => 'eager',
						)
					);
				}
			}
		}

		return array(
			'name'        => (string) ( $byline['name'] ?? '' ),
			'url'         => ! empty( $byline['is_linked'] ) ? (string) ( $byline['url'] ?? '' ) : '',
			'designation' => empty( $byline['is_masked'] ) ? (string) ( $byline['designation'] ?? '' ) : '',
			'avatar_html' => $avatar_html,
			'has_avatar'  => '' !== trim( $avatar_html ),
		);
	}
}

if ( ! function_exists( 'get_single_post_media_caption_parts' ) ) {
	/**
	 * Resolve featured image caption text and photo credit for the News Details lead photo.
	 *
	 * @param int $attachment_id Featured attachment ID.
	 * @return array{text: string, credit: string}
	 */
	function get_single_post_media_caption_parts( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return array(
				'text'   => '',
				'credit' => '',
			);
		}

		if ( function_exists( 'resolve_collection_hero_caption_parts' ) ) {
			return resolve_collection_hero_caption_parts( $attachment_id, '' );
		}

		return array(
			'text'   => trim( (string) wp_get_attachment_caption( $attachment_id ) ),
			'credit' => trim( (string) get_post_meta( $attachment_id, '_theme_media_source', true ) ),
		);
	}
}

if ( ! function_exists( 'get_single_post_share_icon_svg' ) ) {
	/**
	 * Return clean inline SVG markup for Prothom Alo style social share, font-resize, print, and bookmark icons.
	 *
	 * @param string $icon_key Icon identifier.
	 * @return string
	 */
	function get_single_post_share_icon_svg( $icon_key ) {
		switch ( $icon_key ) {
			case 'facebook':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#1877F2" cx="12" cy="12" r="10"/>'
					. '<path fill="#FFFFFF" d="M13.25,12.938h1.562l0.625-2.5H13.25v-1.25c0-0.644,0-1.25,1.25-1.25h0.938v-2.1 c-0.204-0.027-0.973-0.088-1.786-0.088c-1.697,0-2.902,1.036-2.902,2.937v1.75H8.875v2.5h1.875v5.313h2.5V12.938z"/>'
					. '</svg>';

			case 'x':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#0F1419" cx="12" cy="12" r="10"/>'
					. '<path fill="#FFFFFF" d="M15.531,7h1.662l-3.63,4.236L17.833,17h-3.343l-2.62-3.495L8.876,17H7.212l3.882-4.531L7,7h3.427 l2.366,3.195L15.531,7z M14.947,15.986h0.92L9.926,7.962H8.937L14.947,15.986z"/>'
					. '</svg>';

			case 'share':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#FFCDD2" cx="12" cy="12" r="10"/>'
					. '<path fill="#D60000" d="M13.3 9.3V7.1c0-.4.5-.6.8-.3l4.6 4.4c.2.2.2.5 0 .7l-4.6 4.4c-.3.3-.8.1-.8-.3v-2.1c-3.1 0-5.4 1-7 3.1.6-3.1 2.5-6.2 7-7.7z"/>'
					. '</svg>';

			case 'font-increase':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#3681CF" cx="12" cy="12" r="10"/>'
					. '<text x="12" y="15.2" text-anchor="middle" fill="#FFFFFF" font-family="Shurjo, Arial, sans-serif" font-size="9.2" font-weight="700">অ+</text>'
					. '</svg>';

			case 'font-decrease':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#3681CF" cx="12" cy="12" r="10"/>'
					. '<text x="12" y="15.2" text-anchor="middle" fill="#FFFFFF" font-family="Shurjo, Arial, sans-serif" font-size="9.2" font-weight="700">অ-</text>'
					. '</svg>';

			case 'print':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="rgba(0,0,0,0.54)" cx="12" cy="12" r="10"/>'
					. '<path fill="#FFFFFF" d="M15.33 9.33H8.67V7h6.66v2.33zm1.34 3.17a.67.67 0 1 1 0-1.34.67.67 0 0 1 0 1.34zm-1.34 3.5H8.67v-3h6.66v3zm.67-6H8c-1.1 0-2 .9-2 2v3.33h2.67V17h6.66v-1.67H18V12c0-1.1-.9-2-2-2z"/>'
					. '</svg>';

			case 'bookmark':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle class="sn-bm-circle" fill="#E0E0E0" cx="12" cy="12" r="10"/>'
					. '<path class="sn-bm-glyph" fill="#424242" d="M15 7H9a1 1 0 0 0-1 1v9l4-1.75L16 17V8a1 1 0 0 0-1-1zm-.5 8.1-2.5-1.1-2.5 1.1V8.5h5v6.6z"/>'
					. '</svg>';

			case 'email':
				return '<svg xmlns="http://www.w3.org/2000/svg" height="32" width="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.87" d="M12,2c5.523,0,10,4.477,10,10c0,5.523-4.477,10-10,10C6.477,22,2,17.523,2,12C2,6.477,6.477,2,12,2z"/>'
					. '<path fill="#FFFFFF" d="M16.666,8c0.552,0,1,0.447,1,1c0,0.314-0.148,0.61-0.4,0.8l-4.533,3.4c-0.238,0.177-0.562,0.177-0.8,0 L7.4,9.8C7.148,9.61,7,9.314,7,9c0-0.553,0.448-1,1-1H16.666z M11.533,13.733c0.475,0.356,1.125,0.356,1.6,0l4.533-3.4v4.333 c0,0.735-0.598,1.333-1.333,1.333H8.333C7.597,15.999,7,15.401,7,14.666v-4.333L11.533,13.733z"/>'
					. '</svg>';

			case 'copy':
				return '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.87" d="M12,2c5.523,0,10,4.477,10,10c0,5.523-4.477,10-10,10C6.477,22,2,17.523,2,12C2,6.477,6.477,2,12,2z"/>'
					. '<path fill="#FFFFFF" d="M8.833,9.822c1.109-1.108,2.951-1.108,4.059,0c0.997,0.997,1.144,2.586,0.325,3.732l-0.022,0.032 c-0.206,0.285-0.604,0.353-0.889,0.148c-0.287-0.205-0.355-0.604-0.149-0.889l0.022-0.032c0.456-0.64,0.385-1.515-0.171-2.071 c-0.626-0.626-1.645-0.626-2.273,0L7.497,12.98c-0.628,0.61-0.628,1.645,0,2.273c0.554,0.556,1.431,0.628,2.069,0.171l0.032-0.04 c0.287-0.188,0.686-0.122,0.889,0.166c0.206,0.287,0.139,0.686-0.148,0.891l-0.032,0.022c-1.164,0.819-2.718,0.688-3.714-0.307 c-1.126-1.126-1.126-2.952,0-4.077L8.833,9.822z M14.714,14.784c-1.126,1.126-2.951,1.126-4.077,0 c-0.997-0.997-1.126-2.568-0.307-3.714l0.022-0.032c0.188-0.285,0.586-0.353,0.889-0.148c0.287,0.188,0.355,0.586,0.149,0.889 l-0.022,0.032c-0.457,0.622-0.385,1.515,0.171,2.071c0.626,0.626,1.645,0.626,2.273,0l2.237-2.239c0.628-0.628,0.628-1.663,0-2.273 c-0.554-0.556-1.431-0.628-2.069-0.171l-0.032,0.022c-0.287,0.205-0.686,0.122-0.889-0.148c-0.205-0.287-0.139-0.685,0.148-0.89 l0.032-0.023c1.146-0.819,2.717-0.689,3.714,0.307c1.126,1.126,1.126,2.952,0,4.076L14.714,14.784z"/>'
					. '</svg>';

			case 'linkedin':
				return '<svg xmlns="http://www.w3.org/2000/svg" height="32" width="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill="#2A67B2" d="M12,22c-2.652,0-5.196-1.054-7.071-2.929C3.054,17.196,2,14.652,2,12c0-2.652,1.054-5.196,2.929-7.071 C6.804,3.054,9.348,2,12,2c2.652,0,5.196,1.054,7.071,2.929C20.946,6.804,22,9.348,22,12c0,2.652-1.054,5.196-2.929,7.071 C17.196,20.946,14.652,22,12,22z"/>'
					. '<path fill="#FFFFFF" d="M9.535,9.771h-2.07v6.686h2.07V9.771z"/>'
					. '<path fill="#FFFFFF" d="M8.49,8.897c0.244,0.002,0.484-0.068,0.688-0.203C9.383,8.56,9.542,8.368,9.637,8.143 C9.732,7.918,9.759,7.67,9.712,7.43C9.666,7.19,9.549,6.969,9.377,6.795C9.205,6.621,8.986,6.503,8.746,6.454 c-0.24-0.049-0.488-0.025-0.714,0.068c-0.226,0.093-0.42,0.251-0.556,0.454C7.34,7.178,7.267,7.417,7.267,7.662 c-0.001,0.161,0.03,0.321,0.091,0.471c0.061,0.149,0.151,0.285,0.265,0.4C7.736,8.647,7.871,8.739,8.02,8.801 C8.169,8.864,8.329,8.896,8.49,8.897z"/>'
					. '<path fill="#FFFFFF" d="M12.844,12.947c0-0.94,0.433-1.5,1.261-1.5c0.758,0,1.126,0.537,1.126,1.5v3.509h2.06v-4.233 c0-1.791-1.015-2.653-2.433-2.653c-0.403-0.006-0.8,0.093-1.153,0.287c-0.353,0.194-0.65,0.475-0.862,0.818V9.771h-1.985v6.686 h1.985V12.947z"/>'
					. '</svg>';

			case 'whatsapp':
				return '<svg xmlns="http://www.w3.org/2000/svg" height="32" width="32" viewBox="0 0 24 24" aria-hidden="true">'
					. '<circle fill="#25D366" cx="12" cy="12" r="10"/>'
					. '<path fill-rule="evenodd" clip-rule="evenodd" fill="#FFFFFF" d="M16.678,7.344c-1.24-1.242-2.892-1.926-4.65-1.928 c-3.622,0-6.572,2.948-6.572,6.572c0,1.158,0.302,2.29,0.878,3.286l-0.932,3.406l3.484-0.914c0.96,0.524,2.04,0.8,3.14,0.8h0.002 c3.622,0,6.57-2.948,6.572-6.572C18.602,10.238,17.92,8.586,16.678,7.344z M12.03,17.456h-0.002c-0.98,0-1.942-0.264-2.78-0.762 l-0.2-0.118L6.98,17.118l0.552-2.016l-0.13-0.206c-0.546-0.87-0.836-1.874-0.836-2.908c0.002-3.012,2.452-5.462,5.466-5.462 c1.46,0,2.83,0.57,3.862,1.602c1.032,1.032,1.6,2.406,1.598,3.864C17.492,15.006,15.04,17.456,12.03,17.456z M15.026,13.364 c-0.164-0.082-0.972-0.48-1.122-0.534c-0.15-0.054-0.26-0.082-0.37,0.082c-0.11,0.164-0.424,0.534-0.52,0.644 c-0.096,0.11-0.192,0.124-0.356,0.042c-0.164-0.082-0.694-0.256-1.32-0.816c-0.488-0.436-0.818-0.974-0.914-1.138 c-0.096-0.164-0.01-0.254,0.072-0.336c0.074-0.074,0.164-0.192,0.246-0.288c0.082-0.096,0.11-0.164,0.164-0.274 c0.054-0.11,0.028-0.206-0.014-0.288c-0.042-0.082-0.37-0.89-0.506-1.22c-0.134-0.32-0.268-0.276-0.37-0.282 C9.92,8.952,9.81,8.949,9.702,8.949c-0.11,0-0.288,0.042-0.438,0.206c-0.15,0.164-0.574,0.562-0.574,1.37 c0,0.808,0.588,1.59,0.67,1.698c0.082,0.11,1.158,1.768,2.806,2.48c0.392,0.17,0.698,0.27,0.936,0.346 c0.394,0.126,0.752,0.108,1.034,0.066c0.316-0.048,0.972-0.398,1.108-0.78c0.136-0.384,0.136-0.712,0.096-0.78 C15.3,13.488,15.19,13.448,15.026,13.364z"/>'
					. '</svg>';

			case 'up-down':
				return '<svg xmlns="http://www.w3.org/2000/svg" class="sn-time-toggle-svg" width="7.187" height="10" viewBox="0 0 7.187 10" aria-hidden="true">'
					. '<path d="M17.539 62.754h5.978a.6.6 0 0 1 .427 1.03l-2.989 2.989a.6.6 0 0 1-.852 0l-2.992-2.989a.6.6 0 0 1 .428-1.03zm6.405-2.638l-2.989-2.989a.6.6 0 0 0-.852 0l-2.992 2.989a.6.6 0 0 0 .427 1.03h5.978a.6.6 0 0 0 .428-1.03z" transform="translate(-16.934 -56.95)" fill="#00000061"/>'
					. '</svg>';
		}

		return '';
	}
}

if ( ! function_exists( 'get_single_post_related_stories' ) ) {
	/**
	 * Fetch related stories from the post's category (falling back cleanly to latest posts) excluding current post.
	 *
	 * @param int $post_id     Current single post ID.
	 * @param int $category_id Primary category term ID.
	 * @param int $limit       Total number of related stories to fetch.
	 * @return array<int, array<string, mixed>>
	 */
	function get_single_post_related_stories( $post_id, $category_id = 0, $limit = 8 ) {
		$post_id     = absint( $post_id );
		$category_id = absint( $category_id );
		$limit       = max( 1, min( 16, absint( $limit ) ) );

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'post__not_in'        => array( $post_id ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		if ( $category_id > 0 ) {
			$query_args['cat'] = $category_id;
		}

		$posts = get_posts( $query_args );

		if ( count( $posts ) < $limit ) {
			$seen_ids = array( $post_id );
			foreach ( $posts as $existing ) {
				if ( $existing instanceof WP_Post ) {
					$seen_ids[] = (int) $existing->ID;
				}
			}
			$extra_posts = get_posts(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $limit - count( $posts ),
					'post__not_in'        => $seen_ids,
					'orderby'             => 'date',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			$posts = array_merge( $posts, $extra_posts );
		}

		$stories = array();
		foreach ( $posts as $post_obj ) {
			if ( ! ( $post_obj instanceof WP_Post ) ) {
				continue;
			}
			$rid        = (int) $post_obj->ID;
			$kicker     = trim( (string) get_post_meta( $rid, 'theme_story_kicker', true ) );
			$time_label = function_exists( 'format_collection_hero_relative_time' )
				? format_collection_hero_relative_time( $rid, '' )
				: get_the_date( 'j F Y', $rid );
			$badge_meta = function_exists( 'get_post_template_badge_meta' ) ? get_post_template_badge_meta( $rid ) : null;

			$stories[] = array(
				'post_id'      => $rid,
				'title'        => wp_strip_all_tags( (string) get_the_title( $rid ) ),
				'kicker'       => $kicker,
				'permalink'    => (string) get_permalink( $rid ),
				'image_id'     => (int) get_post_thumbnail_id( $rid ),
				'time'         => $time_label,
				'datetime_iso' => (string) get_the_date( 'c', $rid ),
				'media_type'   => is_array( $badge_meta ) ? (string) $badge_meta['template'] : '',
			);
		}

		return $stories;
	}
}

if ( ! function_exists( 'render_single_post_rail_card' ) ) {
	/**
	 * Render a compact related story card inside the single-post right rail.
	 *
	 * @param array<string, mixed> $story Normalized related story array.
	 * @return string
	 */
	function render_single_post_rail_card( $story ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';
		$kicker     = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$permalink  = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title      = isset( $story['title'] ) ? (string) $story['title'] : '';
		$time_label = isset( $story['time'] ) ? (string) $story['time'] : '';
		$dt_iso     = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';
		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';

		$thumb_html = '';
		if ( $image_id > 0 ) {
			$img_tag = wp_get_attachment_image(
				$image_id,
				'medium',
				false,
				array(
					'class'   => 'sn-rail-thumb-img',
					'loading' => 'lazy',
				)
			);
			if ( '' !== $img_tag ) {
				$thumb_html = '<a class="sn-rail-thumb-link" href="' . esc_url( $permalink ) . '">'
					. '<div class="sn-rail-thumb-frame">' . $img_tag . $badge_html . '</div>'
					. '</a>';
			}
		}

		$kicker_html = '' !== $kicker ? '<span class="sn-card-kicker">' . esc_html( $kicker ) . '</span>' : '';
		$time_html   = '' !== $time_label
			? '<time class="sn-card-time" datetime="' . esc_attr( $dt_iso ) . '">' . esc_html( $time_label ) . '</time>'
			: '';

		return '<article class="sn-rail-card">'
			. '<div class="sn-rail-card-body">'
			. '<h3 class="sn-rail-card-headline"><a class="sn-rail-card-link" href="' . esc_url( $permalink ) . '">'
			. $kicker_html . '<span>' . esc_html( $title ) . '</span>'
			. '</a></h3>'
			. $time_html
			. '</div>'
			. $thumb_html
			. '</article>';
	}
}
