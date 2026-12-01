<?php
/**
 * Template Name: Products
 * Product collection page. Styles: assets/css/products.css
 */
get_header();
the_post(); // The page itself: its title + editor content come from the dashboard.

// Products from Dashboard → Products.
$zaltyx_per_page = 5; // Products per page.
$zaltyx_paged    = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$zaltyx_filters  = zaltyx_product_filters();
$zaltyx_filtered = '' !== $zaltyx_filters['q'] || $zaltyx_filters['type'] || '' !== $zaltyx_filters['min'] || '' !== $zaltyx_filters['max'];

$zaltyx_args = array(
	'post_type'      => 'product',
	'post_status'    => 'publish',
	'posts_per_page' => $zaltyx_per_page,
	'paged'          => $zaltyx_paged,
	'orderby'        => 'date',
	'order'          => 'DESC',
);
if ( '' !== $zaltyx_filters['q'] ) {
	$zaltyx_args['s'] = $zaltyx_filters['q'];
}
if ( $zaltyx_filters['type'] ) {
	$zaltyx_args['tax_query'] = array( array(
		'taxonomy' => 'product_category',
		'field'    => 'slug',
		'terms'    => $zaltyx_filters['type'],
	) );
}
if ( '' !== $zaltyx_filters['min'] || '' !== $zaltyx_filters['max'] ) {
	$zaltyx_args['meta_query'] = array( array(
		'key'     => 'price_num',
		'value'   => array( '' !== $zaltyx_filters['min'] ? $zaltyx_filters['min'] : 0, '' !== $zaltyx_filters['max'] ? $zaltyx_filters['max'] : PHP_INT_MAX ),
		'compare' => 'BETWEEN',
		'type'    => 'NUMERIC',
	) );
}
$zaltyx_products = new WP_Query( $zaltyx_args );

$zaltyx_total = (int) $zaltyx_products->found_posts;
$zaltyx_from  = $zaltyx_total ? ( $zaltyx_paged - 1 ) * $zaltyx_per_page + 1 : 0;
$zaltyx_to    = min( $zaltyx_paged * $zaltyx_per_page, $zaltyx_total );

// Filter form data.
$zaltyx_types  = get_terms( array( 'taxonomy' => 'product_category', 'hide_empty' => true ) );
$zaltyx_bounds = zaltyx_price_bounds();
$zaltyx_page_url = get_permalink();
$zaltyx_presets  = array(
	array( 'Under Rs. 5,000', '', 5000 ),
	array( 'Rs. 5,000 – 7,000', 5000, 7000 ),
	array( 'Above Rs. 7,000', 7000, '' ),
);
// Active filters, carried over into the pagination links.
$zaltyx_active = array_filter( $zaltyx_filters, function ( $v ) { return '' !== $v; } );

// Fallback demo items until real products are added in the dashboard.
$zaltyx_demo = array(
	array( 'title' => 'Men Casual Shoes', 'price' => 'Rs. 3,500', 'img' => 'https://placehold.co/500x350?text=Casual+Shoes' ),
	array( 'title' => 'Men Sports Shoes', 'price' => 'Rs. 4,500', 'img' => 'https://placehold.co/500x350?text=Sports+Shoes' ),
	array( 'title' => 'Men Formal Shoes', 'price' => 'Rs. 5,000', 'img' => 'https://placehold.co/500x350?text=Formal+Shoes' ),
);
?>
<main class="site-main">

	<section class="page-title">
		<?php zaltyx_breadcrumbs(); ?>
		<h1><?php the_title(); ?></h1>
		<?php if ( get_the_content() ) : ?>
			<div class="page-intro"><?php the_content(); ?></div>
		<?php else : ?>
			<p>Explore our latest collection of premium shoes.</p>
		<?php endif; ?>
	</section>

	<!-- ================= Filters ================= -->
	<form class="shop-filters" id="shop" method="get" action="<?php echo esc_url( strtok( $zaltyx_page_url, '?' ) ); ?>#shop" role="search" aria-label="Filter products">
		<?php
		// Plain permalinks (?page_id=22): keep the page's own query args in the form.
		wp_parse_str( (string) wp_parse_url( $zaltyx_page_url, PHP_URL_QUERY ), $zaltyx_keep );
		foreach ( $zaltyx_keep as $zaltyx_k => $zaltyx_v ) :
			?>
			<input type="hidden" name="<?php echo esc_attr( $zaltyx_k ); ?>" value="<?php echo esc_attr( $zaltyx_v ); ?>">
		<?php endforeach; ?>

		<div class="filter-search">
			<label for="f-q" class="screen-reader-text">Search products</label>
			<span class="filter-icon" aria-hidden="true">⌕</span>
			<input id="f-q" type="search" name="q" value="<?php echo esc_attr( $zaltyx_filters['q'] ); ?>" placeholder="Search shoes… e.g. loafer, runner">
		</div>

		<fieldset class="filter-group filter-type">
			<legend>Type</legend>
			<div class="filter-pills">
				<label class="pill"><input type="radio" name="type" value="" <?php checked( '', $zaltyx_filters['type'] ); ?>><span>All</span></label>
				<?php if ( $zaltyx_types && ! is_wp_error( $zaltyx_types ) ) : ?>
					<?php foreach ( $zaltyx_types as $zaltyx_t ) : ?>
						<label class="pill"><input type="radio" name="type" value="<?php echo esc_attr( $zaltyx_t->slug ); ?>" <?php checked( $zaltyx_t->slug, $zaltyx_filters['type'] ); ?>><span><?php echo esc_html( $zaltyx_t->name ); ?> <em><?php echo (int) $zaltyx_t->count; ?></em></span></label>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</fieldset>

		<fieldset class="filter-group filter-price">
			<legend>Price range (Rs.)</legend>
			<div class="price-inputs">
				<label for="f-min" class="screen-reader-text">Minimum price</label>
				<input id="f-min" type="number" name="min" min="0" step="100" inputmode="numeric" value="<?php echo esc_attr( $zaltyx_filters['min'] ); ?>" placeholder="Min <?php echo esc_attr( number_format( $zaltyx_bounds['min'] ) ); ?>">
				<span aria-hidden="true">–</span>
				<label for="f-max" class="screen-reader-text">Maximum price</label>
				<input id="f-max" type="number" name="max" min="0" step="100" inputmode="numeric" value="<?php echo esc_attr( $zaltyx_filters['max'] ); ?>" placeholder="Max <?php echo esc_attr( number_format( $zaltyx_bounds['max'] ) ); ?>">
			</div>
			<div class="price-presets">
				<?php foreach ( $zaltyx_presets as $zaltyx_pr ) : ?>
					<?php $zaltyx_on = (string) $zaltyx_pr[1] === (string) $zaltyx_filters['min'] && (string) $zaltyx_pr[2] === (string) $zaltyx_filters['max']; ?>
					<button type="button" class="preset<?php echo $zaltyx_on ? ' is-active' : ''; ?>" data-min="<?php echo esc_attr( $zaltyx_pr[1] ); ?>" data-max="<?php echo esc_attr( $zaltyx_pr[2] ); ?>"><?php echo esc_html( $zaltyx_pr[0] ); ?></button>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="filter-actions">
			<button type="submit" class="filter-apply">Apply Filters</button>
			<?php if ( $zaltyx_filtered ) : ?>
				<a class="filter-reset" href="<?php echo esc_url( $zaltyx_page_url ); ?>#shop">Reset</a>
			<?php endif; ?>
		</div>
	</form>

	<?php if ( $zaltyx_products->have_posts() ) : ?>
		<div class="shop-bar">
			<p>Showing <strong><?php echo (int) $zaltyx_from; ?>–<?php echo (int) $zaltyx_to; ?></strong> of <strong><?php echo (int) $zaltyx_total; ?></strong> <?php echo $zaltyx_filtered ? 'matching ' : ''; ?>products</p>
			<p>Page <?php echo (int) $zaltyx_paged; ?> of <?php echo (int) $zaltyx_products->max_num_pages; ?></p>
		</div>
	<?php endif; ?>

	<section class="products<?php echo $zaltyx_total ? ' has-products' : ''; ?>">
		<?php if ( $zaltyx_products->have_posts() ) : ?>

			<?php
			while ( $zaltyx_products->have_posts() ) :
				$zaltyx_products->the_post();
				$zaltyx_sizes = zaltyx_product_sizes( get_the_ID() );
				$zaltyx_price = get_post_meta( get_the_ID(), 'price', true );
				?>
				<div class="product-card" data-product
					data-id="<?php the_ID(); ?>"
					data-title="<?php the_title_attribute(); ?>"
					data-price="<?php echo esc_attr( (float) get_post_meta( get_the_ID(), 'price_num', true ) ); ?>"
					data-image="<?php echo esc_url( (string) get_the_post_thumbnail_url( get_the_ID(), 'thumbnail' ) ); ?>"
					data-url="<?php the_permalink(); ?>">
					<a class="product-thumb" href="<?php the_permalink(); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium_large' ); ?>
						<?php else : ?>
							<img src="https://placehold.co/500x350?text=<?php echo rawurlencode( get_the_title() ); ?>" alt="<?php the_title_attribute(); ?>">
						<?php endif; ?>
					</a>
					<div class="product-info">
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<?php if ( $zaltyx_price ) : ?>
							<p class="price"><?php echo esc_html( $zaltyx_price ); ?></p>
						<?php endif; ?>
						<?php if ( $zaltyx_sizes ) : ?>
							<p class="size-title">Available Sizes:</p>
							<div class="sizes">
								<?php foreach ( $zaltyx_sizes as $zaltyx_size ) : ?>
									<button type="button" aria-pressed="false"><?php echo esc_html( $zaltyx_size ); ?></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<button type="button" class="cart-btn" data-add-to-cart>Add to Cart</button>
					</div>
				</div>
			<?php endwhile; ?>

		<?php elseif ( $zaltyx_filtered ) : ?>

			<div class="empty-state" style="grid-column: 1 / -1;">
				<h2>No shoes match your filters</h2>
				<p>Try another search word, a different type or a wider price range.</p>
				<a class="btn" href="<?php echo esc_url( $zaltyx_page_url ); ?>#shop">Reset Filters</a>
			</div>

		<?php elseif ( wp_count_posts( 'product' )->publish ) : ?>

			<div class="empty-state" style="grid-column: 1 / -1;">
				<h2>No products on this page</h2>
				<p>This page number doesn't exist.</p>
				<a class="btn" href="<?php echo esc_url( $zaltyx_page_url ); ?>">Back to first page</a>
			</div>

		<?php else : ?>

			<?php foreach ( $zaltyx_demo as $zaltyx_p ) : ?>
				<div class="product-card">
					<img src="<?php echo esc_url( $zaltyx_p['img'] ); ?>" alt="<?php echo esc_attr( $zaltyx_p['title'] ); ?>">
					<div class="product-info">
						<h3><?php echo esc_html( $zaltyx_p['title'] ); ?></h3>
						<p class="price"><?php echo esc_html( $zaltyx_p['price'] ); ?></p>
						<p class="size-title">Available Sizes:</p>
						<div class="sizes">
							<?php foreach ( array( 39, 40, 41, 42, 43 ) as $zaltyx_size ) : ?>
								<button type="button" disabled><?php echo (int) $zaltyx_size; ?></button>
							<?php endforeach; ?>
						</div>
						<button type="button" class="cart-btn" disabled title="Demo product: add real products in Dashboard → Products">Demo only</button>
					</div>
				</div>
			<?php endforeach; ?>

		<?php endif; ?>
	</section>

	<?php if ( $zaltyx_products->max_num_pages > 1 ) : ?>
		<nav class="pagination shop-pagination" aria-label="Products pages">
			<div class="nav-links">
				<?php
				echo wp_kses_post( paginate_links( array(
					'total'        => $zaltyx_products->max_num_pages,
					'current'      => $zaltyx_paged,
					'prev_text'    => '‹ Prev',
					'next_text'    => 'Next ›',
					'add_fragment' => '#shop',
					'add_args'     => $zaltyx_active ? array_map( 'rawurlencode', $zaltyx_active ) : false,
				) ) );
				?>
			</div>
		</nav>
	<?php endif; ?>
	<?php wp_reset_postdata(); ?>

</main>

<script>
	// Size buttons + "Add to Cart" are handled by assets/js/cart.js.

	// Filters: type pills and price presets apply instantly.
	( function () {
		var form = document.querySelector( '.shop-filters' );
		if ( ! form ) {
			return;
		}
		var min = form.querySelector( '[name="min"]' );
		var max = form.querySelector( '[name="max"]' );

		form.querySelectorAll( 'input[name="type"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () { form.submit(); } );
		} );

		form.querySelectorAll( '.preset' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var off = btn.classList.contains( 'is-active' ); // Click again to clear.
				min.value = off ? '' : btn.getAttribute( 'data-min' );
				max.value = off ? '' : btn.getAttribute( 'data-max' );
				form.submit();
			} );
		} );

		// Don't send empty fields: keeps the URL clean.
		form.addEventListener( 'submit', function () {
			form.querySelectorAll( 'input' ).forEach( function ( input ) {
				if ( '' === input.value && 'hidden' !== input.type && 'radio' !== input.type ) {
					input.disabled = true;
				}
			} );
		} );
	} )();
</script>
<?php
get_footer();
