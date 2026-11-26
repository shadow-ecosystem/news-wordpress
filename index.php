<?php
/**
 * Main WordPress index template.
 */

get_header();
?>
<main id="primary" class="site-main demo-page-body">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<?php the_title( '<h2>', '</h2>' ); ?>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No content found.', 'prothom-alo' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
