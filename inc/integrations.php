<?php
/**
 * WordPress Settings -> Integrations submenu page.
 */

if ( ! function_exists( 'register_integrations_settings_page' ) ) {
	/**
	 * Register the Integrations submenu under WordPress Settings.
	 */
	function register_integrations_settings_page() {
		add_options_page(
			__( 'Integrations', 'prothom-alo' ),
			__( 'Integrations', 'prothom-alo' ),
			'manage_options',
			'theme-integrations',
			'render_integrations_settings_page'
		);
	}
}
add_action( 'admin_menu', 'register_integrations_settings_page' );

if ( ! function_exists( 'render_integrations_settings_page' ) ) {
	/**
	 * Render the Integrations settings page.
	 */
	function render_integrations_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php settings_errors(); ?>
			<p><?php esc_html_e( 'Configure third-party integrations for your site here.', 'prothom-alo' ); ?></p>
		</div>
		<?php
	}
}
