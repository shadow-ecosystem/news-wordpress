<?php
/**
 * News Details article header partial (category link, shoulder, H1 headline, byline, timestamps, and share controls).
 *
 * Expects $args:
 * - 'post_id'     (int)
 * - 'primary_cat' (WP_Term|null)
 */

$article_id  = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : get_the_ID();
$primary_cat = isset( $args['primary_cat'] ) && ( $args['primary_cat'] instanceof WP_Term ) ? $args['primary_cat'] : null;

$cat_url   = $primary_cat ? get_category_link( $primary_cat->term_id ) : '';
$cat_name  = $primary_cat ? $primary_cat->name : '';
$shoulder  = trim( (string) get_post_meta( $article_id, 'theme_story_kicker', true ) );
$headline  = trim( wp_strip_all_tags( (string) get_the_title( $article_id ) ) );
$permalink = (string) get_permalink( $article_id );

$byline = function_exists( 'get_single_post_byline_display' )
	? get_single_post_byline_display( $article_id )
	: array(
		'name'        => '',
		'url'         => '',
		'designation' => '',
		'avatar_html' => '',
		'has_avatar'  => false,
	);

$timestamps = function_exists( 'get_single_post_timestamps' )
	? get_single_post_timestamps( $article_id )
	: array(
		'published_label' => '',
		'published_iso'   => '',
		'updated_label'   => '',
		'updated_iso'     => '',
		'is_updated'      => false,
	);

$encoded_url   = rawurlencode( $permalink );
$encoded_title = rawurlencode( $headline );
$fb_share_url  = 'https://www.facebook.com/sharer.php?u=' . $encoded_url;
$x_share_url   = 'https://twitter.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title;
$li_share_url  = 'https://www.linkedin.com/shareArticle?url=' . $encoded_url . '&title=' . $encoded_title;
$wa_share_url  = 'https://api.whatsapp.com/send?text=' . $encoded_url;
$mail_url      = 'mailto:?subject=' . $encoded_title . '&body=' . $encoded_url;

$icon_svg = static function ( $key ) {
	return function_exists( 'get_single_post_share_icon_svg' ) ? get_single_post_share_icon_svg( $key ) : '';
};

$author_classes = 'sn-author-details' . ( $byline['has_avatar'] ? ' has-author-avatar' : ' no-author-image' );
?>
<header class="sn-story-head">
	<div class="sn-title-info">
		<?php if ( '' !== $cat_name && '' !== $cat_url && ! is_wp_error( $cat_url ) ) : ?>
			<div class="sn-section-wrapper">
				<a class="sn-section-link" href="<?php echo esc_url( $cat_url ); ?>">
					<?php echo esc_html( $cat_name ); ?>
				</a>
			</div>
		<?php endif; ?>

		<div>
			<?php if ( '' !== $shoulder ) : ?>
				<h2 class="sn-shoulder"><?php echo esc_html( $shoulder ); ?></h2>
			<?php endif; ?>
			<h1 class="sn-headline"><?php echo esc_html( $headline ); ?></h1>
		</div>
	</div>

	<div class="sn-metadata-wrapper">
		<?php if ( '' !== $byline['name'] ) : ?>
			<div class="sn-author-row">
				<div class="<?php echo esc_attr( $author_classes ); ?>">
					<?php if ( $byline['has_avatar'] ) : ?>
						<div class="sn-author-avatar">
							<?php echo $byline['avatar_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
					<div class="sn-author-name-wrap">
						<div class="sn-authors-list">
							<div class="sn-contributor-item">
								<?php if ( '' !== $byline['url'] ) : ?>
									<a class="sn-contributor-name sn-contributor-link" href="<?php echo esc_url( $byline['url'] ); ?>">
										<?php echo esc_html( $byline['name'] ); ?>
									</a>
								<?php else : ?>
									<span class="sn-contributor-name"><?php echo esc_html( $byline['name'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( '' !== $byline['designation'] ) : ?>
								<span class="sn-author-location"><?php echo esc_html( $byline['designation'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="sn-time-share-row">
			<div class="sn-time-wrap<?php echo $timestamps['is_updated'] ? ' is-toggleable' : ''; ?>"
				<?php if ( $timestamps['is_updated'] ) : ?>
					data-sn-time-toggle
					data-pub-label="<?php echo esc_attr( $timestamps['published_label'] ); ?>"
					data-pub-iso="<?php echo esc_attr( $timestamps['published_iso'] ); ?>"
					data-upd-label="<?php echo esc_attr( $timestamps['updated_label'] ); ?>"
					data-upd-iso="<?php echo esc_attr( $timestamps['updated_iso'] ); ?>"
					role="button"
					tabindex="0"
					aria-label="<?php esc_attr_e( 'Toggle publish and update time', 'prothom-alo' ); ?>"
				<?php endif; ?>
			>
				<?php if ( '' !== $timestamps['published_label'] ) : ?>
					<time datetime="<?php echo esc_attr( $timestamps['published_iso'] ); ?>" data-sn-time-el>
						<span data-sn-time-text><?php echo esc_html( $timestamps['published_label'] ); ?></span>
					</time>
					<?php
					if ( $timestamps['is_updated'] ) {
						echo $icon_svg( 'up-down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				<?php endif; ?>
			</div>

			<div class="sn-meta-icons" data-sn-share-bar data-post-id="<?php echo esc_attr( (string) $article_id ); ?>">
				<span class="sn-social-pair">
					<span class="sn-icon-item">
						<a href="<?php echo esc_url( $fb_share_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Share on Facebook', 'prothom-alo' ); ?>">
							<?php echo $icon_svg( 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</span>
					<span class="sn-icon-item">
						<a href="<?php echo esc_url( $x_share_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Share on X', 'prothom-alo' ); ?>">
							<?php echo $icon_svg( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</span>
				</span>

				<span class="sn-icon-item sn-share-trigger-wrap">
					<button type="button" class="sn-share-trigger" data-sn-share-toggle aria-expanded="false" aria-label="<?php esc_attr_e( 'More share options', 'prothom-alo' ); ?>">
						<?php echo $icon_svg( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<div class="sn-share-popover" data-sn-share-popover hidden>
						<div class="sn-share-popover-title"><?php esc_html_e( 'শেয়ার', 'prothom-alo' ); ?></div>
						<a class="sn-share-pop-item" href="<?php echo esc_url( $fb_share_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo $icon_svg( 'facebook' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'ফেসবুকে শেয়ার করুন', 'prothom-alo' ); ?></span>
						</a>
						<a class="sn-share-pop-item" href="<?php echo esc_url( $mail_url ); ?>">
							<?php echo $icon_svg( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'ইমেইল করুন', 'prothom-alo' ); ?></span>
						</a>
						<button type="button" class="sn-share-pop-item" data-sn-copy-link="<?php echo esc_url( $permalink ); ?>">
							<?php echo $icon_svg( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span data-sn-copy-label><?php esc_html_e( 'খবরের লিংক কপি করুন', 'prothom-alo' ); ?></span>
						</button>
						<div class="sn-share-pop-divider"></div>
						<a class="sn-share-pop-item" href="<?php echo esc_url( $li_share_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo $icon_svg( 'linkedin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'লিংকডইনে শেয়ার করুন', 'prothom-alo' ); ?></span>
						</a>
						<a class="sn-share-pop-item" href="<?php echo esc_url( $x_share_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo $icon_svg( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'টুইটারে শেয়ার করুন', 'prothom-alo' ); ?></span>
						</a>
						<a class="sn-share-pop-item" href="<?php echo esc_url( $wa_share_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo $icon_svg( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'হোয়াটসঅ্যাপে শেয়ার করুন', 'prothom-alo' ); ?></span>
						</a>
					</div>
				</span>

				<span class="sn-icon-item">
					<button type="button" class="sn-font-btn" data-sn-font-inc aria-label="<?php esc_attr_e( 'Increase font size', 'prothom-alo' ); ?>">
						<?php echo $icon_svg( 'font-increase' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</span>

				<span class="sn-icon-item">
					<button type="button" class="sn-font-btn" data-sn-font-dec aria-label="<?php esc_attr_e( 'Decrease font size', 'prothom-alo' ); ?>">
						<?php echo $icon_svg( 'font-decrease' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</span>

				<span class="sn-icon-item sn-icon-print-item">
					<button type="button" class="sn-print-btn" data-sn-print aria-label="<?php esc_attr_e( 'Print article', 'prothom-alo' ); ?>">
						<?php echo $icon_svg( 'print' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</span>

				<span class="sn-icon-item sn-icon-last">
					<button type="button" class="sn-bookmark-btn" data-sn-bookmark="<?php echo esc_attr( (string) $article_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Bookmark article', 'prothom-alo' ); ?>">
						<?php echo $icon_svg( 'bookmark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</span>
			</div>
		</div>
	</div>
</header>
