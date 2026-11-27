<?php
/**
 * Custom color, SVG icon, and visibility controls for Header Actions and Mobile Header Actions in Appearance -> Menus.
 */

if ( ! function_exists( 'get_action_visibility_choices' ) ) {
	/**
	 * Return allowed viewport visibility options for Header Action items.
	 *
	 * @return array<string, string>
	 */
	function get_action_visibility_choices() {
		return array(
			'desktop' => __( 'Desktop', 'prothom-alo' ),
			'mobile'  => __( 'Mobile', 'prothom-alo' ),
			'both'    => __( 'Both', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'get_action_menu_location_ids' ) ) {
	/**
	 * Resolve assigned nav menu IDs for Header Actions and Mobile Header Actions locations.
	 *
	 * @return array{header_actions:int,mobile_actions:int}
	 */
	function get_action_menu_location_ids() {
		$locations = get_nav_menu_locations();
		if ( isset( $_POST['menu-locations'] ) && is_array( $_POST['menu-locations'] ) ) {
			$posted = wp_unslash( $_POST['menu-locations'] );
			if ( isset( $posted['header-actions'] ) ) {
				$locations['header-actions'] = absint( $posted['header-actions'] );
			}
			if ( isset( $posted['mobile-header-actions'] ) ) {
				$locations['mobile-header-actions'] = absint( $posted['mobile-header-actions'] );
			}
		}

		return array(
			'header_actions' => isset( $locations['header-actions'] ) ? absint( $locations['header-actions'] ) : 0,
			'mobile_actions' => isset( $locations['mobile-header-actions'] ) ? absint( $locations['mobile-header-actions'] ) : 0,
		);
	}
}

if ( ! function_exists( 'get_menu_action_location_for_item' ) ) {
	/**
	 * Determine whether a menu item belongs to Header Actions or Mobile Header Actions in Appearance -> Menus.
	 *
	 * @param int $item_id Menu item ID.
	 * @return string 'header-actions', 'mobile-header-actions', or empty string.
	 */
	function get_menu_action_location_for_item( $item_id ) {
		$menu_id = 0;
		if ( isset( $_REQUEST['menu'] ) ) {
			$menu_id = absint( wp_unslash( $_REQUEST['menu'] ) );
		}
		if ( ! $menu_id && ! empty( $GLOBALS['nav_menu_selected_id'] ) ) {
			$menu_id = absint( $GLOBALS['nav_menu_selected_id'] );
		}
		if ( ! $menu_id && $item_id > 0 ) {
			$term_ids = wp_get_object_terms( absint( $item_id ), 'nav_menu', array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $term_ids ) && ! empty( $term_ids ) ) {
				$menu_id = absint( $term_ids[0] );
			}
		}

		if ( $menu_id <= 0 ) {
			return '';
		}

		$location_ids = get_action_menu_location_ids();
		if ( $menu_id === $location_ids['header_actions'] ) {
			return 'header-actions';
		}
		if ( $menu_id === $location_ids['mobile_actions'] ) {
			return 'mobile-header-actions';
		}

		return '';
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
	 * @return array{bg_color:string,text_color:string,icon:string,custom_icon_id:int,visibility:string}
	 */
	function get_menu_item_action_settings( $item_id ) {
		$item_id       = absint( $item_id );
		$allowed_icons = array( 'auto', 'none', 'search', 'epaper', 'globe', 'user', 'custom' );

		$raw_bg = (string) get_post_meta( $item_id, '_theme_menu_bg_color', true );
		if ( '' === $raw_bg ) {
			$raw_bg = (string) get_post_meta( $item_id, '_theme_action_bg_color', true );
		}

		$bg_color   = normalize_action_hex_color( $raw_bg );
		$text_color = normalize_action_hex_color( (string) get_post_meta( $item_id, '_theme_menu_text_color', true ) );
		$icon       = (string) get_post_meta( $item_id, '_theme_action_icon', true );
		$custom_id  = absint( get_post_meta( $item_id, '_theme_action_custom_icon_id', true ) );
		$raw_vis    = (string) get_post_meta( $item_id, '_theme_action_mobile_visibility', true );

		$legacy_map = array(
			'show' => 'both',
			'hide' => 'desktop',
		);
		if ( isset( $legacy_map[ $raw_vis ] ) ) {
			$visibility = $legacy_map[ $raw_vis ];
		} elseif ( in_array( $raw_vis, array( 'desktop', 'mobile', 'both' ), true ) ) {
			$visibility = $raw_vis;
		} else {
			$visibility = '';
		}

		return array(
			'bg_color'       => $bg_color ? $bg_color : '',
			'text_color'     => $text_color ? $text_color : '',
			'icon'           => in_array( $icon, $allowed_icons, true ) ? $icon : 'auto',
			'custom_icon_id' => $custom_id,
			'visibility'     => $visibility,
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
	 */
	function render_menu_color_picker_row( $item_id, $field_key, $input_name, $label, $value, $picker_empty = '#ffffff' ) {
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
				<button type="button" class="button button-small" data-color-clear><?php esc_html_e( 'Clear', 'prothom-alo' ); ?></button>
			</span>
		</p>
		<?php
	}
}

if ( ! function_exists( 'render_action_menu_item_fields' ) ) {
	/**
	 * Output color, SVG icon, and visibility controls exclusively for Header Actions & Mobile Header Actions menus.
	 *
	 * @param int     $item_id Menu item ID.
	 * @param WP_Post $item    Menu item post object.
	 */
	function render_action_menu_item_fields( $item_id, $item ) {
		$action_location = get_menu_action_location_for_item( $item_id );
		if ( '' === $action_location ) {
			return;
		}

		$settings    = get_menu_item_action_settings( $item_id );
		$vis_choices = get_action_visibility_choices();
		$custom_id   = $settings['custom_icon_id'];
		$svg_preview = $custom_id && function_exists( 'render_uploaded_action_icon' )
			? render_uploaded_action_icon( $custom_id )
			: '';
		$has_svg     = ( '' !== $svg_preview );

		$effective_vis = $settings['visibility'];
		if ( '' === $effective_vis ) {
			$raw_classes   = isset( $item->classes ) && is_array( $item->classes ) ? $item->classes : array();
			$detected_role = function_exists( 'detect_action_icon_from_item' ) && isset( $item->title )
				? detect_action_icon_from_item( (string) $item->title, isset( $item->url ) ? (string) $item->url : '', $raw_classes )
				: 'none';
			$is_globe_item = ( 'globe' === $settings['icon'] ) || ( 'auto' === $settings['icon'] && 'globe' === $detected_role );
			$effective_vis = $is_globe_item ? 'both' : 'desktop';
		}
		?>
		<div class="theme-action-fields description description-wide" style="margin: 10px 0; padding: 10px; border: 1px solid #dcdcde; background: #f9f9f9;">
			<strong style="display: block; margin-bottom: 6px;">
				<?php
				echo ( 'mobile-header-actions' === $action_location )
					? esc_html__( 'Mobile Header Action Settings', 'prothom-alo' )
					: esc_html__( 'Header Action Settings', 'prothom-alo' );
				?>
			</strong>

			<?php
			render_menu_color_picker_row(
				$item_id,
				'menu-bg',
				'menu_item_bg_color',
				__( 'Background Color', 'prothom-alo' ),
				$settings['bg_color'],
				'#ffffff'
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

			<div class="description description-wide" data-action-custom-icon-wrap style="margin: 10px 0 6px; padding-top: 8px; border-top: 1px solid #dcdcde;">
				<label style="display: block; margin-bottom: 4px;">
					<?php esc_html_e( 'SVG Icon (upload or choose .svg)', 'prothom-alo' ); ?>
				</label>
				<input
					type="hidden"
					name="menu_item_action_custom_icon_id[<?php echo esc_attr( $item_id ); ?>]"
					value="<?php echo esc_attr( $custom_id ); ?>"
					data-action-custom-icon-id
				>
				<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
					<span data-action-custom-icon-preview style="display: inline-flex; width: 28px; height: 28px; align-items: center; justify-content: center; border: 1px solid #dcdcde; background: #fff; border-radius: 2px; overflow: hidden;">
						<?php if ( $has_svg ) : ?>
							<?php echo $svg_preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					</span>
					<button
						type="button"
						class="button button-small"
						data-action-custom-icon-pick
						data-label-empty="<?php esc_attr_e( 'Upload SVG', 'prothom-alo' ); ?>"
						data-label-set="<?php esc_attr_e( 'Change SVG', 'prothom-alo' ); ?>"
					><?php echo $has_svg ? esc_html__( 'Change SVG', 'prothom-alo' ) : esc_html__( 'Upload SVG', 'prothom-alo' ); ?></button>
					<button
						type="button"
						class="button button-small"
						data-action-custom-icon-clear
						style="<?php echo $has_svg ? '' : 'display: none;'; ?>"
					><?php esc_html_e( 'Remove', 'prothom-alo' ); ?></button>
				</div>
				<p class="description" data-action-custom-icon-error style="display: none; color: #d63638; margin: 4px 0 0;"></p>
			</div>

			<?php if ( 'header-actions' === $action_location ) : ?>
				<p class="description description-wide" style="margin: 8px 0 2px;">
					<label for="edit-menu-item-action-mobile-<?php echo esc_attr( $item_id ); ?>">
						<?php esc_html_e( 'Visibility', 'prothom-alo' ); ?>
						<select
							id="edit-menu-item-action-mobile-<?php echo esc_attr( $item_id ); ?>"
							class="widefat"
							name="menu_item_action_mobile[<?php echo esc_attr( $item_id ); ?>]"
						>
							<?php foreach ( $vis_choices as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $effective_vis, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
			<?php endif; ?>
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

		$menu_id      = absint( $menu_id );
		$location_ids = get_action_menu_location_ids();
		$is_header    = ( $menu_id > 0 && $menu_id === $location_ids['header_actions'] );
		$is_mobile    = ( $menu_id > 0 && $menu_id === $location_ids['mobile_actions'] );
		if ( ! $is_header && ! $is_mobile ) {
			return;
		}

		if ( isset( $_POST['menu_item_bg_color'][ $menu_item_db_id ] ) ) {
			save_menu_color_meta( $menu_item_db_id, 'menu_item_bg_color', '_theme_menu_bg_color' );
			delete_post_meta( $menu_item_db_id, '_theme_action_bg_color' );
		}

		save_menu_color_meta( $menu_item_db_id, 'menu_item_text_color', '_theme_menu_text_color' );

		if ( isset( $_POST['menu_item_action_custom_icon_id'][ $menu_item_db_id ] ) ) {
			$custom_id = absint( wp_unslash( $_POST['menu_item_action_custom_icon_id'][ $menu_item_db_id ] ) );
			$is_valid  = $custom_id > 0 && ( ! function_exists( 'is_svg_attachment' ) || is_svg_attachment( $custom_id ) );
			if ( $is_valid ) {
				update_post_meta( $menu_item_db_id, '_theme_action_custom_icon_id', $custom_id );
			} else {
				delete_post_meta( $menu_item_db_id, '_theme_action_custom_icon_id' );
			}
		}

		if ( $is_header && isset( $_POST['menu_item_action_mobile'][ $menu_item_db_id ] ) ) {
			$vis_choices = get_action_visibility_choices();
			$visibility  = sanitize_key( wp_unslash( $_POST['menu_item_action_mobile'][ $menu_item_db_id ] ) );
			if ( array_key_exists( $visibility, $vis_choices ) ) {
				update_post_meta( $menu_item_db_id, '_theme_action_mobile_visibility', $visibility );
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

		wp_register_style( 'theme-menu-item-fields', false, array(), '1.0.0' );
		wp_enqueue_style( 'theme-menu-item-fields' );
		wp_add_inline_style(
			'theme-menu-item-fields',
			'[data-action-custom-icon-preview] svg, [data-action-custom-icon-preview] img { width: 22px; height: 22px; max-width: 22px; max-height: 22px; display: block; object-fit: contain; }'
		);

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
