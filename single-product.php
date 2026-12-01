<?php
/**
 * Single product page (used automatically for the "product" post type).
 * Buy box: size, quantity, Add to Cart / Buy Now (assets/js/cart.js).
 * Styles: assets/css/cart.css
 */
get_header();
?>
<main class="site-main product-page">
	<?php
	while ( have_posts() ) :
		the_post();
		$zaltyx_id     = get_the_ID();
		$zaltyx_sizes  = zaltyx_product_sizes( $zaltyx_id );
		$zaltyx_price  = get_post_meta( $zaltyx_id, 'price', true );
		$zaltyx_num    = (float) get_post_meta( $zaltyx_id, 'price_num', true );
		$zaltyx_type   = has_term( 'formal', 'product_category' ) ? 'formal' : ( has_term( 'sneakers', 'product_category' ) ? 'sneakers' : '' );
		$zaltyx_plans  = zaltyx_plans();
		?>
		<div class="container">
			<?php zaltyx_breadcrumbs(); ?>
		</div>

		<section class="container pd-grid" data-product
			data-id="<?php echo (int) $zaltyx_id; ?>"
			data-title="<?php the_title_attribute(); ?>"
			data-price="<?php echo esc_attr( $zaltyx_num ); ?>"
			data-image="<?php echo esc_url( (string) get_the_post_thumbnail_url( $zaltyx_id, 'thumbnail' ) ); ?>"
			data-url="<?php the_permalink(); ?>">

			<div class="pd-media">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'large', array( 'class' => 'pd-image' ) ); ?>
				<?php endif; ?>
				<?php if ( $zaltyx_type ) : ?>
					<a class="pd-type" href="<?php echo esc_url( zaltyx_shop_url( $zaltyx_type ) ); ?>"><?php echo 'formal' === $zaltyx_type ? 'Formal' : 'Sneaker'; ?></a>
				<?php endif; ?>
			</div>

			<div class="pd-info">
				<h1><?php the_title(); ?></h1>
				<?php if ( $zaltyx_price ) : ?>
					<p class="pd-price"><?php echo esc_html( $zaltyx_price ); ?></p>
				<?php endif; ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="pd-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>

				<?php if ( $zaltyx_sizes ) : ?>
					<p class="pd-label">Choose your size (EU)</p>
					<div class="sizes pd-sizes" role="group" aria-label="Sizes">
						<?php foreach ( $zaltyx_sizes as $zaltyx_size ) : ?>
							<button type="button" aria-pressed="false"><?php echo esc_html( $zaltyx_size ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="pd-buy">
					<label class="pd-qty">
						<span class="screen-reader-text">Quantity</span>
						<button type="button" data-step="-1" aria-label="Decrease quantity">−</button>
						<input type="number" min="1" max="20" value="1" data-qty inputmode="numeric">
						<button type="button" data-step="1" aria-label="Increase quantity">+</button>
					</label>
					<button type="button" class="pd-add" data-add-to-cart>Add to Cart</button>
				</div>
				<button type="button" class="pd-buy-now" data-add-to-cart data-buy-now>Buy Now <span>›</span></button>

				<ul class="pd-perks">
					<li><span>💵</span>Pay cash on delivery</li>
					<li><span>⚡</span>Need it faster? Express <?php echo (int) $zaltyx_plans['express']['days']; ?> days (+<?php echo (int) $zaltyx_plans['express']['extra']; ?>%) or Rush <?php echo (int) $zaltyx_plans['rush']['days']; ?> days (+<?php echo (int) $zaltyx_plans['rush']['extra']; ?>%) at checkout</li>
					<li><span>🧵</span>Handcrafted in Shah Alam Market, Lahore</li>
				</ul>
			</div>
		</section>

		<section class="container pd-details">
			<h2>Product details</h2>
			<div class="entry-content"><?php the_content(); ?></div>
		</section>

		<?php
		$zaltyx_more = new WP_Query( array(
			'post_type'      => 'product',
			'posts_per_page' => 4,
			'post__not_in'   => array( $zaltyx_id ),
			'orderby'        => 'rand',
			'no_found_rows'  => true,
			'tax_query'      => $zaltyx_type ? array( array( 'taxonomy' => 'product_category', 'field' => 'slug', 'terms' => $zaltyx_type ) ) : array(),
		) );
		if ( $zaltyx_more->have_posts() ) :
			?>
			<section class="container pd-more">
				<h2>You may also like</h2>
				<div class="pd-more-grid">
					<?php
					while ( $zaltyx_more->have_posts() ) :
						$zaltyx_more->the_post();
						?>
						<a class="pd-more-card" href="<?php the_permalink(); ?>">
							<span class="pd-more-img"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?></span>
							<span class="pd-more-name"><?php the_title(); ?></span>
							<span class="pd-more-price"><?php echo esc_html( get_post_meta( get_the_ID(), 'price', true ) ); ?></span>
						</a>
					<?php endwhile; ?>
					<?php wp_reset_postdata(); ?>
				</div>
			</section>
		<?php endif; ?>

	<?php endwhile; ?>
</main>

<script>
	// Quantity − / + buttons.
	document.querySelectorAll( '.pd-qty' ).forEach( function ( box ) {
		var input = box.querySelector( 'input' );
		box.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-step]' );
			if ( ! b ) { return; }
			input.value = Math.max( 1, Math.min( 20, ( parseInt( input.value, 10 ) || 1 ) + parseInt( b.getAttribute( 'data-step' ), 10 ) ) );
		} );
	} );
</script>
<?php
get_footer();
