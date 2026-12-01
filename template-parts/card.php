<?php
/**
 * Post card used in archives, taxonomy pages and related posts.
 */
?>
<article <?php post_class( 'card' ); ?>>
	<a class="card-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium_large' ); ?>
		<?php else : ?>
			<span class="card-placeholder">✣</span>
		<?php endif; ?>
	</a>
	<div class="card-body">
		<?php
		// First term of the first taxonomy, linked, as a label.
		foreach ( zaltyx_post_taxonomies() as $zaltyx_tax ) {
			$zaltyx_terms = get_the_terms( get_the_ID(), $zaltyx_tax->name );
			if ( $zaltyx_terms && ! is_wp_error( $zaltyx_terms ) ) {
				printf( '<a class="card-term" href="%s">%s</a>', esc_url( get_term_link( $zaltyx_terms[0] ) ), esc_html( $zaltyx_terms[0]->name ) );
				break;
			}
		}
		?>
		<h2 class="card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<div class="card-excerpt"><?php echo wp_kses_post( wp_trim_words( get_the_excerpt(), 18 ) ); ?></div>
		<a class="card-more" href="<?php the_permalink(); ?>">Read more <span>›</span></a>
	</div>
</article>
