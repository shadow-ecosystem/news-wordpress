<?php
/**
 * Custom post template registrations without standalone PHP template files.
 */

if ( ! function_exists( 'get_virtual_post_templates' ) ) {
	/**
	 * Return virtual template options available when creating or editing standard posts.
	 *
	 * @return array<string, string> Map of template slug => display label.
	 */
	function get_virtual_post_templates() {
		return array(
			'video' => __( 'Video', 'prothom-alo' ),
			'photo' => __( 'Photo', 'prothom-alo' ),
		);
	}
}

if ( ! function_exists( 'register_virtual_post_templates' ) ) {
	/**
	 * Register Video and Photo templates in the WordPress post Template switcher.
	 *
	 * @param array<string, string> $post_templates Existing templates for the post type.
	 * @param WP_Theme              $theme          Active theme object.
	 * @param WP_Post|null          $post           Current post object, if available.
	 * @param string                $post_type      Post type slug.
	 * @return array<string, string>
	 */
	function register_virtual_post_templates( $post_templates, $theme, $post, $post_type ) {
		if ( 'post' !== $post_type ) {
			return $post_templates;
		}

		return array_merge( $post_templates, get_virtual_post_templates() );
	}
}
add_filter( 'theme_post_templates', 'register_virtual_post_templates', 10, 4 );

if ( ! function_exists( 'resolve_virtual_post_template' ) ) {
	/**
	 * Fall back cleanly to standard singular/index hierarchy when a virtual post template is selected.
	 *
	 * @param string $template Resolved template file path.
	 * @return string
	 */
	function resolve_virtual_post_template( $template ) {
		$selected_template = get_page_template_slug();
		$virtual_templates = get_virtual_post_templates();

		if ( $selected_template && isset( $virtual_templates[ $selected_template ] ) ) {
			$matched = locate_template( $selected_template );
			if ( '' !== $matched ) {
				return $matched;
			}

			$fallback = locate_template( array( 'single.php', 'singular.php', 'index.php' ) );
			if ( '' !== $fallback ) {
				return $fallback;
			}
		}

		return $template;
	}
}
add_filter( 'single_template', 'resolve_virtual_post_template' );

if ( ! function_exists( 'get_post_template_badge_meta' ) ) {
	/**
	 * Return icon and label metadata when a post uses a media virtual template ('photo' or 'video').
	 *
	 * @param int $post_id Post ID.
	 * @return array{template: string, icon: string, label: string}|null
	 */
	function get_post_template_badge_meta( $post_id ) {
		$post_template = get_page_template_slug( $post_id );
		$badges        = array(
			'photo' => array(
				'template' => 'photo',
				'icon'     => 'photo-outline',
				'label'    => 'ছবি',
			),
			'video' => array(
				'template' => 'video',
				'icon'     => 'video-outline',
				'label'    => 'ভিডিও',
			),
		);

		if ( '' === $post_template || ! isset( $badges[ $post_template ] ) ) {
			return null;
		}

		return $badges[ $post_template ];
	}
}
