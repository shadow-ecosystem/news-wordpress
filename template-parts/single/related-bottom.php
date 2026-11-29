<?php
/**
 * News Details bottom full-width 4-column related stories grid partial.
 *
 * Expects $args:
 * - 'primary_cat' (WP_Term|null)
 * - 'stories'     (array<int, array<string, mixed>>)
 */

$primary_cat = isset( $args['primary_cat'] ) && ( $args['primary_cat'] instanceof WP_Term ) ? $args['primary_cat'] : null;
$stories     = isset( $args['stories'] ) && is_array( $args['stories'] ) ? $args['stories'] : array();

if ( empty( $stories ) ) {
	return;
}

$section_heading = $primary_cat
	? sprintf( '%s নিয়ে আরও পড়ুন', $primary_cat->name )
	: __( 'আরও পড়ুন', 'prothom-alo' );
?>
<section class="sn-bottom-related print-none" aria-label="<?php echo esc_attr( $section_heading ); ?>">
	<h2 class="sn-bottom-related-heading"><?php echo esc_html( $section_heading ); ?></h2>
	<div class="sn-bottom-related-grid">
		<?php foreach ( $stories as $story ) : ?>
			<?php
			$image_id   = isset( $story['image_id'] ) ? absint( $story['image_id'] ) : 0;
			$media_type = isset( $story['media_type'] ) ? (string) $story['media_type'] : '';
			$kicker     = isset( $story['kicker'] ) ? trim( (string) $story['kicker'] ) : '';
			$badge_html = function_exists( 'render_collection_hero_media_badge' )
				? render_collection_hero_media_badge( $media_type )
				: '';
			?>
			<article class="sn-bottom-card">
				<?php if ( $image_id > 0 ) : ?>
					<a class="sn-bottom-thumb-link" href="<?php echo esc_url( $story['permalink'] ); ?>">
						<div class="sn-bottom-thumb-frame">
							<?php
							echo wp_get_attachment_image(
								$image_id,
								'medium_large',
								false,
								array(
									'class'   => 'sn-bottom-thumb-img',
									'loading' => 'lazy',
								)
							);
							echo $badge_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</div>
					</a>
				<?php endif; ?>

				<div class="sn-bottom-card-body">
					<h3 class="sn-bottom-card-headline">
						<a class="sn-bottom-card-link" href="<?php echo esc_url( $story['permalink'] ); ?>">
							<?php if ( '' !== $kicker ) : ?>
								<span class="sn-card-kicker"><?php echo esc_html( $kicker ); ?></span>
							<?php endif; ?>
							<span><?php echo esc_html( $story['title'] ); ?></span>
						</a>
					</h3>
					<?php if ( '' !== $story['time'] ) : ?>
						<time class="sn-card-time" datetime="<?php echo esc_attr( $story['datetime_iso'] ); ?>">
							<?php echo esc_html( $story['time'] ); ?>
						</time>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
