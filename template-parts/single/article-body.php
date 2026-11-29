<?php
/**
 * News Details article body partial (lead media + caption/credit, reading body, tags pill strip, and comments).
 *
 * Expects $args:
 * - 'post_id'     (int)
 * - 'primary_cat' (WP_Term|null)
 */

$article_id  = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : get_the_ID();
$primary_cat = isset( $args['primary_cat'] ) && ( $args['primary_cat'] instanceof WP_Term ) ? $args['primary_cat'] : null;

$thumb_id      = get_post_thumbnail_id( $article_id );
$caption_parts = function_exists( 'get_single_post_media_caption_parts' )
	? get_single_post_media_caption_parts( $thumb_id )
	: array( 'text' => '', 'credit' => '' );

$has_caption = '' !== trim( $caption_parts['text'] ) || '' !== trim( $caption_parts['credit'] );
$post_tags   = get_the_tags( $article_id );
$cat_url     = $primary_cat ? get_category_link( $primary_cat->term_id ) : '';
$cat_name    = $primary_cat ? $primary_cat->name : '';
?>
<div class="sn-story-content">
	<?php if ( $thumb_id > 0 ) : ?>
		<div class="sn-hero-media">
			<figure class="sn-hero-figure">
				<div class="sn-hero-frame">
					<?php
					echo wp_get_attachment_image(
						$thumb_id,
						'large',
						false,
						array(
							'class'         => 'sn-hero-img',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
						)
					);
					?>
				</div>
				<?php if ( $has_caption ) : ?>
					<div class="sn-caption-wrap">
						<figcaption class="sn-hero-figcaption">
							<?php if ( '' !== trim( $caption_parts['text'] ) ) : ?>
								<span class="sn-caption-text"><?php echo esc_html( $caption_parts['text'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== trim( $caption_parts['credit'] ) ) : ?>
								<span class="sn-caption-credit"><?php echo esc_html( $caption_parts['credit'] ); ?></span>
							<?php endif; ?>
						</figcaption>
					</div>
				<?php endif; ?>
			</figure>
		</div>
	<?php endif; ?>

	<div class="sn-article-body entry-content" data-sn-article-body>
		<?php the_content(); ?>
	</div>

	<?php if ( ! empty( $post_tags ) || ( '' !== $cat_name && '' !== $cat_url && ! is_wp_error( $cat_url ) ) ) : ?>
		<section class="sn-tags-section" aria-label="<?php esc_attr_e( 'Article topics', 'prothom-alo' ); ?>">
			<?php if ( '' !== $cat_name && '' !== $cat_url && ! is_wp_error( $cat_url ) ) : ?>
				<div class="sn-tags-heading">
					<a class="sn-tags-cat-link" href="<?php echo esc_url( $cat_url ); ?>">
						<span><?php echo esc_html( $cat_name ); ?></span>
					</a>
					<span><?php esc_html_e( ' থেকে আরও পড়ুন', 'prothom-alo' ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( is_array( $post_tags ) && ! empty( $post_tags ) ) : ?>
				<ul class="sn-tag-list">
					<?php foreach ( $post_tags as $tag ) : ?>
						<?php if ( $tag instanceof WP_Term ) : ?>
							<li class="sn-tag-pill">
								<a class="sn-tag-link" href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">
									<?php echo esc_html( $tag->name ); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( comments_open( $article_id ) || get_comments_number( $article_id ) > 0 ) : ?>
		<section class="sn-comments-section print-none">
			<?php comments_template(); ?>
		</section>
	<?php endif; ?>
</div>
