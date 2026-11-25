<?php
/**
 * Theme bootstrap file loading modular theme features.
 */

$theme_modules = array(
	'/inc/theme-setup.php',
	'/inc/post-labels.php',
	'/inc/taxonomy-labels.php',
	'/inc/navigation.php',
	'/inc/svg-upload.php',
	'/inc/customizer.php',
	'/inc/integrations.php',
);

foreach ( $theme_modules as $module_path ) {
	$full_path = get_template_directory() . $module_path;
	if ( file_exists( $full_path ) ) {
		require_once $full_path;
	}
}
