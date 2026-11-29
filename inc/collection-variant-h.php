<?php
/**
 * Helper functions and card renderers for Collection Variant H (Sports section layout).
 */

if ( ! function_exists( 'render_collection_sports_section_header' ) ) {
	/**
	 * Render the Variant H section header with gray top bar, solid blue dot, and bold heading.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_sports_section_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$inner = '<span class="vh-heading-dot" aria-hidden="true"></span>'
			. '<span class="vh-heading-text">' . esc_html( $section_name ) . '</span>';

		$title_markup = '' !== $section_url
			? '<a class="vh-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="vh-heading-link">' . $inner . '</span>';

		return '<div class="vh-header">'
			. '<h2 class="vh-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_sports_media' ) ) {
	/**
	 * Render a 3:2 story thumbnail cleanly for Variant H Sports cards.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $slot        'lead', 'medium', or 'side'.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_sports_media( $story, $slot = 'medium', $link_target = '' ) {
		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$permalink  = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';
		$image_size = 'lead' === $slot ? 'large' : 'medium_large';

		if ( $image_id <= 0 ) {
			return '';
		}

		$image_html = wp_get_attachment_image(
			$image_id,
			$image_size,
			false,
			array(
				'class'   => 'vh-img',
				'loading' => 'lead' === $slot ? 'eager' : 'lazy',
			)
		);
		if ( '' === $image_html ) {
			return '';
		}

		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';

		$frame = '<div class="vh-media-frame is-ratio-3x2">'
			. '<figure class="vh-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge_html;

		if ( '' !== $permalink ) {
			return '<a class="vh-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="vh-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_sports_card' ) ) {
	/**
	 * Render a single Variant H Sports card ('lead', 'medium', or 'side').
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $slot        Card placement ('lead', 'medium', or 'side').
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_sports_card( $story, $slot = 'medium', $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';

		$media_html = render_collection_sports_media( $story, $slot, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="vh-kicker">' . esc_html( $kicker ) . '</span>';
		}
		$headline_inner .= '<span class="vh-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="vh-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vh-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<h3 class="vh-headline">' . $headline_link . '</h3>'
			: '';

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="vh-meta"><time class="vh-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		if ( 'lead' === $slot ) {
			$no_media_class = '' === $media_html ? ' is-no-media' : '';
			return '<article class="vh-card vh-lead-card' . $no_media_class . '">'
				. $media_html
				. '<div class="vh-lead-overlay">'
				. $headline_html
				. $meta_html
				. '</div>'
				. '</article>';
		}

		if ( 'side' === $slot ) {
			$thumb_wrap = '' !== $media_html ? '<div class="vh-side-thumb">' . $media_html . '</div>' : '';
			return '<div class="vh-side-item">'
				. '<article class="vh-card vh-side-card">'
				. $thumb_wrap
				. '<div class="vh-side-body">'
				. $headline_html
				. $meta_html
				. '</div>'
				. '</article>'
				. '</div>';
		}

		return '<article class="vh-card vh-medium-card">'
			. $media_html
			. '<div class="vh-card-body">'
			. $headline_html
			. $meta_html
			. '</div>'
			. '</article>';
	}
}

if ( ! function_exists( 'render_collection_sports_layout_grid' ) ) {
	/**
	 * Render a complete Variant H layout grid (1 lead + 2 medium subgrid + up to 3 horizontal side cards + widgets).
	 *
	 * @param array{stories: array<int, array<string, mixed>>, widgets: array<int, string>} $partition   Device-filtered partition.
	 * @param string                                                                        $link_target Optional anchor target attributes.
	 * @param string                                                                        $extra_class Optional viewport wrapper class.
	 * @return string
	 */
	function render_collection_sports_layout_grid( $partition, $link_target = '', $extra_class = '' ) {
		$stories = isset( $partition['stories'] ) && is_array( $partition['stories'] ) ? $partition['stories'] : array();
		$widgets = isset( $partition['widgets'] ) && is_array( $partition['widgets'] ) ? $partition['widgets'] : array();

		if ( empty( $stories ) && empty( $widgets ) ) {
			return '';
		}

		$lead_story     = ! empty( $stories ) ? $stories[0] : null;
		$medium_stories = count( $stories ) > 1 ? array_slice( $stories, 1, 2 ) : array();
		$side_stories   = count( $stories ) > 3 ? array_slice( $stories, 3, 3 ) : array();
		$has_side_col   = ! empty( $widgets ) || ! empty( $side_stories );

		$classes = array( 'vh-layout' );
		if ( ! $has_side_col ) {
			$classes[] = 'is-single-col';
		}
		if ( '' !== trim( (string) $extra_class ) ) {
			$classes[] = trim( (string) $extra_class );
		}

		$out = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( null !== $lead_story || ! empty( $medium_stories ) ) {
			$out .= '<div class="vh-main-col">';
			if ( null !== $lead_story ) {
				$out .= render_collection_sports_card( $lead_story, 'lead', $link_target );
			}
			if ( ! empty( $medium_stories ) ) {
				$out .= '<div class="vh-subgrid">';
				foreach ( $medium_stories as $story ) {
					$out .= render_collection_sports_card( $story, 'medium', $link_target );
				}
				$out .= '</div>';
			}
			$out .= '</div>';
		}

		if ( $has_side_col ) {
			$side_class = ! empty( $widgets ) ? 'vh-side-col has-top-widgets' : 'vh-side-col';
			$out       .= '<div class="' . esc_attr( $side_class ) . '">';
			if ( ! empty( $widgets ) ) {
				$out .= '<div class="vh-side-widgets">';
				foreach ( $widgets as $widget_markup ) {
					$out .= $widget_markup;
				}
				$out .= '</div>';
			}
			if ( ! empty( $side_stories ) ) {
				$out .= '<div class="vh-side-list">';
				foreach ( $side_stories as $story ) {
					$out .= render_collection_sports_card( $story, 'side', $link_target );
				}
				$out .= '</div>';
			}
			$out .= '</div>';
		}

		$out .= '</div>';
		return $out;
	}
}
