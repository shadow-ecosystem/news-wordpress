<?php
/**
 * Custom fields for Media Library image attachments (Source credit metadata).
 */

if ( ! function_exists( 'register_media_source_meta' ) ) {
	/**
	 * Register image source metadata on attachment posts for REST and media queries.
	 */
	function register_media_source_meta() {
		register_post_meta(
			'attachment',
			'_theme_media_source',
			array(
				'type'              => 'string',
				'description'       => __( 'Photographer, agency, or source attribution for an image.', 'prothom-alo' ),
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
add_action( 'init', 'register_media_source_meta' );

if ( ! function_exists( 'add_media_source_attachment_field' ) ) {
	/**
	 * Add a Source text field to image attachments inside Media Library modals and edit screens.
	 *
	 * @param array<string, array<string, mixed>> $form_fields Existing attachment form fields.
	 * @param WP_Post                             $post        Attachment post object.
	 * @return array<string, array<string, mixed>>
	 */
	function add_media_source_attachment_field( $form_fields, $post ) {
		if ( ! ( $post instanceof WP_Post ) || ! wp_attachment_is_image( $post->ID ) ) {
			return $form_fields;
		}

		$source_value = (string) get_post_meta( $post->ID, '_theme_media_source', true );

		$form_fields['theme_media_source'] = array(
			'label' => __( 'Source', 'prothom-alo' ),
			'input' => 'text',
			'value' => $source_value,
			'helps' => __( 'Image photographer, agency, or credit (e.g. ছবি: আসাদুল্লাহ).', 'prothom-alo' ),
		);

		return $form_fields;
	}
}
add_filter( 'attachment_fields_to_edit', 'add_media_source_attachment_field', 10, 2 );

if ( ! function_exists( 'save_media_source_attachment_field' ) ) {
	/**
	 * Sanitize and store the Source field when saving an image in the Media Library selector or edit screen.
	 *
	 * @param array<string, mixed> $post       Attachment post array passed by WordPress.
	 * @param array<string, mixed> $attachment Submitted attachment custom fields.
	 * @return array<string, mixed>
	 */
	function save_media_source_attachment_field( $post, $attachment ) {
		$attachment_id = isset( $post['ID'] ) ? absint( $post['ID'] ) : 0;
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) || ! current_user_can( 'edit_post', $attachment_id ) ) {
			return $post;
		}

		if ( isset( $attachment['theme_media_source'] ) ) {
			$source_value = trim( sanitize_text_field( wp_unslash( (string) $attachment['theme_media_source'] ) ) );
			if ( '' !== $source_value ) {
				update_post_meta( $attachment_id, '_theme_media_source', $source_value );
			} else {
				delete_post_meta( $attachment_id, '_theme_media_source' );
			}
		}

		return $post;
	}
}
add_filter( 'attachment_fields_to_save', 'save_media_source_attachment_field', 10, 2 );

if ( ! function_exists( 'expose_media_source_in_js' ) ) {
	/**
	 * Include the attachment Source credit in wp_prepare_attachment_for_js() payloads.
	 *
	 * @param array<string, mixed>      $response   Prepared attachment payload.
	 * @param WP_Post                   $attachment Attachment post object.
	 * @param array<string, mixed>|bool $meta       Attachment metadata.
	 * @return array<string, mixed>
	 */
	function expose_media_source_in_js( $response, $attachment, $meta ) {
		if ( $attachment instanceof WP_Post && wp_attachment_is_image( $attachment->ID ) ) {
			$response['themeMediaSource'] = (string) get_post_meta( $attachment->ID, '_theme_media_source', true );
		}

		return $response;
	}
}
add_filter( 'wp_prepare_attachment_for_js', 'expose_media_source_in_js', 10, 3 );
