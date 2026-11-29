<?php
/**
 * Helper functions and card renderers for Collection Variant B (Hero layout).
 */

if ( ! function_exists( 'convert_digits_to_bengali' ) ) {
	/**
	 * Convert ASCII digits 0-9 into Bengali digits.
	 *
	 * @param string|int $value Input string or number.
	 * @return string
	 */
	function convert_digits_to_bengali( $value ) {
		return strtr(
			(string) $value,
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
	}
}

if ( ! function_exists( 'format_collection_hero_relative_time' ) ) {
	/**
	 * Resolve a Bengali relative time label for a hero story card.
	 *
	 * Preserves custom relative strings when supplied, and converts default date-bullet strings
	 * or WordPress post timestamps into Prothom Alo style relative labels.
	 *
	 * @param int    $post_id       Post ID.
	 * @param string $fallback_meta Default metadata string from collection item.
	 * @return string
	 */
	function format_collection_hero_relative_time( $post_id, $fallback_meta = '' ) {
		$fallback_meta = trim( (string) $fallback_meta );

		if ( '' !== $fallback_meta && false === strpos( $fallback_meta, '•' ) ) {
			return $fallback_meta;
		}

		$post_id = absint( $post_id );
		if ( $post_id > 0 && function_exists( 'get_post_time' ) ) {
			$published_ts = (int) get_post_time( 'U', true, $post_id );
			$now_ts       = function_exists( 'current_time' ) ? (int) current_time( 'timestamp', true ) : time();
			if ( $published_ts > 0 && $now_ts >= $published_ts ) {
				$diff = max( 60, $now_ts - $published_ts );
				if ( $diff < HOUR_IN_SECONDS ) {
					$mins = max( 1, (int) floor( $diff / MINUTE_IN_SECONDS ) );
					return convert_digits_to_bengali( $mins ) . ' মিনিট আগে';
				}
				if ( $diff < DAY_IN_SECONDS ) {
					$hours = max( 1, (int) floor( $diff / HOUR_IN_SECONDS ) );
					return convert_digits_to_bengali( $hours ) . ' ঘণ্টা আগে';
				}
				$days = max( 1, (int) floor( $diff / DAY_IN_SECONDS ) );
				return convert_digits_to_bengali( $days ) . ' দিন আগে';
			}
		}

		return $fallback_meta;
	}
}

if ( ! function_exists( 'resolve_collection_hero_caption_parts' ) ) {
	/**
	 * Split a photo caption and optional photo credit suffix cleanly.
	 *
	 * @param int    $image_id    Attachment ID.
	 * @param string $raw_caption Explicit caption override.
	 * @return array{text: string, credit: string}
	 */
	function resolve_collection_hero_caption_parts( $image_id, $raw_caption = '' ) {
		$caption = trim( (string) $raw_caption );
		if ( '' === $caption && $image_id > 0 && function_exists( 'wp_get_attachment_caption' ) ) {
			$caption = trim( (string) wp_get_attachment_caption( $image_id ) );
		}

		$credit = '';
		if ( '' !== $caption ) {
			if ( preg_match( '/^(.*?)\s*\|\s*(ছবি[:ঃ]?.*)$/u', $caption, $matches ) ) {
				$caption = trim( $matches[1] );
				$credit  = trim( $matches[2] );
			} elseif ( preg_match( '/^(.*?[।!?]?)\s+(ছবি[:ঃ].*)$/u', $caption, $matches ) ) {
				$caption = trim( $matches[1] );
				$credit  = trim( $matches[2] );
			}
		}

		if ( '' === $credit && $image_id > 0 && function_exists( 'get_post_meta' ) ) {
			$media_source = trim( (string) get_post_meta( $image_id, '_theme_media_source', true ) );
			if ( '' !== $media_source ) {
				$credit = $media_source;
			}
		}

		return array(
			'text'   => $caption,
			'credit' => $credit,
		);
	}
}

if ( ! function_exists( 'resolve_collection_hero_story_data' ) ) {
	/**
	 * Normalize a Collection post item into canonical Hero card fields.
	 *
	 * @param array<string, mixed> $item Raw resolved collection item.
	 * @return array<string, mixed>|null
	 */
	function resolve_collection_hero_story_data( $item ) {
		$post_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
		if ( $post_id <= 0 ) {
			return null;
		}

		$post_status = get_post_status( $post_id );
		if ( 'publish' !== $post_status && ! current_user_can( 'read_post', $post_id ) ) {
			return null;
		}

		$kicker = isset( $item['kicker'] ) ? trim( (string) $item['kicker'] ) : '';
		if ( '' === $kicker && function_exists( 'get_post_meta' ) ) {
			$kicker = trim( (string) get_post_meta( $post_id, 'theme_story_kicker', true ) );
		}

		$image_id     = isset( $item['imageId'] ) ? absint( $item['imageId'] ) : 0;
		$caption_raw  = isset( $item['caption'] ) ? (string) $item['caption'] : '';
		$badge_meta   = function_exists( 'get_post_template_badge_meta' ) ? get_post_template_badge_meta( $post_id ) : null;
		$media_type   = is_array( $badge_meta ) && isset( $badge_meta['template'] ) ? (string) $badge_meta['template'] : '';
		$meta_raw     = isset( $item['meta'] ) ? (string) $item['meta'] : '';
		$datetime_iso = function_exists( 'get_post_time' ) ? (string) get_post_time( 'c', true, $post_id ) : '';

		return array(
			'post_id'      => $post_id,
			'permalink'    => (string) get_permalink( $post_id ),
			'title'        => isset( $item['title'] ) ? (string) $item['title'] : '',
			'kicker'       => $kicker,
			'excerpt'      => isset( $item['excerpt'] ) ? (string) $item['excerpt'] : '',
			'image_id'     => $image_id,
			'caption'      => resolve_collection_hero_caption_parts( $image_id, $caption_raw ),
			'time'         => format_collection_hero_relative_time( $post_id, $meta_raw ),
			'datetime_iso' => $datetime_iso,
			'media_type'   => $media_type,
		);
	}
}

if ( ! function_exists( 'partition_collection_hero_items' ) ) {
	/**
	 * Partition mixed Collection items into ordered hero stories and embedded widget/sidebar slots.
	 *
	 * @param array<int, array<string, mixed>> $items       Resolved collection items.
	 * @param array<int, int>                  $visited_ids Recursion guard IDs.
	 * @param string                           $device      Optional target viewport ('mobile', 'tablet', 'desktop') to filter items.
	 * @return array{stories: array<int, array<string, mixed>>, widgets: array<int, string>, desktop_wide_candidate: string}
	 */
	function partition_collection_hero_items( $items, $visited_ids = array(), $device = '' ) {
		$stories                = array();
		$widgets                = array();
		$desktop_wide_candidate = '';

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			if ( '' !== $device && function_exists( 'is_collection_item_visible_on_device' ) && ! is_collection_item_visible_on_device( $item, $device ) ) {
				continue;
			}

			$item_type = isset( $item['type'] ) ? (string) $item['type'] : 'post';

			if ( 'sidebar' === $item_type ) {
				$sidebar_id   = isset( $item['sidebarId'] ) ? sanitize_key( (string) $item['sidebarId'] ) : '';
				$sidebar_html = ( '' !== $sidebar_id && function_exists( 'render_embedded_collection_sidebar' ) )
					? trim( (string) render_embedded_collection_sidebar( $sidebar_id ) )
					: '';
				if ( '' !== $sidebar_html ) {
					$widgets[] = $sidebar_html;
					if ( 'desktop' === $device && count( $widgets ) > 1 && function_exists( 'is_collection_item_visible_on_device' ) ) {
						$is_desktop_only = ! is_collection_item_visible_on_device( $item, 'mobile' )
							&& ! is_collection_item_visible_on_device( $item, 'tablet' );
						if ( $is_desktop_only && '' === $desktop_wide_candidate ) {
							$desktop_wide_candidate = $sidebar_html;
						}
					}
				}
				continue;
			}

			if ( 'widget' === $item_type ) {
				$widget_id       = isset( $item['widgetId'] ) ? (string) $item['widgetId'] : '';
				$widget_instance = isset( $item['instance'] ) && is_array( $item['instance'] ) ? $item['instance'] : array();
				$widget_content  = isset( $item['content'] ) ? (string) $item['content'] : '';
				$widget_html     = ( '' !== $widget_id && function_exists( 'render_embedded_collection_widget' ) )
					? trim( (string) render_embedded_collection_widget( $widget_id, $widget_instance, $widget_content ) )
					: '';
				if ( '' !== $widget_html ) {
					$widgets[] = $widget_html;
					if ( 'desktop' === $device && count( $widgets ) > 1 && function_exists( 'is_collection_item_visible_on_device' ) ) {
						$is_desktop_only = ! is_collection_item_visible_on_device( $item, 'mobile' )
							&& ! is_collection_item_visible_on_device( $item, 'tablet' );
						if ( $is_desktop_only && '' === $desktop_wide_candidate ) {
							$desktop_wide_candidate = $widget_html;
						}
					}
				}
				continue;
			}

			if ( 'collection' === $item_type ) {
				$nested_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
				if ( $nested_id > 0 && ! in_array( $nested_id, $visited_ids, true ) && function_exists( 'get_saved_collection_items' ) ) {
					$nested_post = function_exists( 'get_post' ) ? get_post( $nested_id ) : null;
					$can_read    = ( $nested_post instanceof WP_Post )
						&& 'collection' === $nested_post->post_type
						&& 'trash' !== $nested_post->post_status
						&& ( 'publish' === $nested_post->post_status || current_user_can( 'read_post', $nested_id ) );
					if ( $can_read ) {
						$nested_visited = array_merge( $visited_ids, array( $nested_id ) );
						$nested_items   = get_saved_collection_items( $nested_id );
						$nested_parts   = partition_collection_hero_items( $nested_items, $nested_visited, $device );
						foreach ( $nested_parts['stories'] as $nested_story ) {
							$stories[] = $nested_story;
						}
						foreach ( $nested_parts['widgets'] as $nested_widget ) {
							$widgets[] = $nested_widget;
						}
						if ( '' === $desktop_wide_candidate && ! empty( $nested_parts['desktop_wide_candidate'] ) ) {
							$desktop_wide_candidate = (string) $nested_parts['desktop_wide_candidate'];
						}
					}
				}
				continue;
			}

			$story = resolve_collection_hero_story_data( $item );
			if ( is_array( $story ) ) {
				$stories[] = $story;
			}
		}

		return array(
			'stories'                => array_slice( $stories, 0, 20 ),
			'widgets'                => array_slice( $widgets, 0, 3 ),
			'desktop_wide_candidate' => $desktop_wide_candidate,
		);
	}
}

if ( ! function_exists( 'split_collection_hero_slots' ) ) {
	/**
	 * Slice partitioned hero stories and widgets into named layout slots for a viewport.
	 *
	 * @param array<string, mixed> $partitioned Partitioned hero arrays from partition_collection_hero_items().
	 * @return array<string, mixed>
	 */
	function split_collection_hero_slots( $partitioned ) {
		$stories    = isset( $partitioned['stories'] ) && is_array( $partitioned['stories'] ) ? $partitioned['stories'] : array();
		$widgets    = isset( $partitioned['widgets'] ) && is_array( $partitioned['widgets'] ) ? $partitioned['widgets'] : array();
		$wide_alt   = isset( $partitioned['desktop_wide_candidate'] ) ? (string) $partitioned['desktop_wide_candidate'] : '';
		$widget_two = isset( $widgets[2] ) ? (string) $widgets[2] : $wide_alt;

		return array(
			'lead_story'     => isset( $stories[0] ) ? $stories[0] : null,
			'left_top'       => array_slice( $stories, 1, 3 ),
			'center_row2'    => array_slice( $stories, 4, 2 ),
			'right_stories'  => array_slice( $stories, 6, 3 ),
			'center_row3'    => array_slice( $stories, 9, 3 ),
			'center_row4'    => array_slice( $stories, 12, 3 ),
			'bottom_stories' => array_slice( $stories, 15, 5 ),
			'widget_top'     => isset( $widgets[0] ) ? (string) $widgets[0] : '',
			'widget_second'  => isset( $widgets[1] ) ? (string) $widgets[1] : '',
			'widget_wide'    => $widget_two,
		);
	}
}

if ( ! function_exists( 'render_collection_hero_media_badge' ) ) {
	/**
	 * Render the filled circular video/photo overlay icon for hero thumbnails.
	 *
	 * @param string $media_type Template key ('video' or 'photo').
	 * @return string
	 */
	function render_collection_hero_media_badge( $media_type ) {
		if ( ! function_exists( 'get_header_svg_icon' ) ) {
			return '';
		}

		$icon_name = 'video' === $media_type ? 'video-play' : ( 'photo' === $media_type ? 'photo-camera' : '' );
		if ( '' === $icon_name ) {
			return '';
		}

		$svg = get_header_svg_icon( $icon_name, 'hero-media-svg' );
		if ( '' === $svg ) {
			return '';
		}

		return '<span class="hero-media-type" aria-hidden="true">' . $svg . '</span>';
	}
}

if ( ! function_exists( 'render_collection_hero_image_block' ) ) {
	/**
	 * Render the aspect-locked image frame, optional media badge overlay, and optional caption block.
	 *
	 * @param array<string, mixed> $story        Normalized story data.
	 * @param string               $aspect       '3x2' or '1x1'.
	 * @param string               $image_size   WordPress image size slug.
	 * @param bool                 $show_caption Whether to render caption + credit below image.
	 * @param string               $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_hero_image_block( $story, $aspect = '3x2', $image_size = 'medium_large', $show_caption = false, $link_target = '' ) {
		$image_id = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		if ( $image_id <= 0 ) {
			return '';
		}

		$image_html = wp_get_attachment_image(
			$image_id,
			$image_size,
			false,
			array(
				'class'   => 'hero-img',
				'loading' => 'lazy',
			)
		);
		if ( '' === $image_html ) {
			return '';
		}

		$ratio_class = '1x1' === $aspect ? 'is-ratio-1x1' : 'is-ratio-3x2';
		$badge_html  = render_collection_hero_media_badge( isset( $story['media_type'] ) ? (string) $story['media_type'] : '' );
		$permalink   = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';

		$frame = '<div class="hero-media-frame ' . esc_attr( $ratio_class ) . '">'
			. '<figure class="hero-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge_html;

		$wrapped_frame = '' !== $permalink
			? '<a class="hero-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>'
			: '<div class="hero-media-link">' . $frame . '</div>';

		$caption_html = '';
		if ( $show_caption && ! empty( $story['caption'] ) && is_array( $story['caption'] ) ) {
			$cap_text   = isset( $story['caption']['text'] ) ? trim( (string) $story['caption']['text'] ) : '';
			$cap_credit = isset( $story['caption']['credit'] ) ? trim( (string) $story['caption']['credit'] ) : '';
			if ( '' !== $cap_text || '' !== $cap_credit ) {
				$caption_html = '<div class="hero-caption">';
				if ( '' !== $cap_text ) {
					$caption_html .= '<span>' . esc_html( $cap_text ) . '</span>';
				}
				if ( '' !== $cap_credit ) {
					$caption_html .= '<span class="hero-caption-credit">' . esc_html( $cap_credit ) . '</span>';
				}
				$caption_html .= '</div>';
			}
		}

		return $wrapped_frame . $caption_html;
	}
}

if ( ! function_exists( 'render_collection_hero_headline' ) ) {
	/**
	 * Render a hero story headline with optional red kicker and permalink.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $extra_class Optional extra CSS classes for the h3 element.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_hero_headline( $story, $extra_class = '', $link_target = '', $tag = 'h3' ) {
		$title     = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker    = isset( $story['kicker'] ) ? (string) $story['kicker'] : '';
		$permalink = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';

		if ( '' === $title && '' === $kicker ) {
			return '';
		}

		$allowed_tags = array( 'h1', 'h2', 'h3' );
		$heading_tag  = in_array( $tag, $allowed_tags, true ) ? $tag : 'h3';

		$inner = '';
		if ( '' !== $kicker ) {
			$inner .= '<span class="hero-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$inner .= '<span class="hero-headline-text">' . esc_html( $title ) . '</span>';

		$link_markup = '' !== $permalink
			? '<a class="hero-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="hero-title-link">' . $inner . '</span>';

		$classes = trim( 'hero-headline ' . $extra_class );
		return '<div class="hero-headline-wrap"><' . $heading_tag . ' class="' . esc_attr( $classes ) . '">' . $link_markup . '</' . $heading_tag . '></div>';
	}
}

if ( ! function_exists( 'render_collection_hero_meta' ) ) {
	/**
	 * Render excerpt and relative published time elements when enabled and non-empty.
	 *
	 * @param array<string, mixed> $story        Normalized story data.
	 * @param bool                 $show_excerpt Whether to include excerpt link.
	 * @param bool                 $show_time    Whether to include time element.
	 * @param string               $link_target  Optional anchor target attributes.
	 * @return array{excerpt: string, time: string}
	 */
	function render_collection_hero_meta( $story, $show_excerpt = false, $show_time = false, $link_target = '' ) {
		$excerpt_html = '';
		$time_html    = '';
		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';

		if ( $show_excerpt && ! empty( $story['excerpt'] ) ) {
			$exc_text = (string) $story['excerpt'];
			$excerpt_html = '' !== $permalink
				? '<a class="hero-excerpt" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . esc_html( $exc_text ) . '</a>'
				: '<p class="hero-excerpt">' . esc_html( $exc_text ) . '</p>';
		}

		if ( $show_time && ! empty( $story['time'] ) ) {
			$dt_attr   = ! empty( $story['datetime_iso'] ) ? ' datetime="' . esc_attr( (string) $story['datetime_iso'] ) . '"' : '';
			$time_html = '<div class="hero-meta"><time class="hero-time"' . $dt_attr . '>' . esc_html( (string) $story['time'] ) . '</time></div>';
		}

		return array(
			'excerpt' => $excerpt_html,
			'time'    => $time_html,
		);
	}
}

if ( ! function_exists( 'render_collection_hero_story_card' ) ) {
	/**
	 * Render a single Hero story card in one of the five canonical Prothom Alo Hero archetypes.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param array<string, mixed> $card_config Rendering options ('layout', 'card_class', 'aspect', 'image_size', 'show_caption', 'show_excerpt', 'show_time', 'link_target').
	 * @return string
	 */
	function render_collection_hero_story_card( $story, $card_config = array() ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$layout       = isset( $card_config['layout'] ) ? (string) $card_config['layout'] : 'horizontal';
		$card_class   = isset( $card_config['card_class'] ) ? (string) $card_config['card_class'] : '';
		$aspect       = isset( $card_config['aspect'] ) ? (string) $card_config['aspect'] : '3x2';
		$image_size   = isset( $card_config['image_size'] ) ? (string) $card_config['image_size'] : 'medium_large';
		$heading_tag  = isset( $card_config['tag'] ) ? (string) $card_config['tag'] : 'h3';
		$show_caption = ! empty( $card_config['show_caption'] );
		$show_excerpt = ! empty( $card_config['show_excerpt'] );
		$show_time    = ! empty( $card_config['show_time'] );
		$link_target  = isset( $card_config['link_target'] ) ? (string) $card_config['link_target'] : '';

		if ( 'headline-only' === $layout ) {
			$headline = render_collection_hero_headline( $story, 'is-headline-item ' . $card_class, $link_target, $heading_tag );
			if ( '' === $headline ) {
				return '';
			}
			return '<article class="' . esc_attr( trim( 'hero-card hero-card--bare ' . $card_class ) ) . '">' . $headline . '</article>';
		}

		$meta = render_collection_hero_meta( $story, $show_excerpt, $show_time, $link_target );

		if ( 'lead-split' === $layout ) {
			$media    = render_collection_hero_image_block( $story, '3x2', $image_size, $show_caption, $link_target );
			$headline = render_collection_hero_headline( $story, '', $link_target, $heading_tag );
			return '<article class="' . esc_attr( trim( 'hero-card hero-card--lead-split ' . $card_class ) ) . '">'
				. '<div class="hero-lead-split-grid">'
				. '<div class="hero-lead-split-media">' . $media . '</div>'
				. '<div class="hero-lead-split-content">' . $headline . $meta['excerpt'] . $meta['time'] . '</div>'
				. '</div>'
				. '</article>';
		}

		if ( 'top-image' === $layout ) {
			$media    = render_collection_hero_image_block( $story, $aspect, $image_size, false, $link_target );
			$headline = render_collection_hero_headline( $story, '', $link_target, $heading_tag );
			return '<article class="' . esc_attr( trim( 'hero-card hero-card--top-img ' . $card_class ) ) . '">'
				. $media
				. $headline
				. $meta['excerpt']
				. $meta['time']
				. '</article>';
		}

		if ( 'text-only' === $layout ) {
			$headline = render_collection_hero_headline( $story, '', $link_target, $heading_tag );
			return '<article class="' . esc_attr( trim( 'hero-card hero-card--text ' . $card_class ) ) . '">'
				. $headline
				. $meta['excerpt']
				. $meta['time']
				. '</article>';
		}

		// Default: 'horizontal' floated media beside headline/excerpt/time.
		$media    = render_collection_hero_image_block( $story, $aspect, $image_size, $show_caption, $link_target );
		$headline = render_collection_hero_headline( $story, '', $link_target, $heading_tag );

		return '<article class="' . esc_attr( trim( 'hero-card hero-card--h ' . $card_class ) ) . '">'
			. '<div class="hero-card-inner">'
			. ( '' !== $media ? '<div class="hero-thumb-side">' . $media . '</div>' : '' )
			. '<div class="hero-content-area">' . $headline . $meta['excerpt'] . $meta['time'] . '</div>'
			. '</div>'
			. '</article>';
	}
}
