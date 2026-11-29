<?php
/**
 * Dark Video Bento Grid & Mobile Carousel template partial (Variant G) for Collection display blocks and widgets.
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
	: 'variant-g';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'render_collection_video_bento_card' ) ) {
	return;
}

$partitioned = partition_collection_hero_items( $items, $visited_ids );
$stories     = array_slice( $partitioned['stories'], 0, 5 );

if ( empty( $stories ) ) {
	return;
}
?>
<section class="theme-widget theme-widget-collection is-variant-g video-bento-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<div class="vg-inner">
		<?php
		if ( '' !== $section_name && function_exists( 'render_collection_video_bento_header' ) ) {
			echo render_collection_video_bento_header( $section_name, $section_url, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
		<div class="vg-carousel" data-vg-carousel>
			<div class="vg-viewport">
				<div class="vg-track" role="region" aria-label="<?php echo esc_attr( '' !== $section_name ? $section_name : __( 'Video showcase', 'prothom-alo' ) ); ?>">
					<?php
					foreach ( $stories as $index => $story ) {
						echo render_collection_video_bento_card( $story, $index, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
			<div class="vg-pagination" aria-label="<?php esc_attr_e( 'Carousel pagination', 'prothom-alo' ); ?>"></div>
		</div>
	</div>
</section>
