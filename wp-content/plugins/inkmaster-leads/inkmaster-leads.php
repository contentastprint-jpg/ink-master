<?php
/**
 * Plugin Name: InkMaster Leads
 * Description: Форма заявки для бизнеса с сохранением лидов и точкой интеграции с Bitrix24.
 * Version: 1.1.2
 */

if (!defined('ABSPATH')) exit;

final class InkMaster_Leads {
    const VERSION = '1.1.2';

    public function __construct() {
        add_action('init', [$this, 'register_lead_type']);
        add_action('init', [$this, 'register_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'assets']);
        add_filter('the_content', [$this, 'append_form']);
        add_action('rest_api_init', [$this, 'register_route']);
        add_filter('manage_inkmaster_lead_posts_columns', [$this, 'columns']);
        add_action('manage_inkmaster_lead_posts_custom_column', [$this, 'column_value'], 10, 2);
    }

    public function register_lead_type() {
        register_post_type('inkmaster_lead', [
            'labels' => [
                'name' => 'Заявки для бизнеса',
                'singular_name' => 'Заявка',
                'menu_name' => 'Заявки B2B',
                'all_items' => 'Все заявки',
                'view_item' => 'Просмотр заявки',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-email-alt',
            'supports' => ['title'],
            'capability_type' => 'post',
            'capabilities' => ['create_posts' => 'do_not_allow'],
            'map_meta_cap' => true,
        ]);
    }

    public function register_shortcode() {
        add_shortcode('inkmaster_business_form', [$this, 'form']);
        add_shortcode('inkmaster_contact_form', [$this, 'contact_form']);
    }

    public function assets() {
        if (!is_page(['dlya-biznesa', 'zadat-vopros'])) return;
        wp_enqueue_style('inkmaster-leads', plugin_dir_url(__FILE__) . 'assets/leads.css', [], self::VERSION);
        wp_enqueue_script('inkmaster-leads', plugin_dir_url(__FILE__) . 'assets/leads.js', [], self::VERSION, true);
        wp_localize_script('inkmaster-leads', 'InkMasterLeads', [
            'url' => rest_url('inkmaster/v1/business-lead'),
            'nonce' => wp_create_nonce('inkmaster_business_lead'),
            'contactUrl' => rest_url('inkmaster/v1/contact-message'),
            'contactNonce' => wp_create_nonce('inkmaster_contact_message'),
            'orgUrl' => rest_url('inkmaster/v1/organizations'),
            'orgNonce' => wp_create_nonce('inkmaster_org_search'),
        ]);
    }

    public function append_form($content) {
        if (!is_page('dlya-biznesa') || is_admin()) return $content;
        return $content . $this->form();
    }

    public function form() {
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/form.php';
        return ob_get_clean();
    }

    public function contact_form() {
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/contact.php';
        return ob_get_clean();
    }

    public function register_route() {
        register_rest_route('inkmaster/v1', '/business-lead', [
            'methods' => 'POST',
            'permission_callback' => function (WP_REST_Request $request) {
                return (bool) wp_verify_nonce($request->get_param('nonce'), 'inkmaster_business_lead');
            },
            'callback' => [$this, 'create_lead'],
        ]);
        register_rest_route('inkmaster/v1', '/contact-message', [
            'methods' => 'POST',
            'permission_callback' => function (WP_REST_Request $request) {
                return (bool) wp_verify_nonce($request->get_param('nonce'), 'inkmaster_contact_message');
            },
            'callback' => [$this, 'create_contact_message'],
        ]);
    }

    public function create_lead(WP_REST_Request $request) {
        if (!empty($request->get_param('website'))) {
            return new WP_Error('invalid_request', 'Не удалось отправить заявку', ['status' => 400]);
        }
        $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rate_key = 'inkmaster_lead_' . md5($ip);
        if ((int) get_transient($rate_key) >= 5) {
            return new WP_Error('rate_limit', 'Слишком много заявок подряд. Попробуйте позже.', ['status' => 429]);
        }
        set_transient($rate_key, ((int) get_transient($rate_key)) + 1, 10 * MINUTE_IN_SECONDS);

        $data = [
            'name' => sanitize_text_field($request->get_param('name')),
            'company' => sanitize_text_field($request->get_param('company')),
            'inn' => preg_replace('/\D/', '', $request->get_param('inn')),
            'phone' => sanitize_text_field($request->get_param('phone')),
            'email' => sanitize_email($request->get_param('email')),
            'message' => sanitize_textarea_field($request->get_param('message')),
        ];
        if (mb_strlen($data['name']) < 2 || mb_strlen($data['company']) < 2 || strlen(preg_replace('/\D/', '', $data['phone'])) < 10 || !$request->get_param('terms')) {
            return new WP_Error('invalid_fields', 'Заполните имя, компанию, телефон и подтвердите согласие', ['status' => 400]);
        }
        if ($data['inn'] && !in_array(strlen($data['inn']), [10, 12], true)) {
            return new WP_Error('invalid_inn', 'ИНН должен содержать 10 или 12 цифр', ['status' => 400]);
        }
        if ($data['email'] && !is_email($data['email'])) {
            return new WP_Error('invalid_email', 'Проверьте адрес электронной почты', ['status' => 400]);
        }
        $lead_id = wp_insert_post([
            'post_type' => 'inkmaster_lead',
            'post_status' => 'private',
            'post_title' => $data['name'] . ' — ' . $data['company'],
        ], true);
        if (is_wp_error($lead_id)) {
            return new WP_Error('lead_failed', 'Не удалось сохранить заявку. Позвоните нам, пожалуйста.', ['status' => 500]);
        }
        foreach ($data as $key => $value) update_post_meta($lead_id, '_lead_' . $key, $value);
        update_post_meta($lead_id, '_lead_status', 'new');
        update_post_meta($lead_id, '_lead_source', 'dlya-biznesa');
        update_post_meta($lead_id, '_lead_bitrix24_status', 'pending');

        $subject = 'Новая заявка для бизнеса № ' . $lead_id;
        $message = "Имя: {$data['name']}\nКомпания: {$data['company']}\nИНН: {$data['inn']}\nТелефон: {$data['phone']}\nEmail: {$data['email']}\n\nКомментарий:\n{$data['message']}\n\nНомер заявки: {$lead_id}";
        $mail_sent = wp_mail('info@ink-master.ru', $subject, $message);
        update_post_meta($lead_id, '_lead_mail_sent', $mail_sent ? '1' : '0');
        do_action('inkmaster_business_lead_created', $lead_id, $data);

        return [
            'success' => true,
            'lead_id' => $lead_id,
            'message' => 'Заявка № ' . $lead_id . ' отправлена. Менеджер свяжется с вами в ближайшее время.',
        ];
    }

    public function create_contact_message(WP_REST_Request $request) {
        if (!empty($request->get_param('website'))) return new WP_Error('invalid_request', 'Не удалось отправить сообщение', ['status' => 400]);
        $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rate_key = 'inkmaster_contact_' . md5($ip);
        if ((int) get_transient($rate_key) >= 5) return new WP_Error('rate_limit', 'Слишком много сообщений. Попробуйте позже.', ['status' => 429]);
        set_transient($rate_key, ((int) get_transient($rate_key)) + 1, 10 * MINUTE_IN_SECONDS);
        $subjects = ['Подбор товара', 'Заказ и доставка', 'Сервис и заправка', 'Документы для юрлиц', 'Другое'];
        $data = [
            'subject' => sanitize_text_field($request->get_param('subject')),
            'account_type' => sanitize_key($request->get_param('account_type')) === 'legal' ? 'legal' : 'individual',
            'name' => sanitize_text_field($request->get_param('name')),
            'phone' => sanitize_text_field($request->get_param('phone')),
            'email' => sanitize_email($request->get_param('email')),
            'company' => sanitize_text_field($request->get_param('company')),
            'inn' => preg_replace('/\D/', '', $request->get_param('inn')),
            'kpp' => preg_replace('/\D/', '', $request->get_param('kpp')),
            'ogrn' => preg_replace('/\D/', '', $request->get_param('ogrn')),
            'legal_address' => sanitize_text_field($request->get_param('legal_address')),
            'message' => sanitize_textarea_field($request->get_param('message')),
        ];
        if (!in_array($data['subject'], $subjects, true)) return new WP_Error('invalid_subject', 'Выберите тему обращения', ['status' => 400]);
        if (mb_strlen($data['name']) < 2 || strlen(preg_replace('/\D/', '', $data['phone'])) < 10 || !is_email($data['email']) || mb_strlen($data['message']) < 5 || !$request->get_param('terms')) {
            return new WP_Error('invalid_fields', 'Заполните имя, телефон, email, сообщение и подтвердите согласие', ['status' => 400]);
        }
        if ($data['account_type'] === 'legal' && mb_strlen($data['company']) < 2) {
            return new WP_Error('invalid_company', 'Укажите организацию', ['status' => 400]);
        }
        $lead_id = wp_insert_post([
            'post_type' => 'inkmaster_lead',
            'post_status' => 'private',
            'post_title' => $data['subject'] . ' — ' . $data['name'],
        ], true);
        if (is_wp_error($lead_id)) return new WP_Error('lead_failed', 'Не удалось сохранить сообщение', ['status' => 500]);
        foreach ($data as $key => $value) update_post_meta($lead_id, '_lead_' . $key, $value);
        update_post_meta($lead_id, '_lead_status', 'new');
        update_post_meta($lead_id, '_lead_source', 'contact-form');
        update_post_meta($lead_id, '_lead_bitrix24_status', 'pending');
        $text = "Тема: {$data['subject']}\nИмя: {$data['name']}\nТелефон: {$data['phone']}\nEmail: {$data['email']}\nТип клиента: {$data['account_type']}\nКомпания: {$data['company']}\nИНН: {$data['inn']}\n\nСообщение:\n{$data['message']}\n\nНомер обращения: {$lead_id}";
        $mail_sent = wp_mail('info@ink-master.ru', 'Обращение с сайта № ' . $lead_id, $text);
        update_post_meta($lead_id, '_lead_mail_sent', $mail_sent ? '1' : '0');
        do_action('inkmaster_business_lead_created', $lead_id, $data);
        return ['success' => true, 'lead_id' => $lead_id, 'message' => 'Сообщение № ' . $lead_id . ' отправлено. Мы ответим вам в ближайшее время.'];
    }

    public function columns($columns) {
        return [
            'cb' => $columns['cb'],
            'title' => 'Клиент',
            'phone' => 'Телефон',
            'email' => 'Email',
            'inn' => 'ИНН',
            'lead_status' => 'Статус',
            'bitrix24' => 'Bitrix24',
            'date' => 'Дата',
        ];
    }

    public function column_value($column, $post_id) {
        if ($column === 'phone') echo esc_html(get_post_meta($post_id, '_lead_phone', true));
        if ($column === 'email') echo esc_html(get_post_meta($post_id, '_lead_email', true));
        if ($column === 'inn') echo esc_html(get_post_meta($post_id, '_lead_inn', true));
        if ($column === 'lead_status') echo get_post_meta($post_id, '_lead_status', true) === 'new' ? 'Новая' : 'В работе';
        if ($column === 'bitrix24') echo esc_html(get_post_meta($post_id, '_lead_bitrix24_status', true) ?: 'pending');
    }
}

new InkMaster_Leads();
