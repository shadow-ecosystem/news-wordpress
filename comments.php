<?php
/**
 * Custom WordPress comments template matching Prothom Alo's article comment styling.
 */

if ( post_password_required() ) {
	return;
}
?>
<div class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$comment_count = (int) get_comments_number();
			echo esc_html(
				sprintf(
					/* translators: %s: comment count */
					_n( 'মন্তব্য (%s)', 'মন্তব্য (%s)', $comment_count, 'prothom-alo' ),
					function_exists( 'convert_digits_to_bengali' ) ? convert_digits_to_bengali( $comment_count ) : number_format_i18n( $comment_count )
				)
			);
			?>
		</h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
				)
			);
			?>
		</ol>

		<?php
		the_comments_navigation(
			array(
				'prev_text' => __( 'পুরোনো মন্তব্য', 'prothom-alo' ),
				'next_text' => __( 'নতুন মন্তব্য', 'prothom-alo' ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments"><?php esc_html_e( 'মন্তব্য গ্রহণ বন্ধ রয়েছে।', 'prothom-alo' ); ?></p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'         => __( 'আপনার ভাবনা শেয়ার করুন', 'prothom-alo' ),
			'label_submit'        => __( 'পোস্ট', 'prothom-alo' ),
			'comment_notes_after' => '',
		)
	);
	?>
</div>
