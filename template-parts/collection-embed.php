<?php
/**
 * Reusable template partial for rendering an embedded Collection.
 *
 * @var array $args {
 *     @type WP_Post $collection   Collection post object.
 *     @type bool    $show_image   Whether to render the featured image.
 *     @type bool    $show_excerpt Whether to render the excerpt.
 * }
 */

$collection   = isset( $args['collection'] ) ? $args['collection'] : null;
$show_image   = ! empty( $args['show_image'] );
$show_excerpt = ! empty( $args['show_excerpt'] );

if ( ! $collection instanceof WP_Post ) {
	return;
}
?>
<article class="theme-collection-embed">
	<?php if ( $show_image && has_post_thumbnail( $collection ) ) : ?>
		<div class="theme-collection-embed__media">
			<a href="<?php echo esc_url( get_permalink( $collection ) ); ?>">
				<?php echo get_the_post_thumbnail( $collection, 'medium_large' ); ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="theme-collection-embed__body">
		<h3 class="theme-collection-embed__title">
			<a href="<?php echo esc_url( get_permalink( $collection ) ); ?>">
				<?php echo esc_html( get_the_title( $collection ) ); ?>
			</a>
		</h3>

		<?php if ( $show_excerpt && has_excerpt( $collection ) ) : ?>
			<p class="theme-collection-embed__excerpt">
				<?php echo esc_html( get_the_excerpt( $collection ) ); ?>
			</p>
		<?php endif; ?>
	</div>
</article>
