<?php
/**
 * Zaltyx theme functions.
 */

define( 'ZALTYX_VERSION', '3.6' );

require get_template_directory() . '/inc/products.php';
require get_template_directory() . '/inc/cart.php';
require get_template_directory() . '/inc/orders.php';
require get_template_directory() . '/inc/invoice.php';

/* -------------------------------------------------------------------------
 * Theme setup
 * ---------------------------------------------------------------------- */
function zaltyx_setup() {
	register_nav_menus( array(
		'primary-menu' => 'Top Menu',
		'footer-menu'  => 'Footer Menu',
	) );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-header' );
	add_theme_support( 'custom-background' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'after_setup_theme', 'zaltyx_setup' );

function zaltyx_widgets() {
	register_sidebar( array(
		'name'          => 'Sidebar Location',
		'id'            => 'sidebar',
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );
}
add_action( 'widgets_init', 'zaltyx_widgets' );

/* -------------------------------------------------------------------------
 * Styles & scripts (printed in the <head> through wp_head())
 * ---------------------------------------------------------------------- */
function zaltyx_assets() {
	$uri = get_template_directory_uri() . '/assets';

	// Global CSS: reset, header, footer, layout, archives, single, taxonomy links.
	wp_enqueue_style( 'zaltyx-fonts', 'https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'zaltyx-main', $uri . '/css/main.css', array( 'zaltyx-fonts' ), ZALTYX_VERSION );
	wp_enqueue_style( 'zaltyx-widgets', $uri . '/css/widgets.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	wp_enqueue_style( 'zaltyx-animations', $uri . '/css/animations.css', array( 'zaltyx-main' ), ZALTYX_VERSION );

	// Page-specific CSS, only where it is needed.
	if ( is_404() ) {
		wp_enqueue_style( 'zaltyx-404', $uri . '/css/404.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	} elseif ( is_page_template( 'contact.php' ) ) {
		wp_enqueue_style( 'zaltyx-contact', $uri . '/css/contact.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	} elseif ( is_page_template( 'page-about.php' ) || is_page( 'about' ) ) {
		wp_enqueue_style( 'zaltyx-about', $uri . '/css/about.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	} elseif ( is_page_template( 'page-services.php' ) || is_page( 'services' ) ) {
		wp_enqueue_style( 'zaltyx-about', $uri . '/css/about.css', array( 'zaltyx-main' ), ZALTYX_VERSION ); // Shared hero + buttons.
		wp_enqueue_style( 'zaltyx-services', $uri . '/css/services.css', array( 'zaltyx-about' ), ZALTYX_VERSION );
	} elseif ( is_page_template( 'products.php' ) ) {
		wp_enqueue_style( 'zaltyx-products', $uri . '/css/products.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	} elseif ( zaltyx_is_landing() ) {
		wp_enqueue_style( 'zaltyx-home', $uri . '/css/home.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	}

	wp_enqueue_script( 'zaltyx-main', $uri . '/js/main.js', array(), ZALTYX_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'zaltyx_assets' );

/**
 * Flag that JS is on, before the page paints, so scroll-reveal elements start
 * hidden (no flash). Without JS nothing is hidden.
 */
function zaltyx_js_flag() {
	echo "<script>document.documentElement.classList.add('zx-js');</script>\n";
}
add_action( 'wp_head', 'zaltyx_js_flag', 1 );

/**
 * Home page always uses index.php (the landing/hero layout), even when
 * Settings → Reading uses a static page as the front page.
 */
function zaltyx_front_page_template( $template ) {
	if ( is_front_page() && ! is_paged() ) {
		$home = get_template_directory() . '/index.php';
		if ( file_exists( $home ) ) {
			return $home;
		}
	}
	return $template;
}
add_filter( 'template_include', 'zaltyx_front_page_template', 99 );

/**
 * A separate page called "Home" / "Main" (slug home, main, main-page) is
 * redirected to the real home page, so it always shows index.php.
 */
function zaltyx_redirect_home_page() {
	if ( is_page( array( 'home', 'main', 'main-page' ) ) && ! is_front_page() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'zaltyx_redirect_home_page' );

/**
 * Menu items named "Home" / "Main", or linking to those pages,
 * point to the home page (index.php) and are highlighted there.
 */
function zaltyx_home_menu_links( $items ) {
	$home = home_url( '/' );
	foreach ( $items as $i => $item ) {
		// Hide category links from menus.
		if ( 'taxonomy' === $item->type && in_array( $item->object, zaltyx_hidden_taxonomies(), true ) ) {
			unset( $items[ $i ] );
			continue;
		}
		$title = strtolower( trim( wp_strip_all_tags( $item->title ) ) );
		$slug  = ( 'post_type' === $item->type && 'page' === $item->object ) ? get_post_field( 'post_name', $item->object_id ) : '';
		if ( in_array( $title, array( 'home', 'main', 'main page' ), true ) || in_array( $slug, array( 'home', 'main', 'main-page' ), true ) ) {
			$item->url = $home;
			if ( is_front_page() ) {
				$item->classes[] = 'current-menu-item';
			}
		}
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'zaltyx_home_menu_links' );

/**
 * Menu shown when no menu is assigned to "Top Menu" yet.
 */
function zaltyx_default_menu() {
	$links = array(
		'Home'     => home_url( '/' ),
		'Products' => zaltyx_template_url( 'products.php', home_url( '/#products' ) ),
		'Contact'  => zaltyx_template_url( 'contact.php', home_url( '/' ) ),
	);
	echo '<nav><ul class="nav">';
	foreach ( $links as $label => $url ) {
		$current = ( 'Home' === $label && is_front_page() ) ? ' current-menu-item' : '';
		printf( '<li class="menu-item%s"><a href="%s">%s</a></li>', esc_attr( $current ), esc_url( $url ), esc_html( $label ) );
	}
	echo '</ul></nav>';
}

/**
 * contactus.php was renamed to products.php: move pages that still
 * point to the old template file over to the new one (runs once).
 */
function zaltyx_migrate_products_template() {
	if ( get_option( 'zaltyx_products_template_migrated' ) ) {
		return;
	}
	global $wpdb;
	$wpdb->update(
		$wpdb->postmeta,
		array( 'meta_value' => 'products.php' ),
		array( 'meta_key' => '_wp_page_template', 'meta_value' => 'contactus.php' )
	);
	update_option( 'zaltyx_products_template_migrated', 1 );
}
add_action( 'init', 'zaltyx_migrate_products_template' );

/**
 * True when index.php (the landing/hero layout) is the template in use.
 */
function zaltyx_is_landing() {
	global $template; // Set by template-loader.php before wp_head() runs.
	return $template && 'index.php' === basename( $template );
}

/* -------------------------------------------------------------------------
 * Taxonomy linking
 * ---------------------------------------------------------------------- */

/**
 * Show every public post type that uses a taxonomy on that taxonomy's archive,
 * so categories / tags also list custom post type entries.
 */
function zaltyx_taxonomy_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_category() || $query->is_tag() || $query->is_tax() ) ) {
		return;
	}
	$term = $query->get_queried_object();
	if ( ! $term instanceof WP_Term ) {
		return;
	}
	$tax = get_taxonomy( $term->taxonomy );
	if ( $tax && ! empty( $tax->object_type ) ) {
		$types = array_values( array_filter( $tax->object_type, 'post_type_exists' ) );
		if ( $types ) {
			$query->set( 'post_type', $types );
		}
	}
}
add_action( 'pre_get_posts', 'zaltyx_taxonomy_queries' );

/**
 * Category taxonomies hidden from the front end of the site.
 * (They still exist in the dashboard; remove a name here to show it again.)
 */
function zaltyx_hidden_taxonomies() {
	return array( 'category', 'product_category' );
}

/**
 * Public taxonomies attached to a post (skips post_format and hidden categories).
 */
function zaltyx_post_taxonomies( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$taxes = get_object_taxonomies( $post->post_type, 'objects' );
	return array_filter( $taxes, function ( $t ) {
		return $t->public && $t->show_ui && 'post_format' !== $t->name && ! in_array( $t->name, zaltyx_hidden_taxonomies(), true );
	} );
}

/**
 * Category archive pages are not used: send visitors to the home page.
 */
function zaltyx_redirect_category_archives() {
	foreach ( zaltyx_hidden_taxonomies() as $tax ) {
		if ( ( 'category' === $tax && is_category() ) || ( 'category' !== $tax && is_tax( $tax ) ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
}
add_action( 'template_redirect', 'zaltyx_redirect_category_archives' );

/**
 * Term image from the "WP Custom Taxonomy Image" plugin, if available.
 */
function zaltyx_term_image( $term_id ) {
	return function_exists( 'get_wp_term_image' ) ? get_wp_term_image( $term_id ) : '';
}

/**
 * Render a list of terms as linked chips.
 */
function zaltyx_term_chips( $terms, $current_id = 0 ) {
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return;
	}
	echo '<ul class="term-chips">';
	foreach ( $terms as $t ) {
		$link = get_term_link( $t );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		printf(
			'<li><a class="term-chip%s" href="%s">%s <span class="count">%d</span></a></li>',
			$t->term_id === $current_id ? ' is-active' : '',
			esc_url( $link ),
			esc_html( $t->name ),
			(int) $t->count
		);
	}
	echo '</ul>';
}

/**
 * All terms of a post, grouped by taxonomy, each linking to its archive.
 */
function zaltyx_post_terms( $post = null ) {
	$post   = get_post( $post );
	$groups = '';
	foreach ( zaltyx_post_taxonomies( $post ) as $tax ) {
		$terms = get_the_terms( $post, $tax->name );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			continue;
		}
		ob_start();
		zaltyx_term_chips( $terms );
		$groups .= '<div class="term-group"><span class="term-group-label">' . esc_html( $tax->labels->name ) . '</span>' . ob_get_clean() . '</div>';
	}
	if ( $groups ) {
		echo '<div class="post-terms">' . $groups . '</div>';
	}
}

/**
 * Breadcrumbs: Home › parent terms › current term / post.
 */
function zaltyx_breadcrumbs() {
	$items = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>' );

	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$tax  = get_taxonomy( $term->taxonomy );
		$items[] = '<span>' . esc_html( $tax->labels->name ) . '</span>';
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $anc_id ) {
			$anc     = get_term( $anc_id, $term->taxonomy );
			$items[] = '<a href="' . esc_url( get_term_link( $anc ) ) . '">' . esc_html( $anc->name ) . '</a>';
		}
		$items[] = '<span aria-current="page">' . esc_html( $term->name ) . '</span>';
	} elseif ( is_singular() ) {
		$post  = get_post();
		$taxes = zaltyx_post_taxonomies( $post );
		// Use the first hierarchical taxonomy (e.g. category) as the trail.
		foreach ( $taxes as $tax ) {
			if ( ! $tax->hierarchical ) {
				continue;
			}
			$terms = get_the_terms( $post, $tax->name );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$term = $terms[0];
				foreach ( array_reverse( get_ancestors( $term->term_id, $tax->name, 'taxonomy' ) ) as $anc_id ) {
					$anc     = get_term( $anc_id, $tax->name );
					$items[] = '<a href="' . esc_url( get_term_link( $anc ) ) . '">' . esc_html( $anc->name ) . '</a>';
				}
				$items[] = '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
			}
			break;
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $anc_id ) {
			$items[] = '<a href="' . esc_url( get_permalink( $anc_id ) ) . '">' . esc_html( get_the_title( $anc_id ) ) . '</a>';
		}
		$items[] = '<span aria-current="page">' . esc_html( get_the_title( $post ) ) . '</span>';
	} elseif ( is_post_type_archive() ) {
		$items[] = '<span aria-current="page">' . esc_html( post_type_archive_title( '', false ) ) . '</span>';
	} elseif ( is_archive() ) {
		$items[] = '<span aria-current="page">' . wp_strip_all_tags( get_the_archive_title() ) . '</span>';
	}

	echo '<nav class="breadcrumbs" aria-label="Breadcrumb">' . implode( '<span class="sep">›</span>', $items ) . '</nav>';
}

/**
 * Terms from OTHER taxonomies used by posts in this term
 * (e.g. on a category page: the tags / brands those posts share).
 *
 * @return array taxonomy name => WP_Term[]
 */
function zaltyx_cross_terms( WP_Term $term, $limit = 12 ) {
	$cache_key = 'zaltyx_cross_' . $term->term_id;
	$cached    = wp_cache_get( $cache_key, 'zaltyx' );
	if ( false !== $cached ) {
		return $cached;
	}

	$tax      = get_taxonomy( $term->taxonomy );
	$post_ids = get_posts( array(
		'post_type'      => $tax ? $tax->object_type : 'any',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'tax_query'      => array( array(
			'taxonomy' => $term->taxonomy,
			'terms'    => $term->term_id,
		) ),
	) );

	$result = array();
	if ( $post_ids ) {
		$others = array();
		foreach ( (array) $tax->object_type as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $t ) {
				if ( $t->public && $t->show_ui && 'post_format' !== $t->name && $t->name !== $term->taxonomy ) {
					$others[ $t->name ] = $t;
				}
			}
		}
		foreach ( $others as $name => $t ) {
			$terms = wp_get_object_terms( $post_ids, $name, array( 'orderby' => 'count', 'order' => 'DESC' ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				$result[ $name ] = array_slice( $terms, 0, $limit );
			}
		}
	}

	wp_cache_set( $cache_key, $result, 'zaltyx', HOUR_IN_SECONDS );
	return $result;
}

/**
 * Sidebar box linking the current term to its children, siblings and
 * related terms in every other taxonomy.
 */
function zaltyx_term_navigation( WP_Term $term ) {
	$tax = get_taxonomy( $term->taxonomy );

	echo '<div class="tax-links">';

	if ( $tax->hierarchical ) {
		$children = get_terms( array( 'taxonomy' => $term->taxonomy, 'parent' => $term->term_id, 'hide_empty' => false ) );
		if ( $children && ! is_wp_error( $children ) ) {
			echo '<div class="tax-box"><h3>Sub ' . esc_html( $tax->labels->name ) . '</h3>';
			zaltyx_term_chips( $children );
			echo '</div>';
		}
	}

	$siblings = get_terms( array(
		'taxonomy'   => $term->taxonomy,
		'parent'     => $tax->hierarchical ? $term->parent : '',
		'hide_empty' => false,
		'number'     => 20,
	) );
	if ( $siblings && ! is_wp_error( $siblings ) && count( $siblings ) > 1 ) {
		echo '<div class="tax-box"><h3>All ' . esc_html( $tax->labels->name ) . '</h3>';
		zaltyx_term_chips( $siblings, $term->term_id );
		echo '</div>';
	}

	foreach ( zaltyx_cross_terms( $term ) as $name => $terms ) {
		echo '<div class="tax-box"><h3>Related ' . esc_html( get_taxonomy( $name )->labels->name ) . '</h3>';
		zaltyx_term_chips( $terms );
		echo '</div>';
	}

	echo '</div>';
}

/**
 * Posts sharing at least one term with the given post (any taxonomy).
 */
function zaltyx_related_posts( $post = null, $count = 3 ) {
	$post      = get_post( $post );
	$tax_query = array( 'relation' => 'OR' );
	foreach ( zaltyx_post_taxonomies( $post ) as $tax ) {
		$ids = wp_get_object_terms( $post->ID, $tax->name, array( 'fields' => 'ids' ) );
		if ( $ids && ! is_wp_error( $ids ) ) {
			$tax_query[] = array( 'taxonomy' => $tax->name, 'terms' => $ids );
		}
	}
	if ( count( $tax_query ) < 2 ) {
		return new WP_Query();
	}
	return new WP_Query( array(
		'post_type'           => $post->post_type,
		'posts_per_page'      => $count,
		'post__not_in'        => array( $post->ID ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'tax_query'           => $tax_query,
	) );
}

/**
 * Brand name = Settings → General → Site Title (falls back to "Dotshoes").
 */
function zaltyx_brand() {
	$name = trim( get_bloginfo( 'name' ) );
	return ( '' === $name || 'Demo website' === $name ) ? 'Dotshoes' : $name;
}

/**
 * Logo: shoe icon + brand name (first word bold, the rest small underneath).
 */
function zaltyx_logo( $class = 'brand' ) {
	$words = explode( ' ', zaltyx_brand(), 2 );
	$main  = esc_html( $words[0] );
	// One-word names ending in "shoes" (e.g. Dotshoes): colour the "shoes" part.
	if ( ! isset( $words[1] ) && preg_match( '/^(.+?)(shoes)$/i', $words[0], $m ) ) {
		$main = esc_html( $m[1] ) . '<span class="brand-accent">' . esc_html( $m[2] ) . '</span>';
	}
	printf(
		'<a class="%1$s" href="%2$s" aria-label="%3$s home"><span class="brand-icon" aria-hidden="true">%4$s</span><span class="brand-text"><strong>%5$s</strong>%6$s</span></a>',
		esc_attr( $class ),
		esc_url( home_url( '/' ) ),
		esc_attr( zaltyx_brand() ),
		zaltyx_shoe_svg(),
		$main,
		isset( $words[1] ) ? '<small>' . esc_html( $words[1] ) . '</small>' : ''
	);
}

/**
 * Simple shoe icon (inline SVG, uses currentColor).
 */
function zaltyx_shoe_svg() {
	return '<svg viewBox="0 0 32 32" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M3 21.5c0-4.2.9-8.6 2.4-11.5h4.2l1.2 2.6c1.6 1.4 4.3 1.4 5.8-.2l1-1.1c2.6 2.6 6.6 4.2 9.6 5.2 1.5.5 2.3 1.8 2.3 3.4v1.6H3z"/><path d="M2.5 23.5h27v2.2c0 .7-.6 1.3-1.3 1.3H3.8c-.7 0-1.3-.6-1.3-1.3z" opacity=".55"/></svg>';
}

/**
 * Products page URL, optionally filtered by type (formal / sneakers).
 */
function zaltyx_shop_url( $type = '' ) {
	$url = zaltyx_template_url( 'products.php', home_url( '/' ) );
	return $type ? add_query_arg( 'type', $type, $url ) . '#shop' : $url;
}

/**
 * Customised order plans: delivery days and extra % on product price.
 * Used by the Services page price calculator.
 */
function zaltyx_plans() {
	return array(
		'standard' => array( 'name' => 'Standard', 'days' => 14, 'extra' => 0 ),
		'express'  => array( 'name' => 'Express', 'days' => 7, 'extra' => 20 ),
		'rush'     => array( 'name' => 'Rush', 'days' => 3, 'extra' => 50 ),
	);
}

/**
 * Store location (used by the Contact page map and links).
 */
function zaltyx_location() {
	$address = 'Shoe Market, Shah Alam Market, Lahore, Pakistan';
	return array(
		'address' => $address,
		'embed'   => 'https://www.google.com/maps?q=' . rawurlencode( $address ) . '&z=17&output=embed',
		'link'    => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address ),
	);
}

/**
 * URL of the first page that uses a given page template, or a fallback.
 */
function zaltyx_template_url( $template, $fallback = '#' ) {
	$pages = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => $template, 'number' => 1 ) );
	return $pages ? get_permalink( $pages[0] ) : $fallback;
}



