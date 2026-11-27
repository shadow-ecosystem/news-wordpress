<?php
/**
 * Reusable inline SVG icons for the header and drawer.
 */

if ( ! function_exists( 'get_header_svg_icon' ) ) {
	/**
	 * Return markup for a built-in header or drawer SVG icon.
	 *
	 * @param string $name       Icon key ('search', 'epaper', 'globe', 'user', 'hamburger', 'close', 'chevron').
	 * @param string $class_name Optional CSS class attribute value.
	 * @return string
	 */
	function get_header_svg_icon( $name, $class_name = '' ) {
		$class_attr = '' !== $class_name ? ' class="' . esc_attr( $class_name ) . '"' : '';

		switch ( $name ) {
			case 'search':
				return '<svg' . $class_attr . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" aria-hidden="true">'
					. '<path fill-opacity="0.68" d="M25.2,27.067L17.733,19.6c-0.667,0.533-1.433,0.956-2.3,1.267c-0.867,0.311-1.789,0.467-2.767,0.467c-2.422,0-4.472-0.839-6.15-2.517C4.839,17.139,4,15.089,4,12.667c0-2.422,0.839-4.472,2.517-6.15C8.194,4.839,10.244,4,12.667,4c2.422,0,4.472,0.839,6.15,2.517c1.678,1.678,2.517,3.728,2.517,6.15c0,0.978-0.156,1.9-0.467,2.767c-0.311,0.867-0.733,1.633-1.267,2.3l7.5,7.5c0.244,0.245,0.367,0.545,0.367,0.9c0,0.356-0.133,0.667-0.4,0.933c-0.244,0.244-0.556,0.367-0.933,0.367C25.756,27.433,25.444,27.311,25.2,27.067z M12.667,18.667c1.667,0,3.083-0.583,4.25-1.75c1.167-1.167,1.75-2.583,1.75-4.25c0-1.667-0.583-3.083-1.75-4.25c-1.167-1.167-2.583-1.75-4.25-1.75c-1.667,0-3.083,0.583-4.25,1.75C7.25,9.583,6.667,11,6.667,12.667c0,1.667,0.583,3.083,1.75,4.25C9.583,18.083,11,18.667,12.667,18.667z"></path>'
					. '</svg>';

			case 'epaper':
				return '<svg' . $class_attr . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.68" d="M4.058,20.75c-0.497,0-0.923-0.177-1.277-0.531s-0.531-0.78-0.531-1.277V4.49c0-0.247,0.06-0.396,0.181-0.447c0.121-0.051,0.268,0.011,0.442,0.185l0.802,0.802l1.017-1.027C4.786,3.91,4.885,3.842,4.99,3.798c0.105-0.044,0.217-0.065,0.337-0.065c0.12,0,0.233,0.019,0.341,0.058c0.108,0.039,0.208,0.105,0.3,0.198L7,5.031l1.033-1.042C8.124,3.895,8.223,3.83,8.33,3.791c0.107-0.039,0.221-0.058,0.343-0.058c0.122,0,0.235,0.022,0.339,0.065C9.115,3.842,9.214,3.91,9.308,4.004l1.017,1.027l1.042-1.042c0.094-0.094,0.193-0.16,0.297-0.198c0.105-0.038,0.217-0.058,0.337-0.058c0.12,0,0.231,0.019,0.335,0.058c0.104,0.038,0.203,0.104,0.296,0.198l1.042,1.042l1.017-1.027c0.094-0.094,0.193-0.162,0.297-0.206c0.105-0.044,0.217-0.065,0.337-0.065c0.12,0,0.233,0.019,0.341,0.058c0.108,0.039,0.208,0.105,0.3,0.198L17,5.031l1.033-1.042c0.091-0.093,0.191-0.159,0.297-0.198c0.107-0.039,0.221-0.058,0.343-0.058c0.122,0,0.235,0.022,0.339,0.065c0.104,0.044,0.203,0.112,0.296,0.206l1.017,1.027l0.802-0.802c0.174-0.174,0.322-0.236,0.442-0.185c0.12,0.051,0.181,0.2,0.181,0.447v14.452c0,0.497-0.177,0.923-0.531,1.277s-0.78,0.531-1.277,0.531H4.058z M4.058,19.25h7.192v-6.5h-7.5v6.192c0,0.09,0.029,0.163,0.087,0.221C3.894,19.221,3.968,19.25,4.058,19.25z M12.75,19.25h7.192c0.09,0,0.163-0.029,0.221-0.087c0.058-0.058,0.087-0.131,0.087-0.221V16.75h-7.5V19.25z M12.75,15.25h7.5v-2.5h-7.5V15.25z M3.75,11.25h16.5V7.654H3.75V11.25z"></path>'
					. '</svg>';

			case 'globe':
				return '<svg' . $class_attr . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.68" d="M12,22c-1.367,0-2.658-0.263-3.875-0.788s-2.279-1.242-3.188-2.15s-1.625-1.971-2.15-3.188S2,13.367,2,12c0-1.383,0.263-2.679,0.787-3.887s1.242-2.267,2.15-3.175s1.971-1.625,3.188-2.15S10.633,2,12,2c1.383,0,2.679,0.263,3.887,0.787s2.267,1.242,3.175,2.15s1.625,1.967,2.15,3.175S22,10.617,22,12c0,1.367-0.263,2.658-0.788,3.875s-1.242,2.279-2.15,3.188s-1.967,1.625-3.175,2.15S13.383,22,12,22z M12,19.95c0.433-0.6,0.808-1.225,1.125-1.875C13.442,17.425,13.7,16.733,13.9,16h-3.8c0.2,0.733,0.458,1.425,0.775,2.075C11.192,18.725,11.567,19.35,12,19.95z M9.4,19.55C9.1,19,8.837,18.429,8.613,17.838C8.387,17.246,8.2,16.633,8.05,16H5.1c0.483,0.833,1.088,1.558,1.812,2.175C7.637,18.792,8.467,19.25,9.4,19.55z M14.6,19.55c0.933-0.3,1.762-0.758,2.487-1.375c0.725-0.617,1.329-1.342,1.812-2.175h-2.95c-0.15,0.633-0.337,1.246-0.562,1.837C15.163,18.429,14.9,19,14.6,19.55z M4.25,14h3.4c-0.05-0.333-0.088-0.663-0.113-0.988S7.5,12.35,7.5,12s0.012-0.688,0.037-1.012S7.6,10.333,7.65,10h-3.4c-0.083,0.333-0.146,0.663-0.188,0.988S4,11.65,4,12s0.021,0.688,0.062,1.012S4.167,13.667,4.25,14z M9.65,14h4.7c0.05-0.333,0.087-0.663,0.112-0.988C14.488,12.688,14.5,12.35,14.5,12s-0.012-0.688-0.038-1.012C14.438,10.663,14.4,10.333,14.35,10h-4.7c-0.05,0.333-0.087,0.663-0.112,0.988C9.512,11.313,9.5,11.65,9.5,12s0.012,0.688,0.038,1.012C9.562,13.338,9.6,13.667,9.65,14z M16.35,14h3.4c0.083-0.333,0.146-0.663,0.188-0.988S20,12.35,20,12s-0.021-0.688-0.062-1.012S19.833,10.333,19.75,10h-3.4c0.05,0.333,0.087,0.663,0.112,0.988S16.5,11.65,16.5,12s-0.013,0.688-0.038,1.012S16.4,13.667,16.35,14z M15.95,8h2.95c-0.483-0.833-1.087-1.558-1.812-2.175S15.533,4.75,14.6,4.45c0.3,0.55,0.562,1.121,0.787,1.713C15.613,6.754,15.8,7.367,15.95,8z M10.1,8h3.8c-0.2-0.733-0.458-1.425-0.775-2.075S12.433,4.65,12,4.05c-0.433,0.6-0.808,1.225-1.125,1.875S10.3,7.267,10.1,8z M5.1,8h2.95C8.2,7.367,8.387,6.754,8.613,6.163C8.837,5.571,9.1,5,9.4,4.45c-0.933,0.3-1.762,0.758-2.487,1.375S5.583,7.167,5.1,8z"></path>'
					. '</svg>';

			case 'user':
				return '<svg' . $class_attr . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.68" d="M12,12c0.904,0,1.788-0.264,2.54-0.758c0.752-0.494,1.338-1.197,1.684-2.019 c0.346-0.822,0.437-1.727,0.26-2.6c-0.176-0.873-0.612-1.675-1.251-2.304c-0.639-0.629-1.454-1.058-2.34-1.232 c-0.887-0.174-1.806-0.085-2.641,0.256C9.416,3.683,8.702,4.26,8.199,5C7.697,5.74,7.429,6.61,7.429,7.5 c0,0.591,0.118,1.176,0.348,1.722c0.23,0.546,0.566,1.042,0.991,1.46c0.425,0.418,0.928,0.749,1.483,0.976 C10.805,11.884,11.4,12,12,12z M15.2,13.125h-0.596c-0.816,0.37-1.705,0.562-2.603,0.562c-0.899,0-1.787-0.192-2.604-0.562H8.8 c-1.273,0-2.494,0.498-3.394,1.384C4.506,15.395,4,16.597,4,17.85v1.463c0,0.448,0.181,0.877,0.502,1.193 C4.824,20.822,5.26,21,5.714,21h12.571c0.455,0,0.891-0.178,1.212-0.494C19.819,20.189,20,19.76,20,19.312V17.85 c0-1.253-0.506-2.455-1.406-3.341C17.694,13.623,16.473,13.125,15.2,13.125z"></path>'
					. '</svg>';

			case 'hamburger':
				return '<svg' . $class_attr . ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">'
					. '<path fill-opacity="0.87" d="M4,18c-0.283,0-0.521-0.096-0.713-0.288C3.096,17.521,3,17.283,3,17s0.096-0.521,0.287-0.712 C3.479,16.096,3.717,16,4,16h16c0.283,0,0.521,0.096,0.712,0.288S21,16.717,21,17s-0.096,0.521-0.288,0.712S20.283,18,20,18H4z M4,13c-0.283,0-0.521-0.096-0.713-0.288C3.096,12.521,3,12.283,3,12s0.096-0.521,0.287-0.712C3.479,11.096,3.717,11,4,11h16 c0.283,0,0.521,0.096,0.712,0.288S21,11.717,21,12s-0.096,0.521-0.288,0.712S20.283,13,20,13H4z M4,8 C3.717,8,3.479,7.904,3.287,7.713C3.096,7.521,3,7.283,3,7s0.096-0.521,0.287-0.713C3.479,6.096,3.717,6,4,6h16 c0.283,0,0.521,0.096,0.712,0.287S21,6.717,21,7s-0.096,0.521-0.288,0.713S20.283,8,20,8H4z"></path>'
					. '</svg>';

			case 'close':
				return '<svg' . $class_attr . ' width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path d="M20.0001 22.3337L11.8334 30.5003C11.5279 30.8059 11.139 30.9587 10.6667 30.9587C10.1945 30.9587 9.80564 30.8059 9.50008 30.5003C9.19453 30.1948 9.04175 29.8059 9.04175 29.3337C9.04175 28.8614 9.19453 28.4725 9.50008 28.167L17.6667 20.0003L9.50008 11.8337C9.19453 11.5281 9.04175 11.1392 9.04175 10.667C9.04175 10.1948 9.19453 9.80588 9.50008 9.50033C9.80564 9.19477 10.1945 9.04199 10.6667 9.04199C11.139 9.04199 11.5279 9.19477 11.8334 9.50033L20.0001 17.667L28.1667 9.50033C28.4723 9.19477 28.8612 9.04199 29.3334 9.04199C29.8056 9.04199 30.1945 9.19477 30.5001 9.50033C30.8056 9.80588 30.9584 10.1948 30.9584 10.667C30.9584 11.1392 30.8056 11.5281 30.5001 11.8337L22.3334 20.0003L30.5001 28.167C30.8056 28.4725 30.9584 28.8614 30.9584 29.3337C30.9584 29.8059 30.8056 30.1948 30.5001 30.5003C30.1945 30.8059 29.8056 30.9587 29.3334 30.9587C28.8612 30.9587 28.4723 30.8059 28.1667 30.5003L20.0001 22.3337Z" fill="black" fill-opacity="0.87"></path>'
					. '</svg>';

			case 'chevron':
				return '<svg' . $class_attr . ' viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path d="M17.7637 10.5646L12.5646 15.7637C12.477 15.8512 12.3895 15.9125 12.302 15.9475C12.2144 15.9825 12.1182 16 12.0131 16C11.9081 16 11.8118 15.9825 11.7243 15.9475C11.6368 15.9125 11.5492 15.8512 11.4617 15.7637L6.23632 10.5383C6.07877 10.3807 6 10.1926 6 9.97374C6 9.75492 6.07877 9.56674 6.23632 9.40919C6.39387 9.25164 6.58643 9.17724 6.814 9.186C7.04158 9.19475 7.23414 9.2779 7.39168 9.43545L12.0131 14.0569L16.6608 9.40919C16.8184 9.25164 17.0022 9.17287 17.2123 9.17287C17.4223 9.17287 17.6061 9.25164 17.7637 9.40919C17.9212 9.56674 18 9.7593 18 9.98687C18 10.2144 17.9212 10.407 17.7637 10.5646Z" fill="black"></path>'
					. '</svg>';

			case 'photo-outline':
				return '<svg' . $class_attr . ' viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
					. '<path fill="currentColor" d="M5.556 19c-.428 0-.794-.152-1.099-.457A1.498 1.498 0 0 1 4 17.444V8.111c0-.428.152-.794.457-1.099a1.498 1.498 0 0 1 1.099-.457h2.45l.972-1.05c.142-.168.314-.294.515-.379.201-.084.412-.126.632-.126h3.306c.22 0 .431.042.632.126s.373.211.515.379l.972 1.05H18c.428 0 .794.152 1.099.457.305.305.457.671.457 1.099v9.333c0 .428-.152.794-.457 1.099A1.498 1.498 0 0 1 18 19H5.556zM18 17.444V8.111H5.556v9.333H18z"></path>'
					. '<circle fill="currentColor" cx="11.8" cy="12.8" r="2.5"></circle>'
					. '</svg>';
		}

		return '';
	}
}

if ( ! function_exists( 'is_svg_attachment' ) ) {
	/**
	 * Determine whether a Media Library attachment is an SVG file.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	function is_svg_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return false;
		}

		if ( 'image/svg+xml' === get_post_mime_type( $attachment_id ) ) {
			return true;
		}

		$file = get_attached_file( $attachment_id );
		return is_string( $file ) && 'svg' === strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
	}
}

if ( ! function_exists( 'inject_svg_icon_attributes' ) ) {
	/**
	 * Merge CSS classes and aria-hidden onto a sanitized root <svg> element without duplicate attributes.
	 *
	 * @param string $svg_markup Sanitized SVG markup.
	 * @param string $classes    Space-separated CSS class names.
	 * @return string
	 */
	function inject_svg_icon_attributes( $svg_markup, $classes ) {
		$classes = trim( preg_replace( '/\s+/', ' ', (string) $classes ) );

		if ( class_exists( 'DOMDocument' ) ) {
			$prev_errors = libxml_use_internal_errors( true );
			$dom         = new DOMDocument();
			$loaded      = $dom->loadXML( $svg_markup, LIBXML_NONET | LIBXML_NOENT );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev_errors );

			if ( $loaded && $dom->documentElement && 'svg' === strtolower( $dom->documentElement->nodeName ) ) {
				$root     = $dom->documentElement;
				$existing = trim( (string) $root->getAttribute( 'class' ) );
				$merged   = implode( ' ', array_unique( array_filter( preg_split( '/\s+/', trim( $existing . ' ' . $classes ) ) ) ) );

				if ( '' !== $merged ) {
					$root->setAttribute( 'class', $merged );
				}
				$root->setAttribute( 'aria-hidden', 'true' );
				return $dom->saveXML( $root );
			}
		}

		$cleaned = preg_replace( '/(<svg\b[^>]*?)\s+aria-hidden\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '$1', $svg_markup, 1 );
		if ( preg_match( '/<svg\b[^>]*\bclass\s*=\s*(["\'])(.*?)\1/i', $cleaned ) ) {
			$cleaned = preg_replace(
				'/(<svg\b[^>]*\bclass\s*=\s*(["\']))(.*?)(\2)/i',
				'$1$3 ' . esc_attr( $classes ) . '$4',
				$cleaned,
				1
			);
			return preg_replace( '/<svg\b/i', '<svg aria-hidden="true"', $cleaned, 1 );
		}

		return preg_replace( '/<svg\b/i', '<svg aria-hidden="true" class="' . esc_attr( $classes ) . '"', $cleaned, 1 );
	}
}

if ( ! function_exists( 'render_uploaded_action_icon' ) ) {
	/**
	 * Render a user-uploaded SVG attachment icon (or legacy raster fallback).
	 *
	 * @param int    $attachment_id Attachment ID from Media Library.
	 * @param string $svg_class     Additional CSS class(es) to merge onto the <svg> element.
	 * @return string
	 */
	function render_uploaded_action_icon( $attachment_id, $svg_class = '' ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}

		if ( is_svg_attachment( $attachment_id ) && function_exists( 'clean_svg_markup' ) ) {
			$file = get_attached_file( $attachment_id );
			if ( $file && is_readable( $file ) ) {
				$raw       = file_get_contents( $file );
				$sanitized = clean_svg_markup( $raw );
				if ( is_string( $sanitized ) && false !== stripos( $sanitized, '<svg' ) ) {
					$classes = trim( 'header-action-custom-svg ' . $svg_class );
					return inject_svg_icon_attributes( $sanitized, $classes );
				}
			}
		}

		$src = wp_get_attachment_image_url( $attachment_id, 'full' );
		if ( ! $src ) {
			return '';
		}

		$img_classes = trim( 'header-action-custom-img ' . $svg_class );
		return '<img class="' . esc_attr( $img_classes ) . '" src="' . esc_url( $src ) . '" alt="" aria-hidden="true" width="24" height="24">';
	}
}
