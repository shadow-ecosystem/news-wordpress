<?php
/**
 * Custom WordPress Page settings (Sidebar toggle to hide page title on selected pages).
 */

if ( ! function_exists( 'sanitize_page_title_visibility_flag' ) ) {
	/**
	 * Coerce raw hide-page-title values cleanly to boolean.
	 *
	 * @param mixed $value Raw meta value.
	 * @return bool
	 */
	function sanitize_page_title_visibility_flag( $value ) {
		return (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}
}

if ( ! function_exists( 'register_page_title_visibility_meta' ) ) {
	/**
	 * Register per-page hide-title meta for Gutenberg REST synchronization.
	 */
	function register_page_title_visibility_meta() {
		register_post_meta(
			'page',
			'theme_hide_page_title',
			array(
				'type'              => 'boolean',
				'description'       => __( 'Whether to hide the page title heading on the frontend.', 'prothom-alo' ),
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_page_title_visibility_flag',
				'auth_callback'     => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
	}
}
add_action( 'init', 'register_page_title_visibility_meta' );

if ( ! function_exists( 'should_hide_page_title' ) ) {
	/**
	 * Determine whether a WordPress Page is configured to hide its title heading.
	 *
	 * @param int $post_id Optional page ID; defaults to current queried/loop page ID.
	 * @return bool
	 */
	function should_hide_page_title( $post_id = 0 ) {
		$target_id = absint( $post_id );
		if ( $target_id <= 0 ) {
			$loop_id   = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
			$query_id  = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
			$target_id = $loop_id > 0 ? $loop_id : $query_id;
		}

		if ( $target_id <= 0 || 'page' !== get_post_type( $target_id ) ) {
			return false;
		}

		return sanitize_page_title_visibility_flag( get_post_meta( $target_id, 'theme_hide_page_title', true ) );
	}
}

if ( ! function_exists( 'enqueue_page_title_toggle_script' ) ) {
	/**
	 * Enqueue the Gutenberg Page sidebar panel checkbox script on Page editing screens.
	 */
	function enqueue_page_title_toggle_script() {
		if ( ! function_exists( 'get_current_admin_editor_post_type' ) || 'page' !== get_current_admin_editor_post_type() ) {
			return;
		}

		$rel_path = '/assets/js/page-title-toggle.js';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_script(
			'theme-page-title-toggle',
			get_template_directory_uri() . $rel_path,
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data' ),
			(string) filemtime( $abs_path ),
			true
		);

		wp_localize_script(
			'theme-page-title-toggle',
			'themePageTitleToggleConfig',
			array(
				'metaKey'    => 'theme_hide_page_title',
				'postType'   => 'page',
				'panelTitle' => __( 'Page Display', 'prothom-alo' ),
				'fieldLabel' => __( 'Hide page title', 'prothom-alo' ),
				'fieldHelp'  => __( 'Turn on to hide the page title heading on the frontend for this page.', 'prothom-alo' ),
			)
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'enqueue_page_title_toggle_script' );

if ( ! function_exists( 'register_classic_page_title_metabox' ) ) {
	/**
	 * Register a Classic Editor sidebar metabox fallback for Page title visibility.
	 */
	function register_classic_page_title_metabox() {
		add_meta_box(
			'theme-page-title-visibility',
			__( 'Page Display', 'prothom-alo' ),
			'render_classic_page_title_metabox',
			'page',
			'side',
			'high',
			array(
				'__back_compat_meta_box' => true,
			)
		);
	}
}
add_action( 'add_meta_boxes_page', 'register_classic_page_title_metabox' );

if ( ! function_exists( 'render_classic_page_title_metabox' ) ) {
	/**
	 * Render the Classic Editor sidebar checkbox to toggle Page title visibility.
	 *
	 * @param WP_Post $post Current page post object.
	 */
	function render_classic_page_title_metabox( $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'page' !== $post->post_type ) {
			return;
		}

		$is_hidden = should_hide_page_title( $post->ID );
		wp_nonce_field( 'save_page_title_visibility_action', 'theme_page_title_visibility_nonce' );
		?>
		<p>
			<label for="theme-hide-page-title">
				<input
					type="checkbox"
					id="theme-hide-page-title"
					name="theme_hide_page_title"
					value="1"
					<?php checked( $is_hidden, true ); ?>
				>
				<?php esc_html_e( 'Hide page title', 'prothom-alo' ); ?>
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'Turn on to hide the page title heading on the frontend for this page.', 'prothom-alo' ); ?></p>
		<?php
	}
}

if ( ! function_exists( 'save_classic_page_title_visibility_meta' ) ) {
	/**
	 * Persist the Classic Editor Page title visibility checkbox cleanly.
	 *
	 * @param int $post_id Saved page post ID.
	 */
	function save_classic_page_title_visibility_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_page_title_visibility_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['theme_page_title_visibility_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'save_page_title_visibility_action' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}

		$should_hide = ! empty( $_POST['theme_hide_page_title'] );
		if ( $should_hide ) {
			update_post_meta( $post_id, 'theme_hide_page_title', '1' );
		} else {
			delete_post_meta( $post_id, 'theme_hide_page_title' );
		}
	}
}
add_action( 'save_post_page', 'save_classic_page_title_visibility_meta' );
