<?php
/**
 * Category archive template matching Prothom Alo across mobile, tablet, and desktop.
 */

get_header();

$queried_term = get_queried_object();
$term_id      = ( $queried_term instanceof WP_Term ) ? (int) $queried_term->term_id : 0;
$taxonomy     = ( $queried_term instanceof WP_Term ) ? (string) $queried_term->taxonomy : 'category';
if ( $queried_term instanceof WP_Term ) {
	$term_name = (string) $queried_term->name;
} else {
	$raw_archive_title = trim( wp_strip_all_tags( get_the_archive_title() ) );
	$term_name         = trim( (string) preg_replace( '/^[^:]+:\s*/u', '', $raw_archive_title ) );
}
$term_url     = ( $queried_term instanceof WP_Term ) ? get_term_link( $queried_term ) : '';
if ( is_wp_error( $term_url ) ) {
	$term_url = '';
}

$subcategories = ( 'category' === $taxonomy && $term_id > 0 && function_exists( 'get_category_archive_subcategories' ) )
	? get_category_archive_subcategories( $term_id )
	: array();

$stories = array();
if ( have_posts() && function_exists( 'format_category_story_item' ) ) {
	while ( have_posts() ) {
		the_post();
		$post_obj = get_post();
		if ( $post_obj instanceof WP_Post ) {
			$stories[] = format_category_story_item( $post_obj );
		}
	}
}

$lead_stories = array_slice( $stories, 0, 5 );
$feed_stories = array_slice( $stories, 5 );

global $wp_query;
$paged          = max( 1, (int) get_query_var( 'paged' ) );
$posts_per_page = ( $wp_query instanceof WP_Query ) ? max( 1, (int) $wp_query->get( 'posts_per_page', 20 ) ) : 20;
$shown_so_far   = ( ( $paged - 1 ) * $posts_per_page ) + count( $stories );
$total_found    = ( $wp_query instanceof WP_Query ) ? (int) $wp_query->found_posts : count( $stories );
$has_more       = $total_found > $shown_so_far;
?>
<main id="primary" class="site-main category-archive-page">
	<div class="cat-page-container">
		<?php
		get_template_part(
			'template-parts/category/header',
			'',
			array(
				'term_name'     => $term_name,
				'term_url'      => $term_url,
				'subcategories' => $subcategories,
			)
		);

		if ( empty( $stories ) ) :
			?>
			<p class="cat-empty-state"><?php esc_html_e( 'এই বিভাগে এখনো কোনো খবর প্রকাশিত হয়নি।', 'prothom-alo' ); ?></p>
			<?php
		else :
			get_template_part(
				'template-parts/category/lead',
				'grid',
				array(
					'stories' => $lead_stories,
				)
			);

			if ( ! empty( $feed_stories ) ) :
				get_template_part(
					'template-parts/category/feed',
					'list',
					array(
						'term_id'   => $term_id,
						'taxonomy'  => $taxonomy,
						'term_name' => $term_name,
						'stories'   => $feed_stories,
						'offset'    => $shown_so_far,
						'has_more'  => $has_more,
					)
				);
			endif;
		endif;
		?>
	</div>
</main>
<?php
get_footer();
