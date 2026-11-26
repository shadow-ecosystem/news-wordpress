<?php
/**
 * Main WordPress header template.
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
if ( function_exists( 'is_header_variant_a' ) && is_header_variant_a() ) {
	get_template_part( 'template-parts/header/header', 'variant-a' );
}
?>
