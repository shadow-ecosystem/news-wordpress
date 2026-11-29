<?php
/**
 * World section template partial (Variant D) for Collection display blocks and widgets.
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
	: 'variant-d';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'render_collection_world_card' ) ) {
	return;
}

$partitioned = partition_collection_hero_items( $items, $visited_ids );
$stories     = array_slice( $partitioned['stories'], 0, 5 );

if ( empty( $stories ) ) {
	return;
}

$lead_story   = $stories[0];
$grid_stories = array_slice( $stories, 1 );
?>
<section class="theme-widget theme-widget-collection is-variant-d world-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<?php
	if ( '' !== $section_name && function_exists( 'render_collection_world_section_header' ) ) {
		echo render_collection_world_section_header( $section_name, $section_url, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
	<div class="vd-layout">
		<div class="vd-lead-col">
			<?php echo render_collection_world_card( $lead_story, 'lead', $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php if ( ! empty( $grid_stories ) ) : ?>
			<div class="vd-grid">
				<?php
				foreach ( $grid_stories as $story ) {
					echo render_collection_world_card( $story, 'grid', $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
