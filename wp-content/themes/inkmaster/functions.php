<?php
/**
 * InkMaster theme functions
 */

if (!defined('ABSPATH')) exit;

define('INKMASTER_VERSION', '1.4.4');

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
    wp_localize_script('inkmaster-js', 'InkMasterQuickOrder', [
        'url' => rest_url('inkmaster/v1/quick-order'),
        'nonce' => wp_create_nonce('inkmaster_quick_order'),
    ]);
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
    register_term_meta('product_cat', 'inkmaster_hidden', [
        'type' => 'string', 'single' => true, 'show_in_rest' => true,
        'auth_callback' => function () { return current_user_can('manage_product_terms'); },
    ]);
    // метаполя товара — доступны через REST (обмен с 1С, менеджер)
    foreach (['_sku', '_price', '_props', '_compatible', '_assortment', '_inkmaster_hidden',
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
        'link_own'   => 'Ссылка «Купить на Ink-master» (необязательно — по умолчанию добавляет в корзину)',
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
        $hidden = get_post_meta($post->ID, '_inkmaster_hidden', true) === '1';
        echo '<p><label><input type="checkbox" name="pm_inkmaster_hidden" value="1"' . checked($hidden, true, false) . '> <strong>Скрыть товар с сайта</strong></label><br>';
        echo '<small>Товар исчезнет из каталога и поиска, а его публичная страница будет отдавать 404.</small></p>';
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
    if (isset($_POST['pm_inkmaster_hidden'])) {
        update_post_meta($post_id, '_inkmaster_hidden', '1');
    } else {
        delete_post_meta($post_id, '_inkmaster_hidden');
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

function inkmaster_category_url($slug) {
    $term = get_term_by('slug', $slug, 'product_cat');
    return $term && !is_wp_error($term) ? get_term_link($term) : home_url('/product-category/' . $slug . '/');
}

function inkmaster_category_is_hidden($slug) {
    $term = get_term_by('slug', $slug, 'product_cat');
    return $term && !is_wp_error($term) && get_term_meta($term->term_id, 'inkmaster_hidden', true) === '1';
}

/** SVG-иконки интерфейса */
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
        'search'    => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>',
        'user'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
        'cart'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l2.4 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L21 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>',
        'menu'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>',
        'pin'       => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.5"/></svg>',
        'chat'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/></svg>',
        'briefcase' => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V4h8v3M3 12h18M10 12v2h4v-2"/></svg>',
        'mail'      => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>',
        'phone'     => '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-4-2-2 2c-4.5-1.5-8.5-5.5-10-10l2-2-2-4z"/></svg>',
    ];
    return $icons[$name] ?? $icons['cartridge'];
}


add_action('init', function () {
    if (get_option('inkmaster_rewrite_version') !== INKMASTER_VERSION) {
        flush_rewrite_rules(false);
        update_option('inkmaster_rewrite_version', INKMASTER_VERSION);
    }
}, 99);

function inkmaster_hidden_meta_query() {
    return [
        'relation' => 'OR',
        ['key' => '_inkmaster_hidden', 'compare' => 'NOT EXISTS'],
        ['key' => '_inkmaster_hidden', 'value' => '1', 'compare' => '!='],
    ];
}

add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query()) return;
    $is_product_query = $query->is_post_type_archive('product')
        || $query->is_tax(['product_cat', 'brand'])
        || ($query->is_search() && $query->get('post_type') === 'product');
    if (!$is_product_query) return;
    $meta_query = (array) $query->get('meta_query');
    $meta_query[] = inkmaster_hidden_meta_query();
    $query->set('meta_query', $meta_query);
});

add_filter('woocommerce_product_query_meta_query', function ($meta_query) {
    $meta_query[] = inkmaster_hidden_meta_query();
    return $meta_query;
});

add_filter('rest_product_query', function ($args, $request) {
    if (current_user_can('edit_products')) return $args;
    $args['meta_query'][] = inkmaster_hidden_meta_query();
    return $args;
}, 10, 2);

add_action('product_cat_add_form_fields', function () {
    wp_nonce_field('inkmaster_category_visibility', 'inkmaster_category_nonce');
    echo '<div class="form-field"><label><input type="checkbox" name="inkmaster_hidden" value="1"> Скрыть категорию с сайта</label>';
    echo '<p>Категория не появится в списках, а её публичная страница будет отдавать 404.</p></div>';
});

add_action('product_cat_edit_form_fields', function ($term) {
    wp_nonce_field('inkmaster_category_visibility', 'inkmaster_category_nonce');
    $hidden = get_term_meta($term->term_id, 'inkmaster_hidden', true) === '1';
    echo '<tr class="form-field"><th scope="row">Видимость</th><td>';
    echo '<label><input type="checkbox" name="inkmaster_hidden" value="1"' . checked($hidden, true, false) . '> Скрыть категорию с сайта</label>';
    echo '<p class="description">Категория не появится в списках, а её публичная страница будет отдавать 404.</p></td></tr>';
});

function inkmaster_save_category_visibility($term_id) {
    if (!isset($_POST['inkmaster_category_nonce']) || !wp_verify_nonce($_POST['inkmaster_category_nonce'], 'inkmaster_category_visibility')) return;
    if (!current_user_can('manage_categories') && !current_user_can('manage_product_terms')) return;
    if (isset($_POST['inkmaster_hidden'])) {
        update_term_meta($term_id, 'inkmaster_hidden', '1');
    } else {
        delete_term_meta($term_id, 'inkmaster_hidden');
    }
}
add_action('created_product_cat', 'inkmaster_save_category_visibility');
add_action('edited_product_cat', 'inkmaster_save_category_visibility');

add_filter('get_terms_args', function ($args, $taxonomies) {
    static $loading = false;
    if (is_admin() || $loading || !in_array('product_cat', (array) $taxonomies, true)) return $args;
    $loading = true;
    $hidden = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
        'fields' => 'ids',
        'meta_query' => [
            ['key' => 'inkmaster_hidden', 'value' => '1', 'compare' => '='],
        ],
    ]);
    $loading = false;
    if (!is_wp_error($hidden) && $hidden) {
        $args['exclude'] = array_merge((array) ($args['exclude'] ?? []), $hidden);
    }
    return $args;
}, 10, 2);

add_action('template_redirect', function () {
    $hidden = false;
    if (is_singular('product')) {
        $hidden = get_post_meta(get_queried_object_id(), '_inkmaster_hidden', true) === '1';
    } elseif (is_tax('product_cat')) {
        $hidden = get_term_meta(get_queried_object_id(), 'inkmaster_hidden', true) === '1';
    }
    if ($hidden) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
});

add_filter('manage_product_posts_columns', function ($columns) {
    $columns['inkmaster_visibility'] = 'Видимость';
    return $columns;
});
add_action('manage_product_posts_custom_column', function ($column, $post_id) {
    if ($column === 'inkmaster_visibility') {
        echo get_post_meta($post_id, '_inkmaster_hidden', true) === '1' ? 'Скрыт' : 'На сайте';
    }
}, 10, 2);

add_filter('manage_edit-product_cat_columns', function ($columns) {
    $columns['inkmaster_visibility'] = 'Видимость';
    return $columns;
});
add_filter('manage_product_cat_custom_column', function ($content, $column, $term_id) {
    if ($column === 'inkmaster_visibility') {
        $content = get_term_meta($term_id, 'inkmaster_hidden', true) === '1' ? 'Скрыта' : 'На сайте';
    }
    return $content;
}, 10, 3);


add_action('rest_api_init', function () {
    register_rest_route('inkmaster/v1', '/search', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $request) {
            $query = trim(sanitize_text_field($request->get_param('query')));
            if (mb_strlen($query) < 2) return [];
            global $wpdb;
            $tokens = preg_split('/\s+/u', $query);
            $where = [];
            $params = [];
            foreach ($tokens as $token) {
                $like = '%' . $wpdb->esc_like($token) . '%';
                $where[] = '(p.post_title LIKE %s OR sku.meta_value LIKE %s)';
                $params[] = $like;
                $params[] = $like;
            }
            $sql = "SELECT DISTINCT p.ID, p.post_title
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} sku ON p.ID = sku.post_id AND sku.meta_key = '_sku'
                WHERE p.post_type = 'product' AND p.post_status = 'publish'
                AND " . implode(' AND ', $where) . "
                AND NOT EXISTS (
                    SELECT 1 FROM {$wpdb->postmeta} hidden
                    WHERE hidden.post_id = p.ID AND hidden.meta_key = '_inkmaster_hidden' AND hidden.meta_value = '1'
                )
                ORDER BY p.post_title ASC LIMIT 6";
            $products = $wpdb->get_results($wpdb->prepare($sql, $params));
            return array_map(function ($product) {
                return [
                    'id' => (int) $product->ID,
                    'title' => $product->post_title,
                    'link' => get_permalink($product->ID),
                ];
            }, $products);
        },
    ]);
});


add_action('wp_head', function () {
    $description = '';
    $url = home_url('/');
    $image = get_template_directory_uri() . '/assets/img/logo.png';
    if (is_front_page()) {
        $description = 'Картриджи, чернила и комплектующие для принтеров и МФУ. Подбор по модели устройства, заправка картриджей, сервис и доставка по России.';
    } elseif (is_singular('product')) {
        $description = get_the_excerpt() ?: sprintf('%s — характеристики, совместимость, цена и варианты покупки в InkMaster.', get_the_title());
        $url = get_permalink();
        if (has_post_thumbnail()) $image = get_the_post_thumbnail_url(get_the_ID(), 'large');
    } elseif (is_tax(['product_cat', 'brand'])) {
        $term = get_queried_object();
        $description = $term->description ?: sprintf('%s — каталог товаров InkMaster с ценами, характеристиками и совместимостью.', $term->name);
        $url = get_term_link($term);
    } elseif (is_page()) {
        $description = get_the_excerpt() ?: wp_trim_words(wp_strip_all_tags(get_post_field('post_content', get_the_ID())), 24);
        $url = get_permalink();
    }
    $description = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($description)));
    if ($description) echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    if ($description && !is_search()) {
        echo '<meta property="og:title" content="' . esc_attr(wp_get_document_title()) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
        echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
    }
    if (is_search()) echo '<meta name="robots" content="noindex,follow">' . "\n";
}, 1);

add_action('wp_head', function () {
    if (!is_front_page()) return;
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'InkMaster',
        'url' => home_url('/'),
        'logo' => get_template_directory_uri() . '/assets/img/logo.png',
        'email' => 'info@ink-master.ru',
        'telephone' => '+7 925 945 5565',
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}, 2);


add_action('rest_api_init', function () {
    register_rest_route('inkmaster/v1', '/quick-order', [
        'methods' => 'POST',
        'permission_callback' => function (WP_REST_Request $request) {
            return (bool) wp_verify_nonce($request->get_param('nonce'), 'inkmaster_quick_order');
        },
        'callback' => function (WP_REST_Request $request) {
            if (!class_exists('WooCommerce')) {
                return new WP_Error('woocommerce_unavailable', 'Магазин временно недоступен', ['status' => 503]);
            }
            if (!empty($request->get_param('website'))) {
                return new WP_Error('invalid_request', 'Не удалось отправить заказ', ['status' => 400]);
            }
            $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $rate_key = 'inkmaster_quick_order_' . md5($ip);
            if ((int) get_transient($rate_key) >= 5) {
                return new WP_Error('rate_limit', 'Слишком много заказов подряд. Попробуйте позже.', ['status' => 429]);
            }
            set_transient($rate_key, ((int) get_transient($rate_key)) + 1, 10 * MINUTE_IN_SECONDS);

            $product_id = absint($request->get_param('product_id'));
            $quantity = min(99, max(1, absint($request->get_param('quantity'))));
            $name = sanitize_text_field($request->get_param('name'));
            $phone = sanitize_text_field($request->get_param('phone'));
            $digits = preg_replace('/\D/', '', $phone);
            if (mb_strlen($name) < 2 || strlen($digits) < 10 || strlen($digits) > 15 || !$request->get_param('terms')) {
                return new WP_Error('invalid_customer', 'Укажите имя, телефон и подтвердите согласие на обработку данных', ['status' => 400]);
            }
            $product = wc_get_product($product_id);
            $assortment = get_post_meta($product_id, '_assortment', true);
            $available = $product && $product->is_purchasable()
                && get_post_meta($product_id, '_inkmaster_hidden', true) !== '1'
                && ($assortment === '' || $assortment === 'В наличии' || $assortment === 'Под заказ');
            if (!$available) {
                return new WP_Error('product_unavailable', 'Этот товар сейчас недоступен для заказа', ['status' => 400]);
            }
            try {
                $order = wc_create_order([
                    'customer_id' => get_current_user_id(),
                    'status' => 'on-hold',
                ]);
                $order->add_product($product, $quantity);
                $order->set_billing_first_name($name);
                $order->set_billing_phone($phone);
                $order->set_customer_note('Заказ в один клик. Связаться с покупателем по телефону.');
                $order->calculate_totals();
                $order->save();
                return [
                    'success' => true,
                    'order_id' => $order->get_id(),
                    'order_number' => $order->get_order_number(),
                    'message' => 'Заказ № ' . $order->get_order_number() . ' создан. Менеджер свяжется с вами для подтверждения.',
                ];
            } catch (Exception $e) {
                return new WP_Error('order_failed', 'Не удалось создать заказ. Попробуйте ещё раз или позвоните нам.', ['status' => 500]);
            }
        },
    ]);
});
