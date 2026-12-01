<?php
/**
 * Astra Child - Світ-Буд
 *
 * Мінімальний каркас дочірньої теми.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Підключення стилів: спочатку батьківська тема, потім дочірня.
 *    Версія береться з дати зміни файлу, щоб браузер не кешував старий CSS.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'astra-child-style',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		filemtime( get_stylesheet_directory() . '/style.css' )
	);
}, 15 );

/**
 * 2. Артикул (SKU) над назвою товару в каталозі.
 *    Приклад хука під дизайн: "Артикул: 15-15-35" дрібним сірим.
 *    Якщо Astra виводить назву з іншим пріоритетом, змініть число 5.
 */
add_action( 'woocommerce_shop_loop_item_title', function () {
	global $product;

	if ( $product && $product->get_sku() ) {
		printf(
			'<span class="sb-loop-sku">Артикул: %s</span>',
			esc_html( $product->get_sku() )
		);
	}
}, 5 );

/**
 * 3. Нижче додавайте власні хуки:
 *    - іконки документів на сторінці товару (ACF)
 *    - блок "Бестселери" після списку товарів
 *    - SEO-текст і FAQ категорії
 */


/**
 * Старые ссылки /index.php?product_id=25167 -> 301 на актуальный URL товара.
 * Старый ID хранится в мета-поле _legacy_id.
 */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['product_id'] ) ) {
		return;
	}

	$old_id = absint( $_GET['product_id'] );
	if ( ! $old_id ) {
		return;
	}

	$ids = get_posts( array(
		'post_type'     => 'product',
		'post_status'   => 'publish',
		'numberposts'   => 1,
		'fields'        => 'ids',
		'meta_key'      => '_legacy_id',
		'meta_value'    => (string) $old_id,
		'no_found_rows' => true,
	) );

	if ( ! empty( $ids ) ) {
		wp_safe_redirect( get_permalink( $ids[0] ), 301 );
		exit;
	}
	// Товар не найден: отработает обычная страница 404.
}, 1 );


add_filter( 'woocommerce_currency_symbol', function ( $symbol, $currency ) {
	return 'UAH' === $currency ? 'грн' : $symbol;
}, 10, 2 );


/**
 * Плитки категорий верхнего уровня: [sb_cat_tiles]
 */
add_shortcode( 'sb_cat_tiles', function () {
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'orderby'    => 'menu_order',
		'number'     => 6,
	) );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	// Определяем активную категорию верхнего уровня
	$active_id = 0;
	if ( is_product_category() ) {
		$term      = get_queried_object();
		$ancestors = get_ancestors( $term->term_id, 'product_cat' );
		$active_id = $ancestors ? end( $ancestors ) : $term->term_id;
	} elseif ( is_product() ) {
		$product_terms = wc_get_product_terms( get_the_ID(), 'product_cat', array( 'orderby' => 'parent' ) );
		if ( $product_terms ) {
			$ancestors = get_ancestors( $product_terms[0]->term_id, 'product_cat' );
			$active_id = $ancestors ? end( $ancestors ) : $product_terms[0]->term_id;
		}
	}

	$html = '<nav class="sb-cat-tiles" aria-label="Категорії">';
	foreach ( $terms as $term ) {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$icon     = $thumb_id ? wp_get_attachment_image( $thumb_id, 'thumbnail', false, array( 'alt' => '' ) ) : '';
		$class    = 'sb-cat-tile' . ( (int) $term->term_id === (int) $active_id ? ' is-active' : '' );

		$html .= sprintf(
			'<a class="%s" href="%s"><span class="sb-cat-tile__icon">%s</span><span class="sb-cat-tile__name">%s</span></a>',
			esc_attr( $class ),
			esc_url( get_term_link( $term ) ),
			$icon,
			esc_html( $term->name )
		);
	}
	$html .= '</nav>';

	return $html;
} );