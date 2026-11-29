<?php
/**
 * Article featured image and caption partial (3:2 ratio, full-bleed <876px, 622px centered >=876px).
 *
 * @var array<string, mixed> $args Context prepared by get_story_detail_context().
 */

$image_id       = isset( $args['image_id'] ) ? absint( $args['image_id'] ) : 0;
$caption_text   = isset( $args['caption_text'] ) ? trim( (string) $args['caption_text'] ) : '';
$caption_credit = isset( $args['caption_credit'] ) ? trim( (string) $args['caption_credit'] ) : '';

if ( $image_id <= 0 ) {
	return;
}

$image_html = wp_get_attachment_image(
	$image_id,
	'large',
	false,
	array(
		'class'   => 'story-hero-img',
		'loading' => 'eager',
	)
);

if ( '' === $image_html ) {
	return;
}
?>
<figure class="story-hero-figure">
	<div class="story-hero-media">
		<?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<?php if ( '' !== $caption_text || '' !== $caption_credit ) : ?>
		<figcaption class="story-hero-caption">
			<?php if ( '' !== $caption_text ) : ?>
				<span class="story-caption-text"><?php echo esc_html( $caption_text ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $caption_credit ) : ?>
				<span class="story-caption-credit<?php echo '' === $caption_text ? ' is-standalone' : ''; ?>"><?php echo esc_html( $caption_credit ); ?></span>
			<?php endif; ?>
		</figcaption>
	<?php endif; ?>
</figure>
