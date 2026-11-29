<?php
/**
 * Native comments template for News Details posts cleanly replacing WordPress theme-compat output.
 */

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$comment_total = get_comments_number();
			echo esc_html(
				sprintf(
					/* translators: %s: comment count */
					__( 'মন্তব্য (%s)', 'prothom-alo' ),
					function_exists( 'convert_digits_to_bengali' ) ? convert_digits_to_bengali( $comment_total ) : (string) $comment_total
				)
			);
			?>
		</h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'      => 'ol',
					'short_ping' => true,
				)
			);
			?>
		</ol>

		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php
	if ( comments_open() ) {
		comment_form(
			array(
				'title_reply'          => __( 'আপনার মতামত লিখুন', 'prothom-alo' ),
				'label_submit'         => __( 'মতামত পোস্ট করুন', 'prothom-alo' ),
				'comment_notes_before' => '',
			)
		);
	}
	?>
</div>
