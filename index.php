<?php
/**
 * Landing page (front page). Styles: assets/css/home.css
 * Products, prices and counts come from Dashboard → Products.
 */
get_header();

$zaltyx_img      = get_template_directory_uri() . '/images';
$zaltyx_count    = (int) wp_count_posts( 'product' )->publish;
$zaltyx_hero_p   = get_page_by_path( 'tan-brogue-boot', OBJECT, 'product' ); // Product shown in the hero photo.
$zaltyx_featured = new WP_Query( array(
	'post_type'      => 'product',
	'post_status'    => 'publish',
	'posts_per_page' => 8,
	'no_found_rows'  => true,
) );
$zaltyx_types = array();
foreach ( array( 'formal', 'sneakers' ) as $zaltyx_slug ) {
	$zaltyx_t                     = get_term_by( 'slug', $zaltyx_slug, 'product_category' );
	$zaltyx_types[ $zaltyx_slug ] = $zaltyx_t ? (int) $zaltyx_t->count : 0;
}
$zaltyx_loc = zaltyx_location();
?>
<main class="home-page">

	<!-- ================= HERO ================= -->
	<section class="shoe-hero">
		<div class="shoe-hero-inner">

			<div class="shoe-hero-text">
				<span class="hero-kicker"><span class="kicker-dot"></span>Handcrafted in Lahore since 1996</span>
				<h1>Step into shoes <em>made for you.</em></h1>
				<p class="hero-lead">Premium leather formal shoes and everyday sneakers, crafted by hand in Shah Alam Market, Lahore. Choose a style, or let us make a pair to your own design.</p>

				<div class="hero-ctas">
					<a class="btn-primary" href="<?php echo esc_url( zaltyx_shop_url() ); ?>">Shop the Collection <span>›</span></a>
					<a class="btn-ghost" href="<?php echo esc_url( get_page_by_path( 'services' ) ? get_permalink( get_page_by_path( 'services' ) ) : zaltyx_shop_url() ); ?>">Order Custom Shoes</a>
				</div>

				<ul class="hero-stats">
					<li><strong>30+</strong><span>Years of<br>shoemaking</span></li>
					<li><strong><?php echo (int) max( $zaltyx_count, 20 ); ?>+</strong><span>Styles in<br>store</span></li>
					<li><strong>40+</strong><span>Countries<br>served</span></li>
				</ul>
			</div>

			<div class="shoe-hero-visual">
				<div class="hero-circle" aria-hidden="true"></div>
				<img class="hero-shoe" src="<?php echo esc_url( $zaltyx_img . '/hero-boot.jpg' ); ?>" alt="Tan leather brogue boots handcrafted in Lahore" width="1400" height="1400" fetchpriority="high">

				<?php if ( $zaltyx_hero_p ) : ?>
					<a class="hero-product-tag" href="<?php echo esc_url( get_permalink( $zaltyx_hero_p ) ); ?>">
						<span class="tag-label">Featured</span>
						<strong><?php echo esc_html( get_the_title( $zaltyx_hero_p ) ); ?></strong>
						<span class="tag-price"><?php echo esc_html( get_post_meta( $zaltyx_hero_p->ID, 'price', true ) ); ?> <b>›</b></span>
					</a>
				<?php endif; ?>

				<div class="hero-badge hero-badge-rush">
					<span>⚡</span>
					<div><strong>3-Day Rush</strong>Custom delivery</div>
				</div>
				<div class="hero-badge hero-badge-leather">
					<span>✓</span>
					<div><strong>100% Leather</strong>Hand finished</div>
				</div>
			</div>

		</div>
	</section>

	<!-- ================= STYLE TICKER ================= -->
	<div class="style-ticker" aria-hidden="true">
		<div class="ticker-track">
			<?php for ( $zaltyx_i = 0; $zaltyx_i < 2; $zaltyx_i++ ) : ?>
				<span>Oxfords</span><i>✦</i><span>Sneakers</span><i>✦</i><span>Loafers</span><i>✦</i><span>Brogues</span><i>✦</i><span>Chukka Boots</span><i>✦</i><span>Monk Straps</span><i>✦</i><span>Custom Made</span><i>✦</i>
			<?php endfor; ?>
		</div>
	</div>

	<!-- ================= SHOP BY STYLE ================= -->
	<section class="home-section shop-styles">
		<div class="section-head">
			<span class="section-kicker">Shop by Style</span>
			<h2>Formal elegance or everyday comfort</h2>
		</div>
		<div class="style-tiles">
			<a class="style-tile" href="<?php echo esc_url( zaltyx_shop_url( 'formal' ) ); ?>">
				<img src="<?php echo esc_url( $zaltyx_img . '/style-formal.jpg' ); ?>" alt="Brown leather wingtip brogue oxfords" width="1200" height="900" loading="lazy">
				<div class="tile-body">
					<span class="tile-count"><?php echo (int) $zaltyx_types['formal']; ?> styles</span>
					<h3>Formal Shoes</h3>
					<p>Oxfords, brogues, loafers and monk straps in premium leather.</p>
					<span class="tile-link">Shop Formal <b>›</b></span>
				</div>
			</a>
			<a class="style-tile" href="<?php echo esc_url( zaltyx_shop_url( 'sneakers' ) ); ?>">
				<img src="<?php echo esc_url( $zaltyx_img . '/style-sneakers.jpg' ); ?>" alt="Beige suede and white leather sneaker" width="1200" height="900" loading="lazy">
				<div class="tile-body">
					<span class="tile-count"><?php echo (int) $zaltyx_types['sneakers']; ?> styles</span>
					<h3>Sneakers</h3>
					<p>Runners, court classics and high-tops built for all-day comfort.</p>
					<span class="tile-link">Shop Sneakers <b>›</b></span>
				</div>
			</a>
		</div>
	</section>

	<!-- ================= FEATURED PRODUCTS ================= -->
	<?php if ( $zaltyx_featured->have_posts() ) : ?>
		<section class="home-section featured-products">
			<div class="section-head section-head-row">
				<div>
					<span class="section-kicker">New Arrivals</span>
					<h2>Fresh from our workshop</h2>
				</div>
				<a class="link-arrow" href="<?php echo esc_url( zaltyx_shop_url() ); ?>">View all <?php echo (int) $zaltyx_count; ?> shoes <b>›</b></a>
			</div>
			<div class="fp-grid">
				<?php
				while ( $zaltyx_featured->have_posts() ) :
					$zaltyx_featured->the_post();
					$zaltyx_type = has_term( 'formal', 'product_category' ) ? 'Formal' : ( has_term( 'sneakers', 'product_category' ) ? 'Sneaker' : '' );
					?>
					<a class="fp-card" href="<?php the_permalink(); ?>">
						<span class="fp-media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
							<?php endif; ?>
							<?php if ( $zaltyx_type ) : ?>
								<span class="fp-type"><?php echo esc_html( $zaltyx_type ); ?></span>
							<?php endif; ?>
						</span>
						<span class="fp-body">
							<span class="fp-name"><?php the_title(); ?></span>
							<span class="fp-price"><?php echo esc_html( get_post_meta( get_the_ID(), 'price', true ) ); ?></span>
						</span>
					</a>
				<?php endwhile; ?>
				<?php wp_reset_postdata(); ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- ================= WHY US ================= -->
	<section class="home-section why-us">
		<div class="why-media">
			<img src="<?php echo esc_url( $zaltyx_img . '/craft-loafers.jpg' ); ?>" alt="Handmade cognac leather horsebit loafers" width="1000" height="1250" loading="lazy">
			<div class="why-years"><strong>30+</strong><span>years of<br>craft</span></div>
		</div>
		<div class="why-text">
			<span class="section-kicker">Why <?php echo esc_html( zaltyx_brand() ); ?></span>
			<h2>Every pair is made by hand, to last for years</h2>
			<p>For three decades our shoemakers in Lahore have cut, stitched and finished every pair by hand, combining traditional craft with modern comfort.</p>
			<ul class="why-list">
				<li><span>🧵</span><div><strong>Handcrafted</strong>Stitched and finished by skilled shoemakers.</div></li>
				<li><span>👞</span><div><strong>Premium Leather</strong>Full-grain leather, suede and breathable knits.</div></li>
				<li><span>📏</span><div><strong>Your Size, Your Design</strong>Custom sizes, colours, soles and branding.</div></li>
				<li><span>🌍</span><div><strong>Delivered Worldwide</strong>Carefully packed and shipped to 40+ countries.</div></li>
			</ul>
		</div>
	</section>

	<!-- ================= CUSTOM PLANS ================= -->
	<section class="plans-band" style="--band-img: url('<?php echo esc_url( $zaltyx_img . '/banner-monk.jpg' ); ?>');">
		<div class="plans-band-inner">
			<div class="plans-band-text">
				<span class="section-kicker">Custom Orders</span>
				<h2>Need it made your way? Pick your delivery time.</h2>
				<p>Same price in 14 days, or get it faster for a small extra charge.</p>
				<a class="btn-primary" href="<?php echo esc_url( get_page_by_path( 'services' ) ? get_permalink( get_page_by_path( 'services' ) ) : '#' ); ?>">See All Plans <span>›</span></a>
			</div>
			<div class="plans-band-cards">
				<?php foreach ( zaltyx_plans() as $zaltyx_key => $zaltyx_plan ) : ?>
					<div class="plan-mini<?php echo 'express' === $zaltyx_key ? ' is-hot' : ''; ?>">
						<span><?php echo esc_html( $zaltyx_plan['name'] ); ?></span>
						<strong><?php echo (int) $zaltyx_plan['days']; ?> days</strong>
						<em><?php echo $zaltyx_plan['extra'] ? '+' . (int) $zaltyx_plan['extra'] . '% price' : 'Same price'; ?></em>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ================= LOCATION / MAP ================= -->
	<section class="home-location" id="location">
		<div class="location-info">
			<span class="section-kicker">Visit Our Store</span>
			<h2>Find us in Shah Alam Market, Lahore</h2>
			<p>Try on our full collection in person, or talk to our shoemakers about a custom pair.</p>
			<ul class="location-details">
				<li><span>📍</span><a href="<?php echo esc_url( $zaltyx_loc['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $zaltyx_loc['address'] ); ?></a></li>
				<li><span>🕘</span>Monday – Saturday, 9:00 AM – 8:00 PM</li>
				<li><span>📞</span><a href="tel:+923001234567">+92 300 1234567</a></li>
			</ul>
			<div class="location-buttons">
				<a class="btn-primary" href="<?php echo esc_url( $zaltyx_loc['link'] ); ?>" target="_blank" rel="noopener">Get Directions <span>›</span></a>
				<a class="btn-ghost" href="<?php echo esc_url( zaltyx_template_url( 'contact.php', home_url( '/' ) ) ); ?>">Contact Us</a>
			</div>
		</div>
		<div class="location-map">
			<iframe src="<?php echo esc_url( $zaltyx_loc['embed'] ); ?>" title="Map: <?php echo esc_attr( $zaltyx_loc['address'] ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
			<a class="map-link" href="<?php echo esc_url( $zaltyx_loc['link'] ); ?>" target="_blank" rel="noopener">📍 Open in Google Maps</a>
		</div>
	</section>

	<?php get_sidebar(); ?>

</main>
<?php
get_footer();
