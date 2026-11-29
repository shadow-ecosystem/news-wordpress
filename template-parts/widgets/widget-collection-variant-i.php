<?php
/**
 * Tabbed Top-5 Ranked List template partial (Variant I) matching Prothom Alo's পঠিত / আলোচিত / সুখবর block.
 *
 * Expects $args prepared by render_collection_widget_markup().
 */

$collection_id   = isset( $args['collection_id'] ) ? absint( $args['collection_id'] ) : 0;
$items           = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : array();
$visited_ids     = isset( $args['visited_ids'] ) && is_array( $args['visited_ids'] ) ? $args['visited_ids'] : array();
$col_title       = isset( $args['title'] ) ? trim( (string) $args['title'] ) : '';
$section_name    = isset( $args['section_name'] ) ? trim( (string) $args['section_name'] ) : '';
$open_in_new_tab = ! empty( $args['open_in_new_tab'] );
$variant         = function_exists( 'sanitize_collection_widget_variant' )
	? sanitize_collection_widget_variant( isset( $args['variant'] ) ? (string) $args['variant'] : '' )
	: 'variant-i';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'resolve_collection_tabbed_panels' ) || ! function_exists( 'render_collection_ranked_tabs_section' ) ) {
	return;
}

$tabs = resolve_collection_tabbed_panels( $collection_id, $items, $visited_ids, $section_name, $col_title );
if ( empty( $tabs ) ) {
	return;
}

echo render_collection_ranked_tabs_section( $tabs, $collection_id, $variant, $link_target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
