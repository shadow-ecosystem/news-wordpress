<?php
/**
 * Shared Author Profile & Archive template for both WordPress Users and Authors taxonomy profiles (/author/[slug]/).
 */

$author_profile = function_exists( 'get_active_archive_author_profile' ) ? get_active_archive_author_profile() : null;

get_header();
?>
<main id="primary" class="site-main demo-page-body author-archive-page">
	<?php if ( is_array( $author_profile ) ) : ?>
		<header class="author-profile-card">
			<?php if ( '' !== $author_profile['avatar_html'] ) : ?>
				<div class="author-profile-avatar">
					<?php echo $author_profile['avatar_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>
			<div class="author-profile-details">
				<div class="author-profile-heading-row">
					<h1 class="author-profile-name"><?php echo esc_html( $author_profile['name'] ); ?></h1>
					<?php if ( '' !== $author_profile['designation'] ) : ?>
						<span class="author-profile-designation"><?php echo esc_html( $author_profile['designation'] ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( '' !== trim( wp_strip_all_tags( $author_profile['bio'] ) ) ) : ?>
					<div class="author-profile-bio">
						<?php echo wp_kses_post( wpautop( $author_profile['bio'] ) ); ?>
					</div>
				<?php endif; ?>
			</div>
		</header>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="author-archive-list">
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'author-archive-item' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="author-archive-thumb" href="<?php the_permalink(); ?>">
							<?php the_post_thumbnail( 'medium_large', array( 'class' => 'author-archive-img', 'loading' => 'lazy' ) ); ?>
						</a>
					<?php endif; ?>
					<div class="author-archive-body">
						<h2 class="author-archive-title">
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</h2>
						<?php if ( has_excerpt() || '' !== trim( (string) get_the_excerpt() ) ) : ?>
							<p class="author-archive-excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
						<?php endif; ?>
						<time class="author-archive-time" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		the_posts_pagination(
			array(
				'prev_text' => __( 'Previous', 'prothom-alo' ),
				'next_text' => __( 'Next', 'prothom-alo' ),
			)
		);
		?>
	<?php else : ?>
		<p class="author-archive-empty"><?php esc_html_e( 'No articles published under this author yet.', 'prothom-alo' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
