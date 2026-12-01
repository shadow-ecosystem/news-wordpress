<?php
/**
 * Reusable template partial for rendering a Collection inside pages and widget areas.
 *
 * Expects $args with keys:
 * - 'collection_id' (int)
 * - 'title'         (string)
 * - 'section_name'  (string)
 * - 'section_url'   (string)
 * - 'variant'       (string)
 * - 'items'         (array<int, array<string, mixed>>)
 * - 'visited_ids'   (array<int, int>)
 * - 'is_editor'     (bool)
 */

$collection_id   = isset( $args['collection_id'] ) ? absint( $args['collection_id'] ) : 0;
$items           = isset( $args['items'] ) && is_array( $args['items'] ) ? $args['items'] : array();
$visited_ids     = isset( $args['visited_ids'] ) && is_array( $args['visited_ids'] ) ? $args['visited_ids'] : array();
$is_editor       = ! empty( $args['is_editor'] );
$col_title       = isset( $args['title'] ) ? (string) $args['title'] : '';
$section_name    = isset( $args['section_name'] ) ? trim( (string) $args['section_name'] ) : '';
$section_url     = isset( $args['section_url'] ) ? trim( (string) $args['section_url'] ) : '';
$open_in_new_tab = ! empty( $args['open_in_new_tab'] );
$variant         = function_exists( 'sanitize_collection_widget_variant' )
	? sanitize_collection_widget_variant( isset( $args['variant'] ) ? (string) $args['variant'] : '' )
	: 'default';
$variant_class   = 'is-' . sanitize_html_class( $variant );
$link_target     = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';

if ( $collection_id <= 0 ) :
	if ( $is_editor ) :
		?>
		<div class="theme-widget theme-widget-collection is-empty <?php echo esc_attr( $variant_class ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
			<p><?php esc_html_e( 'Select a collection to display on this page.', 'prothom-alo' ); ?></p>
		</div>
		<?php
	endif;
	return;
endif;

if ( empty( $items ) ) :
	if ( $is_editor ) :
		?>
		<div class="theme-widget theme-widget-collection is-empty <?php echo esc_attr( $variant_class ); ?>" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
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
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: collection title */
						__( 'Collection "%s" currently has no items.', 'prothom-alo' ),
						$col_title
					)
				);
				?>
			</p>
		</div>
		<?php
	endif;
	return;
endif;

$variant_partials = array(
	'variant-b' => 'collection-variant-b',
	'variant-c' => 'collection-variant-c',
	'variant-d' => 'collection-variant-d',
	'variant-e' => 'collection-variant-e',
	'variant-f' => 'collection-variant-f',
	'variant-g' => 'collection-variant-g',
	'variant-h' => 'collection-variant-h',
	'variant-i' => 'collection-variant-i',
);
if ( isset( $variant_partials[ $variant ] ) ) :
	get_template_part(
		'template-parts/widgets/widget',
		$variant_partials[ $variant ],
		array_merge(
			$args,
			array(
				'collection_id'   => $collection_id,
				'title'           => $col_title,
				'section_name'    => $section_name,
				'section_url'     => $section_url,
				'open_in_new_tab' => $open_in_new_tab,
				'variant'         => $variant,
				'items'           => $items,
				'visited_ids'     => $visited_ids,
				'is_editor'       => $is_editor,
			)
		)
	);
	return;
endif;
?>
<section class="theme-widget theme-widget-collection <?php echo esc_attr( $variant_class ); ?>" data-collection-id="<?php echo esc_attr( (string) $collection_id ); ?>" data-variant="<?php echo esc_attr( $variant ); ?>">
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
	<div class="collection-widget-items">
		<?php foreach ( $items as $item ) : ?>
			<?php
			$item_type  = isset( $item['type'] ) ? (string) $item['type'] : 'post';
			$vis_class  = function_exists( 'get_collection_item_visibility_classes' )
				? get_collection_item_visibility_classes( $item )
				: '';

			if ( 'collection' === $item_type ) :
				$nested_id   = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
				$nested_html = ( $nested_id > 0 && ! in_array( $nested_id, $visited_ids, true ) )
					? render_collection_widget_markup( $nested_id, array(), $visited_ids )
					: '';
				if ( '' !== trim( $nested_html ) ) :
					?>
					<div class="<?php echo esc_attr( trim( 'collection-widget-item collection-widget-nested ' . $vis_class ) ); ?>">
						<?php echo $nested_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<?php
				endif;
				continue;
			endif;

			if ( 'sidebar' === $item_type ) :
				$sidebar_id   = isset( $item['sidebarId'] ) ? sanitize_key( (string) $item['sidebarId'] ) : '';
				$sidebar_html = ( '' !== $sidebar_id && function_exists( 'render_embedded_collection_sidebar' ) )
					? render_embedded_collection_sidebar( $sidebar_id )
					: '';
				if ( '' !== trim( $sidebar_html ) ) :
					if ( '' !== $vis_class ) :
						?>
						<div class="<?php echo esc_attr( trim( 'collection-widget-sidebar-vis ' . $vis_class ) ); ?>">
							<?php echo $sidebar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<?php
					else :
						// Emit widget area children directly with no outer wrapper so each widget acts as a collection item.
						echo $sidebar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					endif;
				endif;
				continue;
			endif;

			if ( 'widget' === $item_type ) :
				$widget_id       = isset( $item['widgetId'] ) ? (string) $item['widgetId'] : '';
				$widget_instance = isset( $item['instance'] ) && is_array( $item['instance'] ) ? $item['instance'] : array();
				$widget_content  = isset( $item['content'] ) ? (string) $item['content'] : '';
				$widget_html     = ( '' !== $widget_id && function_exists( 'render_embedded_collection_widget' ) )
					? render_embedded_collection_widget( $widget_id, $widget_instance, $widget_content )
					: '';
				if ( '' !== trim( $widget_html ) ) :
					?>
					<div class="<?php echo esc_attr( trim( 'collection-widget-item collection-widget-embedded-widget ' . $vis_class ) ); ?>">
						<?php echo $widget_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<?php
				endif;
				continue;
			endif;

			$post_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $post_id <= 0 ) {
				continue;
			}

			$post_status = get_post_status( $post_id );
			if ( 'publish' !== $post_status && ! current_user_can( 'read_post', $post_id ) ) {
				continue;
			}

			$permalink                = get_permalink( $post_id );
			$image_id                 = isset( $item['imageId'] ) ? absint( $item['imageId'] ) : 0;
			$is_header_card_variant   = ( 'variant-a' === $variant )
				|| ( 'default' === $variant && function_exists( 'is_rendering_header_right_area' ) && is_rendering_header_right_area() );
			$skip_mobile_header_media = $is_header_card_variant
				&& function_exists( 'is_rendering_header_right_mobile_slot' )
				&& is_rendering_header_right_mobile_slot();

			if ( $image_id <= 0 || $skip_mobile_header_media ) {
				$image_html = '';
			} elseif ( $is_header_card_variant && function_exists( 'render_header_story_responsive_image' ) ) {
				$image_html = render_header_story_responsive_image(
					$image_id,
					array(
						'class'   => 'collection-widget-img',
						'loading' => 'lazy',
					)
				);
			} else {
				$image_html = wp_get_attachment_image(
					$image_id,
					'medium_large',
					false,
					array(
						'class'   => 'collection-widget-img',
						'loading' => 'lazy',
					)
				);
			}
			$item_title   = isset( $item['title'] ) ? (string) $item['title'] : '';
			$excerpt      = isset( $item['excerpt'] ) ? (string) $item['excerpt'] : '';
			$meta_text    = isset( $item['meta'] ) ? (string) $item['meta'] : '';
			$badge_meta   = function_exists( 'get_post_template_badge_meta' ) ? get_post_template_badge_meta( $post_id ) : null;
			$badge_prefix = '';
			if ( is_array( $badge_meta ) ) {
				$badge_svg    = function_exists( 'get_header_svg_icon' )
					? get_header_svg_icon( $badge_meta['icon'], 'collection-post-media-svg' )
					: '';
				$badge_prefix = '<span class="collection-post-media-badge">'
					. '<span class="collection-post-media-icon" aria-hidden="true">' . $badge_svg . '</span>'
					. '<span class="collection-post-media-label">' . esc_html( $badge_meta['label'] ) . '</span>'
					. '</span>';
			}
			$article_classes = trim(
				'collection-widget-item collection-widget-post'
				. ( is_array( $badge_meta ) ? ' is-media-template is-' . $badge_meta['template'] . '-template' : '' )
				. ( '' !== $vis_class ? ' ' . $vis_class : '' )
			);
			?>
			<article class="<?php echo esc_attr( $article_classes ); ?>">
				<?php if ( '' !== $image_html ) : ?>
					<?php if ( $permalink ) : ?>
						<a class="collection-widget-media" href="<?php echo esc_url( $permalink ); ?>">
							<?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php else : ?>
						<div class="collection-widget-media">
							<?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>
				<div class="collection-widget-body">
					<h3 class="collection-widget-title">
						<?php if ( $permalink ) : ?>
							<a href="<?php echo esc_url( $permalink ); ?>"><?php echo $badge_prefix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="collection-post-title-text"><?php echo esc_html( $item_title ); ?></span></a>
						<?php else : ?>
							<?php echo $badge_prefix; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="collection-post-title-text"><?php echo esc_html( $item_title ); ?></span>
						<?php endif; ?>
					</h3>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="collection-widget-excerpt"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $meta_text ) : ?>
						<div class="collection-widget-meta"><?php echo esc_html( $meta_text ); ?></div>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
