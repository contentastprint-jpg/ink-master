<?php
/**
 * InkMaster theme functions
 */

if (!defined('ABSPATH')) exit;

define('INKMASTER_VERSION', '1.0.0');

add_action('after_setup_theme', function () {
    load_theme_textdomain('inkmaster');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'nav-menu']);
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    register_nav_menus([
        'primary' => 'Главное меню',
        'footer'  => 'Меню в подвале',
    ]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('inkmaster-style', get_stylesheet_uri(), [], INKMASTER_VERSION);
    wp_enqueue_script('inkmaster-js', get_template_directory_uri() . '/assets/js/main.js', [], INKMASTER_VERSION, true);
});

/** Тип записи «Товар» + поля маркетплейсов (CPT регистрируем только если нет WooCommerce) */
add_action('init', function () {
    if (!class_exists('WooCommerce')) {
        register_post_type('product', [
            'labels' => [
                'name' => 'Товары', 'singular_name' => 'Товар',
                'add_new' => 'Добавить товар', 'add_new_item' => 'Новый товар',
                'edit_item' => 'Редактировать товар', 'all_items' => 'Все товары',
            ],
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-cart',
            'supports' => ['title', 'editor', 'thumbnail'],
            'rewrite' => ['slug' => 'product', 'with_front' => false],
            'show_in_rest' => true,
        ]);
    }
    if (!class_exists('WooCommerce')) {
        register_taxonomy('product_cat', 'product', [
            'labels' => ['name' => 'Категории товаров', 'singular_name' => 'Категория'],
            'hierarchical' => true,
            'rewrite' => ['slug' => 'catalog'],
            'show_in_rest' => true,
        ]);
    }
    register_taxonomy('brand', 'product', [
        'labels' => ['name' => 'Бренды', 'singular_name' => 'Бренд'],
        'hierarchical' => true,
        'rewrite' => ['slug' => 'brand'],
        'show_in_rest' => true,
    ]);
    // обложки категорий (для обмена с 1С и REST)
    register_term_meta('product_cat', 'thumbnail_id', [
        'type' => 'integer', 'single' => true, 'show_in_rest' => true,
    ]);
    // метаполя товара — доступны через REST (обмен с 1С, менеджер)
    foreach (['_sku', '_price', '_props', '_compatible', '_assortment',
              '_link_ozon', '_link_wb', '_link_ym', '_link_own'] as $mkey) {
        register_post_meta('product', $mkey, [
            'type' => 'string', 'single' => true, 'show_in_rest' => true,
            'auth_callback' => function () { return current_user_can('edit_posts'); },
        ]);
    }
    register_post_meta('product', 'inkmaster_brand', [
        'type' => 'string', 'single' => true, 'show_in_rest' => true,
        'auth_callback' => function () { return current_user_can('edit_posts'); },
    ]);
});

/** Мета-поля товара */
function inkmaster_product_fields() {
    return [
        'sku'        => 'Артикул / код товара',
        'price'      => 'Цена (₽)',
        'compatible' => 'Совместимые модели устройств (через запятую)',
        'link_ozon'  => 'Ссылка «Купить на Ozon»',
        'link_wb'    => 'Ссылка «Купить на Wildberries»',
        'link_ym'    => 'Ссылка «Купить на Яндекс.Маркет»',
        'link_own'   => 'Ссылка «Купить на ink-master» (наша карточка/корзина)',
    ];
}

add_action('add_meta_boxes', function () {
    add_meta_box('product_links', 'Цена и ссылки на маркетплейсы', function ($post) {
        wp_nonce_field('inkmaster_product_meta', 'inkmaster_product_nonce');
        foreach (inkmaster_product_fields() as $key => $label) {
            $val = get_post_meta($post->ID, '_' . $key, true);
            echo '<p><label for="f_' . $key . '"><strong>' . esc_html($label) . '</strong></label><br>';
            if ($key === 'compatible') {
                echo '<textarea id="f_' . $key . '" name="pm_' . $key . '" rows="3" style="width:100%">' . esc_textarea($val) . '</textarea>';
            } else {
                $type = (strpos($key, 'link_') === 0) ? 'url' : 'text';
                echo '<input type="' . $type . '" id="f_' . $key . '" name="pm_' . $key . '" value="' . esc_attr($val) . '" style="width:100%">';
            }
            echo '</p>';
        }
    }, 'product', 'normal', 'high');
});

add_action('save_post_product', function ($post_id) {
    if (!isset($_POST['inkmaster_product_nonce']) || !wp_verify_nonce($_POST['inkmaster_product_nonce'], 'inkmaster_product_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    foreach (inkmaster_product_fields() as $key => $label) {
        if (isset($_POST['pm_' . $key])) {
            update_post_meta($post_id, '_' . $key, sanitize_text_field($_POST['pm_' . $key]));
        }
    }
});

/** Поля доступны через REST API (для импорта) */
add_action('rest_api_init', function () {
    foreach (inkmaster_product_fields() as $key => $label) {
        register_rest_field('product', $key, [
            'get_callback' => function ($obj) use ($key) { return get_post_meta($obj['id'], '_' . $key, true); },
            'update_callback' => function ($value, $object) use ($key) { return update_post_meta($object->ID, '_' . $key, $value); },
            'schema' => ['type' => 'string'],
        ]);
    }
});

/** SVG-иконки направлений */
function inkmaster_icon($name) {
    $icons = [
        'cartridge' => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>',
        'drop'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/></svg>',
        'printer'   => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/></svg>',
        'wrench'    => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4L14 13l-3-3 3.7-3.7z"/></svg>',
        'truck'     => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="5" width="14" height="12" rx="1"/><path d="M15 9h4l4 4v4h-8z"/><circle cx="6" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg>',
        'shield'    => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/></svg>',
        'users'     => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 14 0v1M17 4a4 4 0 0 1 0 8M22 21v-1a7 7 0 0 0-4-6.5"/></svg>',
        'cube'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l9 5v10l-9 5-9-5V7l9-5z"/><path d="M3 7l9 5 9-5M12 12v10"/></svg>',
    ];
    return $icons[$name] ?? $icons['cartridge'];
}
