<?php
/**
 * Helper functions and card renderers for Collection Variant D (World section layout).
 */

if ( ! function_exists( 'render_collection_world_section_header' ) ) {
	/**
	 * Render the Variant D section header with top gray accent bar and red chevron icon.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_world_section_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$chevron_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( 'section-chevron', 'vd-heading-chevron' )
			: '';

		$inner = '<span class="vd-heading-text">' . esc_html( $section_name ) . '</span>' . $chevron_svg;

		$title_markup = '' !== $section_url
			? '<a class="vd-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="vd-heading-link">' . $inner . '</span>';

		return '<div class="vd-header">'
			. '<h2 class="vd-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_world_media' ) ) {
	/**
	 * Render an aspect-locked Variant D story thumbnail (4:3 for lead, 3:2 for grid cards).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $slot        'lead' or 'grid'.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_world_media( $story, $slot = 'grid', $link_target = '' ) {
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
				'class'   => 'vd-img',
				'loading' => 'lazy',
			)
		);
		if ( '' === $image_html ) {
			return '';
		}

		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';
		$ratio_class = 'lead' === $slot ? 'is-ratio-4x3' : 'is-ratio-3x2';

		$frame = '<div class="vd-media-frame ' . esc_attr( $ratio_class ) . '">'
			. '<figure class="vd-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge_html;

		if ( '' !== $permalink ) {
			return '<a class="vd-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="vd-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_world_card' ) ) {
	/**
	 * Render a single Variant D World story card (featured lead or secondary 2x2 grid item).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $slot        'lead' or 'grid'.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_world_card( $story, $slot = 'grid', $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$is_lead      = 'lead' === $slot;
		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$excerpt      = $is_lead && isset( $story['excerpt'] ) ? trim( (string) $story['excerpt'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';

		$media_html = render_collection_world_media( $story, $slot, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="vd-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$headline_inner .= '<span class="vd-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="vd-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vd-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<div class="vd-headline-wrap"><h3 class="vd-headline">' . $headline_link . '</h3></div>'
			: '';

		$excerpt_html = '';
		if ( '' !== $excerpt ) {
			$excerpt_html = '' !== $permalink
				? '<a class="vd-excerpt" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . esc_html( $excerpt ) . '</a>'
				: '<p class="vd-excerpt">' . esc_html( $excerpt ) . '</p>';
		}

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="vd-meta"><time class="vd-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		$card_class = $is_lead ? 'vd-card vd-lead-card' : 'vd-card vd-grid-card';

		return '<article class="' . esc_attr( $card_class ) . '">'
			. $media_html
			. '<div class="vd-card-body">'
			. $headline_html
			. $excerpt_html
			. $meta_html
			. '</div>'
			. '</article>';
	}
}
