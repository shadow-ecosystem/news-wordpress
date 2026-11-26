<?php
/**
 * Header Variant A template partial.
 */

$header_actions     = function_exists( 'get_header_action_items' ) ? get_header_action_items() : array();
$mobile_search      = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'search' ) : null;
$mobile_login       = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'user' ) : null;
$mobile_search_icon = ( $mobile_search && function_exists( 'get_action_icon_markup' ) ) ? get_action_icon_markup( $mobile_search ) : '';
$show_mobile_search = ( '' !== $mobile_search_icon );
$sticky_enabled     = get_theme_mod( 'theme_header_sticky', false ) ? '1' : '0';
?>
<div class="header-headroom-wrap" data-sticky-header="<?php echo esc_attr( $sticky_enabled ); ?>">
	<div class="header-headroom-spacer" aria-hidden="true"></div>
	<header class="site-header headroom--unfixed">
		<!-- Row 1: Logo + Mobile Search/Login -->
		<div class="header-brand-row">
			<div class="header-brand-inner">
				<?php
				if ( function_exists( 'render_brand_logo' ) ) {
					render_brand_logo( 'header' );
				}
				?>

				<?php if ( $show_mobile_search || $mobile_login ) : ?>
					<div class="header-mobile-utilities">
						<?php if ( $show_mobile_search ) : ?>
							<a class="header-mobile-search"<?php echo format_link_attributes( array( 'href' => $mobile_search['url'], 'target' => $mobile_search['target'], 'rel' => $mobile_search['rel'] ) ); ?> aria-label="<?php echo esc_attr( $mobile_search['title'] ); ?>">
								<?php echo $mobile_search_icon; ?>
							</a>
						<?php endif; ?>

						<?php if ( $show_mobile_search && $mobile_login ) : ?>
							<div class="header-mobile-divider" aria-hidden="true"></div>
						<?php endif; ?>

						<?php if ( $mobile_login ) : ?>
							<div class="header-mobile-login-wrap">
								<a class="header-mobile-login"<?php echo format_link_attributes( array( 'href' => $mobile_login['url'], 'target' => $mobile_login['target'], 'rel' => $mobile_login['rel'] ) ); ?>>
									<?php echo get_action_icon_markup( $mobile_login ); ?>
									<span class="header-action-login-btn"><span class="header-mobile-login-label"><?php echo esc_html( $mobile_login['title'] ); ?></span></span>
								</a>
							</div>
						<?php endif; ?>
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
</div>

<?php get_template_part( 'template-parts/header/drawer', 'variant-a', array( 'header_actions' => $header_actions ) ); ?>
