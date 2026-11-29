<?php
/**
 * Helper functions and card renderers for Collection Variant F (Lifestyle section layout).
 */

if ( ! function_exists( 'render_collection_lifestyle_header' ) ) {
	/**
	 * Render the Variant F section header with top gray accent bar and red chevron icon.
	 *
	 * @param string $section_name Section heading text.
	 * @param string $section_url  Optional heading destination URL.
	 * @param string $link_target  Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_lifestyle_header( $section_name, $section_url = '', $link_target = '' ) {
		$section_name = trim( (string) $section_name );
		if ( '' === $section_name ) {
			return '';
		}

		$chevron_svg = function_exists( 'get_header_svg_icon' )
			? get_header_svg_icon( 'section-chevron', 'vf-heading-chevron' )
			: '';

		$inner = '<span class="vf-heading-text">' . esc_html( $section_name ) . '</span>' . $chevron_svg;

		$title_markup = '' !== $section_url
			? '<a class="vf-heading-link" aria-label="' . esc_attr( $section_name ) . '" href="' . esc_url( $section_url ) . '"' . $link_target . '>' . $inner . '</a>'
			: '<span class="vf-heading-link">' . $inner . '</span>';

		return '<div class="vf-header">'
			. '<h2 class="vf-heading">' . $title_markup . '</h2>'
			. '</div>';
	}
}

if ( ! function_exists( 'render_collection_lifestyle_media' ) ) {
	/**
	 * Render a Variant F story thumbnail (3:2 desktop & lead, 1:1 mobile/tablet secondary).
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param string               $image_size  WordPress image size slug.
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_lifestyle_media( $story, $image_size = 'medium_large', $link_target = '' ) {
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
				'class'   => 'vf-img',
				'loading' => 'lazy',
			)
		);
		if ( '' === $image_html ) {
			return '';
		}

		$badge_html = function_exists( 'render_collection_hero_media_badge' )
			? render_collection_hero_media_badge( $media_type )
			: '';

		$frame = '<div class="vf-media-frame">'
			. '<figure class="vf-figure">' . $image_html . '</figure>'
			. '</div>'
			. $badge_html;

		if ( '' !== $permalink ) {
			return '<a class="vf-media-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $frame . '</a>';
		}

		return '<div class="vf-media-link">' . $frame . '</div>';
	}
}

if ( ! function_exists( 'render_collection_lifestyle_card' ) ) {
	/**
	 * Render a single Variant F Lifestyle story card.
	 *
	 * @param array<string, mixed> $story       Normalized story data.
	 * @param int                  $index       Zero-based position in the section (0..3).
	 * @param string               $link_target Optional anchor target attributes.
	 * @return string
	 */
	function render_collection_lifestyle_card( $story, $index = 0, $link_target = '' ) {
		if ( ! is_array( $story ) ) {
			return '';
		}

		$is_lead      = 0 === (int) $index;
		$permalink    = isset( $story['permalink'] ) ? (string) $story['permalink'] : '';
		$title        = isset( $story['title'] ) ? (string) $story['title'] : '';
		$kicker       = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
		$excerpt      = isset( $story['excerpt'] ) ? trim( (string) $story['excerpt'] ) : '';
		$time_label   = isset( $story['time'] ) ? trim( (string) $story['time'] ) : '';
		$datetime_iso = isset( $story['datetime_iso'] ) ? (string) $story['datetime_iso'] : '';
		$image_size   = $is_lead ? 'large' : 'medium_large';

		$media_html = render_collection_lifestyle_media( $story, $image_size, $link_target );

		$headline_inner = '';
		if ( '' !== $kicker ) {
			$headline_inner .= '<span class="vf-kicker">' . esc_html( $kicker ) . '</span> ';
		}
		$headline_inner .= '<span class="vf-headline-text">' . esc_html( $title ) . '</span>';

		$headline_link = '' !== $permalink
			? '<a class="vf-title-link" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . $headline_inner . '</a>'
			: '<span class="vf-title-link">' . $headline_inner . '</span>';

		$headline_html = ( '' !== $title || '' !== $kicker )
			? '<div class="vf-headline-wrap"><h3 class="vf-headline">' . $headline_link . '</h3></div>'
			: '';

		$excerpt_html = '';
		if ( '' !== $excerpt ) {
			$excerpt_html = '' !== $permalink
				? '<a class="vf-excerpt" href="' . esc_url( $permalink ) . '"' . $link_target . '>' . esc_html( $excerpt ) . '</a>'
				: '<p class="vf-excerpt">' . esc_html( $excerpt ) . '</p>';
		}

		$meta_html = '';
		if ( '' !== $time_label ) {
			$dt_attr   = '' !== $datetime_iso ? ' datetime="' . esc_attr( $datetime_iso ) . '"' : '';
			$meta_html = '<div class="vf-meta"><time class="vf-time"' . $dt_attr . '>' . esc_html( $time_label ) . '</time></div>';
		}

		$card_class = $is_lead ? 'vf-card is-lead-card' : 'vf-card is-secondary-card';

		return '<article class="' . esc_attr( $card_class ) . '">'
			. $media_html
			. '<div class="vf-card-body">'
			. $headline_html
			. $excerpt_html
			. $meta_html
			. '</div>'
			. '</article>';
	}
}
