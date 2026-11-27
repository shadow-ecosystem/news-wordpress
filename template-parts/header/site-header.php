<?php
/**
 * Site header template partial.
 */

$header_actions = function_exists( 'get_header_action_items' ) ? get_header_action_items() : array();
$mobile_actions = function_exists( 'get_mobile_header_action_items' ) ? get_mobile_header_action_items( $header_actions ) : array();
$sticky_enabled = ( function_exists( 'is_sticky_header_enabled' ) ? is_sticky_header_enabled() : false ) ? '1' : '0';
?>
<div class="header-headroom-wrap" data-sticky-header="<?php echo esc_attr( $sticky_enabled ); ?>">
	<div class="header-headroom-spacer" aria-hidden="true"></div>
	<header class="site-header headroom--unfixed">
		<!-- Row 1: Logo + Header Right Widget Area + Mobile Actions -->
		<div class="header-brand-row">
			<div class="header-brand-inner">
				<?php
				if ( function_exists( 'render_brand_logo' ) ) {
					render_brand_logo( 'header' );
				}

				if ( function_exists( 'render_header_right_widget_slot' ) ) {
					echo render_header_right_widget_slot( 'desktop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>

				<?php if ( ! empty( $mobile_actions ) ) : ?>
					<div class="header-mobile-utilities">
						<?php foreach ( $mobile_actions as $index => $mobile_action ) : ?>
							<?php if ( $index > 0 ) : ?>
								<div class="header-mobile-divider" aria-hidden="true"></div>
							<?php endif; ?>
							<?php
							if ( function_exists( 'render_mobile_header_action_item' ) ) {
								render_mobile_header_action_item( $mobile_action );
							}
							?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- Row 2: Main Navigation + Boxed Utility Actions -->
		<div class="header-nav-row">
			<div class="header-nav-inner">
				<div class="header-main-nav-wrap">
					<nav class="header-main-nav" aria-label="<?php esc_attr_e( 'Main Menu', 'prothom-alo' ); ?>">
						<?php
						if ( function_exists( 'render_primary_menu' ) ) {
							render_primary_menu();
						}
						?>
					</nav>
				</div>

				<div class="header-actions">
					<?php
					foreach ( $header_actions as $action ) {
						if ( function_exists( 'render_header_action_item' ) ) {
							render_header_action_item( $action );
						}
					}
					?>

					<button type="button" class="header-action-hamburger" data-drawer-open aria-label="<?php esc_attr_e( 'Open Menu', 'prothom-alo' ); ?>" aria-expanded="false" aria-controls="header-drawer">
						<?php echo function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'hamburger', 'header-icon-hamburger' ) : ''; ?>
					</button>
				</div>
			</div>
		</div>
	</header>
	<?php
	if ( function_exists( 'render_header_right_widget_slot' ) ) {
		echo render_header_right_widget_slot( 'mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</div>

<?php get_template_part( 'template-parts/header/header', 'drawer', array( 'header_actions' => $header_actions ) ); ?>
