<?php
/**
 * Default single-post news details template matching Prothom Alo's article layout.
 */

get_header();

while ( have_posts() ) :
	the_post();
	$story_ctx      = function_exists( 'get_story_detail_context' ) ? get_story_detail_context( get_the_ID() ) : array();
	$primary_cat_id = ! empty( $story_ctx['primary_category']['id'] ) ? (int) $story_ctx['primary_category']['id'] : 0;
	$related_posts  = function_exists( 'get_story_related_posts' ) ? get_story_related_posts( get_the_ID(), $primary_cat_id, 8 ) : array();
	$sidebar_posts  = array_slice( $related_posts, 0, 4 );
	$bottom_posts   = count( $related_posts ) > 4 ? array_slice( $related_posts, 4, 4 ) : $related_posts;
	?>
	<main id="primary" class="story-page-shell" data-story-root data-post-id="<?php echo esc_attr( (string) get_the_ID() ); ?>">
		<div class="story-main-grid">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'story-main-column' ); ?>>
				<?php
				get_template_part( 'template-parts/single/story-header', null, $story_ctx );
				get_template_part( 'template-parts/single/story-hero', null, $story_ctx );
				?>

				<div class="story-body-wrap">
					<div class="entry-content story-body-content" data-story-body>
						<?php the_content(); ?>
					</div>
					<?php
					wp_link_pages(
						array(
							'before' => '<nav class="story-page-links" aria-label="' . esc_attr__( 'Pages', 'prothom-alo' ) . '">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>

				<?php get_template_part( 'template-parts/single/story-footer', null, $story_ctx ); ?>
			</article>

			<?php
			get_template_part(
				'template-parts/single/story-sidebar',
				null,
				array(
					'primary_category' => $story_ctx['primary_category'] ?? null,
					'posts'            => $sidebar_posts,
				)
			);
			?>
		</div>

		<?php if ( is_active_sidebar( 'single-story-bottom-banner' ) ) : ?>
			<div class="story-bottom-banner-slot">
				<?php dynamic_sidebar( 'single-story-bottom-banner' ); ?>
			</div>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/single/story-related-bottom',
			null,
			array(
				'primary_category' => $story_ctx['primary_category'] ?? null,
				'posts'            => $bottom_posts,
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
