<?php
/**
 * Hero layout template partial (Variant B) for Collection display blocks and widgets.
 *
 * Expects $args prepared by render_collection_widget_markup().
 */

$collection_id   = isset( $args['collection_id'] ) ? absint( $args['collection_id'] ) : 0;
$items           = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : array();
$visited_ids     = isset( $args['visited_ids'] ) && is_array( $args['visited_ids'] ) ? $args['visited_ids'] : array();
$section_name    = isset( $args['section_name'] ) ? trim( (string) $args['section_name'] ) : '';
$section_url     = isset( $args['section_url'] ) ? trim( (string) $args['section_url'] ) : '';
$open_in_new_tab = ! empty( $args['open_in_new_tab'] );
$variant         = function_exists( 'sanitize_collection_widget_variant' )
	? sanitize_collection_widget_variant( isset( $args['variant'] ) ? (string) $args['variant'] : '' )
	: 'variant-b';
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( ! function_exists( 'partition_collection_hero_items' ) || ! function_exists( 'split_collection_hero_slots' ) ) {
	return;
}

$mobile_raw  = partition_collection_hero_items( $items, $visited_ids, 'mobile' );
$tablet_raw  = partition_collection_hero_items( $items, $visited_ids, 'tablet' );
$desktop_raw = partition_collection_hero_items( $items, $visited_ids, 'desktop' );

$has_any_mobile  = ! empty( $mobile_raw['stories'] ) || ! empty( $mobile_raw['widgets'] );
$has_any_tablet  = ! empty( $tablet_raw['stories'] ) || ! empty( $tablet_raw['widgets'] );
$has_any_desktop = ! empty( $desktop_raw['stories'] ) || ! empty( $desktop_raw['widgets'] );

if ( ! $has_any_mobile && ! $has_any_tablet && ! $has_any_desktop ) {
	return;
}

$m = split_collection_hero_slots( $mobile_raw );
$t = split_collection_hero_slots( $tablet_raw );
$d = split_collection_hero_slots( $desktop_raw );

$mobile_grid_six      = array_merge( $m['center_row3'], $m['center_row4'] );
$has_mobile_after_lead = '' !== $m['widget_top'] || ! empty( $m['left_top'] ) || ! empty( $m['center_row2'] ) || ! empty( $m['right_stories'] ) || '' !== $m['widget_second'] || ! empty( $mobile_grid_six ) || ! empty( $m['bottom_stories'] );
?>
<section class="theme-widget theme-widget-collection is-variant-b hero-section-root" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
	<?php if ( '' !== $section_name ) : ?>
		<div class="collection-widget-header">
			<h2 class="collection-widget-heading">
				<?php if ( '' !== $section_url ) : ?>
					<a href="<?php echo esc_url( $section_url ); ?>"<?php echo $link_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $section_name ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $section_name ); ?>
				<?php endif; ?>
			</h2>
		</div>
	<?php endif; ?>

	<!-- Mobile Layout (<= 833px) -->
	<div class="hero-mobile-layout">
		<?php if ( null !== $m['lead_story'] ) : ?>
			<?php
			echo render_collection_hero_story_card(
				$m['lead_story'],
				array(
					'layout'       => 'top-image',
					'card_class'   => 'hero-mobile-lead hero-mobile-divider' . ( ! $has_mobile_after_lead ? ' is-terminal-item' : '' ),
					'aspect'       => '3x2',
					'image_size'   => 'large',
					'show_caption' => false,
					'show_excerpt' => true,
					'show_time'    => true,
					'link_target'  => $link_target,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		<?php endif; ?>

		<?php if ( '' !== $m['widget_top'] ) : ?>
			<div class="hero-mobile-widget hero-mobile-widget--top">
				<div class="hero-widget-box"><?php echo $m['widget_top']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
		<?php endif; ?>

		<?php
		foreach ( $m['left_top'] as $story ) {
			echo render_collection_hero_story_card(
				$story,
				array(
					'layout'       => 'horizontal',
					'card_class'   => 'hero-mobile-hcard hero-mobile-divider',
					'aspect'       => '3x2',
					'image_size'   => 'medium_large',
					'show_excerpt' => true,
					'show_time'    => true,
					'link_target'  => $link_target,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>

		<?php if ( ! empty( $m['center_row2'] ) ) : ?>
			<div class="hero-mobile-grid">
				<?php
				foreach ( $m['center_row2'] as $story ) {
					echo render_collection_hero_story_card(
						$story,
						array(
							'layout'       => 'top-image',
							'card_class'   => 'hero-mobile-grid-card',
							'aspect'       => '1x1',
							'image_size'   => 'medium_large',
							'show_excerpt' => false,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php
		foreach ( $m['right_stories'] as $story ) {
			echo render_collection_hero_story_card(
				$story,
				array(
					'layout'       => 'horizontal',
					'card_class'   => 'hero-mobile-hcard hero-mobile-divider',
					'aspect'       => '3x2',
					'image_size'   => 'medium_large',
					'show_excerpt' => true,
					'show_time'    => true,
					'link_target'  => $link_target,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>

		<?php if ( '' !== $m['widget_second'] ) : ?>
			<div class="hero-mobile-widget hero-mobile-widget--mid">
				<div class="hero-widget-box"><?php echo $m['widget_second']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $mobile_grid_six ) ) : ?>
			<div class="hero-mobile-grid">
				<?php
				foreach ( $mobile_grid_six as $story ) {
					echo render_collection_hero_story_card(
						$story,
						array(
							'layout'       => 'top-image',
							'card_class'   => 'hero-mobile-grid-card',
							'aspect'       => '3x2',
							'image_size'   => 'medium_large',
							'show_excerpt' => false,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php
		foreach ( $m['bottom_stories'] as $story ) {
			echo render_collection_hero_story_card(
				$story,
				array(
					'layout'       => 'horizontal',
					'card_class'   => 'hero-mobile-ikgye hero-mobile-divider',
					'aspect'       => '1x1',
					'image_size'   => 'medium_large',
					'show_excerpt' => false,
					'show_time'    => true,
					'link_target'  => $link_target,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>

	<!-- Tablet Layout (834px .. 1279px) -->
	<div class="hero-tablet-layout">
		<?php
		$tablet_has_rows_after_1 = ! empty( $t['left_top'] ) || ! empty( $t['center_row2'] ) || ! empty( $t['right_stories'] ) || ! empty( $t['center_row3'] ) || ! empty( $t['center_row4'] ) || ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		$tablet_has_rows_after_2 = ! empty( $t['center_row2'] ) || ! empty( $t['right_stories'] ) || ! empty( $t['center_row3'] ) || ! empty( $t['center_row4'] ) || ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		$tablet_has_rows_after_3 = ! empty( $t['right_stories'] ) || ! empty( $t['center_row3'] ) || ! empty( $t['center_row4'] ) || ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		$tablet_has_rows_after_4 = ! empty( $t['center_row3'] ) || ! empty( $t['center_row4'] ) || ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		$tablet_has_rows_after_5 = ! empty( $t['center_row4'] ) || ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		$tablet_has_rows_after_6 = ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'];
		?>

		<?php if ( null !== $t['lead_story'] || '' !== $t['widget_top'] ) : ?>
			<div class="hero-tablet-row hero-tablet-lead-row<?php echo '' === $t['widget_top'] ? ' is-no-widget' : ''; ?><?php echo $tablet_has_rows_after_1 ? ' has-row-divider' : ''; ?>">
				<?php
				if ( null !== $t['lead_story'] ) {
					echo render_collection_hero_story_card(
						$t['lead_story'],
						array(
							'layout'       => 'horizontal',
							'card_class'   => 'hero-tablet-lead',
							'aspect'       => '3x2',
							'image_size'   => 'large',
							'show_caption' => true,
							'show_excerpt' => true,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
				<?php if ( '' !== $t['widget_top'] ) : ?>
					<div class="hero-tablet-widget hero-tablet-widget--top">
						<div class="hero-widget-box"><?php echo $t['widget_top']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['left_top'] ) ) : ?>
			<div class="hero-tablet-row hero-tablet-cols3 hero-tablet-xxwla<?php echo $tablet_has_rows_after_2 ? ' has-row-divider' : ''; ?>">
				<?php
				foreach ( $t['left_top'] as $story ) {
					echo render_collection_hero_story_card(
						$story,
						array(
							'layout'       => 'horizontal',
							'card_class'   => 'hero-tablet-col-item hero-tablet-xxwla-card',
							'aspect'       => '1x1',
							'image_size'   => 'medium_large',
							'show_excerpt' => false,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['center_row2'] ) ) : ?>
			<div class="hero-tablet-kwpyl<?php echo $tablet_has_rows_after_3 ? ' has-row-divider' : ''; ?>">
				<div class="hero-tablet-cols2 hero-tablet-q1bna">
					<?php
					foreach ( $t['center_row2'] as $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'horizontal',
								'card_class'   => 'hero-tablet-col-item hero-tablet-q1bna-card',
								'aspect'       => '1x1',
								'image_size'   => 'medium_large',
								'show_excerpt' => true,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['right_stories'] ) ) : ?>
			<div class="hero-tablet-row hero-tablet-cols3 hero-tablet-hwagy<?php echo $tablet_has_rows_after_4 ? ' has-row-divider' : ''; ?>">
				<?php
				foreach ( $t['right_stories'] as $story ) {
					echo render_collection_hero_story_card(
						$story,
						array(
							'layout'       => 'horizontal',
							'card_class'   => 'hero-tablet-col-item hero-tablet-hwagy-card',
							'aspect'       => '1x1',
							'image_size'   => 'medium_large',
							'show_excerpt' => false,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['center_row3'] ) ) : ?>
			<div class="hero-tablet-row hero-tablet-cols3 hero-tablet-n1gd2<?php echo $tablet_has_rows_after_5 ? ' has-row-divider' : ''; ?>">
				<?php
				foreach ( $t['center_row3'] as $story ) {
					echo render_collection_hero_story_card(
						$story,
						array(
							'layout'       => 'top-image',
							'card_class'   => 'hero-tablet-col-item hero-tablet-n1gd2-card',
							'aspect'       => '3x2',
							'image_size'   => 'medium_large',
							'show_excerpt' => false,
							'show_time'    => true,
							'link_target'  => $link_target,
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['center_row4'] ) ) : ?>
			<div class="hero-tablet-d5ofv<?php echo $tablet_has_rows_after_6 ? ' has-row-divider' : ''; ?>">
				<div class="hero-tablet-cols3 hero-tablet-iqjac">
					<?php
					foreach ( $t['center_row4'] as $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'text-only',
								'card_class'   => 'hero-tablet-col-item hero-tablet-iqjac-card',
								'show_excerpt' => true,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $t['bottom_stories'] ) || '' !== $t['widget_second'] ) : ?>
			<div class="hero-tablet-bottom-row<?php echo '' === $t['widget_second'] ? ' is-no-widget' : ''; ?>">
				<?php if ( ! empty( $t['bottom_stories'] ) ) : ?>
					<div class="hero-tablet-headline-list">
						<?php
						foreach ( $t['bottom_stories'] as $story ) {
							echo render_collection_hero_story_card(
								$story,
								array(
									'layout'      => 'headline-only',
									'card_class'  => 'hero-tablet-dlxdt',
									'link_target' => $link_target,
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</div>
				<?php endif; ?>
				<?php if ( '' !== $t['widget_second'] ) : ?>
					<div class="hero-tablet-widget hero-tablet-widget--bottom">
						<div class="hero-widget-box"><?php echo $t['widget_second']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Desktop Layout (>= 1280px) -->
	<?php $desktop_left = array_merge( $d['left_top'], $d['bottom_stories'] ); ?>
	<div class="hero-desktop-layout">
		<div class="hero-desktop-cols">
			<!-- Left Column -->
			<div class="hero-desktop-left-wrap">
				<div class="hero-desktop-left">
					<?php
					foreach ( $desktop_left as $idx => $story ) {
						if ( $idx < 3 ) {
							echo render_collection_hero_story_card(
								$story,
								array(
									'layout'       => 'horizontal',
									'card_class'   => 'hero-desktop-left-item',
									'aspect'       => '3x2',
									'image_size'   => 'medium_large',
									'show_excerpt' => ( $idx < 2 ),
									'show_time'    => true,
									'link_target'  => $link_target,
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						} else {
							echo render_collection_hero_story_card(
								$story,
								array(
									'layout'       => 'text-only',
									'card_class'   => 'hero-desktop-left-item hero-desktop-left-headline',
									'show_excerpt' => false,
									'show_time'    => false,
									'link_target'  => $link_target,
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
					}
					?>
				</div>
			</div>

			<!-- Center Column -->
			<div class="hero-desktop-center-wrap">
				<div class="hero-desktop-center-grid">
					<?php if ( null !== $d['lead_story'] ) : ?>
						<div class="hero-desktop-lead-row">
							<?php
							echo render_collection_hero_story_card(
								$d['lead_story'],
								array(
									'layout'       => 'lead-split',
									'card_class'   => 'hero-desktop-lead-card',
									'aspect'       => '3x2',
									'image_size'   => 'large',
									'tag'          => 'h1',
									'show_caption' => true,
									'show_excerpt' => true,
									'show_time'    => true,
									'link_target'  => $link_target,
								)
							); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</div>
					<?php endif; ?>

					<?php
					$has_after_center_2 = ! empty( $d['center_row3'] ) || ! empty( $d['center_row4'] );
					foreach ( $d['center_row2'] as $i => $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'horizontal',
								'card_class'   => 'hero-desktop-center-item hero-center-slot-' . ( 2 + $i ) . ( ! $has_after_center_2 ? ' is-terminal-center-row' : '' ),
								'aspect'       => '1x1',
								'image_size'   => 'medium_large',
								'show_excerpt' => true,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}

					$has_after_center_3 = ! empty( $d['center_row4'] );
					foreach ( $d['center_row3'] as $i => $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'top-image',
								'card_class'   => 'hero-desktop-center-item hero-center-slot-' . ( 4 + $i ) . ( ! $has_after_center_3 ? ' is-terminal-center-row' : '' ),
								'aspect'       => '3x2',
								'image_size'   => 'medium_large',
								'show_excerpt' => false,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}

					foreach ( $d['center_row4'] as $i => $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'text-only',
								'card_class'   => 'hero-desktop-center-item hero-center-slot-' . ( 7 + $i ),
								'show_excerpt' => true,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>

			<!-- Right Column -->
			<div class="hero-desktop-right-wrap">
				<div class="hero-desktop-right">
					<?php if ( '' !== $d['widget_top'] ) : ?>
						<div class="hero-desktop-right-widget">
							<div class="hero-widget-box"><?php echo $d['widget_top']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						</div>
					<?php endif; ?>

					<?php
					foreach ( $d['right_stories'] as $story ) {
						echo render_collection_hero_story_card(
							$story,
							array(
								'layout'       => 'horizontal',
								'card_class'   => 'hero-desktop-right-item',
								'aspect'       => '3x2',
								'image_size'   => 'medium_large',
								'show_excerpt' => true,
								'show_time'    => true,
								'link_target'  => $link_target,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
		</div>

		<?php if ( '' !== $d['widget_wide'] ) : ?>
			<div class="hero-desktop-wide-band">
				<div class="hero-widget-box hero-widget-box--wide"><?php echo $d['widget_wide']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
		<?php endif; ?>
	</div>
</section>
