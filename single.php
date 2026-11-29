<?php
/**
 * Default News Details template matching Prothom Alo across mobile, tablet, and desktop.
 */

get_header();

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$current_post_id = (int) get_the_ID();
		$primary_cat     = function_exists( 'get_single_post_primary_category' )
			? get_single_post_primary_category( $current_post_id )
			: null;
		$category_id     = ( $primary_cat instanceof WP_Term ) ? (int) $primary_cat->term_id : 0;
		$related_stories = function_exists( 'get_single_post_related_stories' )
			? get_single_post_related_stories( $current_post_id, $category_id, 8 )
			: array();

		$sidebar_stories = array_slice( $related_stories, 0, 4 );
		$bottom_stories  = count( $related_stories ) > 4
			? array_slice( $related_stories, 4, 4 )
			: array_slice( $related_stories, 0, 4 );
		$has_rail        = ! empty( $sidebar_stories );
		$content_classes = 'sn-content-grid' . ( $has_rail ? '' : ' has-no-rail' );
		?>
		<main id="primary" class="site-main single-news-page">
			<div class="sn-page-container">
				<article id="post-<?php echo esc_attr( (string) $current_post_id ); ?>" <?php post_class( 'sn-story-grid' ); ?>>
					<div class="sn-story-shell">
						<div class="<?php echo esc_attr( $content_classes ); ?>">
							<div class="sn-main-column">
								<?php
								get_template_part(
									'template-parts/single/article',
									'header',
									array(
										'post_id'     => $current_post_id,
										'primary_cat' => $primary_cat,
									)
								);

								get_template_part(
									'template-parts/single/article',
									'body',
									array(
										'post_id'     => $current_post_id,
										'primary_cat' => $primary_cat,
									)
								);
								?>
							</div>

							<?php if ( $has_rail ) : ?>
								<aside class="sn-right-rail" aria-label="<?php esc_attr_e( 'Related stories', 'prothom-alo' ); ?>">
									<?php
									get_template_part(
										'template-parts/single/related',
										'sidebar',
										array(
											'primary_cat' => $primary_cat,
											'stories'     => $sidebar_stories,
										)
									);
									?>
								</aside>
							<?php endif; ?>
						</div>

						<?php
						get_template_part(
							'template-parts/single/related',
							'bottom',
							array(
								'primary_cat' => $primary_cat,
								'stories'     => $bottom_stories,
							)
						);
						?>
					</div>
				</article>
			</div>
		</main>
		<?php
	endwhile;
else :
	?>
	<main id="primary" class="site-main demo-page-body">
		<p><?php esc_html_e( 'No article found.', 'prothom-alo' ); ?></p>
	</main>
	<?php
endif;

get_footer();
