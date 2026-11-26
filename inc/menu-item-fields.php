<?php
/**
 * Custom color and Header Action controls for any WordPress menu item in Appearance -> Menus.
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
	 * Retrieve sanitized color and Header Action meta settings for any menu item.
	 *
	 * @param int $item_id Navigation menu item ID.
	 * @return array{bg_color:string,text_color:string,icon:string,custom_icon_id:int,mobile_visibility:string}
	 */
	function get_menu_item_action_settings( $item_id ) {
		$item_id      = absint( $item_id );
		$icon_choices = get_action_icon_choices();
		$vis_choices  = get_action_mobile_visibility_choices();

		$raw_bg = (string) get_post_meta( $item_id, '_theme_menu_bg_color', true );
		if ( '' === $raw_bg ) {
			$raw_bg = (string) get_post_meta( $item_id, '_theme_action_bg_color', true );
		}

		$bg_color   = normalize_action_hex_color( $raw_bg );
		$text_color = normalize_action_hex_color( (string) get_post_meta( $item_id, '_theme_menu_text_color', true ) );
		$icon       = (string) get_post_meta( $item_id, '_theme_action_icon', true );
		$custom_id  = absint( get_post_meta( $item_id, '_theme_action_custom_icon_id', true ) );
		$mobile_vis = (string) get_post_meta( $item_id, '_theme_action_mobile_visibility', true );

		return array(
			'bg_color'          => $bg_color ? $bg_color : '',
			'text_color'        => $text_color ? $text_color : '',
			'icon'              => array_key_exists( $icon, $icon_choices ) ? $icon : 'auto',
			'custom_icon_id'    => $custom_id,
			'mobile_visibility' => array_key_exists( $mobile_vis, $vis_choices ) ? $mobile_vis : 'auto',
		);
	}
}

if ( ! function_exists( 'render_menu_color_picker_row' ) ) {
	/**
	 * Render a reusable color picker + hex field row for menu item editing.
	 *
	 * @param int    $item_id      Menu item ID.
	 * @param string $field_key    Unique field slug ('bg' or 'text').
	 * @param string $input_name   POST array base name.
	 * @param string $label        Field label.
	 * @param string $value        Current normalized hex color or empty.
	 * @param string $picker_empty Default swatch hex when cleared.
	 * @param string $preset_hex   Optional quick-preset hex color.
	 * @param string $preset_label Optional quick-preset button text.
	 */
	function render_menu_color_picker_row( $item_id, $field_key, $input_name, $label, $value, $picker_empty = '#ffffff', $preset_hex = '', $preset_label = '' ) {
		$input_id     = 'edit-menu-item-' . $field_key . '-' . $item_id;
		$picker_color = $value ? $value : $picker_empty;
		?>
		<p class="description description-wide" data-menu-color-row style="margin: 6px 0;">
			<label for="<?php echo esc_attr( $input_id ); ?>">
				<?php echo esc_html( $label ); ?>
			</label>
			<span style="display: flex; align-items: center; gap: 6px; margin-top: 4px; flex-wrap: wrap;">
				<input
					type="color"
					value="<?php echo esc_attr( $picker_color ); ?>"
					data-color-picker
					data-color-empty="<?php echo esc_attr( $picker_empty ); ?>"
					aria-label="<?php echo esc_attr( $label ); ?>"
				>
				<input
					type="text"
					id="<?php echo esc_attr( $input_id ); ?>"
					class="code"
					style="width: 96px;"
					name="<?php echo esc_attr( $input_name ); ?>[<?php echo esc_attr( $item_id ); ?>]"
					value="<?php echo esc_attr( $value ); ?>"
					placeholder="<?php esc_attr_e( 'Default', 'prothom-alo' ); ?>"
					data-color-hex
				>
				<?php if ( $preset_hex && $preset_label ) : ?>
					<button type="button" class="button button-small" data-color-preset="<?php echo esc_attr( $preset_hex ); ?>"><?php echo esc_html( $preset_label ); ?></button>
				<?php endif; ?>
				<button type="button" class="button button-small" data-color-clear><?php esc_html_e( 'Clear', 'prothom-alo' ); ?></button>
			</span>
		</p>
		<?php
	}
}

if ( ! function_exists( 'render_action_menu_item_fields' ) ) {
	/**
	 * Output menu item color customization and Header Action controls in Appearance -> Menus.
	 *
	 * @param int     $item_id Menu item ID.
	 * @param WP_Post $item    Menu item post object.
	 */
	function render_action_menu_item_fields( $item_id, $item ) {
		$settings     = get_menu_item_action_settings( $item_id );
		$icon_choices = get_action_icon_choices();
		$vis_choices  = get_action_mobile_visibility_choices();
		$preview_url  = $settings['custom_icon_id'] ? wp_get_attachment_image_url( $settings['custom_icon_id'], 'thumbnail' ) : '';
		?>
		<div class="theme-action-fields description description-wide" style="margin: 10px 0; padding: 10px; border: 1px solid #dcdcde; background: #f9f9f9;">
			<strong style="display: block; margin-bottom: 6px;"><?php esc_html_e( 'Menu Item Colors & Actions', 'prothom-alo' ); ?></strong>

			<?php
			render_menu_color_picker_row(
				$item_id,
				'menu-bg',
				'menu_item_bg_color',
				__( 'Background Color (works in any menu)', 'prothom-alo' ),
				$settings['bg_color'],
				'#ffffff',
				'#fbe9e7',
				__( 'Eng Tint', 'prothom-alo' )
			);

			render_menu_color_picker_row(
				$item_id,
				'menu-text',
				'menu_item_text_color',
				__( 'Text / Icon Color (optional)', 'prothom-alo' ),
				$settings['text_color'],
				'#121212'
			);
			?>

			<p class="description description-wide" style="margin: 10px 0 6px; padding-top: 8px; border-top: 1px solid #dcdcde;">
				<label for="edit-menu-item-action-icon-<?php echo esc_attr( $item_id ); ?>">
					<?php esc_html_e( 'Header Action Icon (used in Header Actions menu)', 'prothom-alo' ); ?>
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
					<?php esc_html_e( 'Mobile Header Bar Visibility (used in Header Actions menu)', 'prothom-alo' ); ?>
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

if ( ! function_exists( 'save_menu_color_meta' ) ) {
	/**
	 * Persist or remove a single menu item hex color meta key.
	 *
	 * @param int    $item_id    Menu item ID.
	 * @param string $post_field POST field array name.
	 * @param string $meta_key   Post meta key to write.
	 */
	function save_menu_color_meta( $item_id, $post_field, $meta_key ) {
		if ( ! isset( $_POST[ $post_field ][ $item_id ] ) ) {
			return;
		}

		$color = normalize_action_hex_color( wp_unslash( $_POST[ $post_field ][ $item_id ] ) );
		if ( $color ) {
			update_post_meta( $item_id, $meta_key, $color );
		} else {
			delete_post_meta( $item_id, $meta_key );
		}
	}
}

if ( ! function_exists( 'save_action_menu_item_fields' ) ) {
	/**
	 * Persist color and Header Action metadata when saving Appearance -> Menus.
	 *
	 * @param int $menu_id         Nav menu term ID.
	 * @param int $menu_item_db_id Nav menu item ID.
	 */
	function save_action_menu_item_fields( $menu_id, $menu_item_db_id ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		if ( isset( $_POST['menu_item_bg_color'][ $menu_item_db_id ] ) ) {
			save_menu_color_meta( $menu_item_db_id, 'menu_item_bg_color', '_theme_menu_bg_color' );
			delete_post_meta( $menu_item_db_id, '_theme_action_bg_color' );
		}

		save_menu_color_meta( $menu_item_db_id, 'menu_item_text_color', '_theme_menu_text_color' );

		$icon_choices = get_action_icon_choices();
		if ( isset( $_POST['menu_item_action_icon'][ $menu_item_db_id ] ) ) {
			$icon = sanitize_key( wp_unslash( $_POST['menu_item_action_icon'][ $menu_item_db_id ] ) );
			if ( array_key_exists( $icon, $icon_choices ) && 'auto' !== $icon ) {
				update_post_meta( $menu_item_db_id, '_theme_action_icon', $icon );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_icon' );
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
