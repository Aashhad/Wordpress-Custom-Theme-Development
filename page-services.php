<?php
/**
 * Template Name: Services
 * Used automatically for the page with slug "services".
 * Plans text is edited in Dashboard → Pages → Services.
 * The price calculator below uses the surcharges in zaltyx_plans().
 * Styles: assets/css/services.css
 */
get_header();
$zaltyx_plans = zaltyx_plans();
?>
<main class="site-main services-page">
	<?php while ( have_posts() ) : the_post(); ?>

		<section class="about-hero services-hero">
			<div class="container">
				<?php zaltyx_breadcrumbs(); ?>
				<span class="eyebrow-label">Our Services</span>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="about-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</section>

		<div class="services-content">
			<?php the_content(); ?>
		</div>

		<!-- Price calculator -->
		<section class="plan-calculator" id="calculator">
			<div class="calc-box">
				<div class="calc-text">
					<h2>Calculate your price</h2>
					<p>Enter the price of the products in your order to see what you pay with each plan.</p>
					<label for="calc-price">Product price ($)</label>
					<input id="calc-price" type="number" min="0" step="1" value="25" inputmode="decimal">
				</div>
				<div class="calc-results">
					<?php foreach ( $zaltyx_plans as $zaltyx_key => $zaltyx_plan ) : ?>
						<div class="calc-row<?php echo 'express' === $zaltyx_key ? ' is-featured' : ''; ?>" data-extra="<?php echo esc_attr( $zaltyx_plan['extra'] ); ?>">
							<div>
								<strong><?php echo esc_html( $zaltyx_plan['name'] ); ?></strong>
								<span><?php echo esc_html( $zaltyx_plan['days'] ); ?> days · <?php echo $zaltyx_plan['extra'] ? '+' . (int) $zaltyx_plan['extra'] . '%' : 'same price'; ?></span>
							</div>
							<output class="calc-total">—</output>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="calc-cta">
				<a class="calc-btn" href="<?php echo esc_url( zaltyx_template_url( 'contact.php', home_url( '/' ) ) ); ?>">Order a Custom Pair</a>
				<a class="calc-btn is-outline" href="<?php echo esc_url( zaltyx_template_url( 'products.php', home_url( '/' ) ) ); ?>">View Products</a>
			</div>
		</section>

	<?php endwhile; ?>
</main>

<script>
	( function () {
		var input = document.getElementById( 'calc-price' );
		var rows  = document.querySelectorAll( '.calc-row' );
		function update() {
			var price = Math.max( 0, parseFloat( input.value ) || 0 );
			rows.forEach( function ( row ) {
				var extra = parseFloat( row.getAttribute( 'data-extra' ) ) || 0;
				var total = price * ( 1 + extra / 100 );
				row.querySelector( '.calc-total' ).textContent = total.toLocaleString( 'en-US', { style: 'currency', currency: 'USD' } );
			} );
		}
		input.addEventListener( 'input', update );
		update();
	} )();
</script>
<?php
get_footer();
