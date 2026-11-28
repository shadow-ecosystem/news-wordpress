<?php
/**
 * Footer menu retrieval and flat link rendering helpers.
 */

if ( ! function_exists( 'normalize_footer_menu_entry' ) ) {
	/**
	 * Normalize a WordPress footer menu item into a flat link array.
	 *
	 * @param object $item Menu item object returned by wp_get_nav_menu_items().
	 * @return array{
	 *     title:string,
	 *     url:string,
	 *     target:string,
	 *     rel:string,
	 *     attr_title:string,
	 *     classes:array<string>,
	 *     bg_color:string,
	 *     text_color:string,
	 *     is_unlinked:bool
	 * }
	 */
	function normalize_footer_menu_entry( $item ) {
		$item_id = isset( $item->ID ) ? (int) $item->ID : 0;
		$url     = isset( $item->url ) ? (string) $item->url : '';
		$target  = isset( $item->target ) ? (string) $item->target : '';
		$rel     = isset( $item->xfn ) ? trim( (string) $item->xfn ) : '';

		if ( '_blank' === $target && '' === $rel ) {
			$rel = 'noopener noreferrer';
		}

		$raw_classes = isset( $item->classes ) && is_array( $item->classes ) ? $item->classes : array();
		$classes     = array_values( array_filter( array_map( 'sanitize_html_class', $raw_classes ) ) );

		if ( $item_id && function_exists( 'get_menu_item_action_settings' ) ) {
			$settings   = get_menu_item_action_settings( $item_id );
			$bg_color   = isset( $settings['bg_color'] ) ? (string) $settings['bg_color'] : '';
			$text_color = isset( $settings['text_color'] ) ? (string) $settings['text_color'] : '';
		} else {
			$raw_bg     = $item_id ? (string) get_post_meta( $item_id, '_theme_menu_bg_color', true ) : '';
			$raw_text   = $item_id ? (string) get_post_meta( $item_id, '_theme_menu_text_color', true ) : '';
			$bg_color   = function_exists( 'sanitize_hex_color' ) ? (string) sanitize_hex_color( $raw_bg ) : '';
			$text_color = function_exists( 'sanitize_hex_color' ) ? (string) sanitize_hex_color( $raw_text ) : '';
		}

		$unlinked = function_exists( 'is_menu_item_unlinked' ) ? is_menu_item_unlinked( $url ) : ( '' === trim( $url ) || '#' === trim( $url ) );

		return array(
			'title'       => isset( $item->title ) ? (string) $item->title : '',
			'url'         => $url,
			'target'      => $target,
			'rel'         => $rel,
			'attr_title'  => isset( $item->attr_title ) ? (string) $item->attr_title : '',
			'classes'     => $classes,
			'bg_color'    => $bg_color,
			'text_color'  => $text_color,
			'is_unlinked' => $unlinked,
		);
	}
}

if ( ! function_exists( 'get_footer_menu_items' ) ) {
	/**
	 * Fetch normalized flat menu items assigned to a footer theme location.
	 *
	 * @param string $location Registered nav menu location ('footer-menu' or 'legal-menu').
	 * @return array<int, array>
	 */
	function get_footer_menu_items( $location ) {
		$locations = get_nav_menu_locations();
		if ( empty( $locations[ $location ] ) ) {
			return array();
		}

		$raw_items = wp_get_nav_menu_items(
			$locations[ $location ],
			array( 'update_post_term_cache' => false )
		);

		if ( ! is_array( $raw_items ) || empty( $raw_items ) ) {
			return array();
		}

		$entries = array();
		foreach ( $raw_items as $item ) {
			$entry = normalize_footer_menu_entry( $item );
			if ( '' === trim( $entry['title'] ) ) {
				continue;
			}
			$entries[] = $entry;
		}

		return $entries;
	}
}

if ( ! function_exists( 'render_footer_menu_group' ) ) {
	/**
	 * Render direct `.footer-menu-item` anchor links inside `.footer-menu-group`
	 * so flex/grid layout and CSS dot separators stay identical to design.
	 *
	 * @param array<int, array> $entries Normalized footer menu entries.
	 */
	function render_footer_menu_group( $entries ) {
		if ( empty( $entries ) ) {
			return;
		}

		echo '<div class="footer-menu-group">';
		foreach ( $entries as $entry ) {
			$classes     = array( 'footer-menu-item' );
			$color_attrs = function_exists( 'build_menu_color_attributes' )
				? build_menu_color_attributes( $entry['bg_color'], $entry['text_color'] )
				: array(
					'classes' => array(),
					'style'   => '',
				);

			if ( ! empty( $color_attrs['classes'] ) ) {
				$classes = array_merge( $classes, $color_attrs['classes'] );
			}
			if ( ! empty( $entry['classes'] ) ) {
				$classes = array_merge( $classes, $entry['classes'] );
			}
			if ( ! empty( $entry['is_unlinked'] ) ) {
				$classes[] = 'is-unlinked';
			}

			$atts = empty( $entry['is_unlinked'] )
				? array(
					'href'   => $entry['url'],
					'target' => $entry['target'],
					'rel'    => $entry['rel'],
					'title'  => $entry['attr_title'],
				)
				: array(
					'title' => $entry['attr_title'],
				);

			$link_atts = function_exists( 'format_link_attributes' )
				? format_link_attributes( $atts )
				: ( empty( $entry['is_unlinked'] ) ? ' href="' . esc_url( $entry['url'] ) . '"' : '' );

			$class_str  = implode( ' ', array_unique( array_filter( $classes ) ) );
			$aria_label = function_exists( 'wp_strip_all_tags' ) ? trim( wp_strip_all_tags( $entry['title'] ) ) : trim( $entry['title'] );

			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $color_attrs['style'] . ' aria-label="' . esc_attr( $aria_label ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo esc_html( $entry['title'] );
			echo '</a>';
		}
		echo '</div>';
	}
}

if ( ! function_exists( 'render_footer_menu_links' ) ) {
	/**
	 * Fetch and render a footer menu location as a `.footer-menu-group`.
	 *
	 * @param string $location Registered nav menu location ('footer-menu' or 'legal-menu').
	 * @return bool True if items were rendered, false otherwise.
	 */
	function render_footer_menu_links( $location ) {
		$entries = get_footer_menu_items( $location );
		if ( empty( $entries ) ) {
			return false;
		}

		render_footer_menu_group( $entries );
		return true;
	}
}
