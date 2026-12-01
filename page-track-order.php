<?php
/**
 * Template Name: Track Order
 * Used automatically for the page with slug "track-order".
 * Customers enter their order number + billing email or phone to see the status.
 * Logic: inc/orders.php · Styles: assets/css/track.css
 */
get_header();

$zaltyx_number  = isset( $_REQUEST['order'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : '';
$zaltyx_contact = isset( $_POST['contact'] ) ? sanitize_text_field( wp_unslash( $_POST['contact'] ) ) : '';
$zaltyx_order   = null;
$zaltyx_error   = '';

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['zx_track'] ) && function_exists( 'zx_find_order_for_tracking' ) ) {
	// Limit lookups: 15 per 10 minutes per visitor IP.
	$zaltyx_ip_key = 'zx_track_' . md5( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
	$zaltyx_tries  = (int) get_transient( $zaltyx_ip_key );
	if ( $zaltyx_tries >= 15 ) {
		$zaltyx_error = 'Too many attempts. Please wait a few minutes and try again.';
	} elseif ( '' === $zaltyx_number || '' === $zaltyx_contact ) {
		$zaltyx_error = 'Please enter your order number and the email or phone you used at checkout.';
	} else {
		set_transient( $zaltyx_ip_key, $zaltyx_tries + 1, 10 * MINUTE_IN_SECONDS );
		$zaltyx_found = zx_find_order_for_tracking( $zaltyx_number, $zaltyx_contact );
		if ( is_wp_error( $zaltyx_found ) ) {
			$zaltyx_error = $zaltyx_found->get_error_message();
		} else {
			$zaltyx_order = $zaltyx_found;
		}
	}
}
?>
<main class="site-main track-page">

	<section class="page-hero track-hero">
		<div class="container">
			<?php zaltyx_breadcrumbs(); ?>
			<span class="eyebrow-label">Order Tracking</span>
			<h1>Track your order</h1>
			<p class="archive-description">Enter your order number and the email or phone number you used at checkout.</p>
		</div>
	</section>

	<div class="container track-wrap">

		<form class="track-form" method="post" action="<?php echo esc_url( get_permalink() ); ?>#result">
			<input type="hidden" name="zx_track" value="1">
			<div class="track-field">
				<label for="tr-order">Order number</label>
				<input id="tr-order" name="order" type="text" inputmode="numeric" required placeholder="e.g. 186" value="<?php echo esc_attr( $zaltyx_number ); ?>">
			</div>
			<div class="track-field">
				<label for="tr-contact">Email or phone</label>
				<input id="tr-contact" name="contact" type="text" required placeholder="you@email.com or 0300 1234567" value="<?php echo esc_attr( $zaltyx_contact ); ?>" autocomplete="email">
			</div>
			<button type="submit" class="track-btn">Track Order <span>›</span></button>
			<p class="track-help">Your order number is in your confirmation email. Need help? <a href="<?php echo esc_url( zaltyx_template_url( 'contact.php', home_url( '/' ) ) ); ?>">Contact us</a>.</p>
		</form>

		<div id="result">
			<?php if ( $zaltyx_error ) : ?>
				<div class="track-alert" role="alert"><?php echo esc_html( $zaltyx_error ); ?></div>
			<?php endif; ?>

			<?php
			if ( $zaltyx_order ) :
				$zaltyx_status   = $zaltyx_order->get_status();
				$zaltyx_steps    = zx_order_timeline( $zaltyx_order );
				$zaltyx_stopped  = in_array( $zaltyx_status, array( 'cancelled', 'refunded', 'failed' ), true );
				$zaltyx_done_n   = count( array_filter( wp_list_pluck( $zaltyx_steps, 'done' ) ) );
				$zaltyx_progress = $zaltyx_stopped ? 0 : ( $zaltyx_done_n - 1 ) / ( count( $zaltyx_steps ) - 1 ) * 100;
				$zaltyx_plan     = $zaltyx_order->get_meta( '_zx_plan_label' );
				$zaltyx_fmt      = get_option( 'date_format' );
				?>
				<section class="track-result" aria-live="polite">
					<header class="track-head">
						<div>
							<p class="track-label">Order</p>
							<h2>#<?php echo esc_html( $zaltyx_order->get_order_number() ); ?></h2>
							<p class="track-sub">Placed on <?php echo esc_html( $zaltyx_order->get_date_created() ? $zaltyx_order->get_date_created()->date_i18n( $zaltyx_fmt ) : '' ); ?></p>
						</div>
						<span class="track-status status-<?php echo esc_attr( $zaltyx_status ); ?>"><?php echo esc_html( wc_get_order_status_name( $zaltyx_status ) ); ?></span>
					</header>

					<?php if ( function_exists( 'zx_invoice_url' ) ) : ?>
						<div class="track-invoice">
							<div>
								<strong>🧾 Invoice <?php echo esc_html( zx_invoice_number( $zaltyx_order ) ); ?></strong>
								<span>Download or print a copy of your invoice.</span>
							</div>
							<div class="track-invoice-actions">
								<a class="invoice-btn" href="<?php echo esc_url( zx_invoice_url( $zaltyx_order, true ) ); ?>" target="_blank" rel="noopener">⬇ Download Invoice (PDF)</a>
								<a class="invoice-btn is-ghost" href="<?php echo esc_url( zx_invoice_url( $zaltyx_order ) ); ?>" target="_blank" rel="noopener">View</a>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $zaltyx_stopped ) : ?>
						<div class="track-alert">This order is <strong><?php echo esc_html( strtolower( wc_get_order_status_name( $zaltyx_status ) ) ); ?></strong>. If you have questions, please contact us.</div>
					<?php else : ?>
						<?php if ( 'completed' !== $zaltyx_status ) : ?>
							<p class="track-eta">📅 Expected delivery by <strong><?php echo esc_html( wp_date( $zaltyx_fmt, zx_expected_delivery( $zaltyx_order ) ) ); ?></strong><?php echo $zaltyx_plan ? ' · ' . esc_html( $zaltyx_plan ) : ''; ?></p>
						<?php endif; ?>

						<ol class="track-timeline" style="--progress: <?php echo esc_attr( round( $zaltyx_progress ) ); ?>%;">
							<?php foreach ( $zaltyx_steps as $zaltyx_i => $zaltyx_step ) : ?>
								<?php
								$zaltyx_is_current = $zaltyx_step['done'] && ( ! isset( $zaltyx_steps[ $zaltyx_i + 1 ] ) || ! $zaltyx_steps[ $zaltyx_i + 1 ]['done'] );
								$zaltyx_class      = $zaltyx_step['done'] ? ( $zaltyx_is_current ? 'is-current' : 'is-done' ) : 'is-todo';
								?>
								<li class="<?php echo esc_attr( $zaltyx_class ); ?>">
									<span class="track-dot" aria-hidden="true"><?php echo $zaltyx_step['done'] && ! $zaltyx_is_current ? '✓' : esc_html( $zaltyx_step['icon'] ); ?></span>
									<div>
										<strong><?php echo esc_html( $zaltyx_step['label'] ); ?></strong>
										<span><?php echo esc_html( $zaltyx_step['text'] ); ?></span>
										<?php if ( $zaltyx_step['done'] && $zaltyx_step['time'] ) : ?>
											<time><?php echo esc_html( wp_date( $zaltyx_fmt . ', g:i a', $zaltyx_step['time'] ) ); ?></time>
										<?php endif; ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>

					<div class="track-items">
						<h3>Items</h3>
						<?php foreach ( $zaltyx_order->get_items() as $zaltyx_item ) : ?>
							<?php $zaltyx_pid = $zaltyx_item->get_product_id(); ?>
							<div class="track-item">
								<span class="track-item-img"><?php echo get_the_post_thumbnail( $zaltyx_pid, 'thumbnail' ); ?></span>
								<div>
									<strong><?php echo esc_html( $zaltyx_item->get_name() ); ?></strong>
									<span><?php echo $zaltyx_item->get_meta( 'Size' ) ? 'Size ' . esc_html( $zaltyx_item->get_meta( 'Size' ) ) . ' · ' : ''; ?>Qty <?php echo (int) $zaltyx_item->get_quantity(); ?></span>
								</div>
								<span class="track-item-price"><?php echo wp_kses_post( wc_price( $zaltyx_item->get_total() ) ); ?></span>
							</div>
						<?php endforeach; ?>
						<dl class="track-totals">
							<?php foreach ( $zaltyx_order->get_fees() as $zaltyx_fee ) : ?>
								<div><dt><?php echo esc_html( $zaltyx_fee->get_name() ); ?></dt><dd><?php echo wp_kses_post( wc_price( $zaltyx_fee->get_total() ) ); ?></dd></div>
							<?php endforeach; ?>
							<div class="is-total"><dt>Total · <?php echo esc_html( $zaltyx_order->get_payment_method_title() ); ?></dt><dd><?php echo wp_kses_post( wc_price( $zaltyx_order->get_total() ) ); ?></dd></div>
						</dl>
					</div>

					<p class="track-ship-to"><strong>Delivering to:</strong> <?php echo esc_html( $zaltyx_order->get_formatted_billing_full_name() ); ?>, <?php echo esc_html( $zaltyx_order->get_billing_address_1() ); ?>, <?php echo esc_html( $zaltyx_order->get_billing_city() ); ?></p>
				</section>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
