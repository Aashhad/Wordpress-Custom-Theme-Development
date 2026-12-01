<?php
/**
 * Template Name: About
 * Used automatically for the page with slug "about".
 * All text comes from the page editor (Dashboard → Pages → About).
 * Styles: assets/css/about.css
 */
get_header();
?>
<main class="site-main about-page">
	<?php while ( have_posts() ) : the_post(); ?>

		<section class="about-hero">
			<div class="container">
				<?php zaltyx_breadcrumbs(); ?>
				<span class="eyebrow-label">About <?php echo esc_html( zaltyx_brand() ); ?></span>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="about-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</section>

		<div class="about-content">
			<?php the_content(); ?>
		</div>

	<?php endwhile; ?>
</main>
<?php
get_footer();
