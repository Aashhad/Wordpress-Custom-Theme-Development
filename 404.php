<?php
/**
 * 404 page. Styles: assets/css/404.css
 */
get_header();
?>
<main class="site-main">
	<section class="error-section">
		<div class="error-container">

			<div class="error-image">
				<img src="https://cdn-icons-png.flaticon.com/512/2748/2748558.png" alt="Page Not Found">
			</div>

			<div class="error-number">404</div>

			<h1>Oops! Page Not Found</h1>
			<p>Sorry, the page you are looking for doesn't exist, has been moved, or is temporarily unavailable.</p>

			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="home-btn">Back to Home</a>


			<a href="javascript:history.back()" class="back-link">← Go Back to Previous Page</a>

		</div>
	</section>
</main>
<?php
get_footer();
