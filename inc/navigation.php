<?php
/**
 * Navigation menu registration, tree builders, and shared rendering helpers.
 */

if ( ! function_exists( 'register_navigation_menus' ) ) {
	/**
	 * Register theme navigation menu locations.
	 */
	function register_navigation_menus() {
		register_nav_menus(
			array(
				'primary'               => __( 'Main Menu', 'prothom-alo' ),
				'hamburger'             => __( 'Hamburger Menu', 'prothom-alo' ),
				'header-actions'        => __( 'Header Actions', 'prothom-alo' ),
				'mobile-header-actions' => __( 'Mobile Header Actions', 'prothom-alo' ),
				'footer-menu'           => __( 'Footer Menu', 'prothom-alo' ),
				'legal-menu'            => __( 'Legal Menu', 'prothom-alo' ),
			)
		);
	}
}
add_action( 'after_setup_theme', 'register_navigation_menus' );

if ( ! function_exists( 'is_menu_item_unlinked' ) ) {
	/**
	 * Determine whether a menu item acts as a non-linked placeholder parent.
	 *
	 * @param string $url Raw menu item URL.
	 * @return bool
	 */
	function is_menu_item_unlinked( $url ) {
		$normalized = trim( (string) $url );
		if ( '' === $normalized || '#' === $normalized || '#!' === $normalized ) {
			return true;
		}

		if ( preg_match( '#^https?://\#$#i', $normalized ) ) {
			return true;
		}

		if ( 0 === stripos( $normalized, 'javascript:' ) ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'build_menu_item_tree' ) ) {
	/**
	 * Convert a flat nav menu item list into a hierarchical tree preserving order.
	 *
	 * @param array<int, WP_Post> $items Ordered nav menu items.
	 * @return array<int, array{item: WP_Post, children: array}>
	 */
	function build_menu_item_tree( $items ) {
		if ( ! is_array( $items ) || empty( $items ) ) {
			return array();
		}

		$nodes = array();
		foreach ( $items as $item ) {
			if ( isset( $item->ID ) ) {
				$nodes[ (int) $item->ID ] = array(
					'item'     => $item,
					'children' => array(),
				);
			}
		}

		$roots = array();
		foreach ( $items as $item ) {
			if ( ! isset( $item->ID ) ) {
				continue;
			}

			$item_id   = (int) $item->ID;
			$parent_id = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

			if ( $parent_id > 0 && isset( $nodes[ $parent_id ] ) && $parent_id !== $item_id ) {
				$nodes[ $parent_id ]['children'][] = &$nodes[ $item_id ];
			} else {
				$roots[] = &$nodes[ $item_id ];
			}
		}

		return $roots;
	}
}

if ( ! function_exists( 'flatten_menu_branch_children' ) ) {
	/**
	 * Flatten child and nested descendant menu items in pre-order for drawer sublinks.
	 *
	 * @param array $children Child tree nodes from build_menu_item_tree().
	 * @return array<int, WP_Post>
	 */
	function flatten_menu_branch_children( $children ) {
		$flat = array();
		foreach ( $children as $child_node ) {
			if ( ! empty( $child_node['item'] ) ) {
				$flat[] = $child_node['item'];
			}
			if ( ! empty( $child_node['children'] ) ) {
				$flat = array_merge( $flat, flatten_menu_branch_children( $child_node['children'] ) );
			}
		}

		return $flat;
	}
}

if ( ! function_exists( 'format_link_attributes' ) ) {
	/**
	 * Serialize escaped HTML link attributes.
	 *
	 * @param array<string, string> $atts Attribute key => value pairs.
	 * @return string
	 */
	function format_link_attributes( $atts ) {
		$output = '';
		foreach ( $atts as $attr => $value ) {
			if ( ! is_scalar( $value ) || '' === (string) $value ) {
				continue;
			}
			$clean_value = ( 'href' === $attr ) ? esc_url( (string) $value ) : esc_attr( (string) $value );
			$output     .= ' ' . sanitize_key( $attr ) . '="' . $clean_value . '"';
		}

		return $output;
	}
}

if ( ! function_exists( 'build_menu_color_attributes' ) ) {
	/**
	 * Build shared CSS classes and inline custom properties for colored menu items.
	 *
	 * @param string $bg_color   Optional background hex color.
	 * @param string $text_color Optional text/icon hex color.
	 * @return array{classes:array<string>,style:string}
	 */
	function build_menu_color_attributes( $bg_color = '', $text_color = '' ) {
		$classes = array();
		$styles  = array();

		if ( '' !== (string) $bg_color ) {
			$classes[] = 'has-menu-bg';
			$styles[]  = '--menu-item-bg: ' . esc_attr( $bg_color );
		}

		if ( '' !== (string) $text_color ) {
			$classes[] = 'has-menu-color';
			$styles[]  = '--menu-item-color: ' . esc_attr( $text_color );
		}

		return array(
			'classes' => $classes,
			'style'   => ! empty( $styles ) ? ' style="' . implode( '; ', $styles ) . ';"' : '',
		);
	}
}

if ( ! function_exists( 'render_brand_logo' ) ) {
	/**
	 * Render the site custom logo or blog name inside the header or drawer brand link.
	 *
	 * @param string $context Display context ('header' or 'drawer').
	 */
	function render_brand_logo( $context = 'header' ) {
		$is_drawer  = ( 'drawer' === $context );
		$link_class = $is_drawer ? 'drawer-logo-link' : 'header-logo-link';
		$img_class  = $is_drawer ? 'drawer-logo-img' : 'header-logo-img';
		$img_width  = $is_drawer ? 203 : 270;
		$img_height = $is_drawer ? 48 : 64;
		$site_name  = get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : __( 'News', 'prothom-alo' );
		$logo_id    = absint( get_theme_mod( 'custom_logo' ) );
		$logo_url   = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';

		$aria_label = $is_drawer
			? sprintf( __( '%s Home', 'prothom-alo' ), $site_name )
			: $site_name;
		?>
		<a class="<?php echo esc_attr( $link_class ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>">
			<?php if ( ! $is_drawer ) : ?>
				<span class="header-logo-heading">
			<?php endif; ?>
				<?php if ( $logo_url ) : ?>
					<img class="<?php echo esc_attr( $img_class ); ?>" src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" width="<?php echo esc_attr( $img_width ); ?>" height="<?php echo esc_attr( $img_height ); ?>">
				<?php else : ?>
					<span class="header-logo-text<?php echo $is_drawer ? ' is-drawer' : ''; ?>"><?php echo esc_html( $site_name ); ?></span>
				<?php endif; ?>
			<?php if ( ! $is_drawer ) : ?>
				</span>
			<?php endif; ?>
		</a>
		<?php
	}
}
