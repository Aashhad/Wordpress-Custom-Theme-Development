<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); /* Loads assets/css/*.css (see functions.php) */ ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div class="announce-bar">
	<p>
		<span>👞 Handcrafted in Lahore since 1996</span>
		<span class="announce-sep" aria-hidden="true">•</span>
		<span>Custom shoes ready in 3, 7 or 14 days</span>
		<span class="announce-sep" aria-hidden="true">•</span>
		<a href="<?php echo esc_url( home_url( '/#location' ) ); ?>">Visit us in Shah Alam Market ›</a>
	</p>
</div>

<header class="site-header">

	<?php zaltyx_logo(); ?>

	<button type="button" class="header-cart header-cart-mobile" data-cart-open aria-controls="cart-drawer" aria-label="Open cart">
		<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>
		<?php echo function_exists( 'zx_cart_badge_html' ) ? zx_cart_badge_html() : '<span class="cart-badge is-empty" data-cart-count>0</span>'; // phpcs:ignore ?>
	</button>

	<button class="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false">
		<span class="screen-reader-text">Menu</span>
		<span class="bar"></span><span class="bar"></span><span class="bar"></span>
	</button>

	<div class="header-navigation" id="site-navigation">
		<?php
		wp_nav_menu( array(
			'theme_location' => 'primary-menu',
			'menu_class'     => 'nav',
			'container'      => 'nav',
			'fallback_cb'    => 'zaltyx_default_menu', // Home → index.php
		) );
		?>
		<div class="header-actions">
			<a class="header-search" href="<?php echo esc_url( zaltyx_shop_url() . '#shop' ); ?>" aria-label="Search shoes">
				<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			</a>
			<button type="button" class="header-cart" data-cart-open aria-controls="cart-drawer" aria-label="Open cart">
				<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>
				<?php echo function_exists( 'zx_cart_badge_html' ) ? zx_cart_badge_html() : '<span class="cart-badge is-empty" data-cart-count>0</span>'; // phpcs:ignore ?>
			</button>
			<a href="<?php echo esc_url( zaltyx_shop_url() ); ?>" class="get-started">
				Shop Now <span>›</span>
			</a>
		</div>
	</div>

</header>
