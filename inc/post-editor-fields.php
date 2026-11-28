<?php
/**
 * Custom editorial fields for standard WordPress posts (Shoulder / Kicker before title).
 */

if ( ! function_exists( 'register_post_shoulder_meta' ) ) {
	/**
	 * Register post shoulder metadata for REST API and Gutenberg synchronization.
	 */
	function register_post_shoulder_meta() {
		register_post_meta(
			'post',
			'theme_story_kicker',
			array(
				'type'              => 'string',
				'description'       => __( 'Post shoulder / kicker displayed before the post title.', 'prothom-alo' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'register_post_shoulder_meta' );

if ( ! function_exists( 'get_current_admin_editor_post_type' ) ) {
	/**
	 * Resolve the active post type slug on post creation/editing admin screens.
	 *
	 * @return string
	 */
	function get_current_admin_editor_post_type() {
		if ( ! is_admin() ) {
			return '';
		}

		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( $screen instanceof WP_Screen && 'post' === $screen->base ) {
				return (string) $screen->post_type;
			}
		}

		global $pagenow, $post;
		if ( ! empty( $pagenow ) && ! in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
			return '';
		}

		if ( $post instanceof WP_Post ) {
			return (string) $post->post_type;
		}

		if ( isset( $_GET['post_type'] ) ) {
			return sanitize_key( wp_unslash( $_GET['post_type'] ) );
		}

		if ( isset( $_GET['post'] ) ) {
			$post_id = absint( $_GET['post'] );
			return $post_id > 0 ? (string) get_post_type( $post_id ) : '';
		}

		return 'post-new.php' === $pagenow ? 'post' : '';
	}
}

if ( ! function_exists( 'enqueue_post_shoulder_styles' ) ) {
	/**
	 * Enqueue the post shoulder stylesheet in both the Block Editor canvas and Classic Editor.
	 */
	function enqueue_post_shoulder_styles() {
		if ( 'post' !== get_current_admin_editor_post_type() ) {
			return;
		}

		$rel_path = '/assets/css/post-shoulder-editor.css';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_style(
			'theme-post-shoulder-editor',
			get_template_directory_uri() . $rel_path,
			array(),
			(string) filemtime( $abs_path )
		);
	}
}
add_action( 'enqueue_block_assets', 'enqueue_post_shoulder_styles' );
add_action( 'admin_enqueue_scripts', 'enqueue_post_shoulder_styles' );

if ( ! function_exists( 'enqueue_post_shoulder_script' ) ) {
	/**
	 * Enqueue the Gutenberg pre-title Shoulder editor script on standard Post edit screens.
	 */
	function enqueue_post_shoulder_script() {
		if ( 'post' !== get_current_admin_editor_post_type() ) {
			return;
		}

		$rel_path = '/assets/js/post-shoulder-editor.js';
		$abs_path = get_template_directory() . $rel_path;
		if ( ! file_exists( $abs_path ) ) {
			return;
		}

		wp_enqueue_script(
			'theme-post-shoulder-editor',
			get_template_directory_uri() . $rel_path,
			array( 'wp-data', 'wp-core-data', 'wp-editor' ),
			(string) filemtime( $abs_path ),
			true
		);

		wp_localize_script(
			'theme-post-shoulder-editor',
			'themePostShoulderConfig',
			array(
				'metaKey'     => 'theme_story_kicker',
				'postType'    => 'post',
				'label'       => __( 'Shoulder', 'prothom-alo' ),
				'placeholder' => __( 'Add shoulder', 'prothom-alo' ),
			)
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'enqueue_post_shoulder_script' );

if ( ! function_exists( 'render_classic_post_shoulder_field' ) ) {
	/**
	 * Render a smaller title-styled Shoulder input directly before #titlediv in Classic Editor.
	 *
	 * @param WP_Post $post Current post object.
	 */
	function render_classic_post_shoulder_field( $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'post' !== $post->post_type ) {
			return;
		}

		if ( function_exists( 'use_block_editor_for_post' ) && use_block_editor_for_post( $post ) ) {
			return;
		}

		$shoulder = (string) get_post_meta( $post->ID, 'theme_story_kicker', true );
		wp_nonce_field( 'save_post_shoulder_action', 'theme_post_shoulder_nonce' );
		?>
		<div id="theme-shoulder-wrap" class="theme-classic-shoulder-wrap">
			<label class="screen-reader-text" for="theme-story-shoulder"><?php esc_html_e( 'Add shoulder', 'prothom-alo' ); ?></label>
			<input
				type="text"
				name="theme_story_kicker"
				id="theme-story-shoulder"
				class="theme-classic-shoulder-input"
				value="<?php echo esc_attr( $shoulder ); ?>"
				placeholder="<?php esc_attr_e( 'Add shoulder', 'prothom-alo' ); ?>"
				autocomplete="off"
			>
		</div>
		<?php
	}
}
add_action( 'edit_form_top', 'render_classic_post_shoulder_field' );

if ( ! function_exists( 'save_classic_post_shoulder_meta' ) ) {
	/**
	 * Persist the Classic Editor post shoulder input cleanly on post save.
	 *
	 * @param int $post_id Saved post ID.
	 */
	function save_classic_post_shoulder_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_post_shoulder_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['theme_post_shoulder_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'save_post_shoulder_action' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['theme_story_kicker'] ) ) {
			return;
		}

		$shoulder = trim( sanitize_text_field( wp_unslash( $_POST['theme_story_kicker'] ) ) );
		if ( '' !== $shoulder ) {
			update_post_meta( $post_id, 'theme_story_kicker', $shoulder );
		} else {
			delete_post_meta( $post_id, 'theme_story_kicker' );
		}
	}
}
add_action( 'save_post_post', 'save_classic_post_shoulder_meta' );
