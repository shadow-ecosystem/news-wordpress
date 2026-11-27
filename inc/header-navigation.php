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

			$is_unlinked   = function_exists( 'is_menu_item_unlinked' ) && is_menu_item_unlinked( (string) $menu_item->url );
			$item_settings = function_exists( 'get_menu_item_action_settings' )
				? get_menu_item_action_settings( $menu_item->ID )
				: array( 'bg_color' => '', 'text_color' => '', 'custom_icon_id' => 0 );
			$color_attrs   = function_exists( 'build_menu_color_attributes' )
				? build_menu_color_attributes( $item_settings['bg_color'], $item_settings['text_color'] )
				: array( 'classes' => array(), 'style' => '' );
			$icon_html     = ( ! empty( $item_settings['custom_icon_id'] ) && function_exists( 'render_uploaded_action_icon' ) )
				? render_uploaded_action_icon( $item_settings['custom_icon_id'], 'header-main-nav-svg' )
				: '';
			$link_classes  = array_merge( array( 'header-main-nav-link' ), $color_attrs['classes'] );
			if ( '' !== $icon_html ) {
				$link_classes[] = 'has-menu-icon';
			}
			$label_html = '' !== $icon_html
				? '<span class="header-main-nav-icon">' . $icon_html . '</span><span>' . esc_html( $title ) . '</span>'
				: esc_html( $title );

			$output .= '<li class="' . esc_attr( $class_names ) . '"><div>';

			if ( $is_unlinked ) {
				$link_classes[] = 'is-unlinked';
				$output        .= '<span class="' . esc_attr( implode( ' ', $link_classes ) ) . '"' . $color_attrs['style'] . '>' . $label_html . '</span>';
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
				$output  .= '<a' . $attr_str . $color_attrs['style'] . '>' . $label_html . '</a>';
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

if ( ! function_exists( 'get_default_primary_menu_items' ) ) {
	/**
	 * Fallback navigation items used only before a Main Menu is assigned in WP Admin.
	 *
	 * @return array<int, array{title:string,url:string}>
	 */
	function get_default_primary_menu_items() {
		return array(
			array( 'title' => 'সর্বশেষ', 'url' => '#latest' ),
			array( 'title' => 'বাংলাদেশ', 'url' => '#bangladesh' ),
			array( 'title' => 'রাজনীতি', 'url' => '#politics' ),
			array( 'title' => 'বিশ্ব', 'url' => '#world' ),
			array( 'title' => 'বাণিজ্য', 'url' => '#business' ),
			array( 'title' => 'মতামত', 'url' => '#opinion' ),
			array( 'title' => 'খেলা', 'url' => '#sports' ),
			array( 'title' => 'বিনোদন', 'url' => '#entertainment' ),
			array( 'title' => 'চাকরি', 'url' => '#jobs' ),
			array( 'title' => 'জীবনযাপন', 'url' => '#lifestyle' ),
			array( 'title' => 'ভিডিও', 'url' => '#video' ),
		);
	}
}

if ( ! function_exists( 'render_primary_menu' ) ) {
	/**
	 * Render the horizontal Main Menu inside the site header.
	 */
	function render_primary_menu() {
		if ( has_nav_menu( 'primary' ) && class_exists( 'Main_Menu_Walker' ) ) {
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
			return;
		}

		$items = get_default_primary_menu_items();
		echo '<ul class="header-main-nav-list">';
		foreach ( $items as $item ) {
			echo '<li class="header-main-nav-item"><div>';
			echo '<a class="header-main-nav-link" href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a>';
			echo '</div></li>';
		}
		echo '</ul>';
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
		$url      = isset( $item->url ) ? (string) $item->url : '';
		$target   = isset( $item->target ) ? (string) $item->target : '';
		$rel      = isset( $item->xfn ) ? (string) $item->xfn : '';
		$settings = ( isset( $item->ID ) && function_exists( 'get_menu_item_action_settings' ) )
			? get_menu_item_action_settings( $item->ID )
			: array( 'bg_color' => '', 'text_color' => '', 'custom_icon_id' => 0 );

		if ( '_blank' === $target && '' === $rel ) {
			$rel = 'noopener noreferrer';
		}

		return array(
			'title'          => isset( $item->title ) ? (string) $item->title : '',
			'url'            => $url,
			'target'         => $target,
			'rel'            => $rel,
			'attr_title'     => isset( $item->attr_title ) ? (string) $item->attr_title : '',
			'bg_color'       => $settings['bg_color'],
			'text_color'     => $settings['text_color'],
			'custom_icon_id' => isset( $settings['custom_icon_id'] ) ? absint( $settings['custom_icon_id'] ) : 0,
			'is_unlinked'    => is_menu_item_unlinked( $url ),
		);
	}
}

if ( ! function_exists( 'get_default_hamburger_sections' ) ) {
	/**
	 * Fallback quick links and grouped categories when Hamburger Menu is unassigned.
	 *
	 * @return array{quick_links:array,category_rows:array}
	 */
	function get_default_hamburger_sections() {
		$quick_raw = array(
			array( 'প্রচ্ছদ', '#home' ),
			array( 'সর্বশেষ', '#latest' ),
			array( 'রাজনীতি', '#politics' ),
			array( 'রস+আলো', '#rosh-alo' ),
			array( 'ছবি', '#photo' ),
			array( 'ভিডিও', '#video' ),
			array( 'হালফ্যাশন', '#haalfashion' ),
		);

		$quick_links = array();
		foreach ( $quick_raw as $entry ) {
			$quick_links[] = array(
				'title'       => $entry[0],
				'url'         => $entry[1],
				'target'      => '',
				'rel'         => '',
				'attr_title'  => '',
				'bg_color'    => '',
				'text_color'  => '',
				'is_unlinked' => false,
			);
		}

		$categories_raw = array(
			array(
				'title'    => 'বাংলাদেশ',
				'url'      => '#bangladesh',
				'children' => array(
					array( 'রাজধানী', '#capital' ),
					array( 'জেলা', '#district' ),
					array( 'করোনাভাইরাস', '#coronavirus' ),
					array( 'পরিবেশ', '#environment' ),
					array( 'অপরাধ', '#crime' ),
				),
			),
			array(
				'title'    => 'বিশ্ব',
				'url'      => '#world',
				'children' => array(
					array( 'ইরান যুদ্ধ', '#iran-war' ),
					array( 'ভারত', '#india' ),
					array( 'পাকিস্তান', '#pakistan' ),
					array( 'চীন', '#china' ),
					array( 'মধ্যপ্রাচ্য', '#middle-east' ),
					array( 'যুক্তরাষ্ট্র', '#usa' ),
					array( 'এশিয়া', '#asia' ),
					array( 'ইউরোপ', '#europe' ),
					array( 'আফ্রিকা', '#africa' ),
					array( 'লাতিন আমেরিকা', '#latin-america' ),
				),
			),
			array(
				'title'    => 'মতামত',
				'url'      => '#opinion',
				'children' => array(
					array( 'সম্পাদকীয়', '#editorial' ),
					array( 'কলাম', '#column' ),
					array( 'সাক্ষাৎকার', '#interview' ),
					array( 'স্মরণ', '#memory' ),
					array( 'প্রতিক্রিয়া', '#reaction' ),
					array( 'চিঠি', '#letters' ),
				),
			),
			array(
				'title'    => 'বাণিজ্য',
				'url'      => '#business',
				'children' => array(
					array( 'শেয়ারবাজার', '#stock' ),
					array( 'ব্যাংক', '#bank' ),
					array( 'শিল্প', '#industry' ),
					array( 'অর্থনীতি', '#economy' ),
					array( 'বিশ্ববাণিজ্য', '#global-trade' ),
					array( 'বিশ্লেষণ', '#analysis' ),
					array( 'আপনার টাকা', '#your-money' ),
					array( 'উদ্যোক্তা', '#entrepreneur' ),
					array( 'করপোরেট সংবাদ', '#corporate' ),
					array( 'বাজেট ২০২৬–২৭', '#budget' ),
					array( 'হাটবাজার', '#hatbajar' ),
				),
			),
			array(
				'title'    => 'বিনোদন',
				'url'      => '#entertainment',
				'children' => array(
					array( 'টেলিভিশন', '#tv' ),
					array( 'ওটিটি', '#ott' ),
					array( 'ঢালিউড', '#dhallywood' ),
					array( 'টালিউড', '#tollywood' ),
					array( 'বলিউড', '#bollywood' ),
					array( 'হলিউড', '#hollywood' ),
					array( 'বিশ্ব চলচ্চিত্র', '#world-cinema' ),
					array( 'গান', '#music' ),
					array( 'নাটক', '#drama' ),
					array( 'আলাপন', '#alapon' ),
				),
			),
			array(
				'title'    => 'জীবনযাপন',
				'url'      => '#lifestyle',
				'children' => array(
					array( 'ভ্রমণ', '#travel' ),
					array( 'সম্পর্ক', '#relation' ),
					array( 'সুস্থতা', '#wellness' ),
					array( 'রাশি', '#horoscope' ),
					array( 'ফ্যাশন', '#fashion' ),
					array( 'স্টাইল', '#style' ),
					array( 'রূপচর্চা', '#beauty' ),
					array( 'গৃহসজ্জা', '#home-decor' ),
					array( 'রসনা', '#roshona' ),
					array( 'কেনাকাটা', '#shopping' ),
				),
			),
			array(
				'title'    => 'চাকরি',
				'url'      => '#jobs',
				'children' => array(
					array( 'খবর', '#jobs-news' ),
					array( 'নিয়োগ', '#recruitment' ),
					array( 'পরামর্শ', '#career-advice' ),
					array( 'সাক্ষাৎকার', '#jobs-interview' ),
				),
			),
			array(
				'title'    => 'খেলা',
				'url'      => '#sports',
				'children' => array(
					array( 'ক্রিকেট', '#cricket' ),
					array( 'ফুটবল', '#football' ),
					array( 'টেনিস', '#tennis' ),
					array( 'অন্য খেলা', '#other-sports' ),
					array( 'সাক্ষাৎকার', '#sports-interview' ),
					array( 'ফটো ফিচার', '#photo-feature' ),
					array( 'কুইজ', '#quiz' ),
					array( 'সাত রং', '#saat-rong' ),
					array( 'ভিডিও', '#sports-video' ),
					array( 'আজকের খেলা', '#today-match' ),
				),
			),
			array(
				'title'    => 'প্রযুক্তি',
				'url'      => '#tech',
				'children' => array(
					array( 'গ্যাজেট', '#gadgets' ),
					array( 'টিপস', '#tips' ),
					array( 'বিজ্ঞান', '#science' ),
					array( 'অটোমোবাইল', '#auto' ),
					array( 'সাইবার–জগৎ', '#cyber' ),
					array( 'ফ্রিল্যান্সিং', '#freelancing' ),
					array( 'এআই', '#ai' ),
					array( 'কুইজ', '#tech-quiz' ),
				),
			),
			array(
				'title'    => 'শিক্ষা',
				'url'      => '#education',
				'children' => array(
					array( 'ভর্তি', '#admission' ),
					array( 'পরীক্ষা', '#exam' ),
					array( 'বৃত্তি', '#scholarship' ),
					array( 'পড়াশোনা', '#study' ),
					array( 'উচ্চশিক্ষা', '#higher-education' ),
					array( 'ক্যাম্পাস', '#campus' ),
					array( 'গণিত ইশকুল', '#math-school' ),
				),
			),
			array(
				'title'    => 'ধর্ম',
				'url'      => '#religion',
				'children' => array(
					array( 'ইসলাম', '#islam' ),
					array( 'সনাতন', '#sanatan' ),
					array( 'বৌদ্ধ', '#buddhism' ),
					array( 'খ্রিষ্টান', '#christianity' ),
				),
			),
			array(
				'title'    => 'অন্য আলো',
				'url'      => '#onno-alo',
				'children' => array(
					array( 'কবিতা', '#poem' ),
					array( 'গল্প', '#stories' ),
					array( 'নিবন্ধ', '#treatise' ),
					array( 'বইপত্র', '#books' ),
					array( 'শিল্পকলা', '#arts' ),
					array( 'সাক্ষাৎকার', '#onnoalo-interview' ),
					array( 'ভ্রমণ', '#onnoalo-travel' ),
					array( 'অন্যান্য', '#others' ),
					array( 'অনুবাদ', '#translation' ),
					array( 'মুক্ত গদ্য', '#prose' ),
					array( 'শিশু-কিশোর', '#children' ),
				),
			),
			array(
				'title'    => 'আরও',
				'url'      => '',
				'children' => array(
					array( 'গোলটেবিল', '#roundtable' ),
					array( 'বিশেষ সংখ্যা', '#special' ),
					array( 'অনলাইন ভোট', '#poll' ),
					array( 'প্রতিষ্ঠাবার্ষিকী', '#anniversary' ),
					array( 'একটু থামুন', '#fun' ),
					array( 'গেমস', '#games' ),
				),
			),
		);

		$category_rows = array();
		foreach ( $categories_raw as $cat ) {
			$sublinks = array();
			foreach ( $cat['children'] as $child ) {
				$sublinks[] = array(
					'title'       => $child[0],
					'url'         => $child[1],
					'target'      => '',
					'rel'         => '',
					'attr_title'  => '',
					'bg_color'    => '',
					'text_color'  => '',
					'is_unlinked' => false,
				);
			}

			$category_rows[] = array(
				'title'          => $cat['title'],
				'url'            => $cat['url'],
				'target'         => '',
				'rel'            => '',
				'attr_title'     => '',
				'bg_color'       => '',
				'text_color'     => '',
				'is_placeholder' => '' === $cat['url'],
				'children'       => $sublinks,
			);
		}

		return array(
			'quick_links'   => $quick_links,
			'category_rows' => $category_rows,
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
			return get_default_hamburger_sections();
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
				'bg_color'       => $entry['bg_color'],
				'text_color'     => $entry['text_color'],
				'custom_icon_id' => isset( $entry['custom_icon_id'] ) ? absint( $entry['custom_icon_id'] ) : 0,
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

if ( ! function_exists( 'get_default_header_action_items' ) ) {
	/**
	 * Fallback action bar items before a Header Actions menu is assigned.
	 *
	 * @return array<int, array>
	 */
	function get_default_header_action_items() {
		$login_url = is_user_logged_in() ? get_edit_profile_url() : wp_login_url();

		return array(
			array(
				'title'          => 'খুঁজুন',
				'url'            => home_url( '/?s=' ),
				'target'         => '',
				'rel'            => '',
				'attr_title'     => '',
				'classes'        => array(),
				'icon_key'       => 'search',
				'custom_icon_id' => 0,
				'bg_color'       => '',
				'text_color'     => '',
				'mobile_visible' => false,
				'role'           => 'search',
				'utility_type'   => 'search',
			),
			array(
				'title'          => 'ই-পেপার',
				'url'            => '#epaper',
				'target'         => '',
				'rel'            => '',
				'attr_title'     => '',
				'classes'        => array(),
				'icon_key'       => 'epaper',
				'custom_icon_id' => 0,
				'bg_color'       => '',
				'text_color'     => '',
				'mobile_visible' => false,
				'role'           => 'epaper',
				'utility_type'   => 'epaper',
			),
			array(
				'title'          => 'Eng',
				'url'            => '#english',
				'target'         => '',
				'rel'            => '',
				'attr_title'     => '',
				'classes'        => array(),
				'icon_key'       => 'globe',
				'custom_icon_id' => 0,
				'bg_color'       => '#fbe9e7',
				'text_color'     => '',
				'mobile_visible'        => true,
				'role'                  => 'globe',
				'utility_type'          => 'globe',
				'fallback_footer_plain' => true,
			),
			array(
				'title'          => 'Login',
				'url'            => $login_url,
				'target'         => '',
				'rel'            => '',
				'attr_title'     => '',
				'classes'        => array(),
				'icon_key'       => 'user',
				'custom_icon_id' => 0,
				'bg_color'       => '',
				'text_color'     => '',
				'mobile_visible' => false,
				'role'           => 'user',
				'utility_type'   => 'user',
			),
		);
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
		$settings    = function_exists( 'get_menu_item_action_settings' )
			? get_menu_item_action_settings( $item->ID )
			: array(
				'icon'              => 'auto',
				'custom_icon_id'    => 0,
				'bg_color'          => '',
				'text_color'        => '',
				'mobile_visibility' => 'auto',
			);
		$raw_classes = ! empty( $item->classes ) && is_array( $item->classes ) ? $item->classes : array();
		$detected    = detect_action_icon_from_item( (string) $item->title, (string) $item->url, $raw_classes );

		$has_custom_icon = ( $settings['custom_icon_id'] > 0 );
		if ( $has_custom_icon ) {
			$icon_key     = 'custom';
			$role         = ( 'none' !== $detected ) ? $detected : 'custom';
			$utility_type = $role;
		} elseif ( in_array( $settings['icon'], array( 'search', 'epaper', 'globe', 'user' ), true ) ) {
			$icon_key     = $settings['icon'];
			$role         = $settings['icon'];
			$utility_type = $settings['icon'];
		} elseif ( 'none' === $settings['icon'] ) {
			$icon_key     = 'none';
			$role         = 'custom';
			$utility_type = in_array( $detected, array( 'epaper', 'globe', 'user' ), true ) ? $detected : 'custom';
		} else {
			$icon_key     = $detected;
			$role         = ( 'none' !== $detected ) ? $detected : 'custom';
			$utility_type = $role;
		}

		if ( 'show' === $settings['mobile_visibility'] ) {
			$mobile_visible = true;
		} elseif ( 'hide' === $settings['mobile_visibility'] ) {
			$mobile_visible = false;
		} else {
			$mobile_visible = ( 'globe' === $role );
		}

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
			'title'          => (string) $item->title,
			'url'            => (string) $item->url,
			'target'         => $target,
			'rel'            => $rel,
			'attr_title'     => ! empty( $item->attr_title ) ? (string) $item->attr_title : '',
			'classes'        => $clean_classes,
			'icon_key'       => $icon_key,
			'custom_icon_id' => absint( $settings['custom_icon_id'] ),
			'bg_color'       => $settings['bg_color'],
			'text_color'     => $settings['text_color'],
			'mobile_visible' => $mobile_visible,
			'role'           => $role,
			'utility_type'   => $utility_type,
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
	 * Build configured Header Actions menu items (with background color, icon, and mobile settings).
	 *
	 * @return array<int, array>
	 */
	function get_header_action_items() {
		$items = get_action_menu_items_by_location( 'header-actions' );
		if ( null === $items ) {
			return get_default_header_action_items();
		}

		return $items;
	}
}

if ( ! function_exists( 'get_mobile_header_action_items' ) ) {
	/**
	 * Build Mobile Header Actions menu items shown beside the logo on mobile (< 834px).
	 * Falls back to Search and Login from Header Actions until a Mobile Header Actions menu is assigned.
	 *
	 * @param array<int, array>|null $header_actions Optional already-resolved Header Actions items.
	 * @return array<int, array>
	 */
	function get_mobile_header_action_items( $header_actions = null ) {
		$items = get_action_menu_items_by_location( 'mobile-header-actions' );
		if ( null !== $items ) {
			return $items;
		}

		$source_actions = is_array( $header_actions ) ? $header_actions : get_header_action_items();
		$fallback       = array();

		foreach ( array( 'search', 'user' ) as $utility ) {
			$matched = find_header_utility_action( $source_actions, $utility );
			if ( $matched ) {
				$fallback[] = $matched;
			}
		}

		return $fallback;
	}
}

if ( ! function_exists( 'get_action_icon_markup' ) ) {
	/**
	 * Render icon markup for a single Header Action item.
	 *
	 * @param array  $action     Normalized action array.
	 * @param string $svg_class  Default SVG class when preset SVG is rendered.
	 * @return string
	 */
	function get_action_icon_markup( $action, $svg_class = '' ) {
		if ( ! empty( $action['custom_icon_id'] ) && function_exists( 'render_uploaded_action_icon' ) ) {
			return render_uploaded_action_icon( $action['custom_icon_id'], $svg_class );
		}

		$icon_key = isset( $action['icon_key'] ) ? $action['icon_key'] : 'none';
		if ( 'none' === $icon_key || 'custom' === $icon_key ) {
			return '';
		}

		if ( in_array( $icon_key, array( 'search', 'epaper', 'globe', 'user' ), true ) && function_exists( 'get_header_svg_icon' ) ) {
			return get_header_svg_icon( $icon_key, $svg_class );
		}

		return '';
	}
}

if ( ! function_exists( 'format_drawer_menu_label' ) ) {
	/**
	 * Format a drawer menu item's inner span markup, prepending an uploaded SVG icon when set.
	 *
	 * @param array $entry Normalized drawer menu entry.
	 * @return string
	 */
	function format_drawer_menu_label( $entry ) {
		$title     = isset( $entry['title'] ) ? (string) $entry['title'] : '';
		$icon_id   = isset( $entry['custom_icon_id'] ) ? absint( $entry['custom_icon_id'] ) : 0;
		$icon_html = ( $icon_id > 0 && function_exists( 'render_uploaded_action_icon' ) )
			? render_uploaded_action_icon( $icon_id, 'drawer-menu-item-svg' )
			: '';

		if ( '' === $icon_html ) {
			return '<span>' . esc_html( $title ) . '</span>';
		}

		return '<span class="drawer-menu-item-content"><span class="drawer-menu-item-icon">' . $icon_html . '</span><span>' . esc_html( $title ) . '</span></span>';
	}
}

if ( ! function_exists( 'render_header_action_item' ) ) {
	/**
	 * Render one Header Action menu item inside `.header-actions`.
	 *
	 * @param array $action Normalized action item configuration.
	 */
	function render_header_action_item( $action ) {
		$role       = $action['role'];
		$classes    = array( 'header-action-item' );
		$role_class = array(
			'search' => 'header-action-search',
			'epaper' => 'header-action-epaper',
			'globe'  => 'header-action-eng',
			'user'   => 'header-action-login',
			'custom' => 'header-action-custom',
		);

		$classes[] = isset( $role_class[ $role ] ) ? $role_class[ $role ] : 'header-action-custom';
		$classes[] = 'header-action-item--' . sanitize_html_class( $role );

		if ( ! empty( $action['mobile_visible'] ) ) {
			$classes[] = 'is-mobile-visible';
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
			echo get_action_icon_markup( $action, 'header-icon-search' );
			echo '<span class="header-action-search-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</div></a>';
			return;
		}

		if ( 'epaper' === $role ) {
			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
			echo get_action_icon_markup( $action, 'header-icon-epaper' );
			echo '<span class="header-action-epaper-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</a>';
			return;
		}

		if ( 'globe' === $role ) {
			echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
			echo get_action_icon_markup( $action, 'header-icon-globe' );
			echo '<span class="header-action-eng-label">' . esc_html( $action['title'] ) . '</span>';
			echo '</a>';
			return;
		}

		if ( 'user' === $role ) {
			echo '<div class="' . esc_attr( $class_str ) . '"' . $style_attr . '>';
			echo '<a class="header-action-login-link"' . $link_atts . '>';
			echo get_action_icon_markup( $action, 'header-icon-user' );
			echo '<span class="header-action-login-btn"><span class="header-action-login-label">' . esc_html( $action['title'] ) . '</span></span>';
			echo '</a></div>';
			return;
		}

		echo '<a class="' . esc_attr( $class_str ) . '"' . $link_atts . $style_attr . '>';
		$icon_html = get_action_icon_markup( $action, 'header-icon-custom' );
		if ( '' !== $icon_html ) {
			echo '<span class="header-action-custom-icon">' . $icon_html . '</span>';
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
			$classes   = array_unique( array_filter( array_merge( array( 'header-mobile-login' ), $color_attrs['classes'], $extra_cls ) ) );
			echo '<div class="header-mobile-login-wrap">';
			echo '<a class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $link_atts . $color_attrs['style'] . '>';
			echo $user_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="header-action-login-btn"><span class="header-mobile-login-label">' . esc_html( $action['title'] ) . '</span></span>';
			echo '</a></div>';
			return;
		}

		$svg_class = 'header-icon-' . sanitize_html_class( $role );
		$icon_html = get_action_icon_markup( $action, $svg_class );
		$classes   = array_unique( array_filter( array_merge( array( 'header-mobile-action-link', 'header-mobile-action-link--' . sanitize_html_class( $role ) ), $color_attrs['classes'], $extra_cls ) ) );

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
