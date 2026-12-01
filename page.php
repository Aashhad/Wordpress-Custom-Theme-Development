<?php
/**
 * Default page template.
 */
get_header();
?>
<main class="site-main single-page">
	<?php while ( have_posts() ) : the_post(); ?>

		<section class="page-hero">
			<div class="container">
				<?php zaltyx_breadcrumbs(); ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<div class="archive-description"><?php the_excerpt(); ?></div>
				<?php endif; ?>
			</div>
		</section>

		<div class="container narrow">
			<article <?php post_class( 'entry' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="entry-thumb"><?php the_post_thumbnail( 'full' ); ?></figure>
				<?php endif; ?>
				<div class="entry-content">
					<?php the_content(); ?>
					<?php wp_link_pages(); ?>
				</div>
			</article>
		</div>

	<?php endwhile; ?>
</main>
<?php
get_footer();
