<?php
/**
 * Product feed for the admin QR screens.
 *
 * Replaces the legacy custom-load.php endpoint (an unauthenticated raw-SQL file).
 * Fetches the product list through the real WooCommerce REST API, executed
 * in-process as the current user (no loopback HTTP), and returns the payload in
 * the same shape the existing admin JS expects.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product feed helpers.
 */
class WooQR_Product_Feed {

	const AJAX_ACTION = 'wooqr_product_feed';

	/**
	 * Hook the AJAX endpoint.
	 */
	public static function init() {
		add_action( 'wp_ajax_wooqr_product_feed', array( __CLASS__, 'ajax_feed' ) );
	}

	/**
	 * AJAX handler — logged-in admins only.
	 */
	public static function ajax_feed() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		$args = array(
			'page'               => isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1,
			'per_page'           => isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 10,
			'search'             => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
			'include'            => isset( $_POST['include'] ) ? sanitize_text_field( wp_unslash( $_POST['include'] ) ) : '',
			'category'           => isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0,
			'tag'                => isset( $_POST['tag'] ) ? absint( $_POST['tag'] ) : 0,
			'orderby'            => isset( $_POST['orderby'] ) ? sanitize_key( $_POST['orderby'] ) : 'title',
			'order'              => isset( $_POST['order'] ) ? strtoupper( sanitize_key( $_POST['order'] ) ) : 'ASC',
			'expand_variations'  => ! empty( $_POST['expand_variations'] ),
		);

		$payload = wooqr_get_product_feed( $args );
		if ( is_wp_error( $payload ) ) {
			wp_send_json_error( array( 'message' => $payload->get_error_message() ), 500 );
		}

		wp_send_json_success( $payload );
	}
}

/**
 * Fetch the admin product feed through the WooCommerce REST API (backend).
 *
 * Called everywhere the admin QR screens need product data. Whitelists every
 * argument, enforces publish-only, and returns the legacy payload shape so
 * existing JavaScript keeps working.
 *
 * @param array $args { page, per_page, search, include, category, tag, orderby, order, expand_variations }
 * @return array{products:array,page:int,total_products:int,total_pages:int}|\WP_Error
 */
function wooqr_get_product_feed( $args = array() ) {
	if ( ! function_exists( 'rest_do_request' ) ) {
		return new WP_Error( 'wooqr_rest_unavailable', __( 'The REST API is unavailable.', 'woocommerce-qrc' ) );
	}

	$args      = wp_parse_args(
		$args,
		array(
			'page'               => 1,
			'per_page'           => 10,
			'search'             => '',
			'include'            => '',
			'category'           => 0,
			'tag'                => 0,
			'orderby'            => 'title',
			'order'              => 'ASC',
			'expand_variations'  => false,
		)
	);
	$page      = max( 1, absint( $args['page'] ) );
	$per_page  = min( 100, max( 1, absint( $args['per_page'] ) ) );
	$orderby   = in_array( $args['orderby'], array( 'id', 'title', 'name', 'date', 'modified', 'menu_order', 'price', 'popularity', 'rating' ), true ) ? $args['orderby'] : 'title';
	$order     = ( 'DESC' === strtoupper( (string) $args['order'] ) ) ? 'desc' : 'asc'; // REST requires lowercase.

	$request = new WP_REST_Request( 'GET', '/wc/v3/products' );
	$request->set_param( 'page', $page );
	$request->set_param( 'per_page', $per_page );
	$request->set_param( 'status', 'publish' ); // Never leak drafts/private data.
	$request->set_param( 'orderby', $orderby );
	$request->set_param( 'order', $order );

	if ( '' !== (string) $args['search'] ) {
		$request->set_param( 'search', sanitize_text_field( (string) $args['search'] ) );
	}

	$include = wooqr_parse_id_list( $args['include'] );
	if ( ! empty( $include ) ) {
		$request->set_param( 'include', $include );
	}

	if ( absint( $args['category'] ) > 0 ) {
		$request->set_param( 'category', absint( $args['category'] ) );
	}

	if ( absint( $args['tag'] ) > 0 ) {
		$request->set_param( 'tag', absint( $args['tag'] ) );
	}

	$response = rest_do_request( $request );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	if ( method_exists( $response, 'is_error' ) && $response->is_error() ) {
		$error = $response->as_error();
		return new WP_Error(
			'wooqr_feed_failed',
			sprintf(
				/* translators: %s: REST error message. */
				__( 'Product feed failed: %s', 'woocommerce-qrc' ),
				$error->get_error_message()
			)
		);
	}

	$data           = (array) $response->get_data();
	$headers        = $response->get_headers();
	$total          = isset( $headers['X-WP-Total'] ) ? absint( $headers['X-WP-Total'] ) : count( $data );
	$total_pages    = isset( $headers['X-WP-TotalPages'] ) ? absint( $headers['X-WP-TotalPages'] ) : max( 1, (int) ceil( $total / $per_page ) );
	$products       = array();
	foreach ( $data as $raw ) {
		if ( ! is_array( $raw ) ) {
			continue;
		}
		$products[] = wooqr_normalize_feed_product( $raw );
	}

	if ( ! empty( $args['expand_variations'] ) ) {
		$products = wooqr_feed_expand_variation_products( $products );
	}

	return array(
		'products'       => $products,
		'page'           => $page,
		'total_products' => $total,
		'total_pages'    => $total_pages,
	);
}

/**
 * Normalize one WC REST product into the legacy feed shape.
 *
 * @param array $raw REST product data.
 * @return array
 */
function wooqr_normalize_feed_product( $raw ) {
	$id          = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
	$name        = isset( $raw['name'] ) ? (string) $raw['name'] : '';
	$type        = isset( $raw['type'] ) ? (string) $raw['type'] : 'simple';
	$sku         = isset( $raw['sku'] ) ? (string) $raw['sku'] : '';
	$price       = isset( $raw['price'] ) ? (string) $raw['price'] : '';
	$regular     = isset( $raw['regular_price'] ) ? (string) $raw['regular_price'] : '';
	$sale        = isset( $raw['sale_price'] ) ? (string) $raw['sale_price'] : '';
	$price_html  = ( isset( $raw['price_html'] ) && $raw['price_html'] ) ? (string) $raw['price_html'] : '';
	$stock       = isset( $raw['stock_status'] ) ? (string) $raw['stock_status'] : '';
	$qty         = isset( $raw['stock_quantity'] ) ? $raw['stock_quantity'] : '';
	$permalink   = isset( $raw['permalink'] ) ? (string) $raw['permalink'] : (string) get_permalink( $id );
	$image       = '';
	$images      = array();
	if ( ! empty( $raw['images'] ) && is_array( $raw['images'] ) ) {
		$images = $raw['images'];
		foreach ( $images as $img ) {
			if ( isset( $img['src'] ) ) {
				$image = (string) $img['src'];
				break;
			}
		}
	}
	$label_fields = wooqr_feed_label_attributes( $id );
	if ( ! empty( $label_fields['price_html'] ) ) {
		$price_html = (string) $label_fields['price_html'];
	}

	return array(
		'ID'                      => $id,
		'id'                      => $id,
		'post_title'              => $name,
		'name'                    => $name,
		'post_type'               => ( 'variation' === $type ) ? 'product_variation' : 'product',
		'type'                    => $type,
		'parent_id'               => $id,
		'slug'                    => isset( $raw['slug'] ) ? (string) $raw['slug'] : '',
		'permalink'               => $permalink,
		'sku'                     => $sku,
		'price'                   => $price,
		'regular_price'           => $regular,
		'sale_price'              => $sale,
		'price_html'              => $price_html,
		'stock_status'            => $stock,
		'stock_quantity'          => $qty,
		'short_description'       => isset( $raw['short_description'] ) ? (string) $raw['short_description'] : '',
		'short_description_html'  => isset( $raw['short_description_html'] ) ? (string) $raw['short_description_html'] : '',
		'categories'              => isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? $raw['categories'] : array(),
		'images'                  => $images,
		'image'                   => $image,
		'attributes'              => isset( $raw['attributes'] ) && is_array( $raw['attributes'] ) ? $raw['attributes'] : array(),
		'attrs'                   => $label_fields['attrs'],
		'variation'               => $label_fields['variation'],
		'meta'                    => array(
			'_sku'            => $sku,
			'_price'          => $price,
			'_regular_price'  => $regular,
			'_sale_price'     => $sale,
			'_stock_status'   => $stock,
			'_stock'          => $qty,
			'wooqr_code'      => '',
		),
	);
}

/**
 * Label attribute map and variation line for one feed product.
 *
 * Variable parents use the first variation, matching Label Design preview.
 *
 * @param int $product_id Product id.
 * @return array{attrs:array<string,string>,variation:string,price_html:string}
 */
function wooqr_feed_label_attributes( $product_id ) {
	$empty = array(
		'attrs'      => array(),
		'variation'  => '',
		'price_html' => '',
	);
	$product_id = absint( $product_id );
	if ( ! $product_id || ! function_exists( 'wc_get_product' ) || ! class_exists( 'WooQRAdminPanel' ) ) {
		return $empty;
	}

	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return $empty;
	}

	if ( $product->is_type( 'variable' ) ) {
		$variation = null;
		if ( method_exists( $product, 'get_children' ) ) {
			$children = $product->get_children();
			if ( ! empty( $children ) ) {
				$variation = wc_get_product( $children[0] );
			}
		}
		if ( ! $variation ) {
			$var_posts = get_posts(
				array(
					'post_type'      => 'product_variation',
					'post_parent'    => $product->get_id(),
					'posts_per_page' => 1,
					'post_status'    => array( 'publish', 'private' ),
					'orderby'        => 'menu_order ID',
					'order'          => 'ASC',
				)
			);
			if ( ! empty( $var_posts ) ) {
				$variation = wc_get_product( $var_posts[0]->ID );
			}
		}
		if ( $variation ) {
			$product = $variation;
		}
	}

	$sample = WooQRAdminPanel::build_label_sample( $product );
	return array(
		'attrs'      => isset( $sample['attrs'] ) && is_array( $sample['attrs'] ) ? $sample['attrs'] : array(),
		'variation'  => isset( $sample['variation'] ) ? (string) $sample['variation'] : '',
		'price_html' => $product->get_price_html(),
	);
}

/**
 * Parse a comma-separated id list into positive integers.
 *
 * @param mixed $raw Raw include value.
 * @return int[]
 */
function wooqr_parse_id_list( $raw ) {
	if ( ! is_array( $raw ) ) {
		$raw = array_map( 'trim', explode( ',', (string) $raw ) );
	}
	$ids = array();
	foreach ( $raw as $value ) {
		$id = absint( $value );
		if ( $id > 0 ) {
			$ids[] = $id;
		}
		if ( count( $ids ) >= 200 ) {
			break;
		}
	}
	return array_unique( $ids );
}

/**
 * Replace each variable parent with one feed row per published variation.
 *
 * @param array $products Normalized parent rows.
 * @return array
 */
function wooqr_feed_expand_variation_products( $products ) {
	$expanded = array();
	foreach ( (array) $products as $product ) {
		if ( ! is_array( $product ) ) {
			continue;
		}
		$type = isset( $product['type'] ) ? (string) $product['type'] : '';
		$id   = isset( $product['ID'] ) ? absint( $product['ID'] ) : 0;
		if ( 'variable' === $type && $id ) {
			$rows = wooqr_feed_variation_rows( $id );
			if ( ! empty( $rows ) ) {
				foreach ( $rows as $row ) {
					$expanded[] = $row;
				}
				continue;
			}
		}
		$expanded[] = $product;
	}
	return $expanded;
}

/**
 * Feed rows for every published variation of a variable product.
 *
 * @param int $parent_id Variable product id.
 * @return array
 */
function wooqr_feed_variation_rows( $parent_id ) {
	$parent_id = absint( $parent_id );
	if ( ! $parent_id || ! function_exists( 'wc_get_product' ) ) {
		return array();
	}
	$parent = wc_get_product( $parent_id );
	if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
		return array();
	}

	$ids = $parent->get_children();
	if ( empty( $ids ) ) {
		$var_posts = get_posts(
			array(
				'post_type'      => 'product_variation',
				'post_parent'    => $parent_id,
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);
		$ids = is_array( $var_posts ) ? $var_posts : array();
	}

	$rows = array();
	foreach ( $ids as $variation_id ) {
		$row = wooqr_normalize_feed_variation( absint( $variation_id ), $parent );
		if ( $row ) {
			$rows[] = $row;
		}
	}
	return $rows;
}

/**
 * Attribute map and variation line for one variation's own options.
 *
 * Parent-only attributes such as Sweater Color stay off the expanded label,
 * so each sheet cell shows that variation rather than the parent option list.
 *
 * @param \WC_Product $variation Variation product.
 * @return array{attrs:array<string,string>,variation:string}
 */
function wooqr_feed_variation_own_attributes( $variation ) {
	$empty = array(
		'attrs'     => array(),
		'variation' => '',
	);
	if ( ! $variation || ! is_a( $variation, 'WC_Product' ) || ! $variation->is_type( 'variation' ) ) {
		return $empty;
	}

	$attrs = array();
	foreach ( $variation->get_attributes() as $tax => $val ) {
		if ( '' === $val || null === $val ) {
			continue;
		}
		$tax   = (string) $tax;
		$label = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $tax, $variation ) : $tax;
		if ( taxonomy_exists( $tax ) ) {
			$term = get_term_by( 'slug', $val, $tax );
			if ( $term && ! is_wp_error( $term ) ) {
				$val = $term->name;
			}
		}
		$attrs[ $label ] = (string) $val;
	}

	$parts = array();
	foreach ( $attrs as $alabel => $aval ) {
		if ( '' === $aval ) {
			continue;
		}
		$parts[] = $alabel . ': ' . $aval;
	}

	return array(
		'attrs'     => $attrs,
		'variation' => implode( ' · ', $parts ),
	);
}

/**
 * Normalize one variation into the bulk label feed shape.
 *
 * Title stays the parent product name. SKU, price, stock, attributes, and
 * permalink come from the variation so each sheet cell is that option.
 *
 * @param int             $variation_id Variation id.
 * @param \WC_Product|null $parent      Parent product.
 * @return array|null
 */
function wooqr_normalize_feed_variation( $variation_id, $parent = null ) {
	$variation_id = absint( $variation_id );
	if ( ! $variation_id || ! function_exists( 'wc_get_product' ) || ! class_exists( 'WooQRAdminPanel' ) ) {
		return null;
	}
	$variation = wc_get_product( $variation_id );
	if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status() ) {
		return null;
	}
	if ( ! $parent || ! is_a( $parent, 'WC_Product' ) ) {
		$parent = $variation->get_parent_id() ? wc_get_product( $variation->get_parent_id() ) : null;
	}

	$sample     = WooQRAdminPanel::build_label_sample( $variation );
	$own_fields = wooqr_feed_variation_own_attributes( $variation );
	$parent_id  = $parent ? (int) $parent->get_id() : (int) $variation->get_parent_id();
	$title      = isset( $sample['post_title'] ) ? (string) $sample['post_title'] : $variation->get_name();
	$sku        = $variation->get_sku() ? (string) $variation->get_sku() : '';
	$price      = (string) $variation->get_price();
	$regular    = (string) $variation->get_regular_price();
	$sale       = (string) $variation->get_sale_price();
	$price_html = isset( $sample['price'] ) ? (string) $sample['price'] : '';
	$stock      = (string) $variation->get_stock_status();
	$qty        = $variation->get_stock_quantity();
	$permalink  = (string) $variation->get_permalink();
	$image      = isset( $sample['image'] ) ? (string) $sample['image'] : '';
	if ( '' === $image && $parent ) {
		$parent_img = $parent->get_image_id();
		if ( $parent_img ) {
			$url = wp_get_attachment_image_url( $parent_img, 'woocommerce_thumbnail' );
			if ( $url ) {
				$image = (string) $url;
			}
		}
	}
	$short = isset( $sample['short_description'] ) ? (string) $sample['short_description'] : '';
	if ( '' === $short && $parent ) {
		$short = wp_strip_all_tags( (string) $parent->get_short_description() );
	}

	$categories = array();
	if ( $parent_id ) {
		$terms = get_the_terms( $parent_id, 'product_cat' );
		if ( is_array( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array(
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			}
		}
	}

	$images = array();
	if ( '' !== $image ) {
		$images[] = array( 'src' => $image );
	}

	return array(
		'ID'                     => $variation_id,
		'id'                     => $variation_id,
		'post_title'             => $title,
		'name'                   => $title,
		'post_type'              => 'product_variation',
		'type'                   => 'variation',
		'parent_id'              => $parent_id ? $parent_id : $variation_id,
		'slug'                   => (string) $variation->get_slug(),
		'permalink'              => $permalink,
		'sku'                    => $sku,
		'price'                  => $price,
		'regular_price'          => $regular,
		'sale_price'             => $sale,
		'price_html'             => $price_html,
		'stock_status'           => $stock,
		'stock_quantity'         => $qty,
		'short_description'      => $short,
		'short_description_html' => $short,
		'categories'             => $categories,
		'images'                 => $images,
		'image'                  => $image,
		'attributes'             => array(),
		'attrs'                  => $own_fields['attrs'],
		'variation'              => $own_fields['variation'],
		'meta'                   => array(
			'_sku'          => $sku,
			'_price'        => $price,
			'_regular_price'=> $regular,
			'_sale_price'   => $sale,
			'_stock_status' => $stock,
			'_stock'        => $qty,
			'wooqr_code'    => '',
		),
	);
}
