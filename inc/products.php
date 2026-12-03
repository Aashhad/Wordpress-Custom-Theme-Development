<?php
/**
 * Products: dashboard-managed post type used by the "Products" page template.
 *
 * Dashboard → Products → Add New:
 *   - Title          = product name
 *   - Featured image = product photo
 *   - Editor         = description
 *   - Product Details box = price + sizes
 *   - Product Categories  = taxonomy (linked on the products page and archives)
 *
 * If a "product" post type / "product_category" taxonomy already exists
 * (e.g. created with Custom Post Type Maker), that one is used instead.
 */

function zaltyx_register_products() {
	if ( ! post_type_exists( 'product' ) ) {
		register_post_type( 'product', array(
			'labels'       => array(
				'name'          => 'Products',
				'singular_name' => 'Product',
				'add_new_item'  => 'Add New Product',
				'edit_item'     => 'Edit Product',
				'all_items'     => 'All Products',
			),
			'public'       => true,
			'has_archive'  => true,
			'menu_icon'    => 'dashicons-cart',
			'menu_position'=> 5,
			'show_in_rest' => true, // Block editor.
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'rewrite'      => array( 'slug' => 'product' ),
		) );
	}

	if ( ! taxonomy_exists( 'product_category' ) ) {
		register_taxonomy( 'product_category', 'product', array(
			'labels'            => array(
				'name'          => 'Product Categories',
				'singular_name' => 'Product Category',
				'add_new_item'  => 'Add New Product Category',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'product-category' ),
		) );
	} else {
		register_taxonomy_for_object_type( 'product_category', 'product' );
	}
}
add_action( 'init', 'zaltyx_register_products', 20 );

/* Flush permalinks once so /product/... URLs work right away. */
function zaltyx_products_flush() {
	if ( get_option( 'zaltyx_products_flushed' ) ) {
		return;
	}
	flush_rewrite_rules();
	update_option( 'zaltyx_products_flushed', 1 );
}
add_action( 'init', 'zaltyx_products_flush', 99 );

/* -------------------------------------------------------------------------
 * "Product Details" meta box: price + sizes
 * ---------------------------------------------------------------------- */
function zaltyx_product_meta_box() {
	add_meta_box( 'zaltyx_product_details', 'Product Details', 'zaltyx_product_meta_box_html', 'product', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'zaltyx_product_meta_box' );

function zaltyx_product_meta_box_html( $post ) {
	wp_nonce_field( 'zaltyx_product_save', 'zaltyx_product_nonce' );
	$price = get_post_meta( $post->ID, 'price', true );
	$sizes = get_post_meta( $post->ID, 'sizes', true );
	?>
	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<p><strong>Price:</strong> <?php echo esc_html( $price ?: '—' ); ?><br>
		<span class="description">Set the price in <em>Product data → General → Regular price</em> below.</span></p>
	<?php else : ?>
	<p>
		<label for="zaltyx_price"><strong>Price</strong></label><br>
		<input type="text" id="zaltyx_price" name="zaltyx_price" value="<?php echo esc_attr( $price ); ?>" placeholder="$25" style="width:100%">
	</p>
	<?php endif; ?>
	<p>
		<label for="zaltyx_sizes"><strong>Sizes</strong> (comma separated)</label><br>
		<input type="text" id="zaltyx_sizes" name="zaltyx_sizes" value="<?php echo esc_attr( $sizes ); ?>" placeholder="39, 40, 41, 42, 43" style="width:100%">
	</p>
	<?php
}

function zaltyx_product_save( $post_id ) {
	if ( ! isset( $_POST['zaltyx_product_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['zaltyx_product_nonce'] ), 'zaltyx_product_save' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array( 'price' => 'zaltyx_price', 'sizes' => 'zaltyx_sizes' ) as $key => $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
		}
	}
}
add_action( 'save_post_product', 'zaltyx_product_save' );

/* Price column in Dashboard → Products list */
add_filter( 'manage_product_posts_columns', function ( $cols ) {
	if ( ! class_exists( 'WooCommerce' ) ) { // WooCommerce has its own Price column.
		$cols['price'] = 'Price';
	}
	return $cols;
} );
add_action( 'manage_product_posts_custom_column', function ( $col, $post_id ) {
	if ( class_exists( 'WooCommerce' ) ) {
		return;
	}
	if ( 'price' === $col ) {
		echo esc_html( zaltyx_price_text( $post_id ) );
	}
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Numeric price (meta "price_num") for the price-range filter.
 * Kept in sync automatically whenever the "price" text changes.
 * ---------------------------------------------------------------------- */

/**
 * 65 → "$65", 64.5 → "$64.50"
 */
function zaltyx_format_price( $amount ) {
	$amount = (float) $amount;
	return '$' . number_format( $amount, floor( $amount ) == $amount ? 0 : 2 );
}

/**
 * A product's price as shown on the site, always in dollars.
 */
function zaltyx_price_text( $post_id ) {
	$num = (float) get_post_meta( $post_id, 'price_num', true );
	return $num > 0 ? zaltyx_format_price( $num ) : (string) get_post_meta( $post_id, 'price', true );
}

/**
 * "$65" / "Rs. 6,500" → number
 */
function zaltyx_price_number( $text ) {
	$text = preg_replace( '/^\s*(rs\.?|pkr|\$)\s*/i', '', (string) $text );
	return preg_match( '/\d[\d,]*(\.\d+)?/', $text, $m ) ? (float) str_replace( ',', '', $m[0] ) : 0.0;
}

function zaltyx_sync_price_num( $meta_id, $post_id, $meta_key, $meta_value ) {
	if ( 'price' === $meta_key && 'product' === get_post_type( $post_id ) ) {
		update_post_meta( $post_id, 'price_num', zaltyx_price_number( $meta_value ) );
	}
}
add_action( 'added_post_meta', 'zaltyx_sync_price_num', 10, 4 );
add_action( 'updated_post_meta', 'zaltyx_sync_price_num', 10, 4 );

/* Fill price_num once for products that existed before this feature. */
function zaltyx_backfill_price_num() {
	if ( get_option( 'zaltyx_price_num_backfilled' ) ) {
		return;
	}
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		update_post_meta( $id, 'price_num', zaltyx_price_number( get_post_meta( $id, 'price', true ) ) );
	}
	update_option( 'zaltyx_price_num_backfilled', 1 );
}
add_action( 'init', 'zaltyx_backfill_price_num', 30 );

/**
 * Lowest / highest product price (for the filter's placeholders).
 */
function zaltyx_price_bounds() {
	global $wpdb;
	$row = $wpdb->get_row(
		"SELECT MIN(CAST(m.meta_value AS DECIMAL(12,2))) AS lo, MAX(CAST(m.meta_value AS DECIMAL(12,2))) AS hi
		 FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
		 WHERE m.meta_key = 'price_num' AND p.post_type = 'product' AND p.post_status = 'publish'"
	);
	return array( 'min' => $row ? (int) floor( $row->lo ) : 0, 'max' => $row ? (int) ceil( $row->hi ) : 0 );
}

/**
 * Current products-page filters from the URL (sanitised).
 * Uses its own parameter names so WordPress' own search (?s=) is not triggered.
 */
function zaltyx_product_filters() {
	$f = array(
		'q'     => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
		'type'  => isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '',
		'min'   => isset( $_GET['min'] ) && '' !== $_GET['min'] ? max( 0, (int) $_GET['min'] ) : '',
		'max'   => isset( $_GET['max'] ) && '' !== $_GET['max'] ? max( 0, (int) $_GET['max'] ) : '',
	);
	if ( '' !== $f['min'] && '' !== $f['max'] && $f['min'] > $f['max'] ) {
		list( $f['min'], $f['max'] ) = array( $f['max'], $f['min'] );
	}
	if ( $f['type'] && ! term_exists( $f['type'], 'product_category' ) ) {
		$f['type'] = '';
	}
	return $f;
}

/**
 * Sizes of a product as an array.
 */
function zaltyx_product_sizes( $post_id ) {
	$raw = get_post_meta( $post_id, 'sizes', true );
	return $raw ? array_filter( array_map( 'trim', explode( ',', $raw ) ), 'strlen' ) : array();
}
