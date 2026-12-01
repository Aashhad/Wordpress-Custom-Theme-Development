<?php
$zaltyx_contact = zaltyx_template_url( 'contact.php', home_url( '/' ) );
$zaltyx_shop    = zaltyx_template_url( 'products.php', home_url( '/#products' ) );
$zaltyx_about    = get_page_by_path( 'about' ) ? get_permalink( get_page_by_path( 'about' ) ) : home_url( '/#solution' );
$zaltyx_services = get_page_by_path( 'services' ) ? get_permalink( get_page_by_path( 'services' ) ) : home_url( '/#pricing' );
?>
<footer class="site-footer">

	<div class="footer-grid">

		<!-- Brand Section -->
		<div class="footer-col footer-brand">
			<?php zaltyx_logo( 'brand brand-footer' ); ?>
			<p>
				Handcrafted formal shoes and sneakers from Shah Alam Market, Lahore.
				Over thirty years of shoemaking, delivered all over the world.
			</p>
			<div class="social">
				<a href="#" aria-label="Facebook">f</a>
				<a href="#" aria-label="Instagram">◎</a>
				<a href="#" aria-label="X">𝕏</a>
				<a href="#" aria-label="LinkedIn">in</a>
			</div>
		</div>

		<!-- Quick Links -->
		<div class="footer-col">
			<h3>Quick Links</h3>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
			<a href="<?php echo esc_url( $zaltyx_shop ); ?>">Our Products</a>
			<a href="<?php echo esc_url( $zaltyx_about ); ?>">About Us</a>
			<a href="<?php echo esc_url( $zaltyx_services ); ?>">Services</a>
			<a href="<?php echo esc_url( $zaltyx_contact ); ?>">Contact Us</a>
		</div>

		<!-- Customer Support -->
		<div class="footer-col">
			<h3>Customer Support</h3>
			<a href="<?php echo esc_url( function_exists( 'zx_track_page_url' ) ? zx_track_page_url() : home_url( '/' ) ); ?>">📦 Track Your Order</a>
			<a href="<?php echo esc_url( $zaltyx_services ); ?>">Customised Plans</a>
			<a href="<?php echo esc_url( $zaltyx_services . '#calculator' ); ?>">Delivery &amp; Pricing</a>
			<a href="<?php echo esc_url( $zaltyx_about ); ?>">Custom Manufacturing</a>
			<a href="<?php echo esc_url( $zaltyx_contact ); ?>">Help &amp; Contact</a>
			<a href="<?php echo esc_url( home_url( '/#location' ) ); ?>">📍 Find Us – Shah Alam, Lahore</a>
		</div>

		<!-- Newsletter -->
		<div class="footer-col footer-newsletter">
			<h3>Stay Updated</h3>
			<p>Subscribe to receive our latest products, special offers and exclusive deals.</p>
			<form class="newsletter-form" onsubmit="return false;">
				<input type="email" placeholder="Enter your email" aria-label="Email address" required>
				<button type="submit" aria-label="Subscribe">→</button>
			</form>
		</div>

	</div>

	<!-- Bottom Footer -->
	<div class="footer-bottom">
		<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( zaltyx_brand() ); ?>. All Rights Reserved.</p>
		<p>Handcrafted with <span class="brand-mark">♥</span> in Lahore, Pakistan</p>
	</div>

</footer>

<?php wp_footer(); ?>
</body>
</html>
