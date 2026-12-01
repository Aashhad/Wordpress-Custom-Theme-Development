<?php
/**
 * Single post / custom post type entry.
 * Shows every linked term (all taxonomies) and related entries that share terms.
 */
get_header();
?>
<main class="site-main single-page">
	<?php while ( have_posts() ) : the_post(); ?>

		<section class="page-hero">
			<div class="container">
				<?php zaltyx_breadcrumbs(); ?>
				<h1><?php the_title(); ?></h1>
				<p class="post-meta">
					<?php echo esc_html( get_the_date() ); ?> · <?php the_author_posts_link(); ?>
				</p>
			</div>
		</section>

		<?php $zaltyx_has_sidebar = is_active_sidebar( 'sidebar' ); ?>
		<div class="container layout<?php echo $zaltyx_has_sidebar ? ' has-aside' : ' narrow'; ?>">
			<article <?php post_class( 'layout-main entry' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="entry-thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
				<?php endif; ?>

				<div class="entry-content">
					<?php the_content(); ?>
					<?php wp_link_pages(); ?>
				</div>

				<?php zaltyx_post_terms(); ?>

				<nav class="post-nav">
					<div><?php previous_post_link( '%link', '‹ %title' ); ?></div>
					<div><?php next_post_link( '%link', '%title ›' ); ?></div>
				</nav>
			</article>

			<?php if ( $zaltyx_has_sidebar ) : ?>
				<aside class="layout-aside">
					<?php get_sidebar(); ?>
				</aside>
			<?php endif; ?>
		</div>

		<?php
		$zaltyx_related = zaltyx_related_posts( get_the_ID(), 3 );
		if ( $zaltyx_related->have_posts() ) :
			?>
			<section class="related container">
				<h2>Related</h2>
				<div class="card-grid">
					<?php
					while ( $zaltyx_related->have_posts() ) :
						$zaltyx_related->the_post();
						get_template_part( 'template-parts/card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( comments_open() || get_comments_number() ) : ?>
			<div class="container comments-wrap"><?php comments_template(); ?></div>
		<?php endif; ?>

	<?php endwhile; ?>
</main>
<?php
get_footer();
