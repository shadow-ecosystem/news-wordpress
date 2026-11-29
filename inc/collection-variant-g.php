<?php
/**
 * Helper functions and card renderers for Collection Variant G (Dark Video Bento Grid & Mobile Carousel).
 */

if ( ! function_exists( 'render_collection_video_bento_header' ) ) {
	/**
	 * Render the Variant G section header with white heading and amber chevron icon.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_bento_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$chevron_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( 'section-chevron-amber', 'vg-heading-chevron' )
			: '';

		$inner = '<span class="vg-heading-text">' . esc_html( $section_name ) . '</span>' . $chevron_svg;

		$title_markup = '' !== $section_url
			? '<a class="vg-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="vg-heading-link">' . $inner . '</span>';

		return '<div class="vg-header">'
			. '<h2 class="vg-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_video_bento_media' ) ) {
	/**
	 * Render a 16:9 dark video card thumbnail with circular red play overlay.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $image_size  WordPress image size slug.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_bento_media( $story, $image_size = 'medium_large', $link_target = '' ) {
		$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
		$permalink  = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';

		$image_html = $image_id > 0
			? wp_get_attachment_image(
				$image_id,
				$image_size,
				false,
				array(
					'class'   => 'vg-img',
					'loading' => 'lazy',
				)
			)
			: '';

		$icon_name = 'photo' === $media_type ? 'photo-camera' : 'video-play';
		$badge_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( $icon_name, 'vg-play-svg' )
			: '';
		$badge     = '' !== $badge_svg
			? '<span class="vg-play-badge" aria-hidden="true">' . $badge_svg . '</span>'
			: '';

		$frame = '<div class="vg-media-frame">'
			. '<figure class="vg-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge;

		if ( '' !== $permalink ) {
			return '<a class="vg-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="vg-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_video_bento_card' ) ) {
	/**
	 * Render a single Variant G dark video story card (lead item 0 or secondary items 1..4).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param int                  $index       Zero-based position (0..4).
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_video_bento_card( $story, $index = 0, $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$is_lead      = 0 === (int) $index;
		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';
		$image_size   = $is_lead ? 'large' : 'medium_large';

		$media_html = render_collection_video_bento_media( $story, $image_size, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="vg-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$headline_inner .= '<span class="vg-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="vg-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vg-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<div class="vg-headline-wrap"><h3 class="vg-headline">' . $headline_link . '</h3></div>'
			: '';

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="vg-meta"><time class="vg-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		$slide_class = $is_lead ? 'vg-slide is-lead-slide' : 'vg-slide is-secondary-slide';

		return '<article class="' . esc_attr( $slide_class ) . '">'
			. '<div class="vg-card">'
			. $media_html
			. '<div class="vg-card-body">'
			. $headline_html
			. $meta_html
			. '</div>'
			. '</div>'
			. '</article>';
	}
}
