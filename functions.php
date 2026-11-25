<?php
/**
 * Theme functions and definitions.
 */

if ( ! function_exists( 'theme_setup' ) ) {
	/**
	 * Set up theme defaults and register WordPress features.
	 */
	function theme_setup() {
		add_theme_support( 'title-tag' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 55,
				'width'       => 230,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
	}
}
add_action( 'after_setup_theme', 'theme_setup' );

if ( ! function_exists( 'theme_allow_svg_upload' ) ) {
	/**
	 * Allow SVG uploads for authorized theme editors.
	 *
	 * @param array $mimes Allowed MIME types.
	 * @return array
	 */
	function theme_allow_svg_upload( $mimes ) {
		if ( current_user_can( 'edit_theme_options' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
}
add_filter( 'upload_mimes', 'theme_allow_svg_upload' );

if ( ! function_exists( 'theme_fix_svg_filetype' ) ) {
	/**
	 * Ensure WordPress recognizes valid SVG files regardless of finfo detection.
	 *
	 * @param array       $data     File data array.
	 * @param string      $file     Full path to the file.
	 * @param string      $filename The name of the file.
	 * @param array|null  $mimes    Allowed MIME types.
	 * @return array
	 */
	function theme_fix_svg_filetype( $data, $file, $filename, $mimes ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return $data;
		}

		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( 'svg' !== $ext ) {
			return $data;
		}

		$content = is_readable( $file ) ? file_get_contents( $file, false, null, 0, 2048 ) : '';
		if ( false !== $content && false !== stripos( $content, '<svg' ) ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}

		return $data;
	}
}
add_filter( 'wp_check_filetype_and_ext', 'theme_fix_svg_filetype', 10, 4 );

if ( ! function_exists( 'theme_sanitize_svg_upload' ) ) {
	/**
	 * Sanitize uploaded SVG files by stripping scripts and unsafe attributes.
	 *
	 * @param array $file Uploaded file array from wp_handle_upload_prefilter.
	 * @return array
	 */
	function theme_sanitize_svg_upload( $file ) {
		$ext = isset( $file['name'] ) ? strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) : '';
		if ( 'svg' !== $ext ) {
			return $file;
		}

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			$file['error'] = __( 'You do not have permission to upload SVG files.', 'prothom-alo' );
			return $file;
		}

		if ( empty( $file['tmp_name'] ) || ! is_readable( $file['tmp_name'] ) ) {
			return $file;
		}

		$raw = file_get_contents( $file['tmp_name'] );
		if ( false === $raw || false === stripos( $raw, '<svg' ) ) {
			$file['error'] = __( 'Invalid SVG file.', 'prothom-alo' );
			return $file;
		}

		$sanitized = theme_clean_svg_markup( $raw );
		if ( false === $sanitized || false === stripos( $sanitized, '<svg' ) ) {
			$file['error'] = __( 'Could not sanitize SVG file.', 'prothom-alo' );
			return $file;
		}

		file_put_contents( $file['tmp_name'], $sanitized );
		return $file;
	}
}
add_filter( 'wp_handle_upload_prefilter', 'theme_sanitize_svg_upload' );

if ( ! function_exists( 'theme_clean_svg_markup' ) ) {
	/**
	 * Strip potentially unsafe tags and attributes from SVG markup.
	 *
	 * @param string $markup Raw SVG content.
	 * @return string|false
	 */
	function theme_clean_svg_markup( $markup ) {
		if ( class_exists( 'DOMDocument' ) ) {
			$prev_errors = libxml_use_internal_errors( true );
			$dom         = new DOMDocument();
			$loaded      = $dom->loadXML( $markup, LIBXML_NONET | LIBXML_NOENT );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev_errors );

			if ( $loaded && $dom->documentElement ) {
				$blocked_tags = array( 'script', 'foreignObject', 'iframe', 'object', 'embed' );
				foreach ( $blocked_tags as $tag ) {
					$nodes = $dom->getElementsByTagName( $tag );
					for ( $i = $nodes->length - 1; $i >= 0; $i-- ) {
						$node = $nodes->item( $i );
						if ( $node && $node->parentNode ) {
							$node->parentNode->removeChild( $node );
						}
					}
				}

				$all_elements = $dom->getElementsByTagName( '*' );
				for ( $i = 0; $i < $all_elements->length; $i++ ) {
					$el = $all_elements->item( $i );
					if ( ! $el || ! $el->hasAttributes() ) {
						continue;
					}
					$to_remove = array();
					foreach ( $el->attributes as $attr ) {
						$name = strtolower( $attr->nodeName );
						$val  = trim( $attr->nodeValue );
						if ( 0 === strpos( $name, 'on' ) || preg_match( '/^\s*(javascript|data\s*:\s*text\/html):/i', $val ) ) {
							$to_remove[] = $attr->nodeName;
						}
					}
					foreach ( $to_remove as $attr_name ) {
						$el->removeAttribute( $attr_name );
					}
				}

				return $dom->saveXML( $dom->documentElement );
			}
		}

		// Regex fallback when DOMDocument is unavailable or XML header is non-standard.
		$cleaned = preg_replace( '#<(script|foreignObject|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $markup );
		$cleaned = preg_replace( '#\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $cleaned );
		$cleaned = preg_replace( '#\b(?:href|xlink:href)\s*=\s*(["\'])\s*javascript:.*?\1#i', '', $cleaned );
		return $cleaned;
	}
}

if ( ! function_exists( 'theme_svg_attachment_metadata' ) ) {
	/**
	 * Populate width and height metadata for uploaded SVG attachments.
	 *
	 * @param array $metadata      Attachment metadata.
	 * @param int   $attachment_id Attachment post ID.
	 * @return array
	 */
	function theme_svg_attachment_metadata( $metadata, $attachment_id ) {
		if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
			return $metadata;
		}

		$file = get_attached_file( $attachment_id );
		if ( ! $file || ! is_readable( $file ) ) {
			return $metadata;
		}

		$dimensions = theme_parse_svg_dimensions( file_get_contents( $file ) );
		$upload_dir = wp_upload_dir();
		$rel_file   = isset( $upload_dir['basedir'] ) ? ltrim( str_replace( $upload_dir['basedir'], '', $file ), '/\\' ) : basename( $file );

		$metadata['width']  = $dimensions['width'];
		$metadata['height'] = $dimensions['height'];
		$metadata['file']   = $rel_file;

		return $metadata;
	}
}
add_filter( 'wp_generate_attachment_metadata', 'theme_svg_attachment_metadata', 10, 2 );

if ( ! function_exists( 'theme_parse_svg_dimensions' ) ) {
	/**
	 * Extract numeric width and height from SVG attributes or viewBox.
	 *
	 * @param string|false $svg Raw SVG markup.
	 * @return array{width:int,height:int}
	 */
	function theme_parse_svg_dimensions( $svg ) {
		$width  = 230;
		$height = 55;

		if ( ! is_string( $svg ) || '' === $svg ) {
			return array(
				'width'  => $width,
				'height' => $height,
			);
		}

		if ( preg_match( '/<svg[^>]*\bwidth=["\']?(\d+(?:\.\d+)?)/i', $svg, $w_match ) &&
			preg_match( '/<svg[^>]*\bheight=["\']?(\d+(?:\.\d+)?)/i', $svg, $h_match ) ) {
			$w = (int) round( (float) $w_match[1] );
			$h = (int) round( (float) $h_match[1] );
			if ( $w > 0 && $h > 0 ) {
				return array(
					'width'  => $w,
					'height' => $h,
				);
			}
		}

		if ( preg_match( '/<svg[^>]*\bviewBox=["\']\s*[\d.\-]+\s+[\d.\-]+\s+([\d.]+)\s+([\d.]+)/i', $svg, $vb_match ) ) {
			$w = (int) round( (float) $vb_match[1] );
			$h = (int) round( (float) $vb_match[2] );
			if ( $w > 0 && $h > 0 ) {
				return array(
					'width'  => $w,
					'height' => $h,
				);
			}
		}

		return array(
			'width'  => $width,
			'height' => $height,
		);
	}
}

if ( ! function_exists( 'theme_svg_admin_styles' ) ) {
	/**
	 * Ensure SVG thumbnails display cleanly in WordPress Media Library and Customizer.
	 */
	function theme_svg_admin_styles() {
		echo '<style>
			.attachment-266x266,
			.thumbnail img[src$=".svg"],
			.media-icon img[src$=".svg"],
			.custom-logo-link img[src$=".svg"] {
				width: 100%;
				height: auto;
			}
		</style>';
	}
}
add_action( 'admin_head', 'theme_svg_admin_styles' );
