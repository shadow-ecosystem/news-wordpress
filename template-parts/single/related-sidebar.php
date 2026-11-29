<?php
/**
 * News Details right-rail related stories partial (stacked sticky list on desktop, horizontal list on mobile).
 *
 * Expects $args:
 * - 'primary_cat' (WP_Term|null)
 * - 'stories'     (array<int, array<string, mixed>>)
 */

$primary_cat = isset( $args['primary_cat'] ) && ( $args['primary_cat'] instanceof WP_Term ) ? $args['primary_cat'] : null;
$stories     = isset( $args['stories'] ) && is_array( $args['stories'] ) ? $args['stories'] : array();

if ( empty( $stories ) || ! function_exists( 'render_single_post_rail_card' ) ) {
	return;
}

$section_heading = $primary_cat
	? sprintf( '%s নিয়ে আরও পড়ুন', $primary_cat->name )
	: __( 'আরও পড়ুন', 'prothom-alo' );

$top_stories    = array_slice( $stories, 0, 2 );
$sticky_stories = array_slice( $stories, 2, 2 );
?>
<div class="sn-related-rail-wrap">
	<h2 class="sn-rail-title">
		<span class="sn-rail-title-inner"><?php echo esc_html( $section_heading ); ?></span>
	</h2>

	<div class="sn-rail-cards">
		<?php
		foreach ( $top_stories as $story ) {
			echo render_single_post_rail_card( $story ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
	</div>

	<?php if ( ! empty( $sticky_stories ) ) : ?>
		<div class="sn-rail-sticky">
			<div class="sn-rail-cards">
				<?php
				foreach ( $sticky_stories as $story ) {
					echo render_single_post_rail_card( $story ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
