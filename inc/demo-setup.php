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
	 * Create all demo WordPress pages idempotently by slug.
	 *
	 * @return array<string, int> Map of page slug => post ID.
	 */
	function seed_demo_pages() {
		$page_ids = array();

		foreach ( get_demo_page_definitions() as $page ) {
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
	 * @return int Inserted menu item ID or 0.
	 */
	function create_demo_menu_item( $menu_id, $title, $type, $object_id = 0, $object = '', $url = '', $parent_id = 0 ) {
		$args = array(
			'menu-item-title'     => $title,
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => (int) $parent_id,
		);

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
			$search_id = create_demo_menu_item( $actions_menu_id, 'খুঁজুন', 'custom', 0, '', home_url( '/?s=' ) );
			if ( $search_id > 0 ) {
				update_post_meta( $search_id, '_theme_action_icon', 'search' );
			}

			$epaper_id = ! empty( $page_ids['epaper'] )
				? create_demo_menu_item( $actions_menu_id, 'ই-পেপার', 'post_type', $page_ids['epaper'], 'page' )
				: create_demo_menu_item( $actions_menu_id, 'ই-পেপার', 'custom', 0, '', '#epaper' );
			if ( $epaper_id > 0 ) {
				update_post_meta( $epaper_id, '_theme_action_icon', 'epaper' );
			}

			$eng_id = create_demo_menu_item( $actions_menu_id, 'Eng', 'custom', 0, '', 'https://en.prothomalo.com' );
			if ( $eng_id > 0 ) {
				update_post_meta( $eng_id, '_theme_action_icon', 'globe' );
				update_post_meta( $eng_id, '_theme_menu_bg_color', '#fbe9e7' );
				update_post_meta( $eng_id, '_theme_action_mobile_visibility', 'show' );
			}

			$login_id = create_demo_menu_item( $actions_menu_id, 'Login', 'custom', 0, '', wp_login_url() );
			if ( $login_id > 0 ) {
				update_post_meta( $login_id, '_theme_action_icon', 'user' );
			}

			$assigned_locations['header-actions'] = $actions_menu_id;
		}

		// 4. Mobile Header Actions ('mobile-header-actions')
		$mobile_actions_menu_id = recreate_demo_nav_menu( 'Mobile Header Actions' );
		if ( $mobile_actions_menu_id > 0 ) {
			$mobile_search_id = create_demo_menu_item( $mobile_actions_menu_id, 'খুঁজুন', 'custom', 0, '', home_url( '/?s=' ) );
			if ( $mobile_search_id > 0 ) {
				update_post_meta( $mobile_search_id, '_theme_action_icon', 'search' );
			}

			$mobile_login_id = create_demo_menu_item( $mobile_actions_menu_id, 'Login', 'custom', 0, '', wp_login_url() );
			if ( $mobile_login_id > 0 ) {
				update_post_meta( $mobile_login_id, '_theme_action_icon', 'user' );
			}

			$assigned_locations['mobile-header-actions'] = $mobile_actions_menu_id;
		}

		set_theme_mod( 'nav_menu_locations', $assigned_locations );
		return $assigned_locations;
	}
}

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
								__( 'Demo populated successfully: %1$d categories, %2$d pages, and 4 navigation menus assigned (Main Menu, Hamburger Menu, Header Actions, Mobile Header Actions).', 'prothom-alo' ),
								$cat_count,
								$pg_count
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Populate Prothom Alo demo categories, subcategories, pages (such as সর্বশেষ), and assign Main Menu, Hamburger Menu, Header Actions, and Mobile Header Actions.', 'prothom-alo' ); ?></p>
			<?php if ( $last_run ) : ?>
				<p><strong><?php esc_html_e( 'Last populated:', 'prothom-alo' ); ?></strong> <?php echo esc_html( $last_run ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="theme_populate_demo">
				<?php wp_nonce_field( 'theme_populate_demo_action', 'theme_populate_demo_nonce' ); ?>
				<?php submit_button( __( 'Populate Demo Categories, Pages & Menus', 'prothom-alo' ), 'primary', 'submit', true ); ?>
			</form>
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
				<?php esc_html_e( 'Prothom Alo demo content is ready to install (categories, pages including সর্বশেষ, and Main / Hamburger / Header Actions / Mobile Header Actions menus).', 'prothom-alo' ); ?>
				<a href="<?php echo esc_url( $setup_url ); ?>"><?php esc_html_e( 'Go to Appearance -> Demo Setup', 'prothom-alo' ); ?></a>
			</p>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'render_demo_admin_notice' );
