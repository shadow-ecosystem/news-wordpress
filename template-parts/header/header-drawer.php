<?php
/**
 * Full-screen Hamburger Menu Drawer template partial.
 *
 * Left column reflects the WordPress Hamburger Menu location:
 * - Childless top-level items render horizontally in `.drawer-quick-links`.
 * - Parent items with children render as accordion/category rows in `.drawer-category-table`.
 * - Unlinked parent items with children render with the placeholder `আরও` design.
 * Right sidebar remains static for now using theme image assets.
 */

$drawer_sections = function_exists( 'get_hamburger_menu_sections' )
	? get_hamburger_menu_sections()
	: array(
		'quick_links'   => array(),
		'category_rows' => array(),
	);
$quick_links     = $drawer_sections['quick_links'];
$category_rows   = $drawer_sections['category_rows'];
$header_actions  = ! empty( $args['header_actions'] ) && is_array( $args['header_actions'] )
	? $args['header_actions']
	: ( function_exists( 'get_header_action_items' ) ? get_header_action_items() : array() );
$mobile_epaper   = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'epaper' ) : null;
$mobile_globe    = function_exists( 'find_header_utility_action' ) ? find_header_utility_action( $header_actions, 'globe' ) : null;
$images_uri      = get_template_directory_uri() . '/assets/images/';
?>
<div id="header-drawer" class="header-drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php esc_attr_e( 'Full Navigation Menu', 'prothom-alo' ); ?>">
	<div class="drawer-topbar">
		<div class="drawer-topbar-inner">
			<?php
			if ( function_exists( 'render_brand_logo' ) ) {
				render_brand_logo( 'drawer' );
			}
			?>
			<button type="button" class="drawer-close-btn" data-drawer-close aria-label="<?php esc_attr_e( 'Close Menu', 'prothom-alo' ); ?>">
				<?php echo function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'close' ) : ''; ?>
			</button>
		</div>
	</div>

	<div class="drawer-scroll-body">
		<div class="drawer-body">
			<div class="drawer-directory">
				<?php if ( ! empty( $quick_links ) ) : ?>
					<nav class="drawer-quick-links" aria-label="<?php esc_attr_e( 'Quick Links', 'prothom-alo' ); ?>">
						<?php foreach ( $quick_links as $quick_link ) : ?>
							<?php
							$ql_color = function_exists( 'build_menu_color_attributes' )
								? build_menu_color_attributes(
									isset( $quick_link['bg_color'] ) ? $quick_link['bg_color'] : '',
									isset( $quick_link['text_color'] ) ? $quick_link['text_color'] : ''
								)
								: array( 'classes' => array(), 'style' => '' );
							$ql_classes = array_merge( array( 'drawer-quick-link' ), $ql_color['classes'] );
							?>
							<?php $ql_label = function_exists( 'format_drawer_menu_label' ) ? format_drawer_menu_label( $quick_link ) : '<span>' . esc_html( $quick_link['title'] ) . '</span>'; ?>
							<?php if ( ! empty( $quick_link['is_unlinked'] ) ) : ?>
								<?php $ql_classes[] = 'is-unlinked'; ?>
								<span class="<?php echo esc_attr( implode( ' ', $ql_classes ) ); ?>"<?php echo $ql_color['style']; ?>><?php echo $ql_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<?php else : ?>
								<a class="<?php echo esc_attr( implode( ' ', $ql_classes ) ); ?>"<?php echo format_link_attributes( array( 'href' => $quick_link['url'], 'target' => $quick_link['target'], 'rel' => $quick_link['rel'], 'title' => $quick_link['attr_title'] ) ); ?><?php echo $ql_color['style']; ?>><?php echo $ql_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php if ( ! empty( $category_rows ) ) : ?>
					<div class="drawer-category-table-wrap">
						<table class="drawer-category-table">
							<?php foreach ( $category_rows as $row ) : ?>
								<?php
								$row_color = function_exists( 'build_menu_color_attributes' )
									? build_menu_color_attributes(
										isset( $row['bg_color'] ) ? $row['bg_color'] : '',
										isset( $row['text_color'] ) ? $row['text_color'] : ''
									)
									: array( 'classes' => array(), 'style' => '' );
								$title_classes = array_merge( array( 'drawer-category-title' ), $row_color['classes'] );
								?>
								<tr class="drawer-category-row">
									<td class="drawer-category-cell-title">
										<?php $row_label = function_exists( 'format_drawer_menu_label' ) ? format_drawer_menu_label( $row ) : '<span>' . esc_html( $row['title'] ) . '</span>'; ?>
										<?php if ( ! empty( $row['is_placeholder'] ) ) : ?>
											<?php $title_classes[] = 'is-placeholder'; ?>
											<span class="<?php echo esc_attr( implode( ' ', $title_classes ) ); ?>"<?php echo $row_color['style']; ?>><?php echo $row_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										<?php else : ?>
											<a class="<?php echo esc_attr( implode( ' ', $title_classes ) ); ?>"<?php echo format_link_attributes( array( 'href' => $row['url'], 'target' => $row['target'], 'rel' => $row['rel'], 'title' => $row['attr_title'] ) ); ?><?php echo $row_color['style']; ?>><?php echo $row_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
										<?php endif; ?>
									</td>
									<td class="drawer-category-cell-arrow">
										<?php
										$chevron_class = ! empty( $row['is_placeholder'] )
											? 'drawer-category-chevron is-placeholder'
											: 'drawer-category-chevron';
										?>
										<button type="button" class="drawer-accordion-toggle" data-accordion-toggle aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( __( '%s Subcategories', 'prothom-alo' ), $row['title'] ) ); ?>">
											<?php echo function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'chevron', $chevron_class ) : ''; ?>
										</button>
									</td>
									<td class="drawer-sublinks-wrap">
										<div class="drawer-sublinks">
											<?php foreach ( $row['children'] as $sublink ) : ?>
												<?php
												$sub_color = function_exists( 'build_menu_color_attributes' )
													? build_menu_color_attributes(
														isset( $sublink['bg_color'] ) ? $sublink['bg_color'] : '',
														isset( $sublink['text_color'] ) ? $sublink['text_color'] : ''
													)
													: array( 'classes' => array(), 'style' => '' );
												$sub_classes = array_merge( array( 'drawer-sublink' ), $sub_color['classes'] );
												?>
												<?php $sub_label = function_exists( 'format_drawer_menu_label' ) ? format_drawer_menu_label( $sublink ) : '<span>' . esc_html( $sublink['title'] ) . '</span>'; ?>
												<?php if ( ! empty( $sublink['is_unlinked'] ) ) : ?>
													<?php $sub_classes[] = 'is-unlinked'; ?>
													<span class="<?php echo esc_attr( implode( ' ', $sub_classes ) ); ?>"<?php echo $sub_color['style']; ?>><?php echo $sub_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<?php else : ?>
													<a class="<?php echo esc_attr( implode( ' ', $sub_classes ) ); ?>"<?php echo format_link_attributes( array( 'href' => $sublink['url'], 'target' => $sublink['target'], 'rel' => $sublink['rel'], 'title' => $sublink['attr_title'] ) ); ?><?php echo $sub_color['style']; ?>><?php echo $sub_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
												<?php endif; ?>
											<?php endforeach; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( $mobile_epaper || $mobile_globe ) : ?>
					<div class="drawer-mobile-footer">
						<?php if ( $mobile_epaper ) : ?>
							<?php
							$epaper_icon_html = function_exists( 'get_action_icon_markup' ) ? get_action_icon_markup( $mobile_epaper, 'header-icon-epaper' ) : '';
							$epaper_color     = function_exists( 'build_menu_color_attributes' )
								? build_menu_color_attributes(
									isset( $mobile_epaper['bg_color'] ) ? $mobile_epaper['bg_color'] : '',
									isset( $mobile_epaper['text_color'] ) ? $mobile_epaper['text_color'] : ''
								)
								: array( 'classes' => array(), 'style' => '' );
							$epaper_cls       = array_merge(
								array( 'drawer-mobile-footer-link', 'drawer-mobile-footer-epaper' ),
								'' === $epaper_icon_html ? array( 'no-icon' ) : array(),
								$epaper_color['classes']
							);
							?>
							<a class="<?php echo esc_attr( implode( ' ', $epaper_cls ) ); ?>"<?php echo format_link_attributes( array( 'href' => $mobile_epaper['url'], 'target' => $mobile_epaper['target'], 'rel' => $mobile_epaper['rel'] ) ); ?><?php echo $epaper_color['style']; ?>>
								<?php echo $epaper_icon_html; ?>
								<span><?php echo esc_html( $mobile_epaper['title'] ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( $mobile_globe ) : ?>
							<?php
							$globe_icon_html = function_exists( 'get_action_icon_markup' ) ? get_action_icon_markup( $mobile_globe, 'header-icon-globe' ) : '';
							$globe_bg        = ( empty( $mobile_globe['fallback_footer_plain'] ) && isset( $mobile_globe['bg_color'] ) ) ? $mobile_globe['bg_color'] : '';
							$globe_color     = function_exists( 'build_menu_color_attributes' )
								? build_menu_color_attributes(
									$globe_bg,
									isset( $mobile_globe['text_color'] ) ? $mobile_globe['text_color'] : ''
								)
								: array( 'classes' => array(), 'style' => '' );
							$globe_cls       = array_merge(
								array( 'drawer-mobile-footer-link', 'drawer-mobile-footer-eng' ),
								'' === $globe_icon_html ? array( 'no-icon' ) : array(),
								$globe_color['classes']
							);
							?>
							<a class="<?php echo esc_attr( implode( ' ', $globe_cls ) ); ?>"<?php echo format_link_attributes( array( 'href' => $mobile_globe['url'], 'target' => $mobile_globe['target'], 'rel' => $mobile_globe['rel'] ) ); ?><?php echo $globe_color['style']; ?>>
								<?php echo $globe_icon_html; ?>
								<span><?php echo esc_html( $mobile_globe['title'] ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<aside class="drawer-sidebar" aria-label="<?php esc_attr_e( 'Additional Information', 'prothom-alo' ); ?>">
				<div class="drawer-sidebar-inner">
					<div class="drawer-cta-pair">
						<a class="drawer-cta-btn drawer-cta-login" href="<?php echo esc_url( is_user_logged_in() ? get_edit_profile_url() : wp_login_url() ); ?>">
							<span class="drawer-cta-login-inner">
								<?php echo function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'user', 'header-icon-user' ) : ''; ?>
								<span class="drawer-cta-login-btn">Login</span>
							</span>
						</a>
						<a class="drawer-cta-btn drawer-cta-search" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>">
							<?php echo function_exists( 'get_header_svg_icon' ) ? get_header_svg_icon( 'search', 'drawer-cta-search-icon' ) : ''; ?>
							<span>খুঁজুন</span>
						</a>
					</div>

					<div class="drawer-social-section">
						<p class="drawer-section-label">অনুসরণ করুন</p>
						<div class="drawer-social-row">
							<a class="drawer-social-link" href="#facebook" aria-label="Facebook">
								<svg class="social-svg-default" width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<circle cx="15.999" cy="16" r="12.833" stroke="#000" stroke-opacity=".12"></circle>
									<path fill-rule="evenodd" clip-rule="evenodd" d="M15.172 10.505A4 4 0 0 1 18 9.333h2.667v4H18v1.334h2.667l-.667 4h-2V24h-4v-5.333h-2V14.667h2v-1.334a4 4 0 0 1 1.172-2.828zm2.828.162a2.667 2.667 0 0 0-2.667 2.666V16h-2v1.333h2v5.334h1.334v-5.334h2.146L19.146 16h-2.48v-2.667A1.333 1.333 0 0 1 18 12h1.333v-1.333H18z" fill="#1877F2"></path>
								</svg>
								<svg class="social-svg-hover" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<circle fill="#1877F2" cx="12" cy="12" r="10"></circle>
									<path fill="#FFFFFF" d="M13.25,12.938h1.562l0.625-2.5H13.25v-1.25c0-0.644,0-1.25,1.25-1.25h0.938v-2.1 c-0.204-0.027-0.973-0.088-1.786-0.088c-1.697,0-2.902,1.036-2.902,2.937v1.75H8.875v2.5h1.875v5.313h2.5V12.938z"></path>
								</svg>
							</a>
							<a class="drawer-social-link" href="#x" aria-label="X">
								<svg class="social-svg-default" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<circle fill="none" stroke="#000000" stroke-opacity="0.12" cx="12" cy="12" r="9.5"></circle>
									<path fill="#0F1419" d="M15.531,7h1.662l-3.63,4.236L17.833,17h-3.343l-2.62-3.495L8.876,17H7.212l3.882-4.531L7,7h3.427 l2.366,3.195L15.531,7z M14.947,15.986h0.92L9.926,7.962H8.937L14.947,15.986z"></path>
								</svg>
								<svg class="social-svg-hover" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<circle fill="#0F1419" cx="12" cy="12" r="10"></circle>
									<path fill="#FFFFFF" d="M15.531,7h1.662l-3.63,4.236L17.833,17h-3.343l-2.62-3.495L8.876,17H7.212l3.882-4.531L7,7h3.427 l2.366,3.195L15.531,7z M14.947,15.986h0.92L9.926,7.962H8.937L14.947,15.986z"></path>
								</svg>
							</a>
							<a class="drawer-social-link" href="#instagram" aria-label="Instagram">
								<svg class="social-svg-default" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<defs>
										<radialGradient id="ig_def_a" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="matrix(0 -16.5179 15.363 0 16.093 29.617)">
											<stop stop-color="#FD5"></stop>
											<stop offset=".1" stop-color="#FD5"></stop>
											<stop offset=".5" stop-color="#FF543E"></stop>
											<stop offset="1" stop-color="#C837AB"></stop>
										</radialGradient>
										<radialGradient id="ig_def_b" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="rotate(75.203 2.35 12.88) scale(19.8615)">
											<stop stop-color="#3771C8"></stop>
											<stop offset=".146" stop-color="#3771C8"></stop>
											<stop offset="1" stop-color="#60F" stop-opacity="0"></stop>
										</radialGradient>
									</defs>
									<circle cx="20" cy="20" r="16.167" stroke="#000" stroke-opacity=".12"></circle>
									<path d="M20 17.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zm0-1.666a4.166 4.166 0 1 1 0 8.333 4.166 4.166 0 0 1 0-8.333zm5.417-.21a1.042 1.042 0 0 1-2.084 0 1.042 1.042 0 0 1 2.084 0zM20 13.335c-2.062 0-2.398.005-3.357.048-.654.03-1.092.118-1.499.276-.361.14-.622.308-.9.586-.28.28-.446.54-.586.901-.158.408-.246.845-.276 1.498-.043.92-.049 1.241-.049 3.357 0 2.062.006 2.398.049 3.358.03.653.118 1.091.276 1.497.14.363.308.624.585.9.28.28.541.448.9.587.411.159.85.247 1.5.277.92.043 1.241.048 3.357.048 2.062 0 2.398-.006 3.357-.048.652-.03 1.091-.119 1.498-.276a2.43 2.43 0 0 0 .9-.586c.28-.28.448-.54.587-.9.158-.41.247-.848.277-1.5.043-.92.048-1.24.048-3.357 0-2.062-.006-2.398-.048-3.357-.031-.652-.12-1.091-.277-1.498a2.427 2.427 0 0 0-.586-.9 2.403 2.403 0 0 0-.9-.587c-.408-.158-.846-.246-1.499-.276-.92-.043-1.241-.048-3.357-.048zm0-1.667c2.264 0 2.547.008 3.436.05.886.041 1.491.181 2.022.387a4.06 4.06 0 0 1 1.477.962c.462.463.748.928.96 1.476.206.53.347 1.136.388 2.023.04.889.05 1.171.05 3.435 0 2.264-.008 2.547-.05 3.436-.04.887-.182 1.491-.387 2.023a4.07 4.07 0 0 1-.961 1.476c-.463.463-.93.749-1.477.961-.53.206-1.136.346-2.022.388-.89.04-1.172.05-3.436.05-2.264 0-2.547-.009-3.435-.05-.887-.041-1.491-.182-2.023-.388a4.074 4.074 0 0 1-1.477-.96 4.088 4.088 0 0 1-.96-1.477c-.207-.532-.347-1.136-.388-2.023-.04-.89-.05-1.172-.05-3.436 0-2.264.008-2.546.05-3.435.04-.888.181-1.492.387-2.023a4.066 4.066 0 0 1 .961-1.476 4.08 4.08 0 0 1 1.477-.962c.531-.206 1.135-.345 2.023-.387.888-.04 1.171-.05 3.435-.05z" fill="#fff"></path>
									<path d="M20 17.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zm0-1.666a4.166 4.166 0 1 1 0 8.333 4.166 4.166 0 0 1 0-8.333zm5.417-.21a1.042 1.042 0 0 1-2.084 0 1.042 1.042 0 0 1 2.084 0zM20 13.335c-2.062 0-2.398.005-3.357.048-.654.03-1.092.118-1.499.276-.361.14-.622.308-.9.586-.28.28-.446.54-.586.901-.158.408-.246.845-.276 1.498-.043.92-.049 1.241-.049 3.357 0 2.062.006 2.398.049 3.358.03.653.118 1.091.276 1.497.14.363.308.624.585.9.28.28.541.448.9.587.411.159.85.247 1.5.277.92.043 1.241.048 3.357.048 2.062 0 2.398-.006 3.357-.048.652-.03 1.091-.119 1.498-.276a2.43 2.43 0 0 0 .9-.586c.28-.28.448-.54.587-.9.158-.41.247-.848.277-1.5.043-.92.048-1.24.048-3.357 0-2.062-.006-2.398-.048-3.357-.031-.652-.12-1.091-.277-1.498a2.427 2.427 0 0 0-.586-.9 2.403 2.403 0 0 0-.9-.587c-.408-.158-.846-.246-1.499-.276-.92-.043-1.241-.048-3.357-.048zm0-1.667c2.264 0 2.547.008 3.436.05.886.041 1.491.181 2.022.387a4.06 4.06 0 0 1 1.477.962c.462.463.748.928.96 1.476.206.53.347 1.136.388 2.023.04.889.05 1.171.05 3.435 0 2.264-.008 2.547-.05 3.436-.04.887-.182 1.491-.387 2.023a4.07 4.07 0 0 1-.961 1.476c-.463.463-.93.749-1.477.961-.53.206-1.136.346-2.022.388-.89.04-1.172.05-3.436.05-2.264 0-2.547-.009-3.435-.05-.887-.041-1.491-.182-2.023-.388a4.074 4.074 0 0 1-1.477-.96 4.088 4.088 0 0 1-.96-1.477c-.207-.532-.347-1.136-.388-2.023-.04-.89-.05-1.172-.05-3.436 0-2.264.008-2.546.05-3.435.04-.888.181-1.492.387-2.023a4.066 4.066 0 0 1 .961-1.476 4.08 4.08 0 0 1 1.477-.962c.531-.206 1.135-.345 2.023-.387.888-.04 1.171-.05 3.435-.05z" fill="url(#ig_def_a)"></path>
									<path d="M20 17.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zm0-1.666a4.166 4.166 0 1 1 0 8.333 4.166 4.166 0 0 1 0-8.333zm5.417-.21a1.042 1.042 0 0 1-2.084 0 1.042 1.042 0 0 1 2.084 0zM20 13.335c-2.062 0-2.398.005-3.357.048-.654.03-1.092.118-1.499.276-.361.14-.622.308-.9.586-.28.28-.446.54-.586.901-.158.408-.246.845-.276 1.498-.043.92-.049 1.241-.049 3.357 0 2.062.006 2.398.049 3.358.03.653.118 1.091.276 1.497.14.363.308.624.585.9.28.28.541.448.9.587.411.159.85.247 1.5.277.92.043 1.241.048 3.357.048 2.062 0 2.398-.006 3.357-.048.652-.03 1.091-.119 1.498-.276a2.43 2.43 0 0 0 .9-.586c.28-.28.448-.54.587-.9.158-.41.247-.848.277-1.5.043-.92.048-1.24.048-3.357 0-2.062-.006-2.398-.048-3.357-.031-.652-.12-1.091-.277-1.498a2.427 2.427 0 0 0-.586-.9 2.403 2.403 0 0 0-.9-.587c-.408-.158-.846-.246-1.499-.276-.92-.043-1.241-.048-3.357-.048zm0-1.667c2.264 0 2.547.008 3.436.05.886.041 1.491.181 2.022.387a4.06 4.06 0 0 1 1.477.962c.462.463.748.928.96 1.476.206.53.347 1.136.388 2.023.04.889.05 1.171.05 3.435 0 2.264-.008 2.547-.05 3.436-.04.887-.182 1.491-.387 2.023a4.07 4.07 0 0 1-.961 1.476c-.463.463-.93.749-1.477.961-.53.206-1.136.346-2.022.388-.89.04-1.172.05-3.436.05-2.264 0-2.547-.009-3.435-.05-.887-.041-1.491-.182-2.023-.388a4.074 4.074 0 0 1-1.477-.96 4.088 4.088 0 0 1-.96-1.477c-.207-.532-.347-1.136-.388-2.023-.04-.89-.05-1.172-.05-3.436 0-2.264.008-2.546.05-3.435.04-.888.181-1.492.387-2.023a4.066 4.066 0 0 1 .961-1.476 4.08 4.08 0 0 1 1.477-.962c.531-.206 1.135-.345 2.023-.387.888-.04 1.171-.05 3.435-.05z" fill="url(#ig_def_b)"></path>
								</svg>
								<svg class="social-svg-hover" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<defs>
										<radialGradient id="ig_hov_a" cx="-131.0306" cy="197.0595" r="1" gradientTransform="matrix(1.213717e-15 -19.8215 -18.4356 -1.128855e-15 3640.2224 -2573.6829)" gradientUnits="userSpaceOnUse">
											<stop offset="0" stop-color="#FFDD55"></stop>
											<stop offset="0.1" stop-color="#FFDD55"></stop>
											<stop offset="0.5" stop-color="#FF543E"></stop>
											<stop offset="1" stop-color="#C837AB"></stop>
										</radialGradient>
										<radialGradient id="ig_hov_b" cx="-99.4879" cy="205.9906" r="1" gradientTransform="matrix(1.7391 8.6879 35.812 -7.1685 -7205.2686 2344.4299)" gradientUnits="userSpaceOnUse">
											<stop offset="0" stop-color="#3771C8"></stop>
											<stop offset="0.128" stop-color="#3771C8"></stop>
											<stop offset="1" stop-color="#6600FF" stop-opacity="0"></stop>
										</radialGradient>
									</defs>
									<path fill="url(#ig_hov_a)" d="M12,22c5.523,0,10-4.477,10-10c0-5.523-4.477-10-10-10C6.477,2,2,6.477,2,12C2,17.523,6.477,22,12,22z"></path>
									<path fill="url(#ig_hov_b)" d="M12,22c5.523,0,10-4.477,10-10c0-5.523-4.477-10-10-10C6.477,2,2,6.477,2,12C2,17.523,6.477,22,12,22z"></path>
									<path fill="#FFFFFF" d="M12.001,5.75c-1.698,0-1.911,0.008-2.577,0.037C8.758,5.818,8.304,5.923,7.907,6.078 c-0.411,0.159-0.76,0.373-1.108,0.721C6.452,7.146,6.238,7.495,6.078,7.906C5.923,8.303,5.818,8.758,5.787,9.423 C5.758,10.089,5.75,10.303,5.75,12s0.008,1.91,0.037,2.576c0.031,0.666,0.136,1.119,0.291,1.517c0.16,0.411,0.373,0.76,0.721,1.107 c0.347,0.347,0.696,0.562,1.107,0.721c0.398,0.154,0.852,0.26,1.517,0.291c0.666,0.031,0.879,0.038,2.577,0.038 s1.91-0.007,2.577-0.038c0.666-0.031,1.12-0.136,1.518-0.291c0.411-0.159,0.759-0.374,1.106-0.721 c0.347-0.347,0.561-0.696,0.721-1.107c0.154-0.398,0.259-0.852,0.291-1.517C18.242,13.91,18.25,13.698,18.25,12 s-0.007-1.911-0.038-2.577c-0.031-0.666-0.137-1.119-0.291-1.517c-0.16-0.411-0.374-0.76-0.721-1.107 c-0.347-0.347-0.696-0.561-1.107-0.721c-0.399-0.154-0.853-0.26-1.518-0.291c-0.667-0.031-0.879-0.038-2.577-0.038H12.001z M11.44,6.876c0.166,0,0.352,0,0.561,0c1.669,0,1.867,0.006,2.526,0.036c0.609,0.028,0.94,0.129,1.161,0.215 c0.292,0.113,0.499,0.249,0.718,0.468c0.219,0.219,0.354,0.427,0.467,0.719c0.086,0.22,0.188,0.551,0.215,1.16 c0.03,0.659,0.036,0.857,0.036,2.525c0,1.668-0.006,1.866-0.036,2.525c-0.028,0.609-0.13,0.94-0.215,1.16 c-0.113,0.292-0.249,0.499-0.467,0.718c-0.219,0.219-0.426,0.354-0.718,0.468c-0.22,0.086-0.551,0.188-1.161,0.216 c-0.659,0.03-0.857,0.036-2.526,0.036c-1.669,0-1.867-0.006-2.526-0.036c-0.609-0.028-0.94-0.13-1.161-0.216 c-0.292-0.113-0.5-0.249-0.719-0.468c-0.219-0.219-0.354-0.427-0.467-0.718c-0.086-0.22-0.188-0.551-0.215-1.16 c-0.03-0.659-0.036-0.857-0.036-2.526c0-1.669,0.006-1.866,0.036-2.525c0.028-0.609,0.129-0.94,0.215-1.161 c0.113-0.292,0.249-0.5,0.467-0.719s0.427-0.354,0.719-0.468C8.534,7.04,8.866,6.938,9.475,6.91c0.576-0.026,0.8-0.034,1.965-0.035 V6.876z M15.337,7.914c-0.414,0-0.75,0.336-0.75,0.75c0,0.414,0.336,0.75,0.75,0.75c0.414,0,0.75-0.336,0.75-0.75 C16.087,8.25,15.751,7.914,15.337,7.914z M12.001,8.791c-1.773,0-3.209,1.437-3.209,3.209s1.437,3.209,3.209,3.209 S15.21,13.773,15.21,12S13.773,8.791,12.001,8.791z M12.001,9.917c1.151,0,2.083,0.933,2.083,2.083s-0.933,2.083-2.083,2.083 c-1.151,0-2.083-0.933-2.083-2.083C9.917,10.849,10.85,9.917,12.001,9.917z"></path>
								</svg>
							</a>
							<a class="drawer-social-link" href="#youtube" aria-label="YouTube">
								<svg class="social-svg-default" width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<circle cx="15.999" cy="16" r="12.833" stroke="#000" stroke-opacity=".12"></circle>
									<path d="M21.004 12.872a.508.508 0 0 0-.337-.37c-.274-.077-1.605-.252-4.417-.252-2.813 0-4.143.175-4.418.252a.508.508 0 0 0-.336.37c-.068.265-.246 1.376-.246 3.128 0 1.753.178 2.863.246 3.129a.507.507 0 0 0 .336.369c.275.077 1.605.252 4.418.252s4.143-.175 4.418-.252a.508.508 0 0 0 .336-.37c.068-.265.246-1.378.246-3.128 0-1.75-.178-2.863-.246-3.128zm1.21-.31C22.5 13.674 22.5 16 22.5 16s0 2.325-.285 3.439a1.756 1.756 0 0 1-1.212 1.263C19.935 21 16.25 21 16.25 21s-3.683 0-4.753-.298a1.756 1.756 0 0 1-1.211-1.263C10 18.325 10 16 10 16s0-2.325.286-3.439c.159-.616.623-1.1 1.211-1.263C12.567 11 16.25 11 16.25 11s3.685 0 4.753.298c.59.166 1.055.65 1.212 1.263zM15 18.187v-4.375L18.75 16 15 18.188z" fill="red"></path>
								</svg>
								<svg class="social-svg-hover" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<path fill="#FF0000" d="M12,2c5.523,0,10,4.477,10,10c0,5.523-4.477,10-10,10C6.477,22,2,17.523,2,12C2,6.477,6.477,2,12,2z"></path>
									<path fill="#FFFFFF" d="M17.964,8.561C18.25,9.675,18.25,12,18.25,12s0,2.325-0.286,3.439c-0.159,0.616-0.623,1.1-1.211,1.264 C15.685,17,12,17,12,17s-3.683,0-4.753-0.298c-0.591-0.166-1.054-0.65-1.211-1.264C5.75,14.325,5.75,12,5.75,12s0-2.325,0.286-3.439 c0.159-0.616,0.623-1.1,1.211-1.264C8.317,7,12,7,12,7s3.685,0,4.753,0.298C17.344,7.464,17.808,7.948,17.964,8.561z M10.75,14.188 L14.5,12l-3.75-2.188V14.188z"></path>
								</svg>
							</a>
							<a class="drawer-social-link" href="#google-news" aria-label="Google News">
								<svg class="social-svg-default" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<circle fill="none" stroke="#000000" stroke-opacity="0.12" cx="12" cy="12" r="9.5"></circle>
									<path fill="#0C9D58" d="M15.939,14.067c0,0.186-0.153,0.338-0.34,0.338H8.401c-0.187,0-0.34-0.152-0.34-0.338V7.004 c0-0.186,0.153-0.338,0.34-0.338h7.199c0.187,0,0.34,0.152,0.34,0.338L15.939,14.067L15.939,14.067z"></path>
									<path opacity="0.2" fill="#004D40" d="M15.939,8.482l-2.698-0.347l2.698,0.724V8.482z"></path>
									<path opacity="0.2" fill="#004D40" d="M12.13,7.035L8.044,8.859l4.515-1.644V7.211 C12.481,7.041,12.287,6.962,12.13,7.035z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M15.599,6.667H8.401c-0.187,0-0.34,0.152-0.34,0.338V7.08 c0-0.186,0.153-0.338,0.34-0.338h7.199c0.187,0,0.34,0.152,0.34,0.338V7.004C15.939,6.819,15.786,6.667,15.599,6.667z"></path>
									<path fill="#EA4335" d="M9.807,13.85c-0.049,0.181,0.048,0.366,0.216,0.411l6.668,1.793c0.167,0.045,0.344-0.067,0.392-0.248 l1.571-5.862c0.049-0.181-0.048-0.366-0.216-0.411l-6.668-1.793c-0.167-0.045-0.344,0.067-0.392,0.248L9.807,13.85z"></path>
									<path opacity="0.2" fill="#3E2723" d="M17.152,12.036l0.351,2.13l-0.351,1.309V12.036z"></path>
									<path opacity="0.2" fill="#3E2723" d="M13.273,8.222l0.314,0.084l0.195,1.315L13.273,8.222z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M18.438,9.533l-6.667-1.793 c-0.167-0.045-0.344,0.067-0.392,0.248L9.808,13.85c-0.003,0.01-0.003,0.02-0.005,0.03l1.559-5.818 c0.049-0.181,0.225-0.293,0.392-0.248l6.668,1.793c0.158,0.042,0.252,0.21,0.221,0.382l0.012-0.045 C18.703,9.762,18.605,9.577,18.438,9.533z"></path>
									<path fill="#FFC107" d="M15.059,13.128c0.064,0.177-0.017,0.369-0.179,0.429l-7.036,2.561c-0.163,0.059-0.348-0.037-0.413-0.213 l-2.076-5.703c-0.064-0.177,0.016-0.369,0.179-0.428l7.036-2.561c0.163-0.059,0.349,0.037,0.413,0.213L15.059,13.128z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M5.382,10.273c-0.064-0.176,0.016-0.369,0.179-0.428l7.036-2.561 c0.161-0.059,0.344,0.035,0.41,0.208l-0.024-0.066c-0.064-0.176-0.25-0.272-0.413-0.213L5.535,9.773 c-0.163,0.059-0.243,0.252-0.179,0.428l2.076,5.703c0.001,0.002,0.002,0.003,0.003,0.005L5.382,10.273z"></path>
									<path fill="#4285F4" d="M17.152,17.235c0,0.188-0.154,0.341-0.341,0.341H7.189c-0.187,0-0.341-0.154-0.341-0.341V9.962 c0-0.187,0.153-0.341,0.341-0.341h9.621c0.188,0,0.341,0.153,0.341,0.341V17.235z"></path>
									<path fill="#FFFFFF" d="M15.314,12.5h-2.879v-0.758h2.879c0.084,0,0.151,0.068,0.151,0.151v0.455 C15.466,12.432,15.398,12.5,15.314,12.5z M15.314,15.379h-2.879v-0.758h2.879c0.084,0,0.151,0.068,0.151,0.151v0.455 C15.466,15.311,15.398,15.379,15.314,15.379z M15.769,13.939h-3.333v-0.758h3.333c0.084,0,0.151,0.068,0.151,0.151v0.454 C15.92,13.871,15.852,13.939,15.769,13.939z"></path>
									<path opacity="0.2" fill="#1A237E" d="M16.81,17.5H7.189c-0.187,0-0.341-0.153-0.341-0.341v0.076 c0,0.188,0.153,0.341,0.341,0.341h9.621c0.188,0,0.341-0.153,0.341-0.341v-0.076C17.152,17.346,16.998,17.5,16.81,17.5z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M7.189,9.697h9.621c0.188,0,0.341,0.153,0.341,0.341V9.962 c0-0.187-0.154-0.341-0.341-0.341H7.189c-0.187,0-0.341,0.153-0.341,0.341v0.076C6.848,9.85,7.002,9.697,7.189,9.697z"></path>
									<path fill="#FFFFFF" d="M9.86,13.258v0.683h0.98c-0.081,0.416-0.447,0.718-0.98,0.718c-0.595,0-1.078-0.503-1.078-1.099 c0-0.595,0.483-1.099,1.078-1.099c0.268,0,0.508,0.092,0.697,0.273v0l0.519-0.519c-0.315-0.294-0.726-0.474-1.216-0.474 c-1.004,0-1.818,0.814-1.818,1.818c0,1.004,0.814,1.818,1.818,1.818c1.05,0,1.741-0.738,1.741-1.777 c0-0.119-0.011-0.234-0.029-0.344H9.86z"></path>
								</svg>
								<svg class="social-svg-hover" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
									<circle fill="#EEEEEE" cx="12" cy="12" r="10"></circle>
									<path fill="#0C9D58" d="M15.939,14.067c0,0.186-0.153,0.338-0.34,0.338H8.401c-0.187,0-0.34-0.152-0.34-0.338V7.004 c0-0.186,0.153-0.338,0.34-0.338h7.199c0.187,0,0.34,0.152,0.34,0.338L15.939,14.067L15.939,14.067z"></path>
									<path opacity="0.2" fill="#004D40" d="M15.939,8.482l-2.698-0.347l2.698,0.724V8.482z"></path>
									<path opacity="0.2" fill="#004D40" d="M12.13,7.035L8.044,8.859l4.515-1.644V7.211 C12.481,7.041,12.287,6.962,12.13,7.035z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M15.599,6.667H8.401c-0.187,0-0.34,0.152-0.34,0.338V7.08 c0-0.186,0.153-0.338,0.34-0.338h7.199c0.187,0,0.34,0.152,0.34,0.338V7.004C15.939,6.819,15.786,6.667,15.599,6.667z"></path>
									<path fill="#EA4335" d="M9.807,13.85c-0.049,0.181,0.048,0.366,0.216,0.411l6.668,1.793c0.167,0.045,0.344-0.067,0.392-0.248 l1.571-5.862c0.049-0.181-0.048-0.366-0.216-0.411l-6.668-1.793c-0.167-0.045-0.344,0.067-0.392,0.248L9.807,13.85z"></path>
									<path opacity="0.2" fill="#3E2723" d="M17.152,12.036l0.351,2.13l-0.351,1.309V12.036z"></path>
									<path opacity="0.2" fill="#3E2723" d="M13.273,8.222l0.314,0.084l0.195,1.315L13.273,8.222z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M18.438,9.533l-6.667-1.793 c-0.167-0.045-0.344,0.067-0.392,0.248L9.808,13.85c-0.003,0.01-0.003,0.02-0.005,0.03l1.559-5.818 c0.049-0.181,0.225-0.293,0.392-0.248l6.668,1.793c0.158,0.042,0.252,0.21,0.221,0.382l0.012-0.045 C18.703,9.762,18.605,9.577,18.438,9.533z"></path>
									<path fill="#FFC107" d="M15.059,13.128c0.064,0.177-0.017,0.369-0.179,0.429l-7.036,2.561c-0.163,0.059-0.348-0.037-0.413-0.213 l-2.076-5.703c-0.064-0.177,0.016-0.369,0.179-0.428l7.036-2.561c0.163-0.059,0.349,0.037,0.413,0.213L15.059,13.128z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M5.382,10.273c-0.064-0.176,0.016-0.369,0.179-0.428l7.036-2.561 c0.161-0.059,0.344,0.035,0.41,0.208l-0.024-0.066c-0.064-0.176-0.25-0.272-0.413-0.213L5.535,9.773 c-0.163,0.059-0.243,0.252-0.179,0.428l2.076,5.703c0.001,0.002,0.002,0.003,0.003,0.005L5.382,10.273z"></path>
									<path fill="#4285F4" d="M17.152,17.235c0,0.188-0.154,0.341-0.341,0.341H7.189c-0.187,0-0.341-0.154-0.341-0.341V9.962 c0-0.187,0.153-0.341,0.341-0.341h9.621c0.188,0,0.341,0.153,0.341,0.341V17.235z"></path>
									<path fill="#FFFFFF" d="M15.314,12.5h-2.879v-0.758h2.879c0.084,0,0.151,0.068,0.151,0.151v0.455 C15.466,12.432,15.398,12.5,15.314,12.5z M15.314,15.379h-2.879v-0.758h2.879c0.084,0,0.151,0.068,0.151,0.151v0.455 C15.466,15.311,15.398,15.379,15.314,15.379z M15.769,13.939h-3.333v-0.758h3.333c0.084,0,0.151,0.068,0.151,0.151v0.454 C15.92,13.871,15.852,13.939,15.769,13.939z"></path>
									<path opacity="0.2" fill="#1A237E" d="M16.81,17.5H7.189c-0.187,0-0.341-0.153-0.341-0.341v0.076 c0,0.188,0.153,0.341,0.341,0.341h9.621c0.188,0,0.341-0.153,0.341-0.341v-0.076C17.152,17.346,16.998,17.5,16.81,17.5z"></path>
									<path opacity="0.2" fill="#FFFFFF" d="M7.189,9.697h9.621c0.188,0,0.341,0.153,0.341,0.341V9.962 c0-0.187-0.154-0.341-0.341-0.341H7.189c-0.187,0-0.341,0.153-0.341,0.341v0.076C6.848,9.85,7.002,9.697,7.189,9.697z"></path>
									<path fill="#FFFFFF" d="M9.86,13.258v0.683h0.98c-0.081,0.416-0.447,0.718-0.98,0.718c-0.595,0-1.078-0.503-1.078-1.099 c0-0.595,0.483-1.099,1.078-1.099c0.268,0,0.508,0.092,0.697,0.273v0l0.519-0.519c-0.315-0.294-0.726-0.474-1.216-0.474 c-1.004,0-1.818,0.814-1.818,1.818c0,1.004,0.814,1.818,1.818,1.818c1.05,0,1.741-0.738,1.741-1.777 c0-0.119-0.011-0.234-0.029-0.344H9.86z"></path>
								</svg>
							</a>
						</div>
					</div>

					<div class="drawer-apps-section">
						<p class="drawer-section-label">মোবাইল অ্যাপস ডাউনলোড করুন</p>
						<div class="drawer-app-badges">
							<a class="drawer-app-badge" href="#google-play">
								<img src="<?php echo esc_url( $images_uri . 'playstore-b.png' ); ?>" alt="Google Play">
								<img src="<?php echo esc_url( $images_uri . 'playstore-c.png' ); ?>" alt="" aria-hidden="true">
							</a>
							<a class="drawer-app-badge" href="#app-store">
								<img src="<?php echo esc_url( $images_uri . 'appstore-b.png' ); ?>" alt="App Store">
								<img src="<?php echo esc_url( $images_uri . 'appstore-c.png' ); ?>" alt="" aria-hidden="true">
							</a>
						</div>
					</div>

					<div class="drawer-initiatives-section">
						<p class="drawer-section-label">প্রথম আলোর অন্যান্য উদ্যোগ</p>
						<div class="drawer-initiatives-grid">
							<a class="drawer-initiative-tile" href="#epaper"><img src="<?php echo esc_url( $images_uri . 'epaper-black.png' ); ?>" alt="প্রথম আলো ই-পেপার"><img src="<?php echo esc_url( $images_uri . 'epaper-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#trust"><img src="<?php echo esc_url( $images_uri . 'trust-black.png' ); ?>" alt="প্রথম আলো ট্রাস্ট"><img src="<?php echo esc_url( $images_uri . 'trust-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#haalfashion"><img src="<?php echo esc_url( $images_uri . 'haalfashion-black.png' ); ?>" alt="হালফ্যাশন"><img src="<?php echo esc_url( $images_uri . 'haalfashion-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#protichinta"><img src="<?php echo esc_url( $images_uri . 'protichinta-black.png' ); ?>" alt="প্রতিচিন্তা"><img src="<?php echo esc_url( $images_uri . 'protichinta-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#kishoralo"><img src="<?php echo esc_url( $images_uri . 'kishoralo-black.png' ); ?>" alt="কিশোর আলো"><img src="<?php echo esc_url( $images_uri . 'kishoralo-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#bigganchinta"><img src="<?php echo esc_url( $images_uri . 'bigganchinta-black.png' ); ?>" alt="বিজ্ঞানচিন্তা"><img src="<?php echo esc_url( $images_uri . 'bigganchinta-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#nagorik"><img src="<?php echo esc_url( $images_uri . 'nagorik-songbad-black.png' ); ?>" alt="নাগরিক সংবাদ"><img src="<?php echo esc_url( $images_uri . 'nagorik-songbad-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#1971"><img src="<?php echo esc_url( $images_uri . 'chironton71-black.png' ); ?>" alt="চিরন্তন ১৯৭১"><img src="<?php echo esc_url( $images_uri . 'chironton71-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#bondhushava"><img src="<?php echo esc_url( $images_uri . 'bondhushava-black.png' ); ?>" alt="বন্ধুসভা"><img src="<?php echo esc_url( $images_uri . 'bondhushava-colored.png' ); ?>" alt="" aria-hidden="true"></a>
							<a class="drawer-initiative-tile" href="#prothoma"><img src="<?php echo esc_url( $images_uri . 'prothoma-black.png' ); ?>" alt="প্রথমা"><img src="<?php echo esc_url( $images_uri . 'prothoma-colored.png' ); ?>" alt="" aria-hidden="true"></a>
						</div>
					</div>

					<div class="drawer-footer-links">
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#about"><span>আমাদের সম্পর্কে</span></a></div>
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#advertise"><span>বিজ্ঞাপন</span></a></div>
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#circulation"><span>সার্কুলেশন</span></a></div>
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#terms"><span>নীতি ও শর্ত</span></a></div>
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#contact"><span>যোগাযোগ</span></a></div>
						<div class="drawer-footer-item"><span class="drawer-footer-dot" aria-hidden="true">&nbsp;•&nbsp;</span><a href="#newsletter"><span>নিউজলেটার</span></a></div>
					</div>
				</div>
			</aside>
		</div>
	</div>
</div>
