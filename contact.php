<?php
/**
 * Template Name: contact
 * Styles: assets/css/contact.css
 */
get_header();
$zaltyx_loc = zaltyx_location();
?>
<main class="site-main">
	<section class="contact-section">

		<div class="contact-heading">
			<?php zaltyx_breadcrumbs(); ?>
			<h1>Contact Us</h1>
			<p>We would love to hear from you. Get in touch with us!</p>
		</div>

		<div class="contact-container">

			<!-- Contact Information -->
			<div class="contact-info">
				<h2>Get In Touch</h2>
				<p>Have any questions about our products? Contact us and our team will help you.</p>

				<div class="info-item">
					<h3>Address</h3>
					<p><a href="<?php echo esc_url( $zaltyx_loc['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $zaltyx_loc['address'] ); ?></a></p>
				</div>
				<div class="info-item">
					<h3>Phone</h3>
					<p><a href="tel:+923001234567">+92 300 1234567</a></p>
				</div>
				<div class="info-item">
					<h3>Email</h3>
					<p><a href="mailto:info@shoestore.com">info@shoestore.com</a></p>
				</div>
				<div class="info-item">
					<h3>Working Hours</h3>
					<p>Monday - Saturday<br>9:00 AM - 8:00 PM</p>
				</div>
			</div>

			<!-- Contact Form -->
			<div class="contact-form">
				<h2>Send Us a Message</h2>
				<form id="contactForm">
					<div class="form-row">
						<div class="form-group">
							<label for="cf-name">Your Name</label>
							<input id="cf-name" type="text" placeholder="Enter your name" required>
						</div>
						<div class="form-group">
							<label for="cf-email">Your Email</label>
							<input id="cf-email" type="email" placeholder="Enter your email" required>
						</div>
					</div>
					<div class="form-group">
						<label for="cf-subject">Subject</label>
						<input id="cf-subject" type="text" placeholder="Enter subject" required>
					</div>
					<div class="form-group">
						<label for="cf-message">Your Message</label>
						<textarea id="cf-message" placeholder="Write your message..." required></textarea>
					</div>
					<button type="submit" class="submit-btn">Send Message</button>
				</form>
			</div>

		</div>

		<!-- Map: Shoe Market, Shah Alam, Lahore -->
		<div class="contact-map">
			<iframe src="<?php echo esc_url( $zaltyx_loc['embed'] ); ?>" title="Our location: <?php echo esc_attr( $zaltyx_loc['address'] ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
			<a class="map-link" href="<?php echo esc_url( $zaltyx_loc['link'] ); ?>" target="_blank" rel="noopener">📍 Open in Google Maps</a>
		</div>
	</section>
</main>

<script>
	document.getElementById( 'contactForm' ).addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		alert( 'Thank you! Your message has been submitted.' );
		this.reset();
	} );
</script>
<?php
get_footer();
