<?php
/**
 * Article bottom 4-column related stories grid partial.
 *
 * @var array<string, mixed> $args Bottom grid args ('primary_category', 'posts').
 */

$primary_cat  = isset( $args['primary_category'] ) && is_array( $args['primary_category'] ) ? $args['primary_category'] : null;
$bottom_posts = isset( $args['posts'] ) && is_array( $args['posts'] ) ? $args['posts'] : array();

if ( empty( $bottom_posts ) ) {
	return;
}

$section_title = ( $primary_cat && '' !== $primary_cat['name'] )
	? $primary_cat['name'] . ' থেকে আরও পড়ুন'
	: 'আরও পড়ুন';
?>
<section class="story-bottom-related" aria-label="<?php echo esc_attr( $section_title ); ?>">
	<h2 class="story-bottom-related-heading"><?php echo esc_html( $section_title ); ?></h2>
	<div class="story-bottom-related-grid">
		<?php
		foreach ( $bottom_posts as $rel_post ) :
			if ( ! ( $rel_post instanceof WP_Post ) ) {
				continue;
			}
			$rid       = (int) $rel_post->ID;
			$permalink = (string) get_permalink( $rid );
			$title     = get_the_title( $rid );
			$thumb_id  = get_post_thumbnail_id( $rid );
			$date_bn   = function_exists( 'format_story_bengali_datetime' )
				? format_story_bengali_datetime( (int) get_post_time( 'U', true, $rid ), true )
				: get_the_date( '', $rid );
			$thumb     = $thumb_id > 0
				? wp_get_attachment_image(
					$thumb_id,
					'medium_large',
					false,
					array(
						'class'   => 'story-related-card-img',
						'loading' => 'lazy',
					)
				)
				: '';
			?>
			<article class="story-related-card">
				<?php if ( '' !== $thumb ) : ?>
					<a class="story-related-card-media" href="<?php echo esc_url( $permalink ); ?>" aria-hidden="true" tabindex="-1">
						<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
				<div class="story-related-card-body">
					<h3 class="story-related-card-title">
						<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
					</h3>
					<time class="story-related-card-time" datetime="<?php echo esc_attr( (string) get_the_date( 'c', $rid ) ); ?>">
						<?php echo esc_html( $date_bn ); ?>
					</time>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
