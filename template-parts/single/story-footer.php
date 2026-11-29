<?php
/**
 * Article footer partial: Category prompt, topic tag pills, and WordPress comments section.
 *
 * @var array<string, mixed> $args Context prepared by get_story_detail_context().
 */

$primary_cat = isset( $args['primary_category'] ) && is_array( $args['primary_category'] ) ? $args['primary_category'] : null;
$tags        = isset( $args['tags'] ) && is_array( $args['tags'] ) ? $args['tags'] : array();
?>
<?php if ( ( $primary_cat && '' !== $primary_cat['name'] ) || ! empty( $tags ) ) : ?>
	<section class="story-tags-section" aria-label="<?php esc_attr_e( 'Article topics', 'prothom-alo' ); ?>">
		<?php if ( $primary_cat && '' !== $primary_cat['name'] ) : ?>
			<div class="story-more-topic-prompt">
				<?php if ( '' !== $primary_cat['url'] ) : ?>
					<a class="story-more-topic-link" href="<?php echo esc_url( $primary_cat['url'] ); ?>"><?php echo esc_html( $primary_cat['name'] ); ?></a>
				<?php else : ?>
					<span class="story-more-topic-link"><?php echo esc_html( $primary_cat['name'] ); ?></span>
				<?php endif; ?>
				<span> থেকে আরও পড়ুন</span>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $tags ) ) : ?>
			<ul class="story-tags-list">
				<?php foreach ( $tags as $tag ) : ?>
					<li class="story-tag-item">
						<a class="story-tag-link" href="<?php echo esc_url( $tag['url'] ); ?>"><?php echo esc_html( $tag['name'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ( comments_open() || get_comments_number() ) : ?>
	<section id="comments" class="story-comments-section">
		<?php comments_template(); ?>
	</section>
<?php endif; ?>
