<?php
/**
 * Shared body for archive.php, category.php, taxonomy.php.
 * Term pages get breadcrumbs, a term image, and links to
 * child / sibling / related terms of the other taxonomies.
 */
$zaltyx_term = ( is_category() || is_tag() || is_tax() ) ? get_queried_object() : null;
$zaltyx_img  = $zaltyx_term ? zaltyx_term_image( $zaltyx_term->term_id ) : '';
?>
<main class="site-main archive-page">

	<section class="page-hero">
		<div class="container">
			<?php zaltyx_breadcrumbs(); ?>
			<div class="page-hero-inner">
				<?php if ( $zaltyx_img ) : ?>
					<img class="term-image" src="<?php echo esc_url( $zaltyx_img ); ?>" alt="<?php echo esc_attr( $zaltyx_term->name ); ?>">
				<?php endif; ?>
				<div>
					<?php if ( $zaltyx_term ) : ?>
						<span class="eyebrow-label"><?php echo esc_html( get_taxonomy( $zaltyx_term->taxonomy )->labels->singular_name ); ?></span>
						<h1><?php single_term_title(); ?></h1>
					<?php else : ?>
						<h1><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
					<?php endif; ?>
					<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
				</div>
			</div>
		</div>
	</section>

	<div class="container layout<?php echo $zaltyx_term ? ' has-aside' : ''; ?>">

		<div class="layout-main">
			<?php if ( have_posts() ) : ?>
				<div class="card-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/card' );
					endwhile;
					?>
				</div>
				<?php
				if ( function_exists( 'wp_pagenavi' ) ) {
					wp_pagenavi();
				} else {
					the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => '‹', 'next_text' => '›' ) );
				}
				?>
			<?php else : ?>
				<div class="empty-state">
					<h2>Nothing here yet</h2>
					<p>No items were found in this section. Try one of the related links.</p>
					<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to Home</a>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $zaltyx_term ) : ?>
			<aside class="layout-aside">
				<?php zaltyx_term_navigation( $zaltyx_term ); ?>
				<?php get_sidebar(); ?>
			</aside>
		<?php endif; ?>

	</div>
</main>
