<?php
/**
 * Helper functions and card renderers for Collection Variant E (Entertainment section layout).
 */

if ( ! function_exists( 'split_collection_entertainment_slots' ) ) {
	/**
	 * Partition up to 7 stories into left column (3), center feature (1), and right column (3).
	 *
	 * @param array<int, array<string, mixed>> $stories Normalized story items.
	 * @return array{left: array<int, array<string, mixed>>, center: array<string, mixed>|null, right: array<int, array<string, mixed>>}
	 */
	function split_collection_entertainment_slots( $stories ) {
		$stories = array_values( array_slice( (array) $stories, 0, 7 ) );
		$count   = count( $stories );

		if ( 0 === $count ) {
			return array(
				'left'   => array(),
				'center' => null,
				'right'  => array(),
			);
		}

		if ( $count < 4 ) {
			return array(
				'left'   => array_slice( $stories, 1 ),
				'center' => $stories[0],
				'right'  => array(),
			);
		}

		return array(
			'left'   => array_slice( $stories, 0, 3 ),
			'center' => $stories[3],
			'right'  => array_slice( $stories, 4, 3 ),
		);
	}
}

if ( ! function_exists( 'render_collection_entertainment_header' ) ) {
	/**
	 * Render the Variant E section header with top gray accent bar and red chevron icon.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_entertainment_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$chevron_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( 'section-chevron', 've-heading-chevron' )
			: '';

		$inner = '<span class="ve-heading-text">' . esc_html( $section_name ) . '</span>' . $chevron_svg;

		$title_markup = '' !== $section_url
			? '<a class="ve-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="ve-heading-link">' . $inner . '</span>';

		return '<div class="ve-header">'
			. '<h2 class="ve-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_entertainment_media' ) ) {
	/**
	 * Render a 3:2 aspect-locked Variant E story thumbnail with optional media template badge.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $image_size  WordPress image size slug.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_entertainment_media( $story, $image_size = 'medium_large', $link_target = '' ) {
		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$permalink  = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';

		if ( $image_id <= 0 ) {
			return '';
		}

		$image_html = wp_get_attachment_image(
			$image_id,
			$image_size,
			false,
			array(
				'class'   => 've-img',
				'loading' => 'lazy',
			)
		);
		if ( '' === $image_html ) {
			return '';
		}

		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';

		$frame = '<div class="ve-media-frame is-ratio-3x2">'
			. '<figure class="ve-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge_html;

		if ( '' !== $permalink ) {
			return '<a class="ve-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="ve-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_entertainment_card' ) ) {
	/**
	 * Render a Variant E Entertainment story card ('center' featured or 'side' list item).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $slot        'center' or 'side'.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_entertainment_card( $story, $slot = 'side', $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$is_center    = 'center' === $slot;
		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$excerpt      = $is_center && isset( $story['excerpt'] ) ? trim( (string) $story['excerpt'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';
		$image_size   = $is_center ? 'large' : 'medium_large';

		$media_html = render_collection_entertainment_media( $story, $image_size, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="ve-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$headline_inner .= '<span class="ve-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="ve-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="ve-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<div class="ve-headline-wrap"><h3 class="ve-headline">' . $headline_link . '</h3></div>'
			: '';

		$excerpt_html = '';
		if ( '' !== $excerpt ) {
			$excerpt_html = '' !== $permalink
				? '<a class="ve-excerpt" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . esc_html( $excerpt ) . '</a>'
				: '<p class="ve-excerpt">' . esc_html( $excerpt ) . '</p>';
		}

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="ve-meta"><time class="ve-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		if ( $is_center ) {
			return '<article class="ve-card ve-center-card">'
				. $media_html
				. $headline_html
				. $excerpt_html
				. $meta_html
				. '</article>';
		}

		return '<article class="ve-card ve-side-card">'
			. '<div class="ve-side-inner">'
			. ( '' !== $media_html ? '<div class="ve-side-media">' . $media_html . '</div>' : '' )
			. '<div class="ve-side-content">'
			. $headline_html
			. $meta_html
			. '</div>'
			. '</div>'
			. '</article>';
	}
}
