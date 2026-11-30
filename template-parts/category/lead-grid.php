<?php
/**
 * Category top 5 featured stories lead grid partial (1 dark overlay hero + up to 4 cards + optional right rail).
 *
 * Expects $args:
 * - 'stories' (array<int, array<string, mixed>>)
 */

$stories = isset( $args['stories'] ) && is_array( $args['stories'] ) ? $args['stories'] : array();
if ( empty( $stories ) ) {
	return;
}

$hero_story = $stories[0];
$grid_cards = array_slice( $stories, 1, 4 );
$has_rail   = is_active_sidebar( 'category-lead-sidebar' );
$wrap_class = 'cat-top-section' . ( $has_rail ? ' has-rail' : ' has-no-rail' );
?>
<section class="<?php echo esc_attr( $wrap_class ); ?>" aria-label="<?php esc_attr_e( 'Featured stories', 'prothom-alo' ); ?>">
	<div class="cat-lead-grid">
		<?php
		if ( function_exists( 'render_category_hero_overlay_card' ) ) {
			echo render_category_hero_overlay_card( $hero_story ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		if ( function_exists( 'render_category_grid_card' ) ) {
			foreach ( $grid_cards as $idx => $card_story ) {
				$slot_class = 'is-slot-' . ( $idx + 2 );
				echo render_category_grid_card( $card_story, $slot_class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
		?>
	</div>

	<?php if ( $has_rail ) : ?>
		<aside class="cat-lead-rail" aria-label="<?php esc_attr_e( 'Category sidebar', 'prothom-alo' ); ?>">
			<?php dynamic_sidebar( 'category-lead-sidebar' ); ?>
		</aside>
	<?php endif; ?>
</section>
