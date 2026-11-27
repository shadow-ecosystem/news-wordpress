<?php
/**
 * Site header template partial.
 */

$header_actions     = function_exists( 'get_header_action_items' ) ? get_header_action_items() : array();
$mobile_search      = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'search' ) : null;
$mobile_login       = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'user' ) : null;
$mobile_search_icon = ( $mobile_search && function_exists( 'get_action_icon_markup' ) ) ? get_action_icon_markup( $mobile_search ) : '';
$show_mobile_search = ( '' !== $mobile_search_icon );
$sticky_enabled     = ( function_exists( 'is_sticky_header_enabled' ) ? is_sticky_header_enabled() : false ) ? '1' : '0';

$mobile_search_color = $mobile_search && function_exists( 'build_menu_color_attributes' )
	? build_menu_color_attributes(
		isset( $mobile_search['bg_color'] ) ? $mobile_search['bg_color'] : '',
		isset( $mobile_search['text_color'] ) ? $mobile_search['text_color'] : ''
	)
	: array( 'classes' => array(), 'style' => '' );

$mobile_login_color = $mobile_login && function_exists( 'build_menu_color_attributes' )
	? build_menu_color_attributes(
		isset( $mobile_login['bg_color'] ) ? $mobile_login['bg_color'] : '',
		isset( $mobile_login['text_color'] ) ? $mobile_login['text_color'] : ''
	)
	: array( 'classes' => array(), 'style' => '' );
?>
<div class="header-headroom-wrap" data-sticky-header="<?php echo esc_attr( $sticky_enabled ); ?>">
	<div class="header-headroom-spacer" aria-hidden="true"></div>
	<header class="site-header headroom--unfixed">
		<!-- Row 1: Logo + Header Right Widget Area + Mobile Search/Login -->
		<div class="header-brand-row">
			<div class="header-brand-inner">
				<?php
				if ( function_exists( 'render_brand_logo' ) ) {
					render_brand_logo( 'header' );
				}

				if ( function_exists( 'render_header_right_widget_slot' ) ) {
					$desktop_widget = render_header_right_widget_slot( 'desktop' );
					if ( '' !== $desktop_widget ) {
						echo $desktop_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} elseif ( is_customize_preview() ) {
						echo '<div class="header-right-widget-area" hidden></div>';
					}
				}
				?>

				<?php if ( $show_mobile_search || $mobile_login ) : ?>
					<div class="header-mobile-utilities">
						<?php if ( $show_mobile_search ) : ?>
							<?php $search_cls = implode( ' ', array_merge( array( 'header-mobile-search' ), $mobile_search_color['classes'] ) ); ?>
							<a class="<?php echo esc_attr( $search_cls ); ?>"<?php echo format_link_attributes( array( 'href' => $mobile_search['url'], 'target' => $mobile_search['target'], 'rel' => $mobile_search['rel'] ) ); ?><?php echo $mobile_search_color['style']; ?> aria-label="<?php echo esc_attr( $mobile_search['title'] ); ?>">
								<?php echo $mobile_search_icon; ?>
							</a>
						<?php endif; ?>

						<?php if ( $show_mobile_search && $mobile_login ) : ?>
							<div class="header-mobile-divider" aria-hidden="true"></div>
						<?php endif; ?>

						<?php if ( $mobile_login ) : ?>
							<?php $login_cls = implode( ' ', array_merge( array( 'header-mobile-login' ), $mobile_login_color['classes'] ) ); ?>
							<div class="header-mobile-login-wrap">
								<a class="<?php echo esc_attr( $login_cls ); ?>"<?php echo format_link_attributes( array( 'href' => $mobile_login['url'], 'target' => $mobile_login['target'], 'rel' => $mobile_login['rel'] ) ); ?><?php echo $mobile_login_color['style']; ?>>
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
	<?php
	if ( function_exists( 'render_header_right_widget_slot' ) ) {
		$mobile_widget = render_header_right_widget_slot( 'mobile' );
		if ( '' !== $mobile_widget ) {
			echo $mobile_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} elseif ( is_customize_preview() ) {
			echo '<div class="header-mobile-widget-strip" hidden></div>';
		}
	}
	?>
</div>

<?php get_template_part( 'template-parts/header/header', 'drawer', array( 'header_actions' => $header_actions ) ); ?>
