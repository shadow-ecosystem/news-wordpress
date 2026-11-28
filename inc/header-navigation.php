<?php
/**
 * Site header navigation walkers, menu section builders, and action bar rendering.
 */

if ( ! class_exists( 'Main_Menu_Walker' ) && class_exists( 'Walker_Nav_Menu' ) ) {
	/**
	 * Custom nav walker matching the flat horizontal main menu bar.
	 */
	class Main_Menu_Walker extends Walker_Nav_Menu {
		/**
		 * Render a top-level horizontal navigation link wrapped in the theme list markup.
		 *
		 * @param string   $output     Passed by reference. Used to append additional content.
		 * @param WP_Post  $data_object Menu item data object.
		 * @param int      $depth      Depth of menu item.
		 * @param stdClass $args       An object of wp_nav_menu() arguments.
		 * @param int      $current_object_id Current object ID.
		 */
		public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
			$menu_item = $data_object;
			$classes   = array( 'header-main-nav-item' );

			if ( ! empty( $menu_item->classes ) && is_array( $menu_item->classes ) ) {
				foreach ( $menu_item->classes as $raw_class ) {
					$sanitized = sanitize_html_class( $raw_class );
					if ( $sanitized && ! in_array( $sanitized, $classes, true ) ) {
						$classes[] = $sanitized;
					}
				}
			}

			$filtered_classes = apply_filters( 'nav_menu_css_class', $classes, $menu_item, $args, $depth );
			$class_names      = implode( ' ', array_filter( array_map( 'sanitize_html_class', (array) $filtered_classes ) ) );

			$title = apply_filters( 'the_title', $menu_item->title, $menu_item->ID );
			$title = apply_filters( 'nav_menu_item_title', $title, $menu_item, $args, $depth );

			$is_unlinked  = function_exists( 'is_menu_item_unlinked' ) && is_menu_item_unlinked( (string) $menu_item->url );
			$link_classes = array( 'header-main-nav-link' );

			$output .= '<li class="' . esc_attr( $class_names ) . '"><div>';

			if ( $is_unlinked ) {
				$link_classes[] = 'is-unlinked';
				$output        .= '<span class="' . esc_attr( implode( ' ', $link_classes ) ) . '">' . esc_html( $title ) . '</span>';
			} else {
				$atts = array(
					'class'  => implode( ' ', $link_classes ),
					'title'  => ! empty( $menu_item->attr_title ) ? $menu_item->attr_title : '',
					'target' => ! empty( $menu_item->target ) ? $menu_item->target : '',
					'rel'    => '_blank' === $menu_item->target && empty( $menu_item->xfn ) ? 'noopener noreferrer' : (string) $menu_item->xfn,
					'href'   => ! empty( $menu_item->url ) ? $menu_item->url : '',
				);
				$atts = apply_filters( 'nav_menu_link_attributes', $atts, $menu_item, $args, $depth );

				$attr_str = function_exists( 'format_link_attributes' ) ? format_link_attributes( $atts ) : '';
				$output  .= '<a' . $attr_str . '>' . esc_html( $title ) . '</a>';
			}
		}

		/**
		 * Close the theme list item wrapper.
		 *
		 * @param string   $output      Passed by reference.
		 * @param WP_Post  $data_object Menu item data object.
		 * @param int      $depth       Depth of menu item.
		 * @param stdClass $args        An object of wp_nav_menu() arguments.
		 */
		public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
			$output .= "</div></li>\n";
		}
	}
}

if ( ! function_exists( 'render_primary_menu' ) ) {
	/**
	 * Render the horizontal Main Menu inside the site header when assigned.
	 */
	function render_primary_menu() {
		if ( ! has_nav_menu( 'primary' ) || ! class_exists( 'Main_Menu_Walker' ) ) {
			return;
		}

		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'header-main-nav-list',
				'depth'          => 1,
				'fallback_cb'    => false,
				'walker'         => new Main_Menu_Walker(),
			)
		);
	}
}

if ( ! function_exists( 'normalize_drawer_menu_entry' ) ) {
	/**
	 * Build a clean template-ready array from a menu item object.
	 *
	 * @param WP_Post $item Menu item object.
	 * @return array{title:string,url:string,target:string,rel:string,attr_title:string,is_unlinked:bool}
	 */
	function normalize_drawer_menu_entry( $item ) {
		$url    = isset( $item->url ) ? (string) $item->url : '';
		$target = isset( $item->target ) ? (string) $item->target : '';
		$rel    = isset( $item->xfn ) ? (string) $item->xfn : '';

		if ( '_blank' === $target && '' === $rel ) {
			$rel = 'noopener noreferrer';
		}

		return array(
			'title'       => isset( $item->title ) ? (string) $item->title : '',
			'url'         => $url,
			'target'      => $target,
			'rel'         => $rel,
			'attr_title'  => isset( $item->attr_title ) ? (string) $item->attr_title : '',
			'is_unlinked' => is_menu_item_unlinked( $url ),
		);
	}
}

if ( ! function_exists( 'get_hamburger_menu_sections' ) ) {
	/**
	 * Partition the Hamburger Menu into childless horizontal quick links and category accordion rows.
	 *
	 * @return array{quick_links:array,category_rows:array}
	 */
	function get_hamburger_menu_sections() {
		$locations = get_nav_menu_locations();
		if ( empty( $locations['hamburger'] ) ) {
			return array(
				'quick_links'   => array(),
				'category_rows' => array(),
			);
		}

		$items = wp_get_nav_menu_items(
			$locations['hamburger'],
			array( 'update_post_term_cache' => false )
		);

		if ( ! is_array( $items ) ) {
			return array(
				'quick_links'   => array(),
				'category_rows' => array(),
			);
		}

		$tree          = build_menu_item_tree( $items );
		$quick_links   = array();
		$category_rows = array();

		foreach ( $tree as $node ) {
			$parent = $node['item'];
			$entry  = normalize_drawer_menu_entry( $parent );

			if ( empty( $node['children'] ) ) {
				$quick_links[] = $entry;
				continue;
			}

			$sublinks = array();
			foreach ( flatten_menu_branch_children( $node['children'] ) as $child_item ) {
				$sublinks[] = normalize_drawer_menu_entry( $child_item );
			}

			$category_rows[] = array(
				'title'          => $entry['title'],
				'url'            => $entry['url'],
				'target'         => $entry['target'],
				'rel'            => $entry['rel'],
				'attr_title'     => $entry['attr_title'],
				'is_placeholder' => $entry['is_unlinked'],
				'children'       => $sublinks,
			);
		}

		return array(
			'quick_links'   => $quick_links,
			'category_rows' => $category_rows,
		);
	}
}

if ( ! function_exists( 'detect_action_icon_from_item' ) ) {
	/**
	 * Infer built-in Header Action icon key from item title, URL, or CSS classes.
	 *
	 * @param string        $title   Menu item label.
	 * @param string        $url     Menu item URL.
	 * @param array<string> $classes Menu item custom classes.
	 * @return string One of 'search', 'epaper', 'globe', 'user', 'none'.
	 */
	function detect_action_icon_from_item( $title, $url = '', $classes = array() ) {
		$haystack = strtolower( trim( $title . ' ' . $url . ' ' . implode( ' ', (array) $classes ) ) );

		if (
			false !== strpos( $haystack, 'search' ) ||
			false !== strpos( $haystack, '?s=' ) ||
			false !== strpos( $title, 'খুঁজুন' ) ||
			false !== strpos( $title, 'অনুসন্ধান' )
		) {
			return 'search';
		}

		if (
			false !== strpos( $haystack, 'epaper' ) ||
			false !== strpos( $haystack, 'e-paper' ) ||
			false !== strpos( $title, 'ই-পেপার' )
		) {
			return 'epaper';
		}

		if (
			false !== strpos( $haystack, 'eng' ) ||
			false !== strpos( $haystack, 'english' ) ||
			false !== strpos( $haystack, 'edition' ) ||
			false !== strpos( $haystack, 'lang' ) ||
			false !== strpos( $haystack, 'globe' )
		) {
			return 'globe';
		}

		if (
			false !== strpos( $haystack, 'login' ) ||
			false !== strpos( $haystack, 'log-in' ) ||
			false !== strpos( $haystack, 'signin' ) ||
			false !== strpos( $haystack, 'account' ) ||
			false !== strpos( $title, 'লগইন' )
		) {
			return 'user';
		}

		return 'none';
	}
}

if ( ! function_exists( 'normalize_header_action_item' ) ) {
	/**
	 * Normalize a single WordPress nav menu item into a header action configuration array.
	 *
	 * @param WP_Post $item Raw menu item post object.
	 * @return array<string, mixed>
	 */
	function normalize_header_action_item( $item ) {
		$settings       = function_exists( 'get_menu_item_action_settings' )
			? get_menu_item_action_settings( $item->ID )
			: array(
				'custom_icon_id' => 0,
				'bg_color'       => '',
				'text_color'     => '',
				'visibility'     => '',
			);
		$raw_classes    = ! empty( $item->classes ) && is_array( $item->classes ) ? $item->classes : array();
		$detected       = detect_action_icon_from_item( (string) $item->title, (string) $item->url, $raw_classes );
		$custom_icon_id = absint( $settings['custom_icon_id'] );
		$icon_key       = ( $custom_icon_id > 0 ) ? 'custom' : 'none';
		$role           = ( 'none' !== $detected ) ? $detected : 'custom';
		$utility_type   = $role;

		$raw_visibility  = isset( $settings['visibility'] ) ? $settings['visibility'] : '';
		$visibility      = in_array( $raw_visibility, array( 'desktop', 'mobile', 'both' ), true ) ? $raw_visibility : 'desktop';
		$desktop_visible = in_array( $visibility, array( 'desktop', 'both' ), true );
		$mobile_visible  = in_array( $visibility, array( 'mobile', 'both' ), true );

		$target = ! empty( $item->target ) ? (string) $item->target : '';
		$rel    = ! empty( $item->xfn ) ? (string) $item->xfn : '';
		if ( '_blank' === $target && '' === $rel ) {
			$rel = 'noopener noreferrer';
		}

		$clean_classes = array();
		foreach ( $raw_classes as $class_name ) {
			$sanitized = sanitize_html_class( $class_name );
			if ( $sanitized && 0 !== strpos( $sanitized, 'menu-item' ) ) {
				$clean_classes[] = $sanitized;
			}
		}

		return array(
			'title'           => (string) $item->title,
			'url'             => (string) $item->url,
			'target'          => $target,
			'rel'             => $rel,
			'attr_title'      => ! empty( $item->attr_title ) ? (string) $item->attr_title : '',
			'classes'         => $clean_classes,
			'icon_key'        => $icon_key,
			'custom_icon_id'  => $custom_icon_id,
			'bg_color'        => $settings['bg_color'],
			'text_color'      => $settings['text_color'],
			'desktop_visible' => $desktop_visible,
			'mobile_visible'  => $mobile_visible,
			'role'            => $role,
			'utility_type'    => $utility_type,
		);
	}
}

if ( ! function_exists( 'get_action_menu_items_by_location' ) ) {
	/**
	 * Fetch and normalize top-level action menu items for a registered nav menu location.
	 *
	 * @param string $location Registered menu location slug.
	 * @return array<int, array>|null Normalized items, or null if the location has no assigned menu.
	 */
	function get_action_menu_items_by_location( $location ) {
		$locations = get_nav_menu_locations();
		if ( empty( $locations[ $location ] ) ) {
			return null;
		}

		$raw_items = wp_get_nav_menu_items(
			$locations[ $location ],
			array( 'update_post_term_cache' => false )
		);

		if ( ! is_array( $raw_items ) || empty( $raw_items ) ) {
			return array();
		}

		$actions = array();
		foreach ( $raw_items as $item ) {
			if ( ! empty( $item->menu_item_parent ) ) {
				continue;
			}
			$actions[] = normalize_header_action_item( $item );
		}

		return $actions;
	}
}

if ( ! function_exists( 'get_header_action_items' ) ) {
	/**
	 * Build configured Header Actions menu items from Appearance -> Menus.
	 *
	 * @return array<int, array>
	 */
	function get_header_action_items() {
		$items = get_action_menu_items_by_location( 'header-actions' );
		return is_array( $items ) ? $items : array();
	}
}

if ( ! function_exists( 'get_mobile_header_action_items' ) ) {
	/**
	 * Build Mobile Header Actions menu items shown beside the logo on mobile (< 834px).
	 * Returns empty when the Mobile Header Actions location is not configured.
	 *
	 * @return array<int, array>
	 */
	function get_mobile_header_action_items() {
		$items = get_action_menu_items_by_location( 'mobile-header-actions' );
		return is_array( $items ) ? $items : array();
	}
}

if ( ! function_exists( 'get_action_icon_markup' ) ) {
	/**
	 * Render only the configured uploaded SVG icon for a Header Action or Mobile Header Action item.
	 *
	 * @param array  $action     Normalized action array.
	 * @param string $svg_class  Default SVG class merged onto the uploaded SVG.
	 * @return string
	 */
	function get_action_icon_markup( $action, $svg_class = '' ) {
		if ( ! empty( $action['custom_icon_id'] ) && function_exists( 'render_uploaded_action_icon' ) ) {
			return render_uploaded_action_icon( $action['custom_icon_id'], $svg_class );
		}

		return '';
	}
}

if ( ! function_exists( 'render_header_action_item' ) ) {
	/**
	 * Render one Header Action menu item inside `.header-actions`.
	 *
	 * @param array $action Normalized action item configuration.
	 */
	function render_header_action_item( $action ) {
		$role          = $action['role'];
		$svg_class_map = array(
			'search' => 'header-icon-search',
			'epaper' => 'header-icon-epaper',
			'globe'  => 'header-icon-globe',
			'user'   => 'header-icon-user',
		);
		$svg_class     = isset( $svg_class_map[ $role ] ) ? $svg_class_map[ $role ] : 'header-icon-custom';
		$icon_html     = get_action_icon_markup( $action, $svg_class );
		$classes       = array( 'header-action-item' );
		$role_class    = array(
			'search' => 'header-action-search',
			'epaper' => 'header-action-epaper',
			'globe'  => 'header-action-eng',
			'user'   => 'header-action-login',
			'custom' => 'header-action-custom',
		);

		$classes[] = isset( $role_class[ $role ] ) ? $role_class[ $role ] : 'header-action-custom';
		$classes[] = 'header-action-item--' . sanitize_html_class( $role );

		if ( '' === $icon_html ) {
			$classes[] = 'no-icon';
		}
		if ( ! empty( $action['mobile_visible'] ) ) {
			$classes[] = 'is-mobile-visible';
		}
		if ( isset( $action['desktop_visible'] ) && ! $action['desktop_visible'] ) {
			$classes[] = 'is-mobile-only';
		}

		$color_attrs = function_exists( 'build_menu_color_attributes' )
			? build_menu_color_attributes( $action['bg_color'], isset( $action['text_color'] ) ? $action['text_color'] : '' )
			: array( 'classes' => array(), 'style' => '' );

		if ( ! empty( $color_attrs['classes'] ) ) {
			$classes = array_merge( $classes, $color_attrs['classes'] );
		}
		$style_attr = $color_attrs['style'];

		if ( ! empty( $action['classes'] ) ) {
			$classes = array_merge( $classes, $action['classes'] );
		}

		$link_atts = format_link_attributes(
			array(
				'href'   => $action['url'],
				'target' => $action['target'],
				'rel'    => $action['rel'],
				'title'  => $action['attr_title'],
			)
		);

		$class_str = implode( ' ', array_unique( array_filter( $classes ) ) );

		if ( 'search' === $role ) {
			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
			echo '<div class="header-action-search-inner">';
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-search-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</div></a>';
			return;
		}

		if ( 'epaper' === $role ) {
			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-epaper-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</a>';
			return;
		}

		if ( 'globe' === $role ) {
			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-eng-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</a>';
			return;
		}

		if ( 'user' === $role ) {
			echo '<div class="' . esc_attr( $class_str ) . '"' . $style_attr . '>';
			echo '<a class="header-action-login-link"' . $link_atts . '>';
			echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-login-btn"><span class="header-action-login-label">' . esc_html( $action['title'] ) . '</span></span>';
			echo '</a></div>';
			return;
		}

		echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
		if ( '' !== $icon_html ) {
			echo '<span class="header-action-custom-icon">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<span class="header-action-custom-label">' . esc_html( $action['title'] ) . '</span>';
		echo '</a>';
	}
}

if ( ! function_exists( 'render_mobile_header_action_item' ) ) {
	/**
	 * Render one Mobile Header Action item beside the logo on mobile viewports (< 834px).
	 *
	 * @param array $action Normalized mobile action item configuration.
	 */
	function render_mobile_header_action_item( $action ) {
		$role        = isset( $action['role'] ) ? (string) $action['role'] : 'custom';
		$color_attrs = function_exists( 'build_menu_color_attributes' )
			? build_menu_color_attributes(
				isset( $action['bg_color'] ) ? $action['bg_color'] : '',
				isset( $action['text_color'] ) ? $action['text_color'] : ''
			)
			: array( 'classes' => array(), 'style' => '' );
		$link_atts   = format_link_attributes(
			array(
				'href'   => isset( $action['url'] ) ? $action['url'] : '',
				'target' => isset( $action['target'] ) ? $action['target'] : '',
				'rel'    => isset( $action['rel'] ) ? $action['rel'] : '',
				'title'  => isset( $action['attr_title'] ) ? $action['attr_title'] : '',
			)
		);
		$extra_cls   = ! empty( $action['classes'] ) ? (array) $action['classes'] : array();

		if ( 'search' === $role ) {
			$search_icon = get_action_icon_markup( $action, 'header-icon-search' );
			if ( '' !== $search_icon ) {
				$classes = array_unique( array_filter( array_merge( array( 'header-mobile-search' ), $color_attrs['classes'], $extra_cls ) ) );
				echo '<a class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $link_atts . $color_attrs['style'] . ' aria-label="' . esc_attr( $action['title'] ) . '">';
				echo $search_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '</a>';
				return;
			}
		}

		if ( 'user' === $role ) {
			$user_icon = get_action_icon_markup( $action, 'header-icon-user' );
			$base_cls  = '' === $user_icon ? array( 'header-mobile-login', 'no-icon' ) : array( 'header-mobile-login' );
			$classes   = array_unique( array_filter( array_merge( $base_cls, $color_attrs['classes'], $extra_cls ) ) );
			echo '<div class="header-mobile-login-wrap">';
			echo '<a class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $link_atts . $color_attrs['style'] . '>';
			echo $user_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-login-btn"><span class="header-mobile-login-label">' . esc_html( $action['title'] ) . '</span></span>';
			echo '</a></div>';
			return;
		}

		$svg_class = 'header-icon-' . sanitize_html_class( $role );
		$icon_html = get_action_icon_markup( $action, $svg_class );
		$base_cls  = array( 'header-mobile-action-link', 'header-mobile-action-link--' . sanitize_html_class( $role ) );
		if ( '' === $icon_html ) {
			$base_cls[] = 'no-icon';
		}
		$classes = array_unique( array_filter( array_merge( $base_cls, $color_attrs['classes'], $extra_cls ) ) );

		echo '<a class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $link_atts . $color_attrs['style'] . '>';
		if ( '' !== $icon_html ) {
			echo '<span class="header-mobile-action-icon">' . $icon_html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( '' !== trim( (string) $action['title'] ) ) {
			echo '<span class="header-mobile-action-label">' . esc_html( $action['title'] ) . '</span>';
		}
		echo '</a>';
	}
}

if ( ! function_exists( 'find_header_utility_action' ) ) {
	/**
	 * Locate the first action item matching a given utility role ('search', 'user', 'epaper', 'globe').
	 *
	 * @param array  $actions Normalized header action items.
	 * @param string $utility Utility type key.
	 * @return array|null
	 */
	function find_header_utility_action( $actions, $utility ) {
		foreach ( $actions as $action ) {
			if ( isset( $action['utility_type'] ) && $utility === $action['utility_type'] ) {
				return $action;
			}
		}

		return null;
	}
}
