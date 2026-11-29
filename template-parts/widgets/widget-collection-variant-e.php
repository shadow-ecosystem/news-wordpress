<?php
/**
 * Entertainment section template partial (Variant E) for Collection display blocks and widgets.
 *
 * Expects $args prepared by render_collection_widget_markup().
 */

$collection_id   = isset( $args['collection_id'] ) ? absint( $args['collection_id'] ) : 0;
$items           = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : array();
$visited_ids     = isset( $args['visited_ids'] ) && is_array( $args['visited_ids'] ) ? $args['visited_ids'] : array();
$section_name    = isset( $args['section_name'] ) ? trim( (string) $args['section_name'] ) : '';
$section_url     = isset( $args['section_url'] ) ? trim( (string) $args['section_url'] ) : '';
$open_in_new_tab = ! empty( $args['open_in_new_tab'] );
$variant         = function_exists( 'sanitize_collection_widget_variant' )
	? sanitize_collection_widget_variant( isset( $args['variant'] ) ? (string) $args['variant'] : '' )
	: 'variant-e';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'split_collection_entertainment_slots' ) || ! function_exists( 'render_collection_entertainment_card' ) ) {
	return;
}

$partitioned = partition_collection_hero_items( $items, $visited_ids );
$stories     = array_slice( $partitioned['stories'], 0, 7 );

if ( empty( $stories ) ) {
	return;
}

$slots        = split_collection_entertainment_slots( $stories );
$left_stories = $slots['left'];
$center_story = $slots['center'];
$right_stories = $slots['right'];
?>
<section class="theme-widget theme-widget-collection is-variant-e entertainment-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<?php
	if ( '' !== $section_name && function_exists( 'render_collection_entertainment_header' ) ) {
		echo render_collection_entertainment_header( $section_name, $section_url, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
	<div class="ve-grid">
		<?php if ( ! empty( $left_stories ) ) : ?>
			<div class="ve-col ve-left-col">
				<?php
				foreach ( $left_stories as $story ) {
					echo render_collection_entertainment_card( $story, 'side', $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php if ( is_array( $center_story ) ) : ?>
			<div class="ve-col ve-center-col">
				<?php echo render_collection_entertainment_card( $center_story, 'center', $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $right_stories ) ) : ?>
			<div class="ve-col ve-right-col">
				<?php
				foreach ( $right_stories as $story ) {
					echo render_collection_entertainment_card( $story, 'side', $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
