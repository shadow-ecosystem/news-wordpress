<?php
/**
 * Article header partial: Category link, optional Shoulder, Headline, Byline, Timestamp toggle, and Share/Utility bar.
 *
 * @var array<string, mixed> $args Context prepared by get_story_detail_context().
 */

$primary_cat     = isset( $args['primary_category'] ) && is_array( $args['primary_category'] ) ? $args['primary_category'] : null;
$shoulder        = isset( $args['shoulder'] ) ? trim( (string) $args['shoulder'] ) : '';
$byline          = isset( $args['byline'] ) && is_array( $args['byline'] ) ? $args['byline'] : array();
$backend_author  = isset( $args['backend_author'] ) && is_array( $args['backend_author'] ) ? $args['backend_author'] : null;
$has_author_card = ! empty( $args['has_author_card'] );
$published_iso   = isset( $args['published_iso'] ) ? (string) $args['published_iso'] : '';
$updated_iso     = isset( $args['updated_iso'] ) ? (string) $args['updated_iso'] : '';
$published_bn    = isset( $args['published_bn'] ) ? (string) $args['published_bn'] : '';
$updated_bn      = isset( $args['updated_bn'] ) ? (string) $args['updated_bn'] : '';
$has_update      = ! empty( $args['has_update'] );
$share_urls      = isset( $args['share_urls'] ) && is_array( $args['share_urls'] ) ? $args['share_urls'] : array();
$permalink       = isset( $args['permalink'] ) ? (string) $args['permalink'] : '';
$post_id         = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : get_the_ID();
?>
<header class="story-head">
	<div class="story-title-block">
		<?php if ( $primary_cat && '' !== $primary_cat['name'] ) : ?>
			<div class="story-category-row">
				<?php if ( '' !== $primary_cat['url'] ) : ?>
					<a class="story-category-link" href="<?php echo esc_url( $primary_cat['url'] ); ?>"><?php echo esc_html( $primary_cat['name'] ); ?></a>
				<?php else : ?>
					<span class="story-category-link"><?php echo esc_html( $primary_cat['name'] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $shoulder ) : ?>
			<div class="story-shoulder-row">
				<h2 class="story-shoulder"><?php echo esc_html( $shoulder ); ?></h2>
			</div>
		<?php endif; ?>

		<?php the_title( '<h1 class="story-title">', '</h1>' ); ?>
	</div>

	<div class="story-meta-bar">
		<?php if ( ! empty( $byline['name'] ) ) : ?>
			<div class="story-author-row <?php echo $has_author_card ? 'is-author-card' : 'is-reporter-plain'; ?>">
				<?php if ( $has_author_card && $backend_author ) : ?>
					<div class="story-author-card-inner">
						<?php if ( '' !== (string) ( $backend_author['avatar_html'] ?? '' ) ) : ?>
							<div class="story-author-avatar">
								<?php if ( ! empty( $byline['is_linked'] ) && ! empty( $byline['url'] ) ) : ?>
									<a href="<?php echo esc_url( $byline['url'] ); ?>" aria-label="<?php echo esc_attr( $byline['name'] ); ?>">
										<?php echo $backend_author['avatar_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</a>
								<?php else : ?>
									<?php echo $backend_author['avatar_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<div class="story-author-card-text">
							<div class="story-author-card-name-wrap">
								<?php if ( ! empty( $byline['is_linked'] ) && ! empty( $byline['url'] ) ) : ?>
									<a class="story-author-card-link" href="<?php echo esc_url( $byline['url'] ); ?>"><?php echo esc_html( $byline['name'] ); ?></a>
								<?php else : ?>
									<span class="story-author-card-link"><?php echo esc_html( $byline['name'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== (string) ( $byline['designation'] ?? '' ) ) : ?>
								<div class="story-author-card-bio"><?php echo esc_html( $byline['designation'] ); ?></div>
							<?php elseif ( '' !== trim( wp_strip_all_tags( (string) ( $backend_author['bio'] ?? '' ) ) ) ) : ?>
								<div class="story-author-card-bio"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $backend_author['bio'] ), 18 ) ); ?></div>
							<?php endif; ?>
						</div>
					</div>
				<?php else : ?>
					<div class="story-reporter-wrap">
						<span class="story-reporter-names">
							<?php if ( ! empty( $byline['is_linked'] ) && ! empty( $byline['url'] ) ) : ?>
								<a class="story-reporter-name" href="<?php echo esc_url( $byline['url'] ); ?>"><?php echo esc_html( $byline['name'] ); ?></a>
							<?php else : ?>
								<span class="story-reporter-name"><?php echo esc_html( $byline['name'] ); ?></span>
							<?php endif; ?>
							<?php if ( empty( $byline['is_masked'] ) && '' !== (string) ( $byline['designation'] ?? '' ) ) : ?>
								<span class="story-reporter-designation"><?php echo esc_html( $byline['designation'] ); ?></span>
							<?php endif; ?>
						</span>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="story-time-share-row">
			<div class="story-timestamp-wrap">
				<?php if ( $has_update ) : ?>
					<button
						type="button"
						class="story-timestamp-btn is-toggleable"
						data-story-time-toggle
						data-state="updated"
						data-updated-label="<?php echo esc_attr( 'আপডেট: ' . $updated_bn ); ?>"
						data-published-label="<?php echo esc_attr( 'প্রকাশ: ' . $published_bn ); ?>"
						aria-label="<?php esc_attr_e( 'Toggle published and updated time', 'prothom-alo' ); ?>"
					>
						<time class="story-timestamp-text" datetime="<?php echo esc_attr( $updated_iso ); ?>"><?php echo esc_html( 'আপডেট: ' . $updated_bn ); ?></time>
						<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'time-toggle' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				<?php elseif ( '' !== $published_bn ) : ?>
					<div class="story-timestamp-static">
						<time class="story-timestamp-text" datetime="<?php echo esc_attr( $published_iso ); ?>"><?php echo esc_html( 'প্রকাশ: ' . $published_bn ); ?></time>
					</div>
				<?php endif; ?>
			</div>

			<div class="story-actions-bar" data-story-actions>
				<a
					class="story-action-btn is-facebook"
					href="<?php echo esc_url( $share_urls['facebook'] ?? '#' ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php esc_attr_e( 'Share on Facebook', 'prothom-alo' ); ?>"
					title="<?php esc_attr_e( 'Share on Facebook', 'prothom-alo' ); ?>"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'facebook' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>

				<a
					class="story-action-btn is-x"
					href="<?php echo esc_url( $share_urls['x'] ?? '#' ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php esc_attr_e( 'Share on X', 'prothom-alo' ); ?>"
					title="<?php esc_attr_e( 'Share on X', 'prothom-alo' ); ?>"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'x' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>

				<div class="story-share-more-wrap">
					<button
						type="button"
						class="story-action-btn is-share-more"
						data-story-share-toggle
						aria-expanded="false"
						aria-haspopup="true"
						aria-label="<?php esc_attr_e( 'More share options', 'prothom-alo' ); ?>"
						title="<?php esc_attr_e( 'Share', 'prothom-alo' ); ?>"
					>
						<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'share-more' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>

					<div class="story-share-popover" data-story-share-popover hidden>
						<div class="story-share-popover-head">
							<span class="story-share-popover-title">শেয়ার করুন</span>
							<button type="button" class="story-share-popover-close" data-story-share-close aria-label="<?php esc_attr_e( 'Close share menu', 'prothom-alo' ); ?>">×</button>
						</div>
						<div class="story-share-popover-grid">
							<a class="story-share-item" href="<?php echo esc_url( $share_urls['whatsapp'] ?? '#' ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'whatsapp' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>WhatsApp</span>
							</a>
							<a class="story-share-item" href="<?php echo esc_url( $share_urls['linkedin'] ?? '#' ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'linkedin' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>LinkedIn</span>
							</a>
							<a class="story-share-item" href="<?php echo esc_url( $share_urls['email'] ?? '#' ); ?>">
								<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'email' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Email</span>
							</a>
							<button
								type="button"
								class="story-share-item is-copy"
								data-story-copy-link
								data-copy-url="<?php echo esc_url( $permalink ); ?>"
							>
								<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'copy-link' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span data-story-copy-label>খবরের লিংক কপি করুন</span>
							</button>
						</div>
					</div>
				</div>

				<button
					type="button"
					class="story-action-btn is-font-inc"
					data-story-font-inc
					aria-label="<?php esc_attr_e( 'Increase article font size', 'prothom-alo' ); ?>"
					title="লেখার আকার বড় করুন"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'font-increase' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>

				<button
					type="button"
					class="story-action-btn is-font-dec"
					data-story-font-dec
					aria-label="<?php esc_attr_e( 'Decrease article font size', 'prothom-alo' ); ?>"
					title="লেখার আকার ছোট করুন"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'font-decrease' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>

				<button
					type="button"
					class="story-action-btn is-print"
					data-story-print
					aria-label="<?php esc_attr_e( 'Print this article', 'prothom-alo' ); ?>"
					title="প্রিন্ট করুন"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'print' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>

				<button
					type="button"
					class="story-action-btn is-bookmark"
					data-story-bookmark
					data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
					aria-pressed="false"
					aria-label="<?php esc_attr_e( 'Save article', 'prothom-alo' ); ?>"
					title="সংরক্ষণ করুন"
				>
					<?php echo function_exists( 'get_story_detail_svg_icon' ) ? get_story_detail_svg_icon( 'bookmark' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
		</div>
	</div>
</header>
