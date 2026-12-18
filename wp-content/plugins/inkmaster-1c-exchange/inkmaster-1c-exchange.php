<?php
/**
 * Plugin Name: InkMaster 1C Exchange
 * Description: Обмен данными между WooCommerce и 1С:Предприятие 8.3: товары, цены, остатки, заказы. REST API (JSON) + протокол CommerceML (обмен с сайтом).
 * Version: 1.0.4
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) exit;

class InkMaster_1C_Exchange {

    const NS  = 'inkmaster1c/v1';
    const OPT_LAST_EXCHANGE = 'inkmaster1c_last_exchange';

    public function __construct() {
        add_action('rest_api_init', [$this, 'rest_routes']);
        // классический протокол обмена 1С: /1c-exchange?type=catalog|sale&mode=...
        add_action('init', [$this, 'legacy_exchange']);
    }

    /* ================= REST API (JSON) ================= */

    public function rest_routes() {
        // Справочник: версия и статус
        register_rest_route(self::NS, '/info', [
            'methods' => 'GET', 'permission_callback' => [$this, 'auth'],
            'callback' => function () {
                $orders = wc_get_orders([
                    'status' => ['processing', 'on-hold'],
                    'limit' => 1,
                    'paginate' => true,
                    'return' => 'ids',
                ]);
                return [
                    'site' => home_url(),
                    'version' => '1.0.4',
                    'products' => (int) wp_count_posts('product')->publish,
                    'orders_processing' => (int) $orders->total,
                    'gmt_time' => current_time('mysql', true),
                ];
            },
        ]);

        // Выгрузка товаров из WP в 1С (с фильтром по дате изменения)
        register_rest_route(self::NS, '/products', [
            'methods' => 'GET', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $args = [
                    'post_type' => 'product', 'post_status' => 'publish',
                    'posts_per_page' => (int) $r->get_param('per_page') ?: 500,
                    'paged' => max(1, (int) $r->get_param('page')),
                    'orderby' => 'ID', 'order' => 'ASC',
                ];
                if ($r->get_param('modified_since')) {
                    $args['date_query'] = [['column' => 'post_modified_gmt',
                        'after' => gmdate('Y-m-d H:i:s', strtotime($r->get_param('modified_since'))), 'inclusive' => false]];
                }
                $query = new WP_Query($args);
                $out = [];
                foreach ($query->posts as $p) {
                    $id = $p->ID;
                    $product = wc_get_product($id);
                    $out[] = [
                        'id' => $id,
                        'sku' => $product ? $product->get_sku() : get_post_meta($id, '_sku', true),
                        'name' => $p->post_title,
                        'price' => $product ? (float) $product->get_price() : (float) get_post_meta($id, '_price', true),
                        'stock_status' => $product ? $product->get_stock_status() : get_post_meta($id, '_stock_status', true),
                        'stock_quantity' => $product ? (float) $product->get_stock_quantity() : (float) get_post_meta($id, '_stock', true),
                        'modified_gmt' => $p->post_modified_gmt,
                        'categories' => wp_get_post_terms($id, 'product_cat', ['fields' => 'names']),
                        'permalink' => get_permalink($id),
                    ];
                }
                return ['total' => (int) $query->found_posts, 'items' => $out];
            },
        ]);

        // Загрузка товаров из 1С в WP (создание/обновление по артикулу)
        register_rest_route(self::NS, '/products', [
            'methods' => 'POST', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $items = $r->get_json_params();
                if (!is_array($items)) return new WP_Error('bad_request', 'Ожидается JSON-массив', ['status' => 400]);
                $result = ['created' => 0, 'updated' => 0, 'errors' => []];
                foreach (array_slice($items, 0, 500) as $row) {
                    $sku = sanitize_text_field($row['sku'] ?? '');
                    if (!$sku) { $result['errors'][] = 'пустой артикул'; continue; }
                    $pid = wc_get_product_id_by_sku($sku);
                    $data = [
                        'post_title' => sanitize_text_field($row['name'] ?? $sku),
                        'post_status' => 'publish',
                        'meta_input' => ['_sku' => $sku],
                    ];
                    if (!$pid) {
                        $pid = wp_insert_post(array_merge($data, ['post_type' => 'product']));
                        if ($pid) $result['created']++; else { $result['errors'][] = "не создан: $sku"; continue; }
                    } else {
                        wp_update_post(array_merge($data, ['ID' => $pid]));
                        $result['updated']++;
                    }
                    if (isset($row['price'])) update_post_meta($pid, '_regular_price', wc_format_decimal($row['price']));
                    if (isset($row['price'])) update_post_meta($pid, '_price', wc_format_decimal($row['price']));
                    if (isset($row['stock_quantity'])) {
                        update_post_meta($pid, '_manage_stock', 'yes');
                        update_post_meta($pid, '_stock', wc_stock_amount($row['stock_quantity']));
                        update_post_meta($pid, '_stock_status', $row['stock_quantity'] > 0 ? 'instock' : 'outofstock');
                    }
                    if (!empty($row['category'])) {
                        $tid = term_exists($row['category'], 'product_cat');
                        if (!$tid) $tid = wp_insert_term($row['category'], 'product_cat');
                        if (!is_wp_error($tid)) wp_set_post_terms($pid, [(int) (is_array($tid) ? $tid['term_id'] : $tid)], 'product_cat');
                    }
                }
                return $result;
            },
        ]);

        // Массовое обновление только цен
        register_rest_route(self::NS, '/prices', [
            'methods' => 'POST', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $items = $r->get_json_params();
                $updated = 0;
                foreach ((array) $items as $row) {
                    $pid = wc_get_product_id_by_sku(sanitize_text_field($row['sku'] ?? ''));
                    if ($pid && isset($row['price'])) {
                        update_post_meta($pid, '_regular_price', wc_format_decimal($row['price']));
                        update_post_meta($pid, '_price', wc_format_decimal($row['price']));
                        $updated++;
                    }
                }
                return ['updated' => $updated];
            },
        ]);

        // Массовое обновление остатков
        register_rest_route(self::NS, '/stock', [
            'methods' => 'POST', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $items = $r->get_json_params();
                $updated = 0;
                foreach ((array) $items as $row) {
                    $pid = wc_get_product_id_by_sku(sanitize_text_field($row['sku'] ?? ''));
                    if ($pid && isset($row['quantity'])) {
                        update_post_meta($pid, '_manage_stock', 'yes');
                        update_post_meta($pid, '_stock', wc_stock_amount($row['quantity']));
                        update_post_meta($pid, '_stock_status', $row['quantity'] > 0 ? 'instock' : 'outofstock');
                        $updated++;
                    }
                }
                return ['updated' => $updated];
            },
        ]);

        // Выгрузка заказов в 1С
        register_rest_route(self::NS, '/orders', [
            'methods' => 'GET', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $statuses = $r->get_param('status') ? explode(',', $r->get_param('status')) : ['processing', 'on-hold', 'completed'];
                $orders = wc_get_orders([
                    'status' => $statuses, 'limit' => (int) $r->get_param('per_page') ?: 100,
                    'paged' => max(1, (int) $r->get_param('page')),
                    'orderby' => 'date', 'order' => 'ASC',
                    'date_created' => $r->get_param('modified_since') ? '>=' . strtotime($r->get_param('modified_since')) : '',
                ]);
                $out = [];
                foreach ($orders as $o) {
                    $items = [];
                    foreach ($o->get_items() as $it) {
                        $items[] = [
                            'sku' => $it->get_product() ? $it->get_product()->get_sku() : '',
                            'name' => $it->get_name(),
                            'qty' => $it->get_quantity(),
                            'price' => (float) $o->get_item_total($it, false),
                            'total' => (float) $it->get_total(),
                        ];
                    }
                    $out[] = [
                        'id' => $o->get_id(),
                        'number' => $o->get_order_number(),
                        'date' => $o->get_date_created()->date('Y-m-d H:i:s'),
                        'status' => $o->get_status(),
                        'customer' => ['name' => $o->get_billing_first_name() . ' ' . $o->get_billing_last_name(),
                                       'phone' => $o->get_billing_phone(), 'email' => $o->get_billing_email(),
                                       'company' => $o->get_billing_company()],
                        'bank_details' => [
                            'bank_name' => get_user_meta($o->get_customer_id(), 'inkmaster_bank_name', true),
                            'bik' => get_user_meta($o->get_customer_id(), 'inkmaster_bank_bik', true),
                            'account' => get_user_meta($o->get_customer_id(), 'inkmaster_bank_account', true),
                            'correspondent_account' => get_user_meta($o->get_customer_id(), 'inkmaster_bank_corr', true),
                        ],
                        'address' => implode(', ', array_filter([$o->get_billing_city(), $o->get_billing_address_1()])),
                        'payment_method' => $o->get_payment_method_title(),
                        'shipping' => (float) $o->get_shipping_total(),
                        'total' => (float) $o->get_total(),
                        'comment' => $o->get_customer_note(),
                        'items' => $items,
                    ];
                }
                return ['count' => count($out), 'items' => $out];
            },
        ]);

        // Загрузка статусов/номеров заказов из 1С
        register_rest_route(self::NS, '/orders/(?P<id>\d+)', [
            'methods' => 'POST', 'permission_callback' => [$this, 'auth'],
            'callback' => function (WP_REST_Request $r) {
                $order = wc_get_order((int) $r['id']);
                if (!$order) return new WP_Error('not_found', 'Заказ не найден', ['status' => 404]);
                if ($r->get_param('status')) $order->update_status(sanitize_text_field($r->get_param('status')), 'Обновлено из 1С');
                if ($r->get_param('meta') && is_array($r->get_param('meta'))) {
                    foreach ($r->get_param('meta') as $k => $v) $order->update_meta_data(sanitize_key($k), sanitize_text_field($v));
                    $order->save();
                }
                return ['ok' => true, 'id' => $order->get_id(), 'status' => $order->get_status()];
            },
        ]);
    }

    public function auth(WP_REST_Request $r) {
        return current_user_can('manage_woocommerce') || current_user_can('manage_options');
    }

    /* ============ Классический протокол 1С «Обмен с сайтом» ============ */
    /* URL для 1С: https://beta.ink-master.ru/1c-exchange?type=sale&mode=query
       Авторизация: HTTP Basic (логин/пароль приложения WP). */

    public function legacy_exchange() {
        if (!isset($_GET['type'], $_GET['mode']) || strpos($_SERVER['REQUEST_URI'] ?? '', '1c-exchange') === false) return;
        if (!is_user_logged_in()) {
            $usr = $_SERVER['PHP_AUTH_USER'] ?? ''; $pwd = $_SERVER['PHP_AUTH_PW'] ?? '';
            $user = $usr ? wp_authenticate($usr, $pwd) : false;
            if ((!$user || is_wp_error($user)) && function_exists('wp_authenticate_application_password')) {
                add_filter('application_password_is_api_request', '__return_true');
                $user = wp_authenticate_application_password(null, $usr, $pwd);
                remove_filter('application_password_is_api_request', '__return_true');
            }
            if (!$user || is_wp_error($user) || !user_can($user, 'manage_woocommerce')) {
                header('WWW-Authenticate: Basic realm="1C Exchange"'); status_header(401);
                echo 'failure\nAuthentication required'; exit;
            }
            wp_set_current_user($user->ID);
        }
        $type = sanitize_key($_GET['type']); $mode = sanitize_key($_GET['mode']);
        update_option(self::OPT_LAST_EXCHANGE, current_time('mysql'));

        if ($mode === 'checkauth') {
            echo "success\n" . session_name() . "\n" . wp_create_nonce('1c_exchange');
            exit;
        }
        if ($mode === 'init') {
            echo "zip=no\nfile_limit=1000000"; exit;
        }
        if ($mode === 'file') {
            $fn = sanitize_file_name($_GET['filename'] ?? 'import.xml');
            $dir = wp_upload_dir()['basedir'] . '/1c-exchange';
            wp_mkdir_p($dir);
            file_put_contents("$dir/$fn", file_get_contents('php://input'));
            echo "success"; exit;
        }
        if ($mode === 'import' && $type === 'catalog') {
            // парсинг offers.xml: обновление цен и остатков
            $dir = wp_upload_dir()['basedir'] . '/1c-exchange';
            foreach (glob("$dir/offers*.xml") ?: [] as $f) $this->import_offers($f);
            echo "success"; exit;
        }
        if ($mode === 'query' && $type === 'sale') {
            header('Content-Type: application/xml; charset=utf-8');
            echo $this->orders_xml(); exit;
        }
        if ($mode === 'success') { echo "success"; exit; }
        echo "failure\nUnknown mode"; exit;
    }

    private function import_offers(string $file) {
        $xml = @simplexml_load_file($file);
        if (!$xml) return;
        $xml->registerXPathNamespace('c', 'urn:1C.ru:commerceml_2');
        foreach ($xml->xpath('//c:Предложение') ?: [] as $offer) {
            $sku = trim((string) $offer->Штрихкод) ?: trim((string) $offer->Артикул) ?: trim((string) $offer['Ид']);
            $pid = $sku ? wc_get_product_id_by_sku($sku) : 0;
            if (!$pid) continue;
            foreach ($offer->Цены->Цена ?? [] as $price) {
                if ((string) $price['ИдТипаЦены'] !== '') {
                    $val = wc_format_decimal((string) ($price->ЦенаЗаЕдиницу ?: $price->Представление));
                    if ($val > 0) { update_post_meta($pid, '_regular_price', $val); update_post_meta($pid, '_price', $val); }
                }
            }
            $qty = (float) ($offer->Количество ?? 0);
            update_post_meta($pid, '_manage_stock', 'yes');
            update_post_meta($pid, '_stock', wc_stock_amount($qty));
            update_post_meta($pid, '_stock_status', $qty > 0 ? 'instock' : 'outofstock');
        }
    }

    private function orders_xml(): string {
        $orders = wc_get_orders(['status' => ['processing', 'on-hold'], 'limit' => 200, 'orderby' => 'date', 'order' => 'ASC']);
        $x = new XMLWriter();
        $x->openMemory(); $x->startDocument('1.0', 'UTF-8');
        $x->startElement('КоммерческаяИнформация');
        $x->writeAttribute('ВерсияСхемы', '2.05'); $x->writeAttribute('ДатаФормирования', current_time('Y-m-d\TH:i:s'));
        foreach ($orders as $o) {
            $x->startElement('Документ');
            $x->writeElement('Ид', $o->get_id());
            $x->writeElement('Номер', $o->get_order_number());
            $x->writeElement('Дата', $o->get_date_created()->date('Y-m-d'));
            $x->writeElement('ХозОперация', 'Заказ товара');
            $x->writeElement('Роль', 'Продавец');
            $x->writeElement('Валюта', get_woocommerce_currency());
            $x->writeElement('Курс', '1');
            $x->writeElement('Сумма', $o->get_total());
            $x->startElement('Контрагенты'); $x->startElement('Контрагент');
            $x->writeElement('Ид', 'user' . $o->get_customer_id());
            $x->writeElement('Наименование', trim($o->get_billing_last_name() . ' ' . $o->get_billing_first_name()));
            if ($o->get_billing_company()) $x->writeElement('ОфициальноеНаименование', $o->get_billing_company());
            $bank_account = get_user_meta($o->get_customer_id(), 'inkmaster_bank_account', true);
            if ($bank_account) {
                $x->startElement('РасчетныеСчета');
                $x->startElement('РасчетныйСчет');
                $x->writeElement('НомерСчета', $bank_account);
                $x->startElement('Банк');
                $x->writeElement('Наименование', get_user_meta($o->get_customer_id(), 'inkmaster_bank_name', true));
                $x->writeElement('БИК', get_user_meta($o->get_customer_id(), 'inkmaster_bank_bik', true));
                $x->writeElement('КорреспондентскийСчет', get_user_meta($o->get_customer_id(), 'inkmaster_bank_corr', true));
                $x->endElement();
                $x->endElement();
                $x->endElement();
            }
            $x->writeElement('Телефон', ['Рабочий' => $o->get_billing_phone()]['Рабочий']);
            $x->writeElement('Email', $o->get_billing_email());
            $x->startElement('Адрес'); $x->writeElement('Представление', implode(', ', array_filter([$o->get_billing_city(), $o->get_billing_address_1()]))); $x->endElement();
            $x->endElement(); $x->endElement();
            if ($o->get_customer_note()) $x->writeElement('Комментарий', $o->get_customer_note());
            $x->startElement('Товары');
            foreach ($o->get_items() as $it) {
                $x->startElement('Товар');
                $sku = $it->get_product() ? $it->get_product()->get_sku() : '';
                $x->writeElement('Ид', $sku ?: 'item' . $it->get_id());
                $x->writeElement('Артикул', $sku);
                $x->writeElement('Наименование', $it->get_name());
                $x->writeElement('Количество', $it->get_quantity());
                $x->writeElement('ЦенаЗаЕдиницу', $o->get_item_total($it, false));
                $x->writeElement('Сумма', $it->get_total());
                $x->endElement();
            }
            $x->endElement();
            $x->writeElement('СуммаДокумента', $o->get_total());
            $x->endElement();
        }
        $x->endElement(); $x->endDocument();
        return $x->outputMemory();
    }
}

new InkMaster_1C_Exchange();
