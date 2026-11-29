<?php
/**
 * Helper functions and card renderers for Collection Variant C (Video carousel layout).
 */

if ( ! function_exists( 'render_collection_video_section_header' ) ) {
	/**
	 * Render the Variant C section header with cerulean top accent bar and red chevron icon.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_section_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$chevron_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( 'section-chevron', 'vc-heading-chevron' )
			: '';

		$inner = '<span class="vc-heading-text">' . esc_html( $section_name ) . '</span>' . $chevron_svg;

		$title_markup = '' !== $section_url
			? '<a class="vc-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="vc-heading-link">' . $inner . '</span>';

		return '<div class="vc-header">'
			. '<h2 class="vc-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_video_media' ) ) {
	/**
	 * Render the 3:2 video card thumbnail with red circular play overlay.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_media( $story, $link_target = '' ) {
		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$permalink  = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';

		$image_html = $image_id > 0
			? wp_get_attachment_image(
				$image_id,
				'medium_large',
				false,
				array(
					'class'   => 'vc-img',
					'loading' => 'lazy',
				)
			)
			: '';

		$icon_name = 'photo' === $media_type ? 'photo-camera' : 'video-play';
		$badge_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( $icon_name, 'vc-play-svg' )
			: '';
		$badge     = '' !== $badge_svg
			? '<span class="vc-play-badge" aria-hidden="true">' . $badge_svg . '</span>'
			: '';

		$frame = '<div class="vc-media-frame">'
			. '<figure class="vc-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge;

		if ( '' !== $permalink ) {
			return '<a class="vc-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="vc-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_video_card' ) ) {
	/**
	 * Render a single Variant C video carousel card.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_card( $story, $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$excerpt      = isset( $story['excerpt'] ) ? trim( (string) $story['excerpt'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';

		$media_html = render_collection_video_media( $story, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="vc-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$headline_inner .= '<span class="vc-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="vc-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vc-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<div class="vc-headline-wrap"><h3 class="vc-headline">' . $headline_link . '</h3></div>'
			: '';

		$excerpt_html = '';
		if ( '' !== $excerpt ) {
			$excerpt_html = '' !== $permalink
				? '<a class="vc-excerpt" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . esc_html( $excerpt ) . '</a>'
				: '<p class="vc-excerpt">' . esc_html( $excerpt ) . '</p>';
		}

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="vc-meta"><time class="vc-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		return '<article class="vc-slide">'
			. '<div class="vc-card">'
			. $media_html
			. '<div class="vc-card-body">'
			. $headline_html
			. $excerpt_html
			. $meta_html
			. '</div>'
			. '</div>'
			. '</article>';
	}
}
