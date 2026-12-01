<?php
/**
 * Dotshoes × WooCommerce: cart, checkout & order emails.
 *
 * WooCommerce does the heavy lifting (cart, checkout, orders, emails).
 * This file connects it to the theme:
 *  - Size: chosen on the product card / page, required, stored on the order line.
 *  - Delivery plans (Standard / Express / Rush): picked at checkout, added as a fee.
 *  - Slide-out mini cart + header badge (updated with WooCommerce cart fragments).
 *  - Settings → Email (SMTP): lets XAMPP actually send the order emails
 *    (WooCommerce: "New order" to you, "Processing order" to the customer).
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * SMTP email settings (works with or without WooCommerce)
 * ====================================================================== */
function zx_mail_settings() {
	return wp_parse_args( get_option( 'zx_mail_settings', array() ), array(
		'notify_email' => get_option( 'admin_email' ),
		'from_email'   => '',
		'from_name'    => zaltyx_brand(),
		'smtp_host'    => '',
		'smtp_port'    => 587,
		'smtp_secure'  => 'tls',
		'smtp_user'    => '',
		'smtp_pass'    => '',
	) );
}

add_action( 'phpmailer_init', function ( $phpmailer ) {
	$s = zx_mail_settings();
	if ( $s['from_email'] && is_email( $s['from_email'] ) ) {
		$phpmailer->setFrom( $s['from_email'], $s['from_name'] ?: zaltyx_brand(), false );
	}
	if ( empty( $s['smtp_host'] ) ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = $s['smtp_host'];
	$phpmailer->Port       = (int) $s['smtp_port'];
	$phpmailer->SMTPSecure = in_array( $s['smtp_secure'], array( 'tls', 'ssl' ), true ) ? $s['smtp_secure'] : '';
	$phpmailer->SMTPAuth   = '' !== $s['smtp_user'];
	$phpmailer->Username   = $s['smtp_user'];
	$phpmailer->Password   = $s['smtp_pass'];
	$phpmailer->Timeout    = 15;
} );

add_action( 'wp_mail_failed', function ( $error ) {
	update_option( 'zx_last_mail_error', wp_date( 'Y-m-d H:i' ) . ' – ' . $error->get_error_message(), false );
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Email (SMTP)', 'Email (SMTP)', 'manage_options', 'zx-mail', 'zx_mail_settings_page' );
} );

add_action( 'admin_post_zx_save_mail', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'zx_save_mail' );
	$old = zx_mail_settings();
	$new = array(
		'notify_email' => sanitize_email( wp_unslash( $_POST['notify_email'] ?? '' ) ),
		'from_email'   => sanitize_email( wp_unslash( $_POST['from_email'] ?? '' ) ),
		'from_name'    => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ),
		'smtp_host'    => sanitize_text_field( wp_unslash( $_POST['smtp_host'] ?? '' ) ),
		'smtp_port'    => absint( $_POST['smtp_port'] ?? 587 ),
		'smtp_secure'  => in_array( $_POST['smtp_secure'] ?? '', array( 'tls', 'ssl', '' ), true ) ? sanitize_key( $_POST['smtp_secure'] ) : 'tls',
		'smtp_user'    => sanitize_text_field( wp_unslash( $_POST['smtp_user'] ?? '' ) ),
		// Empty password field = keep the saved one.
		'smtp_pass'    => '' !== ( $_POST['smtp_pass'] ?? '' ) ? wp_unslash( $_POST['smtp_pass'] ) : $old['smtp_pass'],
	);
	if ( ! is_email( $new['notify_email'] ) ) {
		$new['notify_email'] = get_option( 'admin_email' );
	}
	update_option( 'zx_mail_settings', $new, false );

	// Keep WooCommerce's "New order" email recipient in sync.
	if ( class_exists( 'WooCommerce' ) ) {
		$wc              = (array) get_option( 'woocommerce_new_order_settings', array() );
		$wc['enabled']   = 'yes';
		$wc['recipient'] = $new['notify_email'];
		update_option( 'woocommerce_new_order_settings', $wc );
		if ( $new['from_email'] ) {
			update_option( 'woocommerce_email_from_address', $new['from_email'] );
		}
		if ( $new['from_name'] ) {
			update_option( 'woocommerce_email_from_name', $new['from_name'] );
		}
	}

	$msg = 'saved';
	if ( isset( $_POST['send_test'] ) ) {
		delete_option( 'zx_last_mail_error' );
		$ok  = wp_mail(
			$new['notify_email'],
			zaltyx_brand() . ' – test email',
			'<p style="font-family:Arial,sans-serif">It works! New order emails from your website will arrive at this address.</p>',
			array( 'Content-Type: text/html; charset=UTF-8' )
		);
		$msg = $ok ? 'test_ok' : 'test_fail';
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=zx-mail&msg=' . $msg ) );
	exit;
} );

function zx_mail_settings_page() {
	$s   = zx_mail_settings();
	$msg = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';
	?>
	<div class="wrap">
		<h1>Email (SMTP)</h1>
		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success"><p>Settings saved.</p></div>
		<?php elseif ( 'test_ok' === $msg ) : ?>
			<div class="notice notice-success"><p>Test email sent to <strong><?php echo esc_html( $s['notify_email'] ); ?></strong>. Check your inbox (and the spam folder).</p></div>
		<?php elseif ( 'test_fail' === $msg ) : ?>
			<div class="notice notice-error"><p><strong>The test email could not be sent.</strong> <?php echo esc_html( (string) get_option( 'zx_last_mail_error' ) ); ?></p></div>
		<?php endif; ?>

		<p>When a customer checks out, WooCommerce emails <strong>you</strong> ("New order") and the <strong>customer</strong> (order confirmation).
		Local servers like XAMPP can't send email on their own, so enter the SMTP details of an email account here.<br>
		For Gmail: host <code>smtp.gmail.com</code>, port <code>587</code>, TLS, your Gmail address, and an <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App Password</a> (not your normal password).</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zx_save_mail">
			<?php wp_nonce_field( 'zx_save_mail' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="notify_email">Send new-order emails to</label></th>
					<td><input type="email" class="regular-text" id="notify_email" name="notify_email" value="<?php echo esc_attr( $s['notify_email'] ); ?>" required>
					<p class="description">You get an email here for every order.</p></td></tr>
				<tr><th><label for="from_name">From name</label></th>
					<td><input type="text" class="regular-text" id="from_name" name="from_name" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td></tr>
				<tr><th><label for="from_email">From email</label></th>
					<td><input type="email" class="regular-text" id="from_email" name="from_email" value="<?php echo esc_attr( $s['from_email'] ); ?>">
					<p class="description">Usually the same as the SMTP username.</p></td></tr>
			</table>
			<h2>SMTP (outgoing mail server)</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="smtp_host">SMTP host</label></th>
					<td><input type="text" class="regular-text" id="smtp_host" name="smtp_host" value="<?php echo esc_attr( $s['smtp_host'] ); ?>" placeholder="smtp.gmail.com"></td></tr>
				<tr><th><label for="smtp_port">Port</label></th>
					<td><input type="number" class="small-text" id="smtp_port" name="smtp_port" value="<?php echo esc_attr( $s['smtp_port'] ); ?>"></td></tr>
				<tr><th><label for="smtp_secure">Encryption</label></th>
					<td><select id="smtp_secure" name="smtp_secure">
						<option value="tls" <?php selected( 'tls', $s['smtp_secure'] ); ?>>TLS (port 587)</option>
						<option value="ssl" <?php selected( 'ssl', $s['smtp_secure'] ); ?>>SSL (port 465)</option>
						<option value="" <?php selected( '', $s['smtp_secure'] ); ?>>None</option>
					</select></td></tr>
				<tr><th><label for="smtp_user">Username</label></th>
					<td><input type="text" class="regular-text" id="smtp_user" name="smtp_user" value="<?php echo esc_attr( $s['smtp_user'] ); ?>" autocomplete="off"></td></tr>
				<tr><th><label for="smtp_pass">Password</label></th>
					<td><input type="password" class="regular-text" id="smtp_pass" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?php echo $s['smtp_pass'] ? '•••••••• (saved – leave empty to keep)' : ''; ?>"></td></tr>
			</table>
			<p class="submit">
				<button type="submit" class="button button-primary">Save Settings</button>
				<button type="submit" name="send_test" value="1" class="button">Save &amp; Send Test Email</button>
			</p>
		</form>
		<?php if ( get_option( 'zx_last_mail_error' ) && 'test_fail' !== $msg ) : ?>
			<p><strong>Last email error:</strong> <?php echo esc_html( (string) get_option( 'zx_last_mail_error' ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/* =========================================================================
 * Everything below needs WooCommerce.
 * ====================================================================== */
if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'woocommerce' );
} );

/* "Rs." instead of "₨" for Pakistani Rupees. */
add_filter( 'woocommerce_currency_symbol', function ( $symbol, $currency ) {
	return 'PKR' === $currency ? 'Rs.' : $symbol;
}, 10, 2 );

/* WooCommerce's own Shop page → our Products page. */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		wp_safe_redirect( zaltyx_shop_url(), 301 );
		exit;
	}
} );
add_filter( 'woocommerce_return_to_shop_redirect', 'zaltyx_shop_url' );
add_filter( 'woocommerce_continue_shopping_redirect', 'zaltyx_shop_url' );

/* Keep the theme's "price" text + numeric copy in sync with WooCommerce's price. */
function zx_sync_from_wc_price( $meta_id, $post_id, $meta_key, $meta_value ) {
	if ( '_price' !== $meta_key || 'product' !== get_post_type( $post_id ) || '' === (string) $meta_value ) {
		return;
	}
	$text = 'Rs. ' . number_format( (float) $meta_value );
	if ( get_post_meta( $post_id, 'price', true ) !== $text ) {
		update_post_meta( $post_id, 'price', $text ); // Also updates price_num (inc/products.php).
	}
}
add_action( 'added_post_meta', 'zx_sync_from_wc_price', 10, 4 );
add_action( 'updated_post_meta', 'zx_sync_from_wc_price', 10, 4 );

/* =========================================================================
 * Size: required, stored with the cart item and on the order.
 * ====================================================================== */
function zx_posted_size() {
	return isset( $_REQUEST['zx_size'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['zx_size'] ) ) : '';
}

add_filter( 'woocommerce_add_to_cart_validation', function ( $passed, $product_id ) {
	$sizes = zaltyx_product_sizes( $product_id );
	if ( $sizes && ! in_array( zx_posted_size(), $sizes, true ) ) {
		wc_add_notice( 'Please choose a size for ' . get_the_title( $product_id ) . '.', 'error' );
		return false;
	}
	return $passed;
}, 10, 2 );

add_filter( 'woocommerce_add_cart_item_data', function ( $data, $product_id ) {
	$size = zx_posted_size();
	if ( $size && in_array( $size, zaltyx_product_sizes( $product_id ), true ) ) {
		$data['zx_size'] = $size; // Different sizes = separate cart lines.
	}
	return $data;
}, 10, 2 );

add_filter( 'woocommerce_get_item_data', function ( $item_data, $cart_item ) {
	if ( ! empty( $cart_item['zx_size'] ) ) {
		$item_data[] = array( 'key' => 'Size', 'value' => $cart_item['zx_size'] );
	}
	return $item_data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $cart_item_key, $values ) {
	if ( ! empty( $values['zx_size'] ) ) {
		$item->add_meta_data( 'Size', $values['zx_size'], true );
	}
}, 10, 3 );

/* =========================================================================
 * Delivery plans (Standard / Express / Rush) as a checkout choice + fee.
 * ====================================================================== */
function zx_current_plan_key() {
	$key = WC()->session ? WC()->session->get( 'zx_plan', 'standard' ) : 'standard';
	return isset( zaltyx_plans()[ $key ] ) ? $key : 'standard';
}

/* Radio buttons on the checkout page (outside the AJAX-refreshed order review). */
add_action( 'woocommerce_checkout_after_customer_details', function () {
	$current = zx_current_plan_key();
	$sub     = WC()->cart ? (float) WC()->cart->get_subtotal() : 0;
	echo '<div class="zx-plans update_totals_on_change"><h3>Delivery plan</h3><p class="zx-plans-intro">Every pair is made for you. Choose how fast you need it:</p><div class="zx-plan-grid">';
	foreach ( zaltyx_plans() as $key => $plan ) {
		$cost = $plan['extra'] ? '+' . wp_strip_all_tags( wc_price( round( $sub * $plan['extra'] / 100 ) ) ) . ' (' . (int) $plan['extra'] . '%)' : 'Same price';
		printf(
			'<label class="zx-plan%5$s"><input type="radio" name="zx_plan" value="%1$s" %2$s><span class="zx-plan-box"><strong>%3$s</strong><span class="zx-plan-days">%4$d days</span><span class="zx-plan-cost">%6$s</span></span></label>',
			esc_attr( $key ),
			checked( $current, $key, false ),
			esc_html( $plan['name'] ),
			(int) $plan['days'],
			'express' === $key ? ' is-popular' : '',
			esc_html( $cost )
		);
	}
	echo '</div></div>';
} );

/* Remember the choice whenever the checkout refreshes its totals. */
add_action( 'woocommerce_checkout_update_order_review', function ( $post_data ) {
	parse_str( (string) $post_data, $data );
	if ( isset( $data['zx_plan'] ) && isset( zaltyx_plans()[ $data['zx_plan'] ] ) ) {
		WC()->session->set( 'zx_plan', sanitize_key( $data['zx_plan'] ) );
	}
} );

/* And on the final "Place order" submit. */
add_action( 'woocommerce_checkout_process', function () {
	$key = isset( $_POST['zx_plan'] ) ? sanitize_key( $_POST['zx_plan'] ) : 'standard';
	if ( isset( zaltyx_plans()[ $key ] ) ) {
		WC()->session->set( 'zx_plan', $key );
		WC()->cart->calculate_totals();
	}
} );

/* Add the plan's extra % as a fee (only on checkout, not in the mini cart). */
add_action( 'woocommerce_cart_calculate_fees', function ( $cart ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	if ( ! ( is_checkout() || ( wp_doing_ajax() && isset( $_REQUEST['wc-ajax'] ) && in_array( $_REQUEST['wc-ajax'], array( 'update_order_review', 'checkout' ), true ) ) ) ) {
		return;
	}
	$plan = zaltyx_plans()[ zx_current_plan_key() ];
	if ( $plan['extra'] > 0 ) {
		$cart->add_fee( sprintf( '%s delivery – %d days (+%d%%)', $plan['name'], $plan['days'], $plan['extra'] ), round( $cart->get_subtotal() * $plan['extra'] / 100 ), false );
	}
} );

/* Save the plan on the order. */
add_action( 'woocommerce_checkout_create_order', function ( $order ) {
	$key  = zx_current_plan_key();
	$plan = zaltyx_plans()[ $key ];
	$order->update_meta_data( '_zx_plan', $key );
	$order->update_meta_data( '_zx_plan_label', sprintf( '%s – %d days%s', $plan['name'], $plan['days'], $plan['extra'] ? ' (+' . $plan['extra'] . '%)' : ' (same price)' ) );
} );
add_action( 'woocommerce_thankyou', function () {
	if ( WC()->session ) {
		WC()->session->set( 'zx_plan', 'standard' );
	}
}, 5 );

/* Show the plan: admin order screen, emails, thank-you page. */
add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$label = $order->get_meta( '_zx_plan_label' );
	if ( $label ) {
		echo '<p><strong>Delivery plan:</strong> ' . esc_html( $label ) . '</p>';
	}
} );
add_filter( 'woocommerce_email_order_meta_fields', function ( $fields, $sent_to_admin, $order ) {
	$label = $order->get_meta( '_zx_plan_label' );
	if ( $label ) {
		$fields['zx_plan'] = array( 'label' => 'Delivery plan', 'value' => $label );
	}
	return $fields;
}, 10, 3 );
add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
	$label = $order->get_meta( '_zx_plan_label' );
	if ( $label ) {
		echo '<p class="zx-order-plan"><strong>Delivery plan:</strong> ' . esc_html( $label ) . '</p>';
	}
} );
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	echo '<div class="zx-thanks-note">📞 We will call you shortly to confirm your size and delivery details. A confirmation email is on its way.</div>';
}, 1 );

/* =========================================================================
 * Simpler checkout form
 * ====================================================================== */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	unset( $fields['billing']['billing_company'], $fields['billing']['billing_address_2'] );
	if ( isset( $fields['billing']['billing_postcode'] ) ) {
		$fields['billing']['billing_postcode']['required'] = false;
	}
	if ( isset( $fields['billing']['billing_state'] ) ) {
		$fields['billing']['billing_state']['required'] = false;
	}
	if ( isset( $fields['billing']['billing_phone'] ) ) {
		$fields['billing']['billing_phone']['required'] = true;
	}
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['placeholder'] = 'Custom colour, landmark, best time to call…';
	}
	return $fields;
} );
add_filter( 'default_checkout_billing_country', function () {
	return 'PK';
} );
add_filter( 'default_checkout_billing_city', function ( $v ) {
	return $v ?: 'Lahore';
} );

/* =========================================================================
 * Mini cart (slide-out drawer) + header badge
 * ====================================================================== */
function zx_cart_count() {
	return WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

function zx_cart_badge_html() {
	$n = zx_cart_count();
	return '<span class="cart-badge' . ( $n ? '' : ' is-empty' ) . '" data-cart-count>' . $n . '</span>';
}

function zx_mini_cart_html() {
	ob_start();
	echo '<div class="zx-mini-cart">';
	$cart = WC()->cart;
	if ( ! $cart || $cart->is_empty() ) {
		echo '<div class="cart-drawer-body"><div class="cart-empty"><div class="cart-empty-icon">👟</div><p>Your cart is empty.</p>';
		echo '<a class="cart-checkout-btn" href="' . esc_url( zaltyx_shop_url() ) . '">Shop Shoes <span>›</span></a></div></div>';
	} else {
		echo '<div class="cart-drawer-body">';
		foreach ( $cart->get_cart() as $key => $item ) {
			$product = $item['data'];
			if ( ! $product || ! $product->exists() ) {
				continue;
			}
			$id    = $item['product_id'];
			$url   = get_permalink( $id );
			$img   = get_the_post_thumbnail_url( $id, 'thumbnail' );
			$size  = ! empty( $item['zx_size'] ) ? 'Size ' . $item['zx_size'] . ' · ' : '';
			$price = wp_strip_all_tags( wc_price( $product->get_price() ) );
			echo '<div class="cart-item" data-key="' . esc_attr( $key ) . '">';
			echo '<a class="cart-item-img" href="' . esc_url( $url ) . '">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '' ) . '</a>';
			echo '<div class="cart-item-info"><a class="cart-item-title" href="' . esc_url( $url ) . '">' . esc_html( $product->get_name() ) . '</a>';
			echo '<span class="cart-item-meta">' . esc_html( $size . $price ) . '</span>';
			echo '<div class="cart-qty"><button type="button" data-qty-dec aria-label="Decrease quantity">−</button><span>' . (int) $item['quantity'] . '</span><button type="button" data-qty-inc aria-label="Increase quantity">+</button></div></div>';
			echo '<div class="cart-item-end"><strong>' . wp_kses_post( wc_price( $item['line_subtotal'] ) ) . '</strong><button type="button" class="cart-remove" data-remove aria-label="Remove ' . esc_attr( $product->get_name() ) . '">Remove</button></div>';
			echo '</div>';
		}
		echo '</div>';
		echo '<div class="cart-drawer-foot">';
		echo '<div class="cart-subtotal"><span>Subtotal</span><strong>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</strong></div>';
		echo '<p class="cart-note">Choose Standard, Express or Rush delivery at checkout. Pay cash on delivery.</p>';
		echo '<a class="cart-checkout-btn" href="' . esc_url( wc_get_checkout_url() ) . '">Checkout <span>›</span></a>';
		echo '<a class="cart-continue" href="' . esc_url( wc_get_cart_url() ) . '">View full cart</a>';
		echo '</div>';
	}
	echo '</div>';
	return ob_get_clean();
}

/* Fragments: WooCommerce sends these back after every cart change. */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['span.cart-badge']        = zx_cart_badge_html();
	$fragments['span.cart-drawer-count'] = '<span class="cart-drawer-count">' . zx_cart_count() . '</span>';
	$fragments['div.zx-mini-cart']       = zx_mini_cart_html();
	return $fragments;
} );

/* AJAX: change quantity / remove (qty 0) from the drawer. */
add_action( 'wc_ajax_zx_update_qty', function () {
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['qty'] ) ? min( 20, max( 0, absint( $_POST['qty'] ) ) ) : 1;
	if ( $key && WC()->cart->get_cart_item( $key ) ) {
		if ( $qty ) {
			WC()->cart->set_quantity( $key, $qty, true );
		} else {
			WC()->cart->remove_cart_item( $key );
		}
	}
	WC_AJAX::get_refreshed_fragments(); // Sends JSON and exits.
} );

/* Front-end assets + config. */
add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'zaltyx-cart', $uri . '/css/cart.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	wp_enqueue_script( 'zaltyx-cart', $uri . '/js/cart.js', array(), ZALTYX_VERSION, true );
	wp_localize_script( 'zaltyx-cart', 'DotCartConfig', array(
		'wcAjax'      => WC_AJAX::get_endpoint( '%%endpoint%%' ),
		'checkoutUrl' => wc_get_checkout_url(),
		'cartUrl'     => wc_get_cart_url(),
	) );
}, 20 );

/* Drawer markup, printed once on every page. */
add_action( 'wp_footer', function () {
	?>
	<div class="cart-overlay" data-cart-close hidden></div>
	<aside class="cart-drawer" id="cart-drawer" aria-label="Shopping cart" aria-hidden="true" tabindex="-1">
		<div class="cart-drawer-head">
			<h2>Your Cart <span class="cart-drawer-count"><?php echo (int) zx_cart_count(); ?></span></h2>
			<button type="button" class="cart-close" data-cart-close aria-label="Close cart">×</button>
		</div>
		<?php echo zx_mini_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
	</aside>
	<div class="cart-toast" role="status" aria-live="polite" data-cart-toast></div>
	<?php
}, 5 );
