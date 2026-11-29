<?php
/**
 * Video carousel template partial (Variant C) for Collection display blocks and widgets.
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
	: 'variant-c';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'render_collection_video_card' ) ) {
	return;
}

$partitioned = partition_collection_hero_items( $items, $visited_ids );
$stories     = $partitioned['stories'];

if ( empty( $stories ) ) {
	return;
}

$prev_svg = function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'carousel-prev', 'vc-arrow-svg' ) : '';
$next_svg = function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'carousel-next', 'vc-arrow-svg' ) : '';
?>
<section class="theme-widget theme-widget-collection is-variant-c video-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<?php
	if ( '' !== $section_name && function_exists( 'render_collection_video_section_header' ) ) {
		echo render_collection_video_section_header( $section_name, $section_url, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
	<div class="vc-carousel" data-vc-carousel>
		<div class="vc-viewport">
			<div class="vc-track" role="region" aria-label="<?php echo esc_attr( '' !== $section_name ? $section_name : __( 'Video carousel', 'prothom-alo' ) ); ?>">
				<?php
				foreach ( $stories as $story ) {
					echo render_collection_video_card( $story, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
			<button type="button" class="vc-nav-btn vc-nav-prev is-disabled" aria-label="<?php esc_attr_e( 'Previous slide', 'prothom-alo' ); ?>" aria-disabled="true" disabled>
				<?php echo $prev_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<button type="button" class="vc-nav-btn vc-nav-next" aria-label="<?php esc_attr_e( 'Next slide', 'prothom-alo' ); ?>">
				<?php echo $next_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<div class="vc-pagination" aria-label="<?php esc_attr_e( 'Carousel pagination', 'prothom-alo' ); ?>"></div>
	</div>
</section>
