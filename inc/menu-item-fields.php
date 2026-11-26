<?php
/**
 * Custom appearance and background controls for Header Action menu items.
 */

if ( ! function_exists( 'get_action_icon_choices' ) ) {
	/**
	 * Return allowed Header Actions icon choices.
	 *
	 * @return array<string, string>
	 */
	function get_action_icon_choices() {
		return array(
			'auto'   => __( 'Auto (detect from title/URL)', 'prothom-alo' ),
			'none'   => __( 'None (Text only)', 'prothom-alo' ),
			'search' => __( 'Search Icon', 'prothom-alo' ),
			'epaper' => __( 'E-Paper Icon', 'prothom-alo' ),
			'globe'  => __( 'Globe / Edition Icon', 'prothom-alo' ),
			'user'   => __( 'User / Login Icon', 'prothom-alo' ),
			'custom' => __( 'Custom Image / SVG Icon', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'get_action_mobile_visibility_choices' ) ) {
	/**
	 * Return allowed mobile visibility options for Header Action items.
	 *
	 * @return array<string, string>
	 */
	function get_action_mobile_visibility_choices() {
		return array(
			'auto' => __( 'Auto (visible on mobile only for Globe/Edition)', 'prothom-alo' ),
			'show' => __( 'Always show beside menu icon on mobile', 'prothom-alo' ),
			'hide' => __( 'Hide on mobile (Tablet & Desktop only)', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'normalize_action_hex_color' ) ) {
	/**
	 * Normalize a valid 3-digit or 6-digit hex color to lowercase 6-digit `#rrggbb`.
	 *
	 * @param string $raw_color Raw hex color string.
	 * @return string Normalized hex color or empty string.
	 */
	function normalize_action_hex_color( $raw_color ) {
		$color = sanitize_hex_color( trim( (string) $raw_color ) );
		if ( ! $color ) {
			return '';
		}

		if ( 4 === strlen( $color ) ) {
			return '#' . strtolower( $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] );
		}

		return strtolower( $color );
	}
}

if ( ! function_exists( 'get_menu_item_action_settings' ) ) {
	/**
	 * Retrieve sanitized Header Action meta settings for a menu item.
	 *
	 * @param int $item_id Navigation menu item ID.
	 * @return array{icon:string,custom_icon_id:int,bg_color:string,mobile_visibility:string}
	 */
	function get_menu_item_action_settings( $item_id ) {
		$item_id      = absint( $item_id );
		$icon_choices = get_action_icon_choices();
		$vis_choices  = get_action_mobile_visibility_choices();
		$icon         = (string) get_post_meta( $item_id, '_theme_action_icon', true );
		$custom_id    = absint( get_post_meta( $item_id, '_theme_action_custom_icon_id', true ) );
		$bg_color     = normalize_action_hex_color( (string) get_post_meta( $item_id, '_theme_action_bg_color', true ) );
		$mobile_vis   = (string) get_post_meta( $item_id, '_theme_action_mobile_visibility', true );

		return array(
			'icon'              => array_key_exists( $icon, $icon_choices ) ? $icon : 'auto',
			'custom_icon_id'    => $custom_id,
			'bg_color'          => $bg_color ? $bg_color : '',
			'mobile_visibility' => array_key_exists( $mobile_vis, $vis_choices ) ? $mobile_vis : 'auto',
		);
	}
}

if ( ! function_exists( 'render_action_menu_item_fields' ) ) {
	/**
	 * Output Header Action background color, icon, and mobile controls on nav menu items.
	 *
	 * @param int     $item_id Menu item ID.
	 * @param WP_Post $item    Menu item post object.
	 */
	function render_action_menu_item_fields( $item_id, $item ) {
		$settings     = get_menu_item_action_settings( $item_id );
		$icon_choices = get_action_icon_choices();
		$vis_choices  = get_action_mobile_visibility_choices();
		$picker_color = $settings['bg_color'] ? $settings['bg_color'] : '#ffffff';
		$preview_url  = $settings['custom_icon_id'] ? wp_get_attachment_image_url( $settings['custom_icon_id'], 'thumbnail' ) : '';
		?>
		<div class="theme-action-fields description description-wide" style="margin: 10px 0; padding: 10px; border: 1px solid #dcdcde; background: #f9f9f9;">
			<strong style="display: block; margin-bottom: 6px;"><?php esc_html_e( 'Header Actions Settings', 'prothom-alo' ); ?></strong>

			<p class="description description-wide" style="margin: 6px 0;">
				<label for="edit-menu-item-action-bg-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Background Color (e.g. Eng pill tint)', 'prothom-alo' ); ?>
				</label>
				<span style="display: flex; align-items: center; gap: 6px; margin-top: 4px; flex-wrap: wrap;">
					<input
						type="color"
						value="<?php echo esc_attr( $picker_color ); ?>"
						data-action-color-picker
						aria-label="<?php esc_attr_e( 'Select background color', 'prothom-alo' ); ?>"
					>
					<input
						type="text"
						id="edit-menu-item-action-bg-<?php echo esc_attr( $item_id ); ?>"
						class="code"
						style="width: 96px;"
						name="menu_item_action_bg[<?php echo esc_attr( $item_id ); ?>]"
						value="<?php echo esc_attr( $settings['bg_color'] ); ?>"
						placeholder="<?php esc_attr_e( 'Default', 'prothom-alo' ); ?>"
						data-action-color-hex
					>
					<button type="button" class="button button-small" data-action-color-preset="#fbe9e7"><?php esc_html_e( 'Eng Tint', 'prothom-alo' ); ?></button>
					<button type="button" class="button button-small" data-action-color-clear><?php esc_html_e( 'Clear', 'prothom-alo' ); ?></button>
				</span>
			</p>

			<p class="description description-wide" style="margin: 8px 0 6px;">
				<label for="edit-menu-item-action-icon-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Action Icon', 'prothom-alo' ); ?>
					<select
						id="edit-menu-item-action-icon-<?php echo esc_attr( $item_id ); ?>"
						class="widefat"
						name="menu_item_action_icon[<?php echo esc_attr( $item_id ); ?>]"
						data-action-icon-select
					>
						<?php foreach ( $icon_choices as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['icon'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>

			<div class="description description-wide" data-action-custom-icon-wrap style="margin: 6px 0; <?php echo 'custom' === $settings['icon'] ? '' : 'display: none;'; ?>">
				<input
					type="hidden"
					name="menu_item_action_custom_icon_id[<?php echo esc_attr( $item_id ); ?>]"
					value="<?php echo esc_attr( $settings['custom_icon_id'] ); ?>"
					data-action-custom-icon-id
				>
				<div style="display: flex; align-items: center; gap: 8px;">
					<span data-action-custom-icon-preview style="display: inline-flex; width: 24px; height: 24px; align-items: center; justify-content: center; border: 1px solid #dcdcde; background: #fff;">
						<?php if ( $preview_url ) : ?>
							<img src="<?php echo esc_url( $preview_url ); ?>" alt="" style="max-width: 22px; max-height: 22px;">
						<?php endif; ?>
					</span>
					<button type="button" class="button button-small" data-action-custom-icon-pick><?php esc_html_e( 'Choose SVG/Image', 'prothom-alo' ); ?></button>
					<button type="button" class="button button-small" data-action-custom-icon-clear><?php esc_html_e( 'Remove', 'prothom-alo' ); ?></button>
				</div>
			</div>

			<p class="description description-wide" style="margin: 8px 0 2px;">
				<label for="edit-menu-item-action-mobile-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Mobile Header Bar Visibility', 'prothom-alo' ); ?>
					<select
						id="edit-menu-item-action-mobile-<?php echo esc_attr( $item_id ); ?>"
						class="widefat"
						name="menu_item_action_mobile[<?php echo esc_attr( $item_id ); ?>]"
					>
						<?php foreach ( $vis_choices as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['mobile_visibility'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
		</div>
		<?php
	}
}
add_action( 'wp_nav_menu_item_custom_fields', 'render_action_menu_item_fields', 10, 2 );

if ( ! function_exists( 'save_action_menu_item_fields' ) ) {
	/**
	 * Persist Header Action menu item metadata when saving Appearance -> Menus.
	 *
	 * @param int $menu_id         Nav menu term ID.
	 * @param int $menu_item_db_id Nav menu item ID.
	 */
	function save_action_menu_item_fields( $menu_id, $menu_item_db_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$icon_choices = get_action_icon_choices();
		if ( isset( $_POST['menu_item_action_icon'][ $menu_item_db_id ] ) ) {
			$icon = sanitize_key( wp_unslash( $_POST['menu_item_action_icon'][ $menu_item_db_id ] ) );
			if ( array_key_exists( $icon, $icon_choices ) && 'auto' !== $icon ) {
				update_post_meta( $menu_item_db_id, '_theme_action_icon', $icon );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_icon' );
			}
		}

		if ( isset( $_POST['menu_item_action_bg'][ $menu_item_db_id ] ) ) {
			$color = normalize_action_hex_color( wp_unslash( $_POST['menu_item_action_bg'][ $menu_item_db_id ] ) );
			if ( $color ) {
				update_post_meta( $menu_item_db_id, '_theme_action_bg_color', $color );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_bg_color' );
			}
		}

		if ( isset( $_POST['menu_item_action_custom_icon_id'][ $menu_item_db_id ] ) ) {
			$custom_id = absint( wp_unslash( $_POST['menu_item_action_custom_icon_id'][ $menu_item_db_id ] ) );
			if ( $custom_id > 0 ) {
				update_post_meta( $menu_item_db_id, '_theme_action_custom_icon_id', $custom_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_custom_icon_id' );
			}
		}

		$vis_choices = get_action_mobile_visibility_choices();
		if ( isset( $_POST['menu_item_action_mobile'][ $menu_item_db_id ] ) ) {
			$mobile_vis = sanitize_key( wp_unslash( $_POST['menu_item_action_mobile'][ $menu_item_db_id ] ) );
			if ( array_key_exists( $mobile_vis, $vis_choices ) && 'auto' !== $mobile_vis ) {
				update_post_meta( $menu_item_db_id, '_theme_action_mobile_visibility', $mobile_vis );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_mobile_visibility' );
			}
		}
	}
}
add_action( 'wp_update_nav_menu_item', 'save_action_menu_item_fields', 10, 2 );

if ( ! function_exists( 'enqueue_menu_admin_assets' ) ) {
	/**
	 * Enqueue native Media Library and vanilla UI script on the Appearance -> Menus screen.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	function enqueue_menu_admin_assets( $hook_suffix ) {
		if ( 'nav-menus.php' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();

		$script_rel  = '/assets/js/menu-item-fields.js';
		$script_path = get_template_directory() . $script_rel;
		$script_ver  = file_exists( $script_path ) ? (string) filemtime( $script_path ) : '1.0.0';

		wp_enqueue_script(
			'theme-menu-item-fields',
			get_template_directory_uri() . $script_rel,
			array(),
			$script_ver,
			true
		);
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_menu_admin_assets' );
