<?php
/**
 * Native post read counter tracking, admin column display, and read-count helpers.
 */

if ( ! function_exists( 'register_post_read_count_meta' ) ) {
	/**
	 * Register post read count metadata on standard posts.
	 */
	function register_post_read_count_meta() {
		register_post_meta(
			'post',
			'_theme_post_read_count',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => 'absint',
			)
		);
	}
}
add_action( 'init', 'register_post_read_count_meta' );

if ( ! function_exists( 'get_post_read_count' ) ) {
	/**
	 * Read non-negative view/read count for a given post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	function get_post_read_count( $post_id ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return 0;
		}

		return absint( get_post_meta( $post_id, '_theme_post_read_count', true ) );
	}
}

if ( ! function_exists( 'increment_post_read_count' ) ) {
	/**
	 * Atomically increment the stored read count for a published post and return the updated total.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	function increment_post_read_count( $post_id ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return 0;
		}

		$post_obj = get_post( $post_id );
		if ( ! ( $post_obj instanceof WP_Post ) || 'post' !== $post_obj->post_type || 'publish' !== $post_obj->post_status ) {
			return 0;
		}

		global $wpdb;
		$meta_key = '_theme_post_read_count';

		// Atomic SQL update avoids read-modify-write lost increments under concurrent requests.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s LIMIT 1",
				$post_id,
				$meta_key
			)
		);

		if ( empty( $updated ) ) {
			$added = add_post_meta( $post_id, $meta_key, 1, true );
			if ( false === $added ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s LIMIT 1",
						$post_id,
						$meta_key
					)
				);
			}
		}

		clean_post_cache( $post_id );
		return get_post_read_count( $post_id );
	}
}

if ( ! function_exists( 'handle_record_post_read_ajax' ) ) {
	/**
	 * Record a singular post read asynchronously from the front end.
	 */
	function handle_record_post_read_ajax() {
		check_ajax_referer( 'theme_record_post_read', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		if ( $post_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'prothom-alo' ) ), 400 );
		}

		$post_obj = get_post( $post_id );
		if ( ! ( $post_obj instanceof WP_Post ) || 'post' !== $post_obj->post_type || 'publish' !== $post_obj->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Post unavailable.', 'prothom-alo' ) ), 404 );
		}

		$count = increment_post_read_count( $post_id );
		wp_send_json_success(
			array(
				'post_id'    => $post_id,
				'read_count' => $count,
			)
		);
	}
}
add_action( 'wp_ajax_record_post_read', 'handle_record_post_read_ajax' );
add_action( 'wp_ajax_nopriv_record_post_read', 'handle_record_post_read_ajax' );

if ( ! function_exists( 'render_post_read_tracker_script' ) ) {
	/**
	 * Print a lightweight vanilla JS read beacon on published singular post pages.
	 */
	function render_post_read_tracker_script() {
		if ( is_admin() || ! is_singular( 'post' ) || is_preview() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( $post_id <= 0 || 'publish' !== get_post_status( $post_id ) ) {
			return;
		}

		$payload = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'theme_record_post_read' ),
			'postId'  => (int) $post_id,
		);
		?>
		<script>
		(function () {
			'use strict';
			var cfg = <?php echo wp_json_encode( $payload ); ?>;
			if (!cfg || !cfg.ajaxUrl || !cfg.postId) {
				return;
			}
			var storageKey = 'theme_read_' + cfg.postId;
			try {
				if (window.sessionStorage && window.sessionStorage.getItem(storageKey)) {
					return;
				}
			} catch (e) {}
			var body = new URLSearchParams({
				action: 'record_post_read',
				nonce: cfg.nonce,
				post_id: String(cfg.postId)
			});
			window.fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: true,
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			}).then(function (resp) {
				if (resp && resp.ok) {
					try {
						if (window.sessionStorage) {
							window.sessionStorage.setItem(storageKey, '1');
						}
					} catch (e) {}
				}
			}).catch(function () {});
		})();
		</script>
		<?php
	}
}
add_action( 'wp_footer', 'render_post_read_tracker_script', 25 );

if ( ! function_exists( 'add_post_read_count_admin_column' ) ) {
	/**
	 * Add a Reads count column to the WordPress Posts admin table.
	 *
	 * @param array<string, string> $columns Existing admin table columns.
	 * @return array<string, string>
	 */
	function add_post_read_count_admin_column( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'comments' === $key ) {
				$updated['theme_reads'] = __( 'Reads', 'prothom-alo' );
			}
		}

		if ( ! isset( $updated['theme_reads'] ) ) {
			$updated['theme_reads'] = __( 'Reads', 'prothom-alo' );
		}

		return $updated;
	}
}
add_filter( 'manage_post_posts_columns', 'add_post_read_count_admin_column' );

if ( ! function_exists( 'render_post_read_count_admin_column' ) ) {
	/**
	 * Render numeric read count inside the Reads admin column.
	 *
	 * @param string $column_name Current column slug.
	 * @param int    $post_id     Current post ID.
	 */
	function render_post_read_count_admin_column( $column_name, $post_id ) {
		if ( 'theme_reads' === $column_name ) {
			echo esc_html( number_format_i18n( get_post_read_count( $post_id ) ) );
		}
	}
}
add_action( 'manage_post_posts_custom_column', 'render_post_read_count_admin_column', 10, 2 );
