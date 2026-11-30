<?php
/**
 * Category header partial displaying the red H1 section heading and bulleted subcategory bar.
 *
 * Expects $args:
 * - 'term_name'     (string)
 * - 'term_url'      (string)
 * - 'subcategories' (array<int, WP_Term>)
 */

$term_name     = isset( $args['term_name'] ) ? trim( (string) $args['term_name'] ) : '';
$term_url      = isset( $args['term_url'] ) ? (string) $args['term_url'] : '';
$subcategories = isset( $args['subcategories'] ) && is_array( $args['subcategories'] ) ? $args['subcategories'] : array();
?>
<header class="cat-meta-wrapper">
	<div class="cat-headers-row">
		<div class="cat-title-wrap">
			<?php if ( '' !== $term_url ) : ?>
				<a class="cat-title-link" href="<?php echo esc_url( $term_url ); ?>">
					<h1 class="cat-heading"><?php echo esc_html( $term_name ); ?></h1>
				</a>
			<?php else : ?>
				<h1 class="cat-heading"><?php echo esc_html( $term_name ); ?></h1>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $subcategories ) ) : ?>
		<nav aria-label="<?php esc_attr_e( 'Subcategories', 'prothom-alo' ); ?>">
			<ul class="cat-sub-sections">
				<?php foreach ( $subcategories as $child_term ) : ?>
					<?php if ( $child_term instanceof WP_Term ) : ?>
						<?php $child_url = get_category_link( $child_term->term_id ); ?>
						<?php if ( '' !== $child_url && ! is_wp_error( $child_url ) ) : ?>
							<li class="cat-sub-item">
								<a class="cat-sub-link" href="<?php echo esc_url( $child_url ); ?>">
									<?php echo esc_html( $child_term->name ); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
