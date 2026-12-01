<?php
/**
 * Theme bootstrap file loading modular theme features.
 */

$theme_modules = array(
	'/inc/theme-setup.php',
	'/inc/post-types.php',
	'/inc/post-read-counter.php',
	'/inc/single-post.php',
	'/inc/category-archive.php',
	'/inc/post-editor-fields.php',
	'/inc/author-profiles.php',
	'/inc/page-editor-fields.php',
	'/inc/media-fields.php',
	'/inc/image-focus-crop.php',
	'/inc/collection-editor.php',
	'/inc/collection-auto-query.php',
	'/inc/post-templates.php',
	'/inc/icons.php',
	'/inc/assets.php',
	'/inc/navigation.php',
	'/inc/header-navigation.php',
	'/inc/footer-navigation.php',
	'/inc/menu-item-fields.php',
	'/inc/demo-setup.php',
	'/inc/demo-lead-posts.php',
	'/inc/widgets.php',
	'/inc/collection-variant-b.php',
	'/inc/collection-variant-c.php',
	'/inc/collection-variant-d.php',
	'/inc/collection-variant-e.php',
	'/inc/collection-variant-f.php',
	'/inc/collection-variant-g.php',
	'/inc/collection-variant-h.php',
	'/inc/collection-variant-i.php',
	'/inc/split-layout-block.php',
	'/inc/header-widget.php',
	'/inc/custom-sidebars.php',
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
