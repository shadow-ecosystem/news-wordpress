<?php
/**
 * Sports section template partial (Variant H) matching Prothom Alo's খেলা block.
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
	: 'variant-h';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'render_collection_sports_layout_grid' ) ) {
	return;
}

$mobile_part  = partition_collection_hero_items( $items, $visited_ids, 'mobile' );
$tablet_part  = partition_collection_hero_items( $items, $visited_ids, 'tablet' );
$desktop_part = partition_collection_hero_items( $items, $visited_ids, 'desktop' );

$has_mobile  = ! empty( $mobile_part['stories'] ) || ! empty( $mobile_part['widgets'] );
$has_tablet  = ! empty( $tablet_part['stories'] ) || ! empty( $tablet_part['widgets'] );
$has_desktop = ! empty( $desktop_part['stories'] ) || ! empty( $desktop_part['widgets'] );

if ( ! $has_mobile && ! $has_tablet && ! $has_desktop ) {
	return;
}

$device_signature = static function ( $part ) {
	$ids = array();
	foreach ( $part['stories'] as $story ) {
		$ids[] = isset( $story['post_id'] ) ? (int) $story['post_id'] : 0;
	}
	return wp_json_encode( array( $ids, $part['widgets'] ) );
};

$same_across_devices = ( $device_signature( $mobile_part ) === $device_signature( $tablet_part ) )
	&& ( $device_signature( $tablet_part ) === $device_signature( $desktop_part ) );
?>
<section class="theme-widget theme-widget-collection is-variant-h sports-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<?php
	if ( '' !== $section_name && function_exists( 'render_collection_sports_section_header' ) ) {
		echo render_collection_sports_section_header( $section_name, $section_url, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	if ( $same_across_devices ) {
		echo render_collection_sports_layout_grid( $desktop_part, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo render_collection_sports_layout_grid( $mobile_part, $link_target, 'is-device-mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo render_collection_sports_layout_grid( $tablet_part, $link_target, 'is-device-tablet' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo render_collection_sports_layout_grid( $desktop_part, $link_target, 'is-device-desktop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</section>
