<?php
/**
 * Attachment focus-point metadata, focus-aware server-side cropping, and exact-size image helpers.
 */

if ( ! function_exists( 'register_theme_image_sizes' ) ) {
	/**
	 * Register exact hard-cropped image sizes used by theme header components.
	 */
	function register_theme_image_sizes() {
		add_image_size( 'header-card-sm', 48, 48, true );
		add_image_size( 'header-card-lg', 64, 64, true );
	}
}
add_action( 'after_setup_theme', 'register_theme_image_sizes' );

if ( ! function_exists( 'sanitize_focus_coordinate' ) ) {
	/**
	 * Sanitize a percentage focus coordinate into a float clamped between 0 and 100.
	 *
	 * @param mixed $value Raw coordinate input.
	 * @return float
	 */
	function sanitize_focus_coordinate( $value ) {
		if ( ! is_numeric( $value ) ) {
			return 50.0;
		}

		$num = (float) $value;
		$num = max( 0.0, min( 100.0, $num ) );

		return round( $num, 2 );
	}
}

if ( ! function_exists( 'sanitize_focus_coordinate_meta' ) ) {
	/**
	 * Sanitize a focus coordinate stored as post meta string.
	 *
	 * @param mixed $value Raw meta value.
	 * @return string
	 */
	function sanitize_focus_coordinate_meta( $value ) {
		return number_format( sanitize_focus_coordinate( $value ), 2, '.', '' );
	}
}

if ( ! function_exists( 'register_media_focus_meta' ) ) {
	/**
	 * Register attachment focus-point X/Y coordinates for REST API and Media Library editing.
	 */
	function register_media_focus_meta() {
		$common_args = array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '50.00',
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_focus_coordinate_meta',
			'auth_callback'     => function () {
				return current_user_can( 'upload_files' ) || current_user_can( 'edit_posts' );
			},
		);

		register_post_meta(
			'attachment',
			'_theme_focus_x',
			array_merge(
				$common_args,
				array(
					'description' => __( 'Horizontal image focus point percentage (0-100).', 'prothom-alo' ),
				)
			)
		);

		register_post_meta(
			'attachment',
			'_theme_focus_y',
			array_merge(
				$common_args,
				array(
					'description' => __( 'Vertical image focus point percentage (0-100).', 'prothom-alo' ),
				)
			)
		);
	}
}
add_action( 'init', 'register_media_focus_meta' );

if ( ! function_exists( 'get_attachment_focus_point' ) ) {
	/**
	 * Retrieve normalized focus-point coordinates for an image attachment.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return array{x:float,y:float,is_custom:bool,updated:int,signature:string}
	 */
	function get_attachment_focus_point( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return array(
				'x'         => 50.0,
				'y'         => 50.0,
				'is_custom' => false,
				'updated'   => 0,
				'signature' => '50.00,50.00',
			);
		}

		$raw_x   = get_post_meta( $attachment_id, '_theme_focus_x', true );
		$raw_y   = get_post_meta( $attachment_id, '_theme_focus_y', true );
		$updated = absint( get_post_meta( $attachment_id, '_theme_focus_updated', true ) );

		$x = ( '' !== (string) $raw_x ) ? sanitize_focus_coordinate( $raw_x ) : 50.0;
		$y = ( '' !== (string) $raw_y ) ? sanitize_focus_coordinate( $raw_y ) : 50.0;

		$is_custom = ( abs( $x - 50.0 ) > 0.05 || abs( $y - 50.0 ) > 0.05 );

		return array(
			'x'         => $x,
			'y'         => $y,
			'is_custom' => $is_custom,
			'updated'   => $updated,
			'signature' => sprintf( '%05.2f,%05.2f', $x, $y ),
		);
	}
}

if ( ! function_exists( 'set_active_crop_attachment_id' ) ) {
	/**
	 * Set or clear the attachment ID currently undergoing intermediate size generation.
	 *
	 * @param int $attachment_id Attachment ID (0 to clear).
	 */
	function set_active_crop_attachment_id( $attachment_id ) {
		$GLOBALS['theme_active_crop_attachment_id'] = absint( $attachment_id );
	}
}

if ( ! function_exists( 'get_active_crop_attachment_id' ) ) {
	/**
	 * Retrieve the attachment ID currently undergoing intermediate size generation.
	 *
	 * @return int
	 */
	function get_active_crop_attachment_id() {
		return isset( $GLOBALS['theme_active_crop_attachment_id'] )
			? absint( $GLOBALS['theme_active_crop_attachment_id'] )
			: 0;
	}
}

if ( ! function_exists( 'track_crop_attachment_context' ) ) {
	/**
	 * Record the attachment ID right before WordPress generates intermediate image sub-sizes.
	 *
	 * @param array<string, mixed> $new_sizes     Sizes to generate.
	 * @param array<string, mixed> $image_meta    Attachment metadata.
	 * @param int                  $attachment_id Attachment ID.
	 * @return array<string, mixed>
	 */
	function track_crop_attachment_context( $new_sizes, $image_meta, $attachment_id = 0 ) {
		if ( $attachment_id > 0 ) {
			set_active_crop_attachment_id( (int) $attachment_id );
		}

		return $new_sizes;
	}
}
add_filter( 'intermediate_image_sizes_advanced', 'track_crop_attachment_context', 5, 3 );

if ( ! function_exists( 'clear_crop_attachment_context' ) ) {
	/**
	 * Clear the active attachment crop context once metadata generation finishes.
	 *
	 * @param array<string, mixed> $metadata      Generated attachment metadata.
	 * @param int                  $attachment_id Attachment ID.
	 * @return array<string, mixed>
	 */
	function clear_crop_attachment_context( $metadata, $attachment_id = 0 ) {
		set_active_crop_attachment_id( 0 );

		return $metadata;
	}
}
add_filter( 'wp_generate_attachment_metadata', 'clear_crop_attachment_context', 99, 2 );

if ( ! function_exists( 'compute_focus_crop_box' ) ) {
	/**
	 * Compute the source crop rectangle (s_x, s_y, src_w, src_h) centered on (focus_x, focus_y).
	 *
	 * @param int   $orig_w  Source image width in pixels.
	 * @param int   $orig_h  Source image height in pixels.
	 * @param int   $dest_w  Destination width in pixels.
	 * @param int   $dest_h  Destination height in pixels.
	 * @param float $focus_x Horizontal focus percentage (0-100).
	 * @param float $focus_y Vertical focus percentage (0-100).
	 * @return array{s_x:int,s_y:int,src_w:int,src_h:int}
	 */
	function compute_focus_crop_box( $orig_w, $orig_h, $dest_w, $dest_h, $focus_x = 50.0, $focus_y = 50.0 ) {
		$orig_w = max( 1, (int) $orig_w );
		$orig_h = max( 1, (int) $orig_h );
		$dest_w = max( 1, (int) $dest_w );
		$dest_h = max( 1, (int) $dest_h );

		$target_ratio = $dest_w / $dest_h;
		$orig_ratio   = $orig_w / $orig_h;

		if ( $orig_ratio > $target_ratio ) {
			$src_h = $orig_h;
			$src_w = (int) round( $orig_h * $target_ratio );
		} else {
			$src_w = $orig_w;
			$src_h = (int) round( $orig_w / $target_ratio );
		}

		$src_w = max( 1, min( $orig_w, $src_w ) );
		$src_h = max( 1, min( $orig_h, $src_h ) );

		$fx = max( 0.0, min( 1.0, ( (float) $focus_x ) / 100.0 ) );
		$fy = max( 0.0, min( 1.0, ( (float) $focus_y ) / 100.0 ) );

		$s_x = (int) round( ( $fx * $orig_w ) - ( $src_w / 2.0 ) );
		$s_y = (int) round( ( $fy * $orig_h ) - ( $src_h / 2.0 ) );

		$s_x = max( 0, min( $orig_w - $src_w, $s_x ) );
		$s_y = max( 0, min( $orig_h - $src_h, $s_y ) );

		return array(
			's_x'   => $s_x,
			's_y'   => $s_y,
			'src_w' => $src_w,
			'src_h' => $src_h,
		);
	}
}

if ( ! function_exists( 'calculate_focus_crop_dimensions' ) ) {
	/**
	 * Filter WordPress hard-crop coordinates so every cropped image uses its saved focus point.
	 *
	 * @param array<int, int>|false|null $payload Pre-filtered dimensions payload.
	 * @param int                        $orig_w  Original width.
	 * @param int                        $orig_h  Original height.
	 * @param int                        $dest_w  Destination width.
	 * @param int                        $dest_h  Destination height.
	 * @param bool|array<int, string>    $crop    Crop flag or crop position array.
	 * @return array<int, int>|false|null
	 */
	function calculate_focus_crop_dimensions( $payload, $orig_w, $orig_h, $dest_w, $dest_h, $crop ) {
		if ( null !== $payload || empty( $crop ) ) {
			return $payload;
		}

		$attachment_id = get_active_crop_attachment_id();
		if ( $attachment_id <= 0 ) {
			return null;
		}

		$focus = get_attachment_focus_point( $attachment_id );
		if ( ! $focus['is_custom'] ) {
			return null;
		}

		$orig_w = (int) $orig_w;
		$orig_h = (int) $orig_h;
		$dest_w = (int) $dest_w;
		$dest_h = (int) $dest_h;

		if ( $orig_w <= 0 || $orig_h <= 0 ) {
			return false;
		}

		$aspect_ratio = $orig_w / $orig_h;
		$new_w        = min( $dest_w, $orig_w );
		$new_h        = min( $dest_h, $orig_h );

		if ( ! $new_w ) {
			$new_w = (int) round( $new_h * $aspect_ratio );
		}
		if ( ! $new_h ) {
			$new_h = (int) round( $new_w / $aspect_ratio );
		}

		if ( $new_w >= $orig_w && $new_h >= $orig_h ) {
			return false;
		}

		$box = compute_focus_crop_box( $orig_w, $orig_h, $new_w, $new_h, $focus['x'], $focus['y'] );

		return array(
			0,
			0,
			$box['s_x'],
			$box['s_y'],
			$new_w,
			$new_h,
			$box['src_w'],
			$box['src_h'],
		);
	}
}
add_filter( 'image_resize_dimensions', 'calculate_focus_crop_dimensions', 10, 6 );

if ( ! function_exists( 'get_registered_hard_crop_sizes' ) ) {
	/**
	 * Collect all registered WordPress image sizes that use hard cropping.
	 *
	 * @return array<string, array{width:int,height:int}>
	 */
	function get_registered_hard_crop_sizes() {
		$sizes = array();

		$thumb_w    = absint( get_option( 'thumbnail_size_w', 150 ) );
		$thumb_h    = absint( get_option( 'thumbnail_size_h', 150 ) );
		$thumb_crop = (bool) get_option( 'thumbnail_crop', 1 );
		if ( $thumb_crop && $thumb_w > 0 && $thumb_h > 0 ) {
			$sizes['thumbnail'] = array(
				'width'  => $thumb_w,
				'height' => $thumb_h,
			);
		}

		if ( function_exists( 'wp_get_additional_image_sizes' ) ) {
			foreach ( wp_get_additional_image_sizes() as $name => $data ) {
				$w = isset( $data['width'] ) ? absint( $data['width'] ) : 0;
				$h = isset( $data['height'] ) ? absint( $data['height'] ) : 0;
				if ( ! empty( $data['crop'] ) && $w > 0 && $h > 0 ) {
					$sizes[ (string) $name ] = array(
						'width'  => $w,
						'height' => $h,
					);
				}
			}
		}

		$sizes['header-card-sm'] = array(
			'width'  => 48,
			'height' => 48,
		);
		$sizes['header-card-lg'] = array(
			'width'  => 64,
			'height' => 64,
		);

		return $sizes;
	}
}

if ( ! function_exists( 'is_hard_cropped_image_size' ) ) {
	/**
	 * Check whether a requested WordPress image size name uses server-side hard cropping.
	 *
	 * @param string|array<int, int> $size Requested image size.
	 * @return bool
	 */
	function is_hard_cropped_image_size( $size ) {
		if ( ! is_string( $size ) || '' === $size ) {
			return false;
		}

		if ( 0 === strpos( $size, 'exact-' ) ) {
			return true;
		}

		$hard_sizes = get_registered_hard_crop_sizes();

		return isset( $hard_sizes[ $size ] );
	}
}

if ( ! function_exists( 'generate_focus_cropped_subsize' ) ) {
	/**
	 * Crop an attachment image to exact dimensions around its focus point and write it to disk.
	 *
	 * @param int                  $attachment_id Attachment ID.
	 * @param string               $file_path     Full path to the attachment source image.
	 * @param int                  $dest_w        Exact target width.
	 * @param int                  $dest_h        Exact target height.
	 * @param array<string, mixed> $focus         Focus point array from get_attachment_focus_point().
	 * @return array<string, mixed>|null
	 */
	function generate_focus_cropped_subsize( $attachment_id, $file_path, $dest_w, $dest_h, $focus ) {
		$dest_w = absint( $dest_w );
		$dest_h = absint( $dest_h );
		if ( $dest_w <= 0 || $dest_h <= 0 || ! is_file( $file_path ) ) {
			return null;
		}

		$editor = wp_get_image_editor( $file_path );
		if ( is_wp_error( $editor ) ) {
			return null;
		}

		$orig_size = $editor->get_size();
		$orig_w    = isset( $orig_size['width'] ) ? (int) $orig_size['width'] : 0;
		$orig_h    = isset( $orig_size['height'] ) ? (int) $orig_size['height'] : 0;
		if ( $orig_w <= 0 || $orig_h <= 0 ) {
			return null;
		}

		$fx  = isset( $focus['x'] ) ? (float) $focus['x'] : 50.0;
		$fy  = isset( $focus['y'] ) ? (float) $focus['y'] : 50.0;
		$box = compute_focus_crop_box( $orig_w, $orig_h, $dest_w, $dest_h, $fx, $fy );

		$cropped = $editor->crop( $box['s_x'], $box['s_y'], $box['src_w'], $box['src_h'], $dest_w, $dest_h, false );
		if ( is_wp_error( $cropped ) ) {
			return null;
		}

		$editor->set_quality( 85 );

		$info = pathinfo( $file_path );
		$dir  = isset( $info['dirname'] ) ? $info['dirname'] : dirname( $file_path );
		$name = isset( $info['filename'] ) ? $info['filename'] : 'image-' . $attachment_id;
		$ext  = isset( $info['extension'] ) && '' !== $info['extension'] ? $info['extension'] : 'jpg';

		$has_focus_version = ! empty( $focus['updated'] ) || ! empty( $focus['is_custom'] );
		if ( $has_focus_version ) {
			$tag_x  = (int) round( $fx * 10.0 );
			$tag_y  = (int) round( $fy * 10.0 );
			$suffix = sprintf( 'fp%dx%d-%dx%d', $tag_x, $tag_y, $dest_w, $dest_h );
		} else {
			$suffix = sprintf( '%dx%d', $dest_w, $dest_h );
		}

		$dest_path = trailingslashit( $dir ) . "{$name}-{$suffix}.{$ext}";
		$saved     = $editor->save( $dest_path );
		if ( is_wp_error( $saved ) || empty( $saved['file'] ) ) {
			return null;
		}

		$saved_path = isset( $saved['path'] ) ? $saved['path'] : trailingslashit( $dir ) . $saved['file'];

		return array(
			'file'      => (string) $saved['file'],
			'width'     => isset( $saved['width'] ) ? (int) $saved['width'] : $dest_w,
			'height'    => isset( $saved['height'] ) ? (int) $saved['height'] : $dest_h,
			'mime-type' => isset( $saved['mime-type'] ) ? (string) $saved['mime-type'] : (string) get_post_mime_type( $attachment_id ),
			'filesize'  => isset( $saved['filesize'] ) ? (int) $saved['filesize'] : ( is_file( $saved_path ) ? (int) filesize( $saved_path ) : 0 ),
			'focus_sig' => isset( $focus['signature'] ) ? (string) $focus['signature'] : sprintf( '%05.2f,%05.2f', $fx, $fy ),
		);
	}
}

if ( ! function_exists( 'cleanup_replaced_subsize_file' ) ) {
	/**
	 * Delete an obsolete cropped sub-size file when no remaining metadata entry references it.
	 *
	 * @param string               $dir            Upload directory path.
	 * @param string               $main_basename  Main attachment filename (never deleted).
	 * @param string               $old_file       Previous sub-size filename.
	 * @param array<string, mixed> $remaining_sizes Updated sizes metadata map.
	 */
	function cleanup_replaced_subsize_file( $dir, $main_basename, $old_file, $remaining_sizes ) {
		$old_file = basename( (string) $old_file );
		if ( '' === $old_file || $old_file === $main_basename ) {
			return;
		}

		foreach ( $remaining_sizes as $entry ) {
			if ( is_array( $entry ) && isset( $entry['file'] ) && basename( (string) $entry['file'] ) === $old_file ) {
				return;
			}
		}

		$old_path = trailingslashit( $dir ) . $old_file;
		if ( is_file( $old_path ) ) {
			wp_delete_file( $old_path );
		}
	}
}

if ( ! function_exists( 'regenerate_attachment_cropped_sizes' ) ) {
	/**
	 * Re-crop all hard-cropped intermediate and exact image sizes for an attachment using its focus point.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	function regenerate_attachment_cropped_sizes( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}

		$mime = (string) get_post_mime_type( $attachment_id );
		if ( 'image/svg+xml' === $mime ) {
			return false;
		}

		$file_path = get_attached_file( $attachment_id );
		if ( ! $file_path || ! is_file( $file_path ) ) {
			return false;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( ! isset( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) ) {
			$meta['sizes'] = array();
		}

		$focus         = get_attachment_focus_point( $attachment_id );
		$target_sizes  = get_registered_hard_crop_sizes();
		$dir           = dirname( $file_path );
		$main_basename = basename( $file_path );

		foreach ( $meta['sizes'] as $existing_key => $existing_data ) {
			if ( 0 === strpos( (string) $existing_key, 'exact-' ) && is_array( $existing_data ) ) {
				$ew = isset( $existing_data['width'] ) ? absint( $existing_data['width'] ) : 0;
				$eh = isset( $existing_data['height'] ) ? absint( $existing_data['height'] ) : 0;
				if ( $ew > 0 && $eh > 0 ) {
					$target_sizes[ (string) $existing_key ] = array(
						'width'  => $ew,
						'height' => $eh,
					);
				}
			}
		}

		$old_files = array();
		$updated   = false;

		set_active_crop_attachment_id( $attachment_id );
		try {
			foreach ( $target_sizes as $size_key => $dims ) {
				$previous_file = isset( $meta['sizes'][ $size_key ]['file'] )
					? (string) $meta['sizes'][ $size_key ]['file']
					: '';

				$generated = generate_focus_cropped_subsize(
					$attachment_id,
					$file_path,
					$dims['width'],
					$dims['height'],
					$focus
				);

				if ( is_array( $generated ) ) {
					if ( '' !== $previous_file && $previous_file !== $generated['file'] ) {
						$old_files[] = $previous_file;
					}
					$meta['sizes'][ $size_key ] = $generated;
					$updated                    = true;
				}
			}
		} finally {
			set_active_crop_attachment_id( 0 );
		}

		if ( $updated ) {
			wp_update_attachment_metadata( $attachment_id, $meta );
			foreach ( array_unique( $old_files ) as $old_file ) {
				cleanup_replaced_subsize_file( $dir, $main_basename, $old_file, $meta['sizes'] );
			}
			clean_post_cache( $attachment_id );
		}

		return $updated;
	}
}

if ( ! function_exists( 'save_attachment_focus_point' ) ) {
	/**
	 * Persist focus-point coordinates for an attachment and immediately regenerate its cropped sizes.
	 *
	 * @param int   $attachment_id Attachment ID.
	 * @param mixed $raw_x         Horizontal focus percentage (0-100).
	 * @param mixed $raw_y         Vertical focus percentage (0-100).
	 * @return array{x:float,y:float,is_custom:bool,updated:int,signature:string}
	 */
	function save_attachment_focus_point( $attachment_id, $raw_x, $raw_y ) {
		$attachment_id = absint( $attachment_id );
		$x             = sanitize_focus_coordinate( $raw_x );
		$y             = sanitize_focus_coordinate( $raw_y );

		if ( $attachment_id <= 0 ) {
			return array(
				'x'         => $x,
				'y'         => $y,
				'is_custom' => false,
				'updated'   => 0,
				'signature' => sprintf( '%05.2f,%05.2f', $x, $y ),
			);
		}

		$previous = get_attachment_focus_point( $attachment_id );
		$changed  = ( abs( $previous['x'] - $x ) > 0.009 || abs( $previous['y'] - $y ) > 0.009 );

		update_post_meta( $attachment_id, '_theme_focus_x', number_format( $x, 2, '.', '' ) );
		update_post_meta( $attachment_id, '_theme_focus_y', number_format( $y, 2, '.', '' ) );

		if ( $changed || 0 === $previous['updated'] ) {
			update_post_meta( $attachment_id, '_theme_focus_updated', time() );
			regenerate_attachment_cropped_sizes( $attachment_id );
		}

		return get_attachment_focus_point( $attachment_id );
	}
}

if ( ! function_exists( 'get_exact_cropped_image_data' ) ) {
	/**
	 * Return an exact WxH focus-cropped image URL for an attachment, generating the sub-size on demand if missing.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param int    $width         Target pixel width.
	 * @param int    $height        Target pixel height.
	 * @param string $named_size    Optional registered size key (defaults to 'exact-{W}x{H}').
	 * @return array{url:string,width:int,height:int}|null
	 */
	function get_exact_cropped_image_data( $attachment_id, $width, $height, $named_size = '' ) {
		$attachment_id = absint( $attachment_id );
		$width         = absint( $width );
		$height        = absint( $height );

		if ( $attachment_id <= 0 || $width <= 0 || $height <= 0 ) {
			return null;
		}

		$mime = (string) get_post_mime_type( $attachment_id );
		if ( 'image/svg+xml' === $mime ) {
			$svg_url = wp_get_attachment_image_url( $attachment_id, 'full' );
			return $svg_url
				? array(
					'url'    => (string) $svg_url,
					'width'  => $width,
					'height' => $height,
				)
				: null;
		}

		$file_path = get_attached_file( $attachment_id );
		if ( ! $file_path || ! is_file( $file_path ) ) {
			$fallback = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
			return $fallback
				? array(
					'url'    => (string) $fallback,
					'width'  => $width,
					'height' => $height,
				)
				: null;
		}

		$size_key = '' !== $named_size ? $named_size : sprintf( 'exact-%dx%d', $width, $height );
		$meta     = wp_get_attachment_metadata( $attachment_id );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( ! isset( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) ) {
			$meta['sizes'] = array();
		}

		$focus     = get_attachment_focus_point( $attachment_id );
		$dir       = dirname( $file_path );
		$sub_entry = isset( $meta['sizes'][ $size_key ] ) && is_array( $meta['sizes'][ $size_key ] )
			? $meta['sizes'][ $size_key ]
			: null;

		$needs_regen = true;
		if ( $sub_entry && ! empty( $sub_entry['file'] ) ) {
			$sub_w    = isset( $sub_entry['width'] ) ? (int) $sub_entry['width'] : 0;
			$sub_h    = isset( $sub_entry['height'] ) ? (int) $sub_entry['height'] : 0;
			$sub_path = trailingslashit( $dir ) . basename( (string) $sub_entry['file'] );
			$sig_ok   = ( ! $focus['is_custom'] && 0 === $focus['updated'] )
				|| ( isset( $sub_entry['focus_sig'] ) && (string) $sub_entry['focus_sig'] === $focus['signature'] );

			if ( $sub_w === $width && $sub_h === $height && $sig_ok && is_file( $sub_path ) ) {
				$needs_regen = false;
			}
		}

		if ( $needs_regen ) {
			$previous_file = ( $sub_entry && ! empty( $sub_entry['file'] ) ) ? (string) $sub_entry['file'] : '';
			$generated     = generate_focus_cropped_subsize( $attachment_id, $file_path, $width, $height, $focus );
			if ( is_array( $generated ) ) {
				$meta['sizes'][ $size_key ] = $generated;
				wp_update_attachment_metadata( $attachment_id, $meta );
				if ( '' !== $previous_file && $previous_file !== $generated['file'] ) {
					cleanup_replaced_subsize_file( $dir, basename( $file_path ), $previous_file, $meta['sizes'] );
				}
				$sub_entry = $generated;
			}
		}

		if ( ! $sub_entry || empty( $sub_entry['file'] ) ) {
			$full_url = wp_get_attachment_image_url( $attachment_id, 'full' );
			return $full_url
				? array(
					'url'    => (string) $full_url,
					'width'  => $width,
					'height' => $height,
				)
				: null;
		}

		$full_url = wp_get_attachment_url( $attachment_id );
		if ( ! $full_url ) {
			return null;
		}

		$base_dir_url = trailingslashit( dirname( $full_url ) );

		return array(
			'url'    => $base_dir_url . rawurlencode( basename( (string) $sub_entry['file'] ) ),
			'width'  => $width,
			'height' => $height,
		);
	}
}

if ( ! function_exists( 'render_header_story_responsive_image' ) ) {
	/**
	 * Render a responsive <picture> element loading exact 64x64 on desktop (>= 1248px)
	 * and exact 48x48 on tablet (834px-1247px), cropped around the attachment focus point.
	 *
	 * @param int                  $attachment_id Image attachment ID.
	 * @param array<string, mixed> $attrs         Optional img attributes ('class', 'alt', 'loading').
	 * @return string
	 */
	function render_header_story_responsive_image( $attachment_id, $attrs = array() ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 ) {
			return '';
		}

		$desktop = get_exact_cropped_image_data( $attachment_id, 64, 64, 'header-card-lg' );
		$tablet  = get_exact_cropped_image_data( $attachment_id, 48, 48, 'header-card-sm' );

		if ( ! $desktop && ! $tablet ) {
			return '';
		}

		$desktop_url = $desktop ? $desktop['url'] : $tablet['url'];
		$tablet_url  = $tablet ? $tablet['url'] : $desktop_url;

		$alt = isset( $attrs['alt'] )
			? (string) $attrs['alt']
			: trim( wp_strip_all_tags( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) );

		$img_class = isset( $attrs['class'] ) ? trim( (string) $attrs['class'] ) : 'collection-widget-img';
		$loading   = isset( $attrs['loading'] ) ? trim( (string) $attrs['loading'] ) : 'lazy';

		return '<picture class="collection-widget-picture">'
			. '<source media="(min-width: 1248px)" srcset="' . esc_url( $desktop_url ) . '" width="64" height="64">'
			. '<source media="(min-width: 834px)" srcset="' . esc_url( $tablet_url ) . '" width="48" height="48">'
			. '<img src="' . esc_url( $desktop_url ) . '" width="64" height="64" class="' . esc_attr( $img_class ) . '" alt="' . esc_attr( $alt ) . '" loading="' . esc_attr( $loading ) . '" decoding="async">'
			. '</picture>';
	}
}

if ( ! function_exists( 'apply_focus_point_image_attributes' ) ) {
	/**
	 * Apply CSS object-position matching the saved focus point on uncropped proportional images
	 * rendered inside object-fit: cover frames across the site.
	 *
	 * @param array<string, string>  $attr       HTML attributes for the image tag.
	 * @param WP_Post                $attachment Image attachment post.
	 * @param string|array<int, int> $size       Requested image size.
	 * @return array<string, string>
	 */
	function apply_focus_point_image_attributes( $attr, $attachment, $size ) {
		if ( ! ( $attachment instanceof WP_Post ) ) {
			return $attr;
		}

		if ( is_hard_cropped_image_size( $size ) ) {
			return $attr;
		}

		$focus = get_attachment_focus_point( $attachment->ID );
		if ( ! $focus['is_custom'] ) {
			return $attr;
		}

		$existing_style = isset( $attr['style'] ) ? trim( (string) $attr['style'] ) : '';
		if ( false !== stripos( $existing_style, 'object-position' ) ) {
			return $attr;
		}

		$obj_pos = sprintf( 'object-position: %s%% %s%%;', rtrim( rtrim( number_format( $focus['x'], 2, '.', '' ), '0' ), '.' ), rtrim( rtrim( number_format( $focus['y'], 2, '.', '' ), '0' ), '.' ) );
		if ( '' !== $existing_style ) {
			$existing_style = rtrim( $existing_style, ';' ) . '; ';
		}
		$attr['style'] = $existing_style . $obj_pos;

		return $attr;
	}
}
add_filter( 'wp_get_attachment_image_attributes', 'apply_focus_point_image_attributes', 10, 3 );

if ( ! function_exists( 'add_media_focus_attachment_fields' ) ) {
	/**
	 * Register hidden/fallback focus-point fields on attachment edit forms.
	 *
	 * @param array<string, array<string, mixed>> $form_fields Attachment fields.
	 * @param WP_Post                             $post        Attachment post object.
	 * @return array<string, array<string, mixed>>
	 */
	function add_media_focus_attachment_fields( $form_fields, $post ) {
		if ( ! ( $post instanceof WP_Post ) || ! wp_attachment_is_image( $post->ID ) ) {
			return $form_fields;
		}

		if ( 'image/svg+xml' === get_post_mime_type( $post->ID ) ) {
			return $form_fields;
		}

		$focus    = get_attachment_focus_point( $post->ID );
		$full_url = wp_get_attachment_image_url( $post->ID, 'large' );
		if ( ! $full_url ) {
			$full_url = wp_get_attachment_url( $post->ID );
		}

		$field_x = 'attachments[' . (int) $post->ID . '][theme_focus_x]';
		$field_y = 'attachments[' . (int) $post->ID . '][theme_focus_y]';

		$html = '<div class="theme-focus-compat-inputs" data-attachment-id="' . esc_attr( (string) $post->ID ) . '" data-preview-url="' . esc_url( (string) $full_url ) . '">'
			. '<input type="hidden" class="theme-focus-compat-x" name="' . esc_attr( $field_x ) . '" value="' . esc_attr( number_format( $focus['x'], 2, '.', '' ) ) . '">'
			. '<input type="hidden" class="theme-focus-compat-y" name="' . esc_attr( $field_y ) . '" value="' . esc_attr( number_format( $focus['y'], 2, '.', '' ) ) . '">'
			. '</div>';

		$form_fields['theme_media_focus'] = array(
			'label' => __( 'Focus Point', 'prothom-alo' ),
			'input' => 'html',
			'html'  => $html,
			'helps' => __( 'Click or drag on the image to set the focal point used whenever this image is cropped.', 'prothom-alo' ),
		);

		return $form_fields;
	}
}
add_filter( 'attachment_fields_to_edit', 'add_media_focus_attachment_fields', 15, 2 );

if ( ! function_exists( 'save_media_focus_attachment_fields' ) ) {
	/**
	 * Save focus-point coordinates submitted from Media Library or Classic Attachment Edit forms.
	 *
	 * @param array<string, mixed> $post       Attachment post array.
	 * @param array<string, mixed> $attachment Submitted attachment fields.
	 * @return array<string, mixed>
	 */
	function save_media_focus_attachment_fields( $post, $attachment ) {
		$attachment_id = isset( $post['ID'] ) ? absint( $post['ID'] ) : 0;
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) || ! current_user_can( 'edit_post', $attachment_id ) ) {
			return $post;
		}

		if ( isset( $attachment['theme_focus_x'] ) && isset( $attachment['theme_focus_y'] ) ) {
			save_attachment_focus_point(
				$attachment_id,
				wp_unslash( $attachment['theme_focus_x'] ),
				wp_unslash( $attachment['theme_focus_y'] )
			);
		}

		return $post;
	}
}
add_filter( 'attachment_fields_to_save', 'save_media_focus_attachment_fields', 15, 2 );

if ( ! function_exists( 'expose_media_focus_in_js' ) ) {
	/**
	 * Include focus-point coordinates and preview source in wp_prepare_attachment_for_js() payloads.
	 *
	 * @param array<string, mixed>      $response   Prepared attachment payload.
	 * @param WP_Post                   $attachment Attachment post object.
	 * @param array<string, mixed>|bool $meta       Attachment metadata.
	 * @return array<string, mixed>
	 */
	function expose_media_focus_in_js( $response, $attachment, $meta ) {
		if ( $attachment instanceof WP_Post && wp_attachment_is_image( $attachment->ID ) ) {
			$focus                    = get_attachment_focus_point( $attachment->ID );
			$response['themeFocusX']  = $focus['x'];
			$response['themeFocusY']  = $focus['y'];
			$response['themeIsSvg']   = ( 'image/svg+xml' === get_post_mime_type( $attachment->ID ) );
		}

		return $response;
	}
}
add_filter( 'wp_prepare_attachment_for_js', 'expose_media_focus_in_js', 10, 3 );

if ( ! function_exists( 'handle_ajax_save_media_focus' ) ) {
	/**
	 * AJAX handler saving an attachment's focus point and returning refreshed cropped URLs.
	 */
	function handle_ajax_save_media_focus() {
		check_ajax_referer( 'theme_save_media_focus', 'nonce' );

		$attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid image attachment.', 'prothom-alo' ) ), 400 );
		}

		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$raw_x = isset( $_POST['focus_x'] ) ? wp_unslash( $_POST['focus_x'] ) : 50;
		$raw_y = isset( $_POST['focus_y'] ) ? wp_unslash( $_POST['focus_y'] ) : 50;

		$saved = save_attachment_focus_point( $attachment_id, $raw_x, $raw_y );

		$thumb_src   = wp_get_attachment_image_src( $attachment_id, 'thumbnail' );
		$header_lg   = get_exact_cropped_image_data( $attachment_id, 64, 64, 'header-card-lg' );
		$header_sm   = get_exact_cropped_image_data( $attachment_id, 48, 48, 'header-card-sm' );

		wp_send_json_success(
			array(
				'attachmentId' => $attachment_id,
				'focusX'       => $saved['x'],
				'focusY'       => $saved['y'],
				'isCustom'     => $saved['is_custom'],
				'thumbnailUrl' => is_array( $thumb_src ) && ! empty( $thumb_src[0] ) ? (string) $thumb_src[0] : '',
				'headerLgUrl'  => is_array( $header_lg ) && ! empty( $header_lg['url'] ) ? (string) $header_lg['url'] : '',
				'headerSmUrl'  => is_array( $header_sm ) && ! empty( $header_sm['url'] ) ? (string) $header_sm['url'] : '',
			)
		);
	}
}
add_action( 'wp_ajax_save_theme_media_focus', 'handle_ajax_save_media_focus' );

if ( ! function_exists( 'handle_ajax_get_media_focus' ) ) {
	/**
	 * AJAX handler fetching focus-point coordinates and preview URL for a given attachment ID.
	 */
	function handle_ajax_get_media_focus() {
		check_ajax_referer( 'theme_save_media_focus', 'nonce' );

		$attachment_id = isset( $_GET['attachment_id'] ) ? absint( $_GET['attachment_id'] ) : 0;
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid image attachment.', 'prothom-alo' ) ), 400 );
		}

		if ( ! current_user_can( 'edit_post', $attachment_id ) && ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prothom-alo' ) ), 403 );
		}

		$focus       = get_attachment_focus_point( $attachment_id );
		$preview_url = wp_get_attachment_image_url( $attachment_id, 'large' );
		if ( ! $preview_url ) {
			$preview_url = wp_get_attachment_url( $attachment_id );
		}

		wp_send_json_success(
			array(
				'attachmentId' => $attachment_id,
				'focusX'       => $focus['x'],
				'focusY'       => $focus['y'],
				'isCustom'     => $focus['is_custom'],
				'isSvg'        => ( 'image/svg+xml' === get_post_mime_type( $attachment_id ) ),
				'previewUrl'   => (string) $preview_url,
			)
		);
	}
}
add_action( 'wp_ajax_get_theme_media_focus', 'handle_ajax_get_media_focus' );

if ( ! function_exists( 'enqueue_media_focus_assets' ) ) {
	/**
	 * Enqueue the interactive Focus Point picker script and styles inside WordPress Admin media screens.
	 */
	function enqueue_media_focus_assets() {
		if ( ! is_admin() ) {
			return;
		}

		$css_rel = '/assets/css/media-focus-point.css';
		$css_abs = get_template_directory() . $css_rel;
		if ( file_exists( $css_abs ) && ! wp_style_is( 'theme-media-focus-point', 'enqueued' ) ) {
			wp_enqueue_style(
				'theme-media-focus-point',
				get_template_directory_uri() . $css_rel,
				array(),
				(string) filemtime( $css_abs )
			);
		}

		$js_rel = '/assets/js/media-focus-point.js';
		$js_abs = get_template_directory() . $js_rel;
		if ( file_exists( $js_abs ) && ! wp_script_is( 'theme-media-focus-point', 'enqueued' ) ) {
			$deps = array();
			if ( wp_script_is( 'media-views', 'registered' ) ) {
				$deps[] = 'media-views';
			}
			if ( function_exists( 'get_current_screen' ) ) {
				$screen = get_current_screen();
				if ( $screen instanceof WP_Screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
					foreach ( array( 'wp-hooks', 'wp-element', 'wp-data' ) as $editor_dep ) {
						if ( wp_script_is( $editor_dep, 'registered' ) ) {
							$deps[] = $editor_dep;
						}
					}
				}
			}

			wp_enqueue_script(
				'theme-media-focus-point',
				get_template_directory_uri() . $js_rel,
				$deps,
				(string) filemtime( $js_abs ),
				true
			);

			wp_localize_script(
				'theme-media-focus-point',
				'themeMediaFocusConfig',
				array(
					'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
					'nonce'      => wp_create_nonce( 'theme_save_media_focus' ),
					'label'      => __( 'Focus Point', 'prothom-alo' ),
					'helpText'   => __( 'Click or drag on the image to set the crop focus point.', 'prothom-alo' ),
					'resetLabel' => __( 'Center', 'prothom-alo' ),
					'savingText' => __( 'Saving…', 'prothom-alo' ),
					'savedText'  => __( 'Saved', 'prothom-alo' ),
					'errorText'  => __( 'Save failed', 'prothom-alo' ),
				)
			);
		}
	}
}
add_action( 'wp_enqueue_media', 'enqueue_media_focus_assets' );

if ( ! function_exists( 'enqueue_media_focus_admin_screen_assets' ) ) {
	/**
	 * Ensure Focus Point assets also load on Classic Attachment Edit screens and Block Editor screens.
	 */
	function enqueue_media_focus_admin_screen_assets() {
		if ( ! is_admin() ) {
			return;
		}

		global $pagenow;
		if ( in_array( $pagenow, array( 'post.php', 'post-new.php', 'upload.php' ), true ) ) {
			enqueue_media_focus_assets();
		}
	}
}
add_action( 'admin_enqueue_scripts', 'enqueue_media_focus_admin_screen_assets' );
