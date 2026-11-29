<?php
/**
 * Article right sidebar partial: Category/Latest related story cards and optional widget slots.
 *
 * @var array<string, mixed> $args Compact sidebar args ('primary_category', 'posts').
 */

$primary_cat   = isset( $args['primary_category'] ) && is_array( $args['primary_category'] ) ? $args['primary_category'] : null;
$sidebar_posts = isset( $args['posts'] ) && is_array( $args['posts'] ) ? $args['posts'] : array();
$has_top_slot  = is_active_sidebar( 'single-story-right-top' );
$has_sticky    = is_active_sidebar( 'single-story-right-sticky' );

if ( ! $has_top_slot && ! $has_sticky && empty( $sidebar_posts ) ) {
	return;
}

$heading_text = ( $primary_cat && '' !== $primary_cat['name'] )
	? $primary_cat['name'] . ' নিয়ে আরও পড়ুন'
	: 'আরও পড়ুন';

$top_cards    = array_slice( $sidebar_posts, 0, 2 );
$bottom_cards = array_slice( $sidebar_posts, 2, 2 );

$render_sidebar_card = static function ( $story_post ) {
	if ( ! ( $story_post instanceof WP_Post ) ) {
		return;
	}
	$sid       = (int) $story_post->ID;
	$permalink = (string) get_permalink( $sid );
	$title     = get_the_title( $sid );
	$thumb_id  = get_post_thumbnail_id( $sid );
	$date_bn   = function_exists( 'format_story_bengali_datetime' )
		? format_story_bengali_datetime( (int) get_post_time( 'U', true, $sid ), true )
		: get_the_date( '', $sid );
	$thumb     = $thumb_id > 0
		? wp_get_attachment_image(
			$thumb_id,
			'medium',
			false,
			array(
				'class'   => 'story-side-card-img',
				'loading' => 'lazy',
			)
		)
		: '';
	?>
	<article class="story-side-card">
		<h3 class="story-side-card-title">
			<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>
		<div class="story-side-card-row<?php echo '' === $thumb ? ' is-no-thumb' : ''; ?>">
			<time class="story-side-card-time" datetime="<?php echo esc_attr( (string) get_the_date( 'c', $sid ) ); ?>">
				<?php echo esc_html( $date_bn ); ?>
			</time>
			<?php if ( '' !== $thumb ) : ?>
				<a class="story-side-card-thumb" href="<?php echo esc_url( $permalink ); ?>" aria-hidden="true" tabindex="-1">
					<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
	</article>
	<?php
};
?>
<aside class="story-right-sidebar" aria-label="<?php esc_attr_e( 'Related stories sidebar', 'prothom-alo' ); ?>">
	<?php if ( $has_top_slot ) : ?>
		<div class="story-sidebar-widget-top">
			<?php dynamic_sidebar( 'single-story-right-top' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $sidebar_posts ) ) : ?>
		<div class="story-sidebar-related">
			<h2 class="story-sidebar-heading">
				<span><?php echo esc_html( $heading_text ); ?></span>
			</h2>

			<div class="story-sidebar-cards-group">
				<?php
				foreach ( $top_cards as $card_post ) {
					$render_sidebar_card( $card_post );
				}
				?>
			</div>

			<?php if ( ! empty( $bottom_cards ) ) : ?>
				<div class="story-sidebar-cards-group is-lower">
					<?php
					foreach ( $bottom_cards as $card_post ) {
						$render_sidebar_card( $card_post );
					}
					?>
				</div>
			<?php endif; ?>

			<?php if ( $has_sticky ) : ?>
				<div class="story-sidebar-sticky-slot">
					<div class="story-sidebar-sticky-inner">
						<?php dynamic_sidebar( 'single-story-right-sticky' ); ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</aside>
