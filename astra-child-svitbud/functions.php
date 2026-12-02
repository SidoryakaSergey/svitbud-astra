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
) );

if ( is_wp_error( $terms ) || empty( $terms ) ) {
	return '';
}

usort( $terms, 'sb_term_cmp' );
$terms = array_slice( $terms, 0, 6 );
	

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


/* ==========================================================================
   Мега-меню каталога (3 уровня)
   ========================================================================== */

/** Порядок категорий как в админке (перетаскивание), затем по имени */
function sb_term_cmp( $a, $b ) {
	 $oa = (int) get_term_meta( $a->term_id, 'order', true );
	 $ob = (int) get_term_meta( $b->term_id, 'order', true );
	 return ( $oa <=> $ob ) ?: strcmp( $a->name, $b->name );
}

/** Один пункт списка */
function sb_mega_item( $term, $has_children, $active, $img_type ) {
	$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	$img      = $thumb_id ? wp_get_attachment_image( $thumb_id, 'thumbnail', false, array(
		'class'   => 'sb-mega__' . $img_type,
		'alt'     => '',
		'loading' => 'lazy',
	) ) : '';

	$classes = array();
	if ( $active ) {
		$classes[] = 'is-active';
	}
	if ( $has_children ) {
		$classes[] = 'has-children';
	}

	return sprintf(
		'<li class="%s" data-id="%d"><a href="%s">%s<span class="sb-mega__name">%s</span></a></li>',
		esc_attr( implode( ' ', $classes ) ),
		(int) $term->term_id,
		esc_url( get_term_link( $term ) ),
		$img,
		esc_html( $term->name )
	);
}

/** Разметка панели (кешируется) */
function sb_mega_render() {
	$cached = get_transient( 'sb_mega_html' );
	if ( false !== $cached ) {
		return $cached;
	}

	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,   // для проверки на пустом каталоге поставьте false
		'pad_counts' => true,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}

	$by_parent = array();
	foreach ( $terms as $t ) {
		$by_parent[ $t->parent ][] = $t;
	}
	foreach ( $by_parent as &$list ) {
		usort( $list, 'sb_term_cmp' );
	}
	unset( $list );

	if ( empty( $by_parent[0] ) ) {
		return '';
	}

	$col1 = $col2 = $col3 = '';

	foreach ( $by_parent[0] as $i => $t1 ) {
		$kids2 = isset( $by_parent[ $t1->term_id ] ) ? $by_parent[ $t1->term_id ] : array();
		$col1 .= sb_mega_item( $t1, ! empty( $kids2 ), 0 === $i, 'icon' );
		if ( ! $kids2 ) {
			continue;
		}

		$col2 .= '<ul class="sb-mega__group' . ( 0 === $i ? ' is-active' : '' ) . '" data-parent="' . (int) $t1->term_id . '">';
		foreach ( $kids2 as $j => $t2 ) {
			$kids3 = isset( $by_parent[ $t2->term_id ] ) ? $by_parent[ $t2->term_id ] : array();
			$first = ( 0 === $i && 0 === $j );
			$col2 .= sb_mega_item( $t2, ! empty( $kids3 ), $first, 'icon' );
			if ( ! $kids3 ) {
				continue;
			}

			$col3 .= '<ul class="sb-mega__group sb-mega__grid' . ( $first ? ' is-active' : '' ) . '" data-parent="' . (int) $t2->term_id . '">';
			foreach ( $kids3 as $t3 ) {
				$col3 .= sb_mega_item( $t3, false, false, 'thumb' );
			}
			$col3 .= '</ul>';
		}
		$col2 .= '</ul>';
	}

	$html = '<div class="sb-mega-wrap" id="sb-mega"><div class="sb-mega">'
		. '<div class="sb-mega__col sb-mega__col--1"><ul class="sb-mega__group is-active">' . $col1 . '</ul></div>'
		. '<div class="sb-mega__col sb-mega__col--2">' . $col2 . '</div>'
		. '<div class="sb-mega__col sb-mega__col--3">' . $col3 . '</div>'
		. '</div></div>';

	set_transient( 'sb_mega_html', $html, 6 * HOUR_IN_SECONDS );
	return $html;
}

/** Выводим панель в конце шапки */
add_action( 'astra_masthead_bottom', function () {
	echo sb_mega_render(); // phpcs:ignore WordPress.Security.EscapeOutput
} );

/** Сброс кеша при изменении категорий */
foreach ( array( 'created_product_cat', 'edited_product_cat', 'delete_product_cat' ) as $sb_hook ) {
	add_action( $sb_hook, function () {
		delete_transient( 'sb_mega_html' );
	} );
}

/** JS: открытие по кнопке и переключение колонок по наведению */
add_action( 'wp_enqueue_scripts', function () {
	wp_register_script( 'sb-mega', false, array(), '1.0', true );
	wp_enqueue_script( 'sb-mega' );
	wp_add_inline_script( 'sb-mega', <<<'JS'
(function () {
	var wrap = document.getElementById('sb-mega');
	var btn  = document.querySelector('.sb-catalog-btn > a');
	if (!wrap || !btn) { return; }
	var host = document.querySelector('.site-primary-header-wrap');
if (host) { host.appendChild(wrap); }
	var item = btn.parentNode;
	var col1 = wrap.querySelector('.sb-mega__col--1');
	var col2 = wrap.querySelector('.sb-mega__col--2');
	var col3 = wrap.querySelector('.sb-mega__col--3');
	var timer;

	function open()  { clearTimeout(timer); wrap.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); }
	function close() { wrap.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); }
	function closeSoon() { clearTimeout(timer); timer = setTimeout(close, 300); }

	btn.addEventListener('click', function (e) { e.preventDefault(); open(); });
	[item, wrap].forEach(function (el) {
		el.addEventListener('mouseenter', open);
		el.addEventListener('mouseleave', closeSoon);
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
	document.addEventListener('click', function (e) {
		if (!wrap.contains(e.target) && !item.contains(e.target)) { close(); }
	});

	function setActive(li) {
		Array.prototype.forEach.call(li.parentNode.children, function (s) {
			s.classList.toggle('is-active', s === li);
		});
	}
	function showGroup(col, parentId) {
		var shown = null;
		Array.prototype.forEach.call(col.children, function (g) {
			var on = g.getAttribute('data-parent') === String(parentId);
			g.classList.toggle('is-active', on);
			if (on) { shown = g; }
		});
		return shown;
	}
	function activateL2(li) { setActive(li); showGroup(col3, li.getAttribute('data-id')); }
	function activateL1(li) {
		setActive(li);
		var group = showGroup(col2, li.getAttribute('data-id'));
		if (group && group.firstElementChild) { activateL2(group.firstElementChild); }
		else { showGroup(col3, -1); }
	}

	col1.addEventListener('mouseover', function (e) {
		var li = e.target.closest('li[data-id]');
		if (li && !li.classList.contains('is-active')) { activateL1(li); }
	});
	col2.addEventListener('mouseover', function (e) {
		var li = e.target.closest('li[data-id]');
		if (li && !li.classList.contains('is-active')) { activateL2(li); }
	});
})();
JS
	);
}, 20 );