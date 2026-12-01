<?php
/**
 * WordPress admin demo content and navigation menu seeder for categories, pages, and menus.
 */

if ( ! function_exists( 'get_demo_category_definitions' ) ) {
	/**
	 * Return hierarchical category definitions modeled after the Prothom Alo navigation structure.
	 *
	 * @return array<int, array{name:string,slug:string,children:array<int, array{name:string,slug:string}>}>
	 */
	function get_demo_category_definitions() {
		return array(
			array(
				'name'     => 'বাংলাদেশ',
				'slug'     => 'bangladesh',
				'children' => array(
					array( 'name' => 'রাজধানী', 'slug' => 'capital' ),
					array( 'name' => 'জেলা', 'slug' => 'district' ),
					array( 'name' => 'করোনাভাইরাস', 'slug' => 'coronavirus' ),
					array( 'name' => 'পরিবেশ', 'slug' => 'environment' ),
					array( 'name' => 'অপরাধ', 'slug' => 'crime' ),
				),
			),
			array(
				'name'     => 'রাজনীতি',
				'slug'     => 'politics',
				'children' => array(),
			),
			array(
				'name'     => 'বিশ্ব',
				'slug'     => 'world',
				'children' => array(
					array( 'name' => 'ইরান যুদ্ধ', 'slug' => 'iran-war' ),
					array( 'name' => 'ভারত', 'slug' => 'india' ),
					array( 'name' => 'পাকিস্তান', 'slug' => 'pakistan' ),
					array( 'name' => 'চীন', 'slug' => 'china' ),
					array( 'name' => 'মধ্যপ্রাচ্য', 'slug' => 'middle-east' ),
					array( 'name' => 'যুক্তরাষ্ট্র', 'slug' => 'usa' ),
					array( 'name' => 'এশিয়া', 'slug' => 'asia' ),
					array( 'name' => 'ইউরোপ', 'slug' => 'europe' ),
					array( 'name' => 'আফ্রিকা', 'slug' => 'africa' ),
					array( 'name' => 'লাতিন আমেরিকা', 'slug' => 'latin-america' ),
				),
			),
			array(
				'name'     => 'মতামত',
				'slug'     => 'opinion',
				'children' => array(
					array( 'name' => 'সম্পাদকীয়', 'slug' => 'editorial' ),
					array( 'name' => 'কলাম', 'slug' => 'column' ),
					array( 'name' => 'সাক্ষাৎকার', 'slug' => 'interview' ),
					array( 'name' => 'স্মরণ', 'slug' => 'memory' ),
					array( 'name' => 'প্রতিক্রিয়া', 'slug' => 'reaction' ),
					array( 'name' => 'চিঠি', 'slug' => 'letters' ),
				),
			),
			array(
				'name'     => 'বাণিজ্য',
				'slug'     => 'business',
				'children' => array(
					array( 'name' => 'শেয়ারবাজার', 'slug' => 'stock' ),
					array( 'name' => 'ব্যাংক', 'slug' => 'bank' ),
					array( 'name' => 'শিল্প', 'slug' => 'industry' ),
					array( 'name' => 'অর্থনীতি', 'slug' => 'economy' ),
					array( 'name' => 'বিশ্ববাণিজ্য', 'slug' => 'global-trade' ),
					array( 'name' => 'বিশ্লেষণ', 'slug' => 'analysis' ),
					array( 'name' => 'আপনার টাকা', 'slug' => 'your-money' ),
					array( 'name' => 'উদ্যোক্তা', 'slug' => 'entrepreneur' ),
					array( 'name' => 'করপোরেট সংবাদ', 'slug' => 'corporate' ),
					array( 'name' => 'বাজেট ২০২৬–২৭', 'slug' => 'budget' ),
					array( 'name' => 'হাটবাজার', 'slug' => 'hatbajar' ),
				),
			),
			array(
				'name'     => 'বিনোদন',
				'slug'     => 'entertainment',
				'children' => array(
					array( 'name' => 'টেলিভিশন', 'slug' => 'tv' ),
					array( 'name' => 'ওটিটি', 'slug' => 'ott' ),
					array( 'name' => 'ঢালিউড', 'slug' => 'dhallywood' ),
					array( 'name' => 'টালিউড', 'slug' => 'tollywood' ),
					array( 'name' => 'বলিউড', 'slug' => 'bollywood' ),
					array( 'name' => 'হলিউড', 'slug' => 'hollywood' ),
					array( 'name' => 'বিশ্ব চলচ্চিত্র', 'slug' => 'world-cinema' ),
					array( 'name' => 'গান', 'slug' => 'music' ),
					array( 'name' => 'নাটক', 'slug' => 'drama' ),
					array( 'name' => 'আলাপন', 'slug' => 'alapon' ),
				),
			),
			array(
				'name'     => 'জীবনযাপন',
				'slug'     => 'lifestyle',
				'children' => array(
					array( 'name' => 'ভ্রমণ', 'slug' => 'travel' ),
					array( 'name' => 'সম্পর্ক', 'slug' => 'relation' ),
					array( 'name' => 'সুস্থতা', 'slug' => 'wellness' ),
					array( 'name' => 'রাশি', 'slug' => 'horoscope' ),
					array( 'name' => 'ফ্যাশন', 'slug' => 'fashion' ),
					array( 'name' => 'স্টাইল', 'slug' => 'style' ),
					array( 'name' => 'রূপচর্চা', 'slug' => 'beauty' ),
					array( 'name' => 'গৃহসজ্জা', 'slug' => 'home-decor' ),
					array( 'name' => 'রসনা', 'slug' => 'roshona' ),
					array( 'name' => 'কেনাকাটা', 'slug' => 'shopping' ),
				),
			),
			array(
				'name'     => 'চাকরি',
				'slug'     => 'jobs',
				'children' => array(
					array( 'name' => 'খবর', 'slug' => 'jobs-news' ),
					array( 'name' => 'নিয়োগ', 'slug' => 'recruitment' ),
					array( 'name' => 'পরামর্শ', 'slug' => 'career-advice' ),
					array( 'name' => 'সাক্ষাৎকার', 'slug' => 'jobs-interview' ),
				),
			),
			array(
				'name'     => 'খেলা',
				'slug'     => 'sports',
				'children' => array(
					array( 'name' => 'ক্রিকেট', 'slug' => 'cricket' ),
					array( 'name' => 'ফুটবল', 'slug' => 'football' ),
					array( 'name' => 'টেনিস', 'slug' => 'tennis' ),
					array( 'name' => 'অন্য খেলা', 'slug' => 'other-sports' ),
					array( 'name' => 'সাক্ষাৎকার', 'slug' => 'sports-interview' ),
					array( 'name' => 'ফটো ফিচার', 'slug' => 'photo-feature' ),
					array( 'name' => 'কুইজ', 'slug' => 'quiz' ),
					array( 'name' => 'সাত রং', 'slug' => 'saat-rong' ),
					array( 'name' => 'ভিডিও', 'slug' => 'sports-video' ),
					array( 'name' => 'আজকের খেলা', 'slug' => 'today-match' ),
				),
			),
			array(
				'name'     => 'প্রযুক্তি',
				'slug'     => 'technology',
				'children' => array(
					array( 'name' => 'গ্যাজেট', 'slug' => 'gadgets' ),
					array( 'name' => 'টিপস', 'slug' => 'tips' ),
					array( 'name' => 'বিজ্ঞান', 'slug' => 'science' ),
					array( 'name' => 'অটোমোবাইল', 'slug' => 'auto' ),
					array( 'name' => 'সাইবার–জগৎ', 'slug' => 'cyber' ),
					array( 'name' => 'ফ্রিল্যান্সিং', 'slug' => 'freelancing' ),
					array( 'name' => 'এআই', 'slug' => 'ai' ),
					array( 'name' => 'কুইজ', 'slug' => 'tech-quiz' ),
				),
			),
			array(
				'name'     => 'শিক্ষা',
				'slug'     => 'education',
				'children' => array(
					array( 'name' => 'ভর্তি', 'slug' => 'admission' ),
					array( 'name' => 'পরীক্ষা', 'slug' => 'exam' ),
					array( 'name' => 'বৃত্তি', 'slug' => 'scholarship' ),
					array( 'name' => 'পড়াশোনা', 'slug' => 'study' ),
					array( 'name' => 'উচ্চশিক্ষা', 'slug' => 'higher-education' ),
					array( 'name' => 'ক্যাম্পাস', 'slug' => 'campus' ),
					array( 'name' => 'গণিত ইশকুল', 'slug' => 'math-school' ),
				),
			),
			array(
				'name'     => 'ধর্ম',
				'slug'     => 'religion',
				'children' => array(
					array( 'name' => 'ইসলাম', 'slug' => 'islam' ),
					array( 'name' => 'সনাতন', 'slug' => 'sanatan' ),
					array( 'name' => 'বৌদ্ধ', 'slug' => 'buddhism' ),
					array( 'name' => 'খ্রিষ্টান', 'slug' => 'christianity' ),
				),
			),
			array(
				'name'     => 'অন্য আলো',
				'slug'     => 'onno-alo',
				'children' => array(
					array( 'name' => 'কবিতা', 'slug' => 'poem' ),
					array( 'name' => 'গল্প', 'slug' => 'stories' ),
					array( 'name' => 'নিবন্ধ', 'slug' => 'treatise' ),
					array( 'name' => 'বইপত্র', 'slug' => 'books' ),
					array( 'name' => 'শিল্পকলা', 'slug' => 'arts' ),
					array( 'name' => 'সাক্ষাৎকার', 'slug' => 'onnoalo-interview' ),
					array( 'name' => 'ভ্রমণ', 'slug' => 'onnoalo-travel' ),
					array( 'name' => 'অন্যান্য', 'slug' => 'others' ),
					array( 'name' => 'অনুবাদ', 'slug' => 'translation' ),
					array( 'name' => 'মুক্ত গদ্য', 'slug' => 'prose' ),
					array( 'name' => 'শিশু-কিশোর', 'slug' => 'children' ),
				),
			),
		);
	}
}

if ( ! function_exists( 'get_demo_page_definitions' ) ) {
	/**
	 * Return standalone page definitions modeled after the Prothom Alo navigation links.
	 *
	 * @return array<int, array{title:string,slug:string,content:string}>
	 */
	function get_demo_page_definitions() {
		return array(
			array( 'title' => 'সর্বশেষ', 'slug' => 'latest', 'content' => '<p>সর্বশেষ সংবাদের ডেমো পাতা।</p>' ),
			array( 'title' => 'রস+আলো', 'slug' => 'rosh-alo', 'content' => '<p>রস+আলো বিভাগের ডেমো পাতা।</p>' ),
			array( 'title' => 'ছবি', 'slug' => 'photo', 'content' => '<p>ছবি গ্যালারির ডেমো পাতা।</p>' ),
			array( 'title' => 'ভিডিও', 'slug' => 'video', 'content' => '<p>ভিডিও বিভাগের ডেমো পাতা।</p>' ),
			array( 'title' => 'হালফ্যাশন', 'slug' => 'haalfashion', 'content' => '<p>হালফ্যাশন লাইফস্টাইল ডেমো পাতা।</p>' ),
			array( 'title' => 'ই-পেপার', 'slug' => 'epaper', 'content' => '<p>ই-পেপার সংস্করণের ডেমো পাতা।</p>' ),
			array( 'title' => 'গোলটেবিল', 'slug' => 'roundtable', 'content' => '<p>গোলটেবিল আলোচনা ডেমো পাতা।</p>' ),
			array( 'title' => 'বিশেষ সংখ্যা', 'slug' => 'special', 'content' => '<p>বিশেষ সংখ্যা ডেমো পাতা।</p>' ),
			array( 'title' => 'অনলাইন ভোট', 'slug' => 'poll', 'content' => '<p>অনলাইন ভোট ডেমো পাতা।</p>' ),
			array( 'title' => 'প্রতিষ্ঠাবার্ষিকী', 'slug' => 'anniversary', 'content' => '<p>প্রতিষ্ঠাবার্ষিকী বিশেষ পাতা।</p>' ),
			array( 'title' => 'একটু থামুন', 'slug' => 'fun', 'content' => '<p>একটু থামুন ডেমো পাতা।</p>' ),
			array( 'title' => 'গেমস', 'slug' => 'games', 'content' => '<p>গেমস ডেমো পাতা।</p>' ),
			array( 'title' => 'আমাদের সম্পর্কে', 'slug' => 'about', 'content' => '<p>আমাদের সম্পর্কে ডেমো পাতা।</p>' ),
			array( 'title' => 'বিজ্ঞাপন', 'slug' => 'advertise', 'content' => '<p>বিজ্ঞাপন সংক্রান্ত তথ্যের ডেমো পাতা।</p>' ),
			array( 'title' => 'সার্কুলেশন', 'slug' => 'circulation', 'content' => '<p>সার্কুলেশন বিভাগের ডেমো পাতা।</p>' ),
			array( 'title' => 'যোগাযোগ', 'slug' => 'contact', 'content' => '<p>যোগাযোগ ডেমো পাতা।</p>' ),
			array( 'title' => 'নীতি ও শর্ত', 'slug' => 'terms', 'content' => '<p>নীতি ও শর্তাবলি ডেমো পাতা।</p>' ),
			array( 'title' => 'নিউজলেটার', 'slug' => 'newsletter', 'content' => '<p>নিউজলেটার সাবস্ক্রিপশন ডেমো পাতা।</p>' ),
			array( 'title' => 'মোবাইল ভ্যাস', 'slug' => 'mobile-vas', 'content' => '<p>মোবাইল ভ্যাস ডেমো পাতা।</p>' ),
		);
	}
}

if ( ! function_exists( 'ensure_demo_category_term' ) ) {
	/**
	 * Ensure a single category term exists by slug and return its term ID.
	 *
	 * @param string $name      Category display name.
	 * @param string $slug      Category slug.
	 * @param int    $parent_id Optional parent category term ID.
	 * @return int
	 */
	function ensure_demo_category_term( $name, $slug, $parent_id = 0 ) {
		$existing = get_term_by( 'slug', $slug, 'category' );
		if ( $existing && ! is_wp_error( $existing ) ) {
			return (int) $existing->term_id;
		}

		$inserted = wp_insert_term(
			$name,
			'category',
			array(
				'slug'   => $slug,
				'parent' => (int) $parent_id,
			)
		);

		if ( is_wp_error( $inserted ) ) {
			$existing_id = $inserted->get_error_data( 'term_exists' );
			return $existing_id ? (int) $existing_id : 0;
		}

		return isset( $inserted['term_id'] ) ? (int) $inserted['term_id'] : 0;
	}
}

if ( ! function_exists( 'seed_demo_categories' ) ) {
	/**
	 * Create all demo categories and subcategories idempotently.
	 *
	 * @return array<string, int> Map of category slug => term ID.
	 */
	function seed_demo_categories() {
		$category_ids = array();

		foreach ( get_demo_category_definitions() as $cat ) {
			$parent_id = ensure_demo_category_term( $cat['name'], $cat['slug'], 0 );
			if ( $parent_id <= 0 ) {
				continue;
			}

			$category_ids[ $cat['slug'] ] = $parent_id;

			if ( ! empty( $cat['children'] ) ) {
				foreach ( $cat['children'] as $child ) {
					$child_id = ensure_demo_category_term( $child['name'], $child['slug'], $parent_id );
					if ( $child_id > 0 ) {
						$category_ids[ $child['slug'] ] = $child_id;
					}
				}
			}
		}

		return $category_ids;
	}
}

if ( ! function_exists( 'seed_demo_pages' ) ) {
	/**
	 * Create demo WordPress pages idempotently by slug.
	 *
	 * @param array<int, string> $target_slugs Optional subset of page slugs to create.
	 * @return array<string, int> Map of page slug => post ID.
	 */
	function seed_demo_pages( $target_slugs = array() ) {
		$page_ids = array();

		foreach ( get_demo_page_definitions() as $page ) {
			if ( ! empty( $target_slugs ) && ! in_array( $page['slug'], $target_slugs, true ) ) {
				continue;
			}
			$existing = get_page_by_path( $page['slug'] );
			if ( $existing && isset( $existing->ID ) && 'trash' !== $existing->post_status ) {
				$page_ids[ $page['slug'] ] = (int) $existing->ID;
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => $page['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				),
				true
			);

			if ( ! is_wp_error( $post_id ) && $post_id > 0 ) {
				$page_ids[ $page['slug'] ] = (int) $post_id;
			}
		}

		return $page_ids;
	}
}

if ( ! function_exists( 'create_demo_menu_item' ) ) {
	/**
	 * Insert one WordPress navigation menu item cleanly for a Page, Category, or Custom URL.
	 *
	 * @param int    $menu_id   Target nav menu ID.
	 * @param string $title     Menu item display title.
	 * @param string $type      Item type ('post_type', 'taxonomy', or 'custom').
	 * @param int    $object_id Linked object ID for pages/categories.
	 * @param string $object    Object type ('page' or 'category').
	 * @param string $url       URL for custom links.
	 * @param int    $parent_id Parent menu item ID.
	 * @param string $target    Optional link target (e.g. '_blank').
	 * @param string $xfn       Optional link relationship (rel/XFN).
	 * @return int Inserted menu item ID or 0.
	 */
	function create_demo_menu_item( $menu_id, $title, $type, $object_id = 0, $object = '', $url = '', $parent_id = 0, $target = '', $xfn = '' ) {
		$args = array(
			'menu-item-title'     => $title,
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => (int) $parent_id,
		);

		if ( '' !== (string) $target ) {
			$args['menu-item-target'] = (string) $target;
		}
		if ( '' !== (string) $xfn ) {
			$args['menu-item-xfn'] = (string) $xfn;
		}

		if ( 'post_type' === $type && $object_id > 0 ) {
			$args['menu-item-type']      = 'post_type';
			$args['menu-item-object']    = 'page';
			$args['menu-item-object-id'] = (int) $object_id;
		} elseif ( 'taxonomy' === $type && $object_id > 0 ) {
			$args['menu-item-type']      = 'taxonomy';
			$args['menu-item-object']    = $object ? $object : 'category';
			$args['menu-item-object-id'] = (int) $object_id;
		} else {
			$args['menu-item-type'] = 'custom';
			$args['menu-item-url']  = '' !== (string) $url ? $url : '#';
		}

		$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
		return ( ! is_wp_error( $item_id ) && $item_id > 0 ) ? (int) $item_id : 0;
	}
}

if ( ! function_exists( 'recreate_demo_nav_menu' ) ) {
	/**
	 * Delete any existing menu with the same name and create a fresh empty nav menu.
	 *
	 * @param string $menu_name Nav menu display name.
	 * @return int Menu term ID or 0 on error.
	 */
	function recreate_demo_nav_menu( $menu_name ) {
		$existing = wp_get_nav_menu_object( $menu_name );
		if ( $existing && isset( $existing->term_id ) ) {
			wp_delete_nav_menu( (int) $existing->term_id );
		}

		$created = wp_create_nav_menu( $menu_name );
		return ( ! is_wp_error( $created ) && $created > 0 ) ? (int) $created : 0;
	}
}

if ( ! function_exists( 'seed_demo_navigation_menus' ) ) {
	/**
	 * Create and assign Main Menu, Hamburger Menu, Header Actions, and Mobile Header Actions from seeded terms and pages.
	 *
	 * @param array<string, int> $category_ids Slug => term ID map.
	 * @param array<string, int> $page_ids     Slug => page ID map.
	 * @return array<string, int> Assigned location => menu ID map.
	 */
	function seed_demo_navigation_menus( $category_ids, $page_ids ) {
		$assigned_locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! is_array( $assigned_locations ) ) {
			$assigned_locations = array();
		}

		// 1. Main Menu ('primary')
		$main_menu_id = recreate_demo_nav_menu( 'Main Menu' );
		if ( $main_menu_id > 0 ) {
			$primary_specs = array(
				array( 'type' => 'page', 'slug' => 'latest', 'title' => 'সর্বশেষ' ),
				array( 'type' => 'category', 'slug' => 'bangladesh', 'title' => 'বাংলাদেশ' ),
				array( 'type' => 'category', 'slug' => 'politics', 'title' => 'রাজনীতি' ),
				array( 'type' => 'category', 'slug' => 'world', 'title' => 'বিশ্ব' ),
				array( 'type' => 'category', 'slug' => 'business', 'title' => 'বাণিজ্য' ),
				array( 'type' => 'category', 'slug' => 'opinion', 'title' => 'মতামত' ),
				array( 'type' => 'category', 'slug' => 'sports', 'title' => 'খেলা' ),
				array( 'type' => 'category', 'slug' => 'entertainment', 'title' => 'বিনোদন' ),
				array( 'type' => 'category', 'slug' => 'jobs', 'title' => 'চাকরি' ),
				array( 'type' => 'category', 'slug' => 'lifestyle', 'title' => 'জীবনযাপন' ),
				array( 'type' => 'page', 'slug' => 'video', 'title' => 'ভিডিও' ),
			);

			foreach ( $primary_specs as $spec ) {
				if ( 'page' === $spec['type'] && ! empty( $page_ids[ $spec['slug'] ] ) ) {
					create_demo_menu_item( $main_menu_id, $spec['title'], 'post_type', $page_ids[ $spec['slug'] ], 'page' );
				} elseif ( 'category' === $spec['type'] && ! empty( $category_ids[ $spec['slug'] ] ) ) {
					create_demo_menu_item( $main_menu_id, $spec['title'], 'taxonomy', $category_ids[ $spec['slug'] ], 'category' );
				}
			}

			$assigned_locations['primary'] = $main_menu_id;
		}

		// 2. Hamburger Menu ('hamburger')
		$hamburger_menu_id = recreate_demo_nav_menu( 'Hamburger Menu' );
		if ( $hamburger_menu_id > 0 ) {
			// Childless quick links on the first horizontal row (no arrows)
			create_demo_menu_item( $hamburger_menu_id, 'প্রচ্ছদ', 'custom', 0, '', home_url( '/' ) );

			$quick_pages_and_cats = array(
				array( 'type' => 'page', 'slug' => 'latest', 'title' => 'সর্বশেষ' ),
				array( 'type' => 'category', 'slug' => 'politics', 'title' => 'রাজনীতি' ),
				array( 'type' => 'page', 'slug' => 'rosh-alo', 'title' => 'রস+আলো' ),
				array( 'type' => 'page', 'slug' => 'photo', 'title' => 'ছবি' ),
				array( 'type' => 'page', 'slug' => 'video', 'title' => 'ভিডিও' ),
				array( 'type' => 'page', 'slug' => 'haalfashion', 'title' => 'হালফ্যাশন' ),
			);

			foreach ( $quick_pages_and_cats as $qp ) {
				if ( 'page' === $qp['type'] && ! empty( $page_ids[ $qp['slug'] ] ) ) {
					create_demo_menu_item( $hamburger_menu_id, $qp['title'], 'post_type', $page_ids[ $qp['slug'] ], 'page' );
				} elseif ( 'category' === $qp['type'] && ! empty( $category_ids[ $qp['slug'] ] ) ) {
					create_demo_menu_item( $hamburger_menu_id, $qp['title'], 'taxonomy', $category_ids[ $qp['slug'] ], 'category' );
				}
			}

			// Category rows with children (linked parent + flattened sublinks)
			foreach ( get_demo_category_definitions() as $cat ) {
				if ( empty( $cat['children'] ) || empty( $category_ids[ $cat['slug'] ] ) ) {
					continue;
				}

				$parent_item_id = create_demo_menu_item(
					$hamburger_menu_id,
					$cat['name'],
					'taxonomy',
					$category_ids[ $cat['slug'] ],
					'category'
				);

				if ( $parent_item_id <= 0 ) {
					continue;
				}

				foreach ( $cat['children'] as $child ) {
					if ( ! empty( $category_ids[ $child['slug'] ] ) ) {
						create_demo_menu_item(
							$hamburger_menu_id,
							$child['name'],
							'taxonomy',
							$category_ids[ $child['slug'] ],
							'category',
							'',
							$parent_item_id
						);
					}
				}
			}

			// Unlinked parent 'আরও' with child pages -> renders exact placeholder row design
			$more_parent_id = create_demo_menu_item( $hamburger_menu_id, 'আরও', 'custom', 0, '', '#' );
			if ( $more_parent_id > 0 ) {
				$more_pages = array(
					'roundtable'  => 'গোলটেবিল',
					'special'     => 'বিশেষ সংখ্যা',
					'poll'        => 'অনলাইন ভোট',
					'anniversary' => 'প্রতিষ্ঠাবার্ষিকী',
					'fun'         => 'একটু থামুন',
					'games'       => 'গেমস',
				);

				foreach ( $more_pages as $slug => $label ) {
					if ( ! empty( $page_ids[ $slug ] ) ) {
						create_demo_menu_item(
							$hamburger_menu_id,
							$label,
							'post_type',
							$page_ids[ $slug ],
							'page',
							'',
							$more_parent_id
						);
					}
				}
			}

			$assigned_locations['hamburger'] = $hamburger_menu_id;
		}

		// 3. Header Actions ('header-actions')
		$actions_menu_id = recreate_demo_nav_menu( 'Header Actions' );
		if ( $actions_menu_id > 0 ) {
			create_demo_menu_item( $actions_menu_id, 'খুঁজুন', 'custom', 0, '', home_url( '/?s=' ) );

			if ( ! empty( $page_ids['epaper'] ) ) {
				create_demo_menu_item( $actions_menu_id, 'ই-পেপার', 'post_type', $page_ids['epaper'], 'page' );
			} else {
				create_demo_menu_item( $actions_menu_id, 'ই-পেপার', 'custom', 0, '', '#epaper' );
			}

			$eng_id = create_demo_menu_item( $actions_menu_id, 'Eng', 'custom', 0, '', 'https://en.prothomalo.com' );
			if ( $eng_id > 0 ) {
				update_post_meta( $eng_id, '_theme_menu_bg_color', '#fbe9e7' );
				update_post_meta( $eng_id, '_theme_action_mobile_visibility', 'both' );
			}

			create_demo_menu_item( $actions_menu_id, 'Login', 'custom', 0, '', wp_login_url() );

			$assigned_locations['header-actions'] = $actions_menu_id;
		}

		// 4. Mobile Header Actions ('mobile-header-actions')
		$mobile_actions_menu_id = recreate_demo_nav_menu( 'Mobile Header Actions' );
		if ( $mobile_actions_menu_id > 0 ) {
			create_demo_menu_item( $mobile_actions_menu_id, 'খুঁজুন', 'custom', 0, '', home_url( '/?s=' ) );
			create_demo_menu_item( $mobile_actions_menu_id, 'Login', 'custom', 0, '', wp_login_url() );

			$assigned_locations['mobile-header-actions'] = $mobile_actions_menu_id;
		}

		// 5-6. Footer Menu ('footer-menu') & Legal Menu ('legal-menu')
		$assigned_locations = seed_footer_demo_menus( $page_ids, $assigned_locations, true );

		set_theme_mod( 'nav_menu_locations', $assigned_locations );
		if ( function_exists( 'update_option' ) && ! empty( $assigned_locations['footer-menu'] ) && ! empty( $assigned_locations['legal-menu'] ) ) {
			update_option( 'theme_footer_menus_seeded', '1', false );
		}
		return $assigned_locations;
	}
}

if ( ! function_exists( 'get_footer_demo_menu_specs' ) ) {
	/**
	 * Define default items for the Footer Menu location.
	 *
	 * @return array<int, array<string, string>>
	 */
	function get_footer_demo_menu_specs() {
		return array(
			array(
				'title'  => 'নাগরিক সংবাদ',
				'type'   => 'custom',
				'url'    => 'https://nagorik.prothomalo.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'কিশোর আলো',
				'type'   => 'custom',
				'url'    => 'https://www.kishoralo.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'বিজ্ঞানচিন্তা',
				'type'   => 'custom',
				'url'    => 'https://www.bigganchinta.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'প্রথম আলো ট্রাস্ট',
				'type'   => 'custom',
				'url'    => 'https://trust.prothomalo.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'বন্ধুসভা',
				'type'   => 'custom',
				'url'    => 'https://www.bondhushava.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'চিরন্তন ১৯৭১',
				'type'   => 'custom',
				'url'    => 'https://1971.prothomalo.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'ইপেপার',
				'type'   => 'custom',
				'url'    => 'https://epaper.prothomalo.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'  => 'প্রথমা',
				'type'   => 'custom',
				'url'    => 'https://www.prothoma.com/',
				'target' => '_blank',
				'xfn'    => 'noopener noreferrer',
			),
			array(
				'title'        => 'মোবাইল ভ্যাস',
				'type'         => 'page',
				'slug'         => 'mobile-vas',
				'fallback_url' => home_url( '/mobile-vas' ),
			),
			array(
				'title'        => 'প্রথম আলো গেমস',
				'type'         => 'page',
				'slug'         => 'games',
				'fallback_url' => home_url( '/games' ),
			),
		);
	}
}

if ( ! function_exists( 'get_legal_demo_menu_specs' ) ) {
	/**
	 * Define default items for the Legal Menu location.
	 *
	 * @return array<int, array<string, string>>
	 */
	function get_legal_demo_menu_specs() {
		return array(
			array(
				'title'        => 'আমাদের সম্পর্কে',
				'type'         => 'page',
				'slug'         => 'about',
				'fallback_url' => home_url( '/about' ),
			),
			array(
				'title'        => 'বিজ্ঞাপন',
				'type'         => 'page',
				'slug'         => 'advertise',
				'fallback_url' => home_url( '/advertise' ),
			),
			array(
				'title'        => 'সার্কুলেশন',
				'type'         => 'page',
				'slug'         => 'circulation',
				'fallback_url' => home_url( '/circulation' ),
			),
			array(
				'title'        => 'নীতি ও শর্ত',
				'type'         => 'page',
				'slug'         => 'terms',
				'fallback_url' => home_url( '/terms' ),
			),
			array(
				'title'        => 'যোগাযোগ',
				'type'         => 'page',
				'slug'         => 'contact',
				'fallback_url' => home_url( '/contact' ),
			),
			array(
				'title'        => 'নিউজলেটার',
				'type'         => 'page',
				'slug'         => 'newsletter',
				'fallback_url' => home_url( '/newsletter' ),
			),
		);
	}
}

if ( ! function_exists( 'populate_demo_menu_from_specs' ) ) {
	/**
	 * Populate menu items from a list of demo item definitions.
	 *
	 * @param int                         $menu_id  Target nav menu ID.
	 * @param array<int, array<string, string>> $specs    Item definitions.
	 * @param array<string, int>          $page_ids Seeded page slug => ID map.
	 */
	function populate_demo_menu_from_specs( $menu_id, $specs, $page_ids ) {
		foreach ( $specs as $spec ) {
			$type   = isset( $spec['type'] ) ? $spec['type'] : 'custom';
			$title  = isset( $spec['title'] ) ? $spec['title'] : '';
			$target = isset( $spec['target'] ) ? $spec['target'] : '';
			$xfn    = isset( $spec['xfn'] ) ? $spec['xfn'] : '';

			if ( 'page' === $type && ! empty( $spec['slug'] ) && ! empty( $page_ids[ $spec['slug'] ] ) ) {
				create_demo_menu_item( $menu_id, $title, 'post_type', $page_ids[ $spec['slug'] ], 'page', '', 0, $target, $xfn );
			} else {
				$url = ! empty( $spec['url'] ) ? $spec['url'] : ( ! empty( $spec['fallback_url'] ) ? $spec['fallback_url'] : '#' );
				create_demo_menu_item( $menu_id, $title, 'custom', 0, '', $url, 0, $target, $xfn );
			}
		}
	}
}

if ( ! function_exists( 'seed_footer_demo_menus' ) ) {
	/**
	 * Create/assign Footer Menu and Legal Menu either freshly ($recreate=true) or only when missing.
	 *
	 * @param array<string, int> $page_ids           Seeded page slug => ID map.
	 * @param array<string, int> $assigned_locations Current nav_menu_locations theme mod.
	 * @param bool               $recreate           Whether to recreate existing menus.
	 * @return array<string, int> Updated nav_menu_locations map.
	 */
	function seed_footer_demo_menus( $page_ids, $assigned_locations, $recreate = false ) {
		$menu_definitions = array(
			'footer-menu' => array(
				'name'  => 'Footer Menu',
				'specs' => get_footer_demo_menu_specs(),
			),
			'legal-menu'  => array(
				'name'  => 'Legal Menu',
				'specs' => get_legal_demo_menu_specs(),
			),
		);

		foreach ( $menu_definitions as $location => $definition ) {
			if ( $recreate ) {
				$menu_id = recreate_demo_nav_menu( $definition['name'] );
				if ( $menu_id > 0 ) {
					populate_demo_menu_from_specs( $menu_id, $definition['specs'], $page_ids );
					$assigned_locations[ $location ] = $menu_id;
				}
				continue;
			}

			if ( ! empty( $assigned_locations[ $location ] ) && wp_get_nav_menu_object( (int) $assigned_locations[ $location ] ) ) {
				continue;
			}

			$existing = wp_get_nav_menu_object( $definition['name'] );
			if ( $existing && isset( $existing->term_id ) ) {
				$menu_id        = (int) $existing->term_id;
				$existing_items = wp_get_nav_menu_items( $menu_id );
				if ( empty( $existing_items ) ) {
					populate_demo_menu_from_specs( $menu_id, $definition['specs'], $page_ids );
				}
				$assigned_locations[ $location ] = $menu_id;
				continue;
			}

			$created_id = wp_create_nav_menu( $definition['name'] );
			if ( ! is_wp_error( $created_id ) && $created_id > 0 ) {
				populate_demo_menu_from_specs( (int) $created_id, $definition['specs'], $page_ids );
				$assigned_locations[ $location ] = (int) $created_id;
			}
		}

		return $assigned_locations;
	}
}

if ( ! function_exists( 'ensure_demo_footer_menus' ) ) {
	/**
	 * Lazily seed and assign Footer Menu and Legal Menu once if missing in the database.
	 */
	function ensure_demo_footer_menus() {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
			return;
		}
		if ( ( function_exists( 'wp_installing' ) && wp_installing() ) || get_option( 'theme_footer_menus_seeded' ) ) {
			return;
		}
		if ( ! function_exists( 'wp_create_nav_menu' ) || ! function_exists( 'wp_get_nav_menu_object' ) ) {
			return;
		}

		$page_ids           = seed_demo_pages( array( 'mobile-vas', 'games', 'about', 'advertise', 'circulation', 'terms', 'contact', 'newsletter' ) );
		$assigned_locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! is_array( $assigned_locations ) ) {
			$assigned_locations = array();
		}

		$updated_locations = seed_footer_demo_menus( $page_ids, $assigned_locations, false );
		if ( $updated_locations !== $assigned_locations ) {
			set_theme_mod( 'nav_menu_locations', $updated_locations );
		}

		if ( ! empty( $updated_locations['footer-menu'] ) && ! empty( $updated_locations['legal-menu'] ) ) {
			update_option( 'theme_footer_menus_seeded', '1', false );
		}
	}
}
add_action( 'init', 'ensure_demo_footer_menus', 20 );

if ( ! function_exists( 'populate_demo_site_content' ) ) {
	/**
	 * Populate all Prothom Alo demo categories, pages, and navigation menus.
	 *
	 * @return array{categories:int,pages:int,menus:int} Summary counts created/resolved.
	 */
	function populate_demo_site_content() {
		$categories = seed_demo_categories();
		$pages      = seed_demo_pages();
		$menus      = seed_demo_navigation_menus( $categories, $pages );

		update_option( 'theme_demo_populated', current_time( 'mysql' ) );

		return array(
			'categories' => count( $categories ),
			'pages'      => count( $pages ),
			'menus'      => count( $menus ),
		);
	}
}

if ( ! function_exists( 'register_demo_setup_page' ) ) {
	/**
	 * Register the Appearance -> Demo Setup page for one-click Prothom Alo demo seeding.
	 */
	function register_demo_setup_page() {
		add_theme_page(
			__( 'Demo Setup', 'prothom-alo' ),
			__( 'Demo Setup', 'prothom-alo' ),
			'manage_options',
			'theme-demo-setup',
			'render_demo_setup_page'
		);
	}
}
add_action( 'admin_menu', 'register_demo_setup_page' );

if ( ! function_exists( 'handle_demo_setup_action' ) ) {
	/**
	 * Process the Demo Setup admin form submission with nonce and capability checks.
	 */
	function handle_demo_setup_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'prothom-alo' ) );
		}

		check_admin_referer( 'theme_populate_demo_action', 'theme_populate_demo_nonce' );
		$summary = populate_demo_site_content();

		$redirect_url = add_query_arg(
			array(
				'page'       => 'theme-demo-setup',
				'demo_done'  => '1',
				'cats'       => $summary['categories'],
				'pages'      => $summary['pages'],
			),
			admin_url( 'themes.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}
}
add_action( 'admin_post_theme_populate_demo', 'handle_demo_setup_action' );

if ( ! function_exists( 'render_demo_collection_importer_section' ) ) {
	/**
	 * Render a single dataset importer block on the Appearance -> Demo Setup page.
	 *
	 * @param array<string, mixed>      $spec        Dataset UI configuration.
	 * @param array<int, WP_Post>       $collections Existing Collection posts.
	 */
	function render_demo_collection_importer_section( $spec, $collections ) {
		$key            = (string) $spec['key'];
		$selected_id    = (int) $spec['default_col_id'];
		$select_id      = 'theme-import-' . $key . '-collection';
		$btn_id         = 'theme-import-' . $key . '-btn';
		$status_id      = 'theme-import-' . $key . '-status';
		$log_id         = 'theme-import-' . $key . '-log';
		?>
		<hr style="margin: 28px 0;">
		<h2><?php echo esc_html( (string) $spec['heading'] ); ?></h2>
		<p><?php echo esc_html( (string) $spec['description'] ); ?></p>
		<p>
			<label for="<?php echo esc_attr( $select_id ); ?>"><strong><?php echo esc_html( (string) $spec['select_label'] ); ?></strong></label>
			<select id="<?php echo esc_attr( $select_id ); ?>">
				<option value="0"><?php echo esc_html( (string) $spec['fallback_opt'] ); ?></option>
				<?php foreach ( $collections as $col_obj ) : ?>
					<option value="<?php echo esc_attr( (string) $col_obj->ID ); ?>"<?php selected( $selected_id, (int) $col_obj->ID ); ?>>
						<?php echo esc_html( $col_obj->post_title . ' (#' . $col_obj->ID . ')' ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<button type="button" id="<?php echo esc_attr( $btn_id ); ?>" class="button button-secondary">
				<?php echo esc_html( (string) $spec['button_label'] ); ?>
			</button>
			<span id="<?php echo esc_attr( $status_id ); ?>" style="margin-left: 12px; font-weight: 600;"></span>
		</p>
		<ul id="<?php echo esc_attr( $log_id ); ?>" style="max-height: 260px; overflow-y: auto; background: #fff; border: 1px solid #dcdcde; padding: 10px 14px; list-style: disc inside;"></ul>
		<?php
	}
}

if ( ! function_exists( 'render_demo_setup_page' ) ) {
	/**
	 * Render the Appearance -> Demo Setup admin screen.
	 */
	function render_demo_setup_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$is_done   = isset( $_GET['demo_done'] ) && '1' === sanitize_key( wp_unslash( $_GET['demo_done'] ) );
		$cat_count = isset( $_GET['cats'] ) ? absint( wp_unslash( $_GET['cats'] ) ) : 0;
		$pg_count  = isset( $_GET['pages'] ) ? absint( wp_unslash( $_GET['pages'] ) ) : 0;
		$last_run  = (string) get_option( 'theme_demo_populated', '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Demo Setup', 'prothom-alo' ); ?></h1>
			<?php if ( $is_done ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						echo esc_html(
							sprintf(
								__( 'Demo populated successfully: %1$d categories, %2$d pages, and 6 navigation menus assigned (Main Menu, Hamburger Menu, Header Actions, Mobile Header Actions, Footer Menu, Legal Menu).', 'prothom-alo' ),
								$cat_count,
								$pg_count
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Populate Prothom Alo demo categories, subcategories, pages (such as সর্বশেষ), and assign Main Menu, Hamburger Menu, Header Actions, Mobile Header Actions, Footer Menu, and Legal Menu.', 'prothom-alo' ); ?></p>
			<?php if ( $last_run ) : ?>
				<p><strong><?php esc_html_e( 'Last populated:', 'prothom-alo' ); ?></strong> <?php echo esc_html( $last_run ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="theme_populate_demo">
				<?php wp_nonce_field( 'theme_populate_demo_action', 'theme_populate_demo_nonce' ); ?>
				<?php submit_button( __( 'Populate Demo Categories, Pages & Menus', 'prothom-alo' ), 'primary', 'submit', true ); ?>
			</form>

			<?php if ( function_exists( 'get_demo_lead_posts_manifest' ) ) : ?>
				<?php
				$collections = get_posts(
					array(
						'post_type'      => 'collection',
						'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
						'posts_per_page' => 50,
						'orderby'        => 'ID',
						'order'          => 'DESC',
					)
				);
				$find_collection_id = static function ( $slug, $title = '' ) use ( $collections ) {
					foreach ( $collections as $col_obj ) {
						if ( $slug === $col_obj->post_name || ( '' !== $title && $title === $col_obj->post_title ) ) {
							return (int) $col_obj->ID;
						}
					}
					return 0;
				};
				$default_lead_col_id = 0;
				foreach ( $collections as $col_obj ) {
					if ( 'header-pinned' !== $col_obj->post_name ) {
						$default_lead_col_id = (int) $col_obj->ID;
						break;
					}
				}

				$lead_manifest   = get_demo_lead_posts_manifest();
				$importer_specs  = array();

				if ( function_exists( 'get_demo_header_right_posts_manifest' ) ) {
					$header_right_manifest = get_demo_header_right_posts_manifest();
					$importer_specs[]      = array(
						'key'            => 'header-right',
						'heading'        => __( 'Prothom Alo Header Right Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current Header Right stories with Shoulder, Title, Full-Sized Featured Image, Caption, Source, Photo/Video template, and sync them into "Header Pinned" in display order.', 'prothom-alo' ),
							count( $header_right_manifest )
						),
						'select_label'   => __( 'Target Header Right Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Header Pinned" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Header Right Posts', 'prothom-alo' ), count( $header_right_manifest ) ),
						'default_col_id' => $find_collection_id( 'header-pinned', 'Header Pinned' ),
					);
				}

				$importer_specs[] = array(
					'key'            => 'lead',
					'heading'        => __( 'Prothom Alo Lead Section Posts', 'prothom-alo' ),
					'description'    => sprintf(
						__( 'Import all %d current Lead section stories with Shoulder, Title, Full-Sized Featured Image, Image Caption, Source credit, Author, Excerpt, and sync them in display order.', 'prothom-alo' ),
						count( $lead_manifest )
					),
					'select_label'   => __( 'Target Hero Collection:', 'prothom-alo' ),
					'fallback_opt'   => __( 'Create / Update "Home Lead" Collection', 'prothom-alo' ),
					'button_label'   => sprintf( __( 'Import All %d Lead Section Posts', 'prothom-alo' ), count( $lead_manifest ) ),
					'default_col_id' => $default_lead_col_id,
				);

				if ( function_exists( 'get_demo_video_posts_manifest' ) ) {
					$video_manifest   = get_demo_video_posts_manifest();
					$importer_specs[] = array(
						'key'            => 'video',
						'heading'        => __( 'Prothom Alo Home Video Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage Video stories with Title, Excerpt, Full-Sized Featured Image, Video template, and sync them into "Home Video" in display order.', 'prothom-alo' ),
							count( $video_manifest )
						),
						'select_label'   => __( 'Target Video Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home Video" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home Video Posts', 'prothom-alo' ), count( $video_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-video', 'Home Video' ),
					);
				}

				if ( function_exists( 'get_demo_world_posts_manifest' ) ) {
					$world_manifest   = get_demo_world_posts_manifest();
					$importer_specs[] = array(
						'key'            => 'world',
						'heading'        => __( 'Prothom Alo Home World Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage World stories with Title, Excerpt, Full-Sized Featured Image, and sync them into "Home World" in display order.', 'prothom-alo' ),
							count( $world_manifest )
						),
						'select_label'   => __( 'Target World Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home World" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home World Posts', 'prothom-alo' ), count( $world_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-world', 'Home World' ),
					);
				}

				if ( function_exists( 'get_demo_entertainment_posts_manifest' ) ) {
					$entertainment_manifest = get_demo_entertainment_posts_manifest();
					$importer_specs[]       = array(
						'key'            => 'entertainment',
						'heading'        => __( 'Prothom Alo Home Entertainment Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage Entertainment stories with Title, Excerpt, Full-Sized Featured Image, and sync them into "Home Entertainment" in display order.', 'prothom-alo' ),
							count( $entertainment_manifest )
						),
						'select_label'   => __( 'Target Entertainment Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home Entertainment" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home Entertainment Posts', 'prothom-alo' ), count( $entertainment_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-entertainment', 'Home Entertainment' ),
					);
				}

				if ( function_exists( 'get_demo_lifestyle_posts_manifest' ) ) {
					$lifestyle_manifest = get_demo_lifestyle_posts_manifest();
					$importer_specs[]   = array(
						'key'            => 'lifestyle',
						'heading'        => __( 'Prothom Alo Home Lifestyle Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage Lifestyle stories with Title, Excerpt, Full-Sized Featured Image, and sync them into "Home Lifestyle" in display order.', 'prothom-alo' ),
							count( $lifestyle_manifest )
						),
						'select_label'   => __( 'Target Lifestyle Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home Lifestyle" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home Lifestyle Posts', 'prothom-alo' ), count( $lifestyle_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-lifestyle', 'Home Lifestyle' ),
					);
				}

				if ( function_exists( 'get_demo_video_2_posts_manifest' ) ) {
					$video_2_manifest = get_demo_video_2_posts_manifest();
					$importer_specs[] = array(
						'key'            => 'video-2',
						'heading'        => __( 'Prothom Alo Home Video 2 Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage second Video stories with Title, Excerpt, Full-Sized Featured Image, Video template, and sync them into "Home Video 2" in display order.', 'prothom-alo' ),
							count( $video_2_manifest )
						),
						'select_label'   => __( 'Target Video 2 Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home Video 2" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home Video 2 Posts', 'prothom-alo' ), count( $video_2_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-video-2', 'Home Video 2' ),
					);
				}

				if ( function_exists( 'get_demo_sports_posts_manifest' ) ) {
					$sports_manifest  = get_demo_sports_posts_manifest();
					$importer_specs[] = array(
						'key'            => 'sports',
						'heading'        => __( 'Prothom Alo Home Sports Posts', 'prothom-alo' ),
						'description'    => sprintf(
							__( 'Import all %d current homepage Sports stories with Title, Excerpt, Full-Sized Featured Image, and sync them into "Home Sports" in display order.', 'prothom-alo' ),
							count( $sports_manifest )
						),
						'select_label'   => __( 'Target Sports Collection:', 'prothom-alo' ),
						'fallback_opt'   => __( 'Create / Update "Home Sports" Collection', 'prothom-alo' ),
						'button_label'   => sprintf( __( 'Import All %d Home Sports Posts', 'prothom-alo' ), count( $sports_manifest ) ),
						'default_col_id' => $find_collection_id( 'home-sports', 'Home Sports' ),
					);
				}

				foreach ( $importer_specs as $spec ) {
					render_demo_collection_importer_section( $spec, $collections );
				}
				?>
			<?php endif; ?>
		</div>
		<?php
	}
}

if ( ! function_exists( 'render_demo_admin_notice' ) ) {
	/**
	 * Prompt administrators to populate demo categories, pages, and menus until completed once.
	 */
	function render_demo_admin_notice() {
		if ( ! current_user_can( 'manage_options' ) || get_option( 'theme_demo_populated' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'appearance_page_theme-demo-setup' === $screen->id ) {
			return;
		}

		$setup_url = admin_url( 'themes.php?page=theme-demo-setup' );
		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<?php esc_html_e( 'Prothom Alo demo content is ready to install (categories, pages including সর্বশেষ, and Main / Hamburger / Header Actions / Mobile Header Actions / Footer / Legal menus).', 'prothom-alo' ); ?>
				<a href="<?php echo esc_url( $setup_url ); ?>"><?php esc_html_e( 'Go to Appearance -> Demo Setup', 'prothom-alo' ); ?></a>
			</p>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'render_demo_admin_notice' );
