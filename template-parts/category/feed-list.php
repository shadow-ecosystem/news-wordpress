<?php
/**
 * Category "আরও" centered feed list partial with AJAX Load More pill button.
 *
 * Expects $args:
 * - 'term_id'   (int)
 * - 'taxonomy'  (string)
 * - 'term_name' (string)
 * - 'stories'   (array<int, array<string, mixed>>)
 * - 'offset'    (int)
 * - 'has_more'  (bool)
 */

$term_id   = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
$taxonomy  = isset( $args['taxonomy'] ) ? sanitize_key( (string) $args['taxonomy'] ) : 'category';
$term_name = isset( $args['term_name'] ) ? trim( (string) $args['term_name'] ) : '';
$stories   = isset( $args['stories'] ) && is_array( $args['stories'] ) ? $args['stories'] : array();
$offset    = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;
$has_more  = ! empty( $args['has_more'] );

if ( empty( $stories ) ) {
	return;
}

$section_title = '' !== $term_name
	? sprintf( 'আরও - %s', $term_name )
	: __( 'আরও', 'prothom-alo' );
$has_feed_rail = is_active_sidebar( 'category-feed-sidebar' );
$feed_classes  = 'cat-feed-layout' . ( $has_feed_rail ? ' has-feed-rail' : '' );
?>
<section class="cat-feed-section" aria-label="<?php echo esc_attr( $section_title ); ?>">
	<h2 class="cat-feed-heading-wrap">
		<span class="cat-feed-heading-bar">
			<span class="cat-feed-heading-text"><?php echo esc_html( $section_title ); ?></span>
		</span>
	</h2>

	<div class="<?php echo esc_attr( $feed_classes ); ?>">
		<div class="cat-feed-spacer" aria-hidden="true"></div>

		<div class="cat-feed-column">
			<div class="cat-feed-list" data-cat-feed-list>
				<?php
				if ( function_exists( 'render_category_feed_card' ) ) {
					foreach ( $stories as $story ) {
						echo render_category_feed_card( $story ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				}
				?>
			</div>

			<?php if ( $has_more && $term_id > 0 ) : ?>
				<div class="cat-load-more-wrap" data-cat-load-wrap>
					<button
						type="button"
						class="cat-load-more-btn"
						data-cat-load-more
						data-term-id="<?php echo esc_attr( (string) $term_id ); ?>"
						data-taxonomy="<?php echo esc_attr( $taxonomy ); ?>"
						data-offset="<?php echo esc_attr( (string) $offset ); ?>"
					>
						<span class="cat-load-more-label" data-cat-load-label><?php esc_html_e( 'আরও', 'prothom-alo' ); ?></span>
					</button>
				</div>
			<?php elseif ( $has_more || get_query_var( 'paged' ) > 1 ) : ?>
				<nav class="cat-archive-pagination" aria-label="<?php esc_attr_e( 'Archive pagination', 'prothom-alo' ); ?>">
					<?php
					the_posts_pagination(
						array(
							'mid_size'  => 1,
							'prev_text' => __( 'পূর্ববর্তী', 'prothom-alo' ),
							'next_text' => __( 'পরবর্তী', 'prothom-alo' ),
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>

		<?php if ( $has_feed_rail ) : ?>
			<aside class="cat-feed-rail" aria-label="<?php esc_attr_e( 'Category feed sidebar', 'prothom-alo' ); ?>">
				<div class="cat-feed-rail-sticky">
					<?php dynamic_sidebar( 'category-feed-sidebar' ); ?>
				</div>
			</aside>
		<?php endif; ?>
	</div>
</section>
