<?php
/**
 * Plugin Name: InkMaster Accounts
 * Description: Регистрация B2C/B2B, подтверждение email, капча при входе и кабинеты клиентов.
 * Version: 1.0.7
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) exit;

final class InkMaster_Accounts {
    const VERSION = '1.0.7';
    const META_TYPE = 'inkmaster_account_type';
    const META_VERIFIED = 'inkmaster_email_verified';
    const META_TOKEN = 'inkmaster_activation_token';
    const META_EXPIRES = 'inkmaster_activation_expires';

    public function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        add_action('init', [$this, 'register_shortcodes']);
        add_action('wp_enqueue_scripts', [$this, 'assets']);
        add_action('rest_api_init', [$this, 'organization_route']);
        add_action('login_enqueue_scripts', [$this, 'login_assets']);
        add_action('login_form', [$this, 'captcha_field']);
        add_action('woocommerce_login_form', [$this, 'captcha_field']);
        add_filter('authenticate', [$this, 'authenticate'], 35, 3);
        add_action('admin_post_nopriv_inkmaster_register', [$this, 'register']);
        add_action('admin_post_nopriv_inkmaster_resend', [$this, 'resend']);
        add_action('admin_post_inkmaster_profile', [$this, 'save_profile']);
        add_action('template_redirect', [$this, 'front_actions']);
        add_action('template_redirect', [$this, 'activate_email']);
        add_action('show_user_profile', [$this, 'admin_profile']);
        add_action('edit_user_profile', [$this, 'admin_profile']);
        add_action('personal_options_update', [$this, 'save_admin_profile']);
        add_action('edit_user_profile_update', [$this, 'save_admin_profile']);
        add_filter('manage_users_columns', [$this, 'user_columns']);
        add_filter('manage_users_custom_column', [$this, 'user_column_value'], 10, 3);
    }

    public function activate() {
        $account_id = (int) get_option('woocommerce_myaccount_page_id');
        if (!$account_id || !get_post($account_id)) {
            $account_id = wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish',
                'post_title' => 'Личный кабинет', 'post_name' => 'my-account',
                'post_content' => '[inkmaster_account]',
            ]);
        } else {
            update_post_meta($account_id, '_inkmaster_previous_content', get_post_field('post_content', $account_id));
            wp_update_post([
                'ID' => $account_id,
                'post_title' => 'Личный кабинет',
                'post_content' => '[inkmaster_account]',
            ]);
        }
        update_option('woocommerce_myaccount_page_id', $account_id);
        if (!get_page_by_path('registraciya')) {
            wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish',
                'post_title' => 'Вход и регистрация', 'post_name' => 'registraciya',
                'post_content' => '[inkmaster_auth]',
            ]);
        }
        flush_rewrite_rules(false);
    }

    public function register_shortcodes() {
        add_shortcode('inkmaster_auth', [$this, 'auth_shortcode']);
        add_shortcode('inkmaster_account', [$this, 'account_shortcode']);
    }

    public function assets() {
        if (!function_exists('is_account_page') || (!is_account_page() && !is_page('registraciya'))) return;
        wp_enqueue_style('inkmaster-accounts', plugin_dir_url(__FILE__) . 'assets/accounts.css', [], self::VERSION);
        wp_enqueue_script('inkmaster-accounts', plugin_dir_url(__FILE__) . 'assets/accounts.js', [], self::VERSION, true);
        wp_localize_script('inkmaster-accounts', 'InkMasterOrganizations', [
            'url' => rest_url('inkmaster/v1/organizations'),
            'nonce' => wp_create_nonce('inkmaster_org_search'),
        ]);
    }

    public function login_assets() {
        wp_enqueue_style('inkmaster-accounts-login', plugin_dir_url(__FILE__) . 'assets/login.css', [], self::VERSION);
    }

    private function account_url() {
        return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
    }

    private function auth_url() {
        $page = get_page_by_path('registraciya');
        return $page ? get_permalink($page) : $this->account_url();
    }

    private function captcha_issue() {
        $a = random_int(2, 9);
        $b = random_int(1, 9);
        $token = wp_generate_uuid4();
        set_transient('inkmaster_captcha_' . $token, $a + $b, 10 * MINUTE_IN_SECONDS);
        return ['token' => $token, 'question' => $a . ' + ' . $b];
    }

    private function captcha_valid($token, $answer) {
        $expected = get_transient('inkmaster_captcha_' . sanitize_key($token));
        if ($expected !== false) delete_transient('inkmaster_captcha_' . sanitize_key($token));
        return $expected !== false && hash_equals((string) $expected, trim((string) $answer));
    }

    public function captcha_field() {
        $captcha = $this->captcha_issue();
        echo '<p class="ink-captcha"><label for="inkmaster_captcha">Подтвердите, что вы человек: ' . esc_html($captcha['question']) . ' = ?<br>';
        echo '<input type="hidden" name="inkmaster_captcha_token" value="' . esc_attr($captcha['token']) . '">';
        echo '<input type="text" name="inkmaster_captcha_answer" id="inkmaster_captcha" inputmode="numeric" autocomplete="off" required></label></p>';
    }

    public function authenticate($user, $username, $password) {
        if ((defined('REST_REQUEST') && REST_REQUEST) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) return $user;
        $is_login = isset($_POST['inkmaster_login']) || isset($_POST['woocommerce-login-nonce'])
            || (isset($_POST['log'], $_POST['pwd']) && isset($_POST['wp-submit']));
        if (!$is_login) return $user;
        $token = $_POST['inkmaster_captcha_token'] ?? '';
        $answer = $_POST['inkmaster_captcha_answer'] ?? '';
        if (!$this->captcha_valid($token, $answer)) {
            return new WP_Error('inkmaster_captcha', '<strong>Ошибка:</strong> неверный ответ на проверочный вопрос. Обновите страницу и попробуйте снова.');
        }
        if ($user instanceof WP_User && get_user_meta($user->ID, self::META_VERIFIED, true) === '0') {
            return new WP_Error('inkmaster_unverified', '<strong>Email не подтверждён.</strong> Перейдите по ссылке из письма или запросите новое письмо на странице входа.');
        }
        return $user;
    }

    public function front_actions() {
        $action = sanitize_key($_POST['inkmaster_action'] ?? '');
        if ($action === 'inkmaster_register') $this->register();
        if ($action === 'inkmaster_resend') $this->resend();
        if ($action === 'inkmaster_profile') $this->save_profile();
    }

    private function redirect($url) {
        wp_safe_redirect($url);
        exit;
    }

    private function status_url($status, $type = 'individual') {
        return add_query_arg(['status' => $status, 'type' => $type], $this->auth_url());
    }

    private function registration_rate_limit() {
        $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $key = 'inkmaster_reg_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= 5) return false;
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }

    public function register() {
        $type = sanitize_key($_POST['account_type'] ?? 'individual');
        if (!in_array($type, ['individual', 'legal'], true)) $type = 'individual';
        if (!isset($_POST['inkmaster_register_nonce']) || !wp_verify_nonce($_POST['inkmaster_register_nonce'], 'inkmaster_register_' . $type)) {
            $this->redirect($this->status_url('invalid', $type));
        }
        if (!empty($_POST['website']) || !$this->registration_rate_limit()) {
            $this->redirect($this->status_url('rate', $type));
        }
        $email = sanitize_email($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $first = sanitize_text_field($_POST['first_name'] ?? '');
        $last = sanitize_text_field($_POST['last_name'] ?? '');
        if (!is_email($email) || email_exists($email)) $this->redirect($this->status_url('email', $type));
        if (strlen($password) < 8 || $password !== $confirm) $this->redirect($this->status_url('password', $type));
        if (!$first || !$last || empty($_POST['terms'])) $this->redirect($this->status_url('fields', $type));
        $meta = [
            self::META_TYPE => $type,
            self::META_VERIFIED => '0',
            'billing_first_name' => $first,
            'billing_last_name' => $last,
            'billing_phone' => sanitize_text_field($_POST['phone'] ?? ''),
        ];
        if ($type === 'legal') {
            $inn = preg_replace('/\D/', '', $_POST['inn'] ?? '');
            $company = sanitize_text_field($_POST['company'] ?? '');
            if (!$company || !in_array(strlen($inn), [10, 12], true)) $this->redirect($this->status_url('company', $type));
            $meta += [
                'billing_company' => $company,
                'inkmaster_inn' => $inn,
                'inkmaster_kpp' => preg_replace('/\D/', '', $_POST['kpp'] ?? ''),
                'inkmaster_ogrn' => preg_replace('/\D/', '', $_POST['ogrn'] ?? ''),
                'inkmaster_legal_address' => sanitize_text_field($_POST['legal_address'] ?? ''),
            ];
        }
        $user_id = wp_insert_user([
            'user_login' => $email,
            'user_email' => $email,
            'user_pass' => $password,
            'first_name' => $first,
            'last_name' => $last,
            'role' => 'customer',
        ]);
        if (is_wp_error($user_id)) $this->redirect($this->status_url('invalid', $type));
        foreach ($meta as $key => $value) update_user_meta($user_id, $key, $value);
        $this->send_activation($user_id);
        $this->redirect($this->status_url('pending', $type));
    }

    private function send_activation($user_id) {
        $user = get_userdata($user_id);
        if (!$user) return false;
        $token = bin2hex(random_bytes(24));
        update_user_meta($user_id, self::META_TOKEN, $token);
        update_user_meta($user_id, self::META_EXPIRES, time() + 48 * HOUR_IN_SECONDS);
        $url = add_query_arg('inkmaster_activate', $token, home_url('/'));
        $type = get_user_meta($user_id, self::META_TYPE, true) === 'legal' ? 'юридического лица' : 'физического лица';
        $subject = 'Подтверждение регистрации InkMaster';
        $message = "Здравствуйте, {$user->first_name}!\n\nВы зарегистрировали кабинет {$type} на InkMaster. Подтвердите email, перейдя по ссылке:\n{$url}\n\nСсылка действует 48 часов. Если вы не регистрировались, просто проигнорируйте это письмо.";
        $sent = wp_mail($user->user_email, $subject, $message);
        update_user_meta($user_id, 'inkmaster_activation_mail_sent', $sent ? '1' : '0');
        return $sent;
    }

    public function resend() {
        if (!isset($_POST['inkmaster_resend_nonce']) || !wp_verify_nonce($_POST['inkmaster_resend_nonce'], 'inkmaster_resend')) {
            $this->redirect($this->status_url('invalid'));
        }
        $email = sanitize_email($_POST['email'] ?? '');
        $user = get_user_by('email', $email);
        if ($user && get_user_meta($user->ID, self::META_VERIFIED, true) === '0') {
            $key = 'inkmaster_resend_' . $user->ID;
            if (!get_transient($key)) {
                $this->send_activation($user->ID);
                set_transient($key, 1, 10 * MINUTE_IN_SECONDS);
            }
        }
        $this->redirect($this->status_url('resent'));
    }

    public function activate_email() {
        $token = sanitize_text_field($_GET['inkmaster_activate'] ?? '');
        if (!$token) return;
        $users = get_users([
            'meta_key' => self::META_TOKEN,
            'meta_value' => $token,
            'number' => 1,
            'fields' => 'ID',
        ]);
        if (!$users) $this->redirect(add_query_arg('status', 'activation_invalid', $this->auth_url()));
        $user_id = (int) $users[0];
        $expires = (int) get_user_meta($user_id, self::META_EXPIRES, true);
        if ($expires < time()) $this->redirect(add_query_arg('status', 'activation_expired', $this->auth_url()));
        update_user_meta($user_id, self::META_VERIFIED, '1');
        delete_user_meta($user_id, self::META_TOKEN);
        delete_user_meta($user_id, self::META_EXPIRES);
        $this->redirect(add_query_arg('status', 'verified', $this->auth_url()));
    }

    public function save_profile() {
        if (!is_user_logged_in()) $this->redirect($this->auth_url());
        if (!isset($_POST['inkmaster_profile_nonce']) || !wp_verify_nonce($_POST['inkmaster_profile_nonce'], 'inkmaster_profile')) {
            $this->redirect(add_query_arg('profile', 'invalid', $this->account_url()));
        }
        $user_id = get_current_user_id();
        $type = get_user_meta($user_id, self::META_TYPE, true) ?: 'individual';
        $first = sanitize_text_field($_POST['first_name'] ?? '');
        $last = sanitize_text_field($_POST['last_name'] ?? '');
        if (!$first || !$last) $this->redirect(add_query_arg('profile', 'fields', $this->account_url()));
        wp_update_user(['ID' => $user_id, 'first_name' => $first, 'last_name' => $last]);
        $phone = sanitize_text_field($_POST['phone'] ?? '');
        update_user_meta($user_id, 'billing_first_name', $first);
        update_user_meta($user_id, 'billing_last_name', $last);
        update_user_meta($user_id, 'billing_phone', $phone);
        if ($type === 'legal') {
            $inn = preg_replace('/\D/', '', $_POST['inn'] ?? '');
            $company = sanitize_text_field($_POST['company'] ?? '');
            if (!$company || !in_array(strlen($inn), [10, 12], true)) {
                $this->redirect(add_query_arg('profile', 'company', $this->account_url()));
            }
            update_user_meta($user_id, 'billing_company', $company);
            update_user_meta($user_id, 'inkmaster_inn', $inn);
            update_user_meta($user_id, 'inkmaster_kpp', preg_replace('/\D/', '', $_POST['kpp'] ?? ''));
            update_user_meta($user_id, 'inkmaster_ogrn', preg_replace('/\D/', '', $_POST['ogrn'] ?? ''));
            update_user_meta($user_id, 'inkmaster_legal_address', sanitize_text_field($_POST['legal_address'] ?? ''));
            $bank_name = sanitize_text_field($_POST['bank_name'] ?? '');
            $bank_bik = preg_replace('/\D/', '', $_POST['bank_bik'] ?? '');
            $bank_account = preg_replace('/\D/', '', $_POST['bank_account'] ?? '');
            $bank_corr = preg_replace('/\D/', '', $_POST['bank_corr'] ?? '');
            if (($bank_bik && strlen($bank_bik) !== 9) || ($bank_account && strlen($bank_account) !== 20) || ($bank_corr && strlen($bank_corr) !== 20) || ($bank_account && !$bank_name)) {
                $this->redirect(add_query_arg('profile', 'bank', $this->account_url()));
            }
            update_user_meta($user_id, 'inkmaster_bank_name', $bank_name);
            update_user_meta($user_id, 'inkmaster_bank_bik', $bank_bik);
            update_user_meta($user_id, 'inkmaster_bank_account', $bank_account);
            update_user_meta($user_id, 'inkmaster_bank_corr', $bank_corr);
        }
        $this->redirect(add_query_arg('profile', 'updated', $this->account_url()));
    }

    public function auth_shortcode() {
        if (is_user_logged_in()) return $this->account_shortcode();
        $captcha = $this->captcha_issue();
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/auth.php';
        return ob_get_clean();
    }

    public function account_shortcode() {
        if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
            return do_shortcode('[woocommerce_my_account]');
        }
        if (!is_user_logged_in()) return $this->auth_shortcode();
        $user = wp_get_current_user();
        $type = get_user_meta($user->ID, self::META_TYPE, true) ?: 'individual';
        $orders = function_exists('wc_get_orders') ? wc_get_orders([
            'customer' => $user->ID,
            'limit' => 50,
            'orderby' => 'date',
            'order' => 'DESC',
        ]) : [];
        $total = 0;
        foreach ($orders as $order) {
            if (in_array($order->get_status(), ['completed', 'processing', 'on-hold'], true)) $total += (float) $order->get_total();
        }
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/dashboard.php';
        return ob_get_clean();
    }

    public function organization_route() {
        register_rest_route('inkmaster/v1', '/organizations', [
            'methods' => 'GET',
            'permission_callback' => function (WP_REST_Request $request) {
                return (bool) wp_verify_nonce($request->get_param('nonce'), 'inkmaster_org_search');
            },
            'callback' => [$this, 'search_organizations'],
        ]);
    }

    public function search_organizations(WP_REST_Request $request) {
        $query = trim(sanitize_text_field($request->get_param('query')));
        if (mb_strlen($query) < 3) return ['items' => []];
        $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rate_key = 'inkmaster_org_' . md5($ip);
        if ((int) get_transient($rate_key) >= 30) {
            return new WP_Error('rate_limit', 'Слишком много запросов. Попробуйте через несколько минут.', ['status' => 429]);
        }
        set_transient($rate_key, ((int) get_transient($rate_key)) + 1, 10 * MINUTE_IN_SECONDS);
        $response = wp_remote_post('https://egrul.nalog.gov.ru/', [
            'timeout' => 12,
            'headers' => ['User-Agent' => 'InkMaster Organization Search/1.0'],
            'body' => ['query' => $query],
        ]);
        if (is_wp_error($response)) {
            return new WP_Error('source_unavailable', 'Сервис ЕГРЮЛ временно недоступен', ['status' => 502]);
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($data['t'])) return ['items' => []];
        $url = 'https://egrul.nalog.gov.ru/search-result/' . rawurlencode($data['t']);
        $result = [];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            usleep(400000);
            $response = wp_remote_get($url, ['timeout' => 12]);
            if (is_wp_error($response)) break;
            $result = json_decode(wp_remote_retrieve_body($response), true);
            if (isset($result['rows'])) break;
        }
        $items = [];
        foreach (array_slice($result['rows'] ?? [], 0, 8) as $row) {
            $items[] = [
                'name' => sanitize_text_field($row['c'] ?? $row['n'] ?? ''),
                'full_name' => sanitize_text_field($row['n'] ?? ''),
                'inn' => sanitize_text_field($row['i'] ?? ''),
                'kpp' => sanitize_text_field($row['p'] ?? ''),
                'ogrn' => sanitize_text_field($row['o'] ?? ''),
                'address' => sanitize_text_field($row['a'] ?? $row['rn'] ?? ''),
                'region' => sanitize_text_field($row['rn'] ?? ''),
            ];
        }
        return ['items' => $items];
    }

    public function admin_profile($user) {
        if (!current_user_can('manage_options') && !current_user_can('manage_users')) return;
        $type = get_user_meta($user->ID, self::META_TYPE, true) ?: 'individual';
        $verified = get_user_meta($user->ID, self::META_VERIFIED, true);
        $token = get_user_meta($user->ID, self::META_TOKEN, true);
        echo '<h2>Кабинет InkMaster</h2><table class="form-table">';
        wp_nonce_field('inkmaster_admin_profile_' . $user->ID, 'inkmaster_admin_profile_nonce');
        echo '<tr><th><label for="inkmaster_account_type">Тип клиента</label></th><td><select name="inkmaster_account_type" id="inkmaster_account_type">';
        echo '<option value="individual"' . selected($type, 'individual', false) . '>Физическое лицо</option><option value="legal"' . selected($type, 'legal', false) . '>Юридическое лицо</option></select></td></tr>';
        echo '<tr><th>Подтверждение email</th><td><label><input type="checkbox" name="inkmaster_email_verified" value="1"' . checked($verified, '1', false) . '> Подтверждён</label></td></tr>';
        foreach (['billing_phone' => 'Телефон', 'billing_company' => 'Компания', 'inkmaster_inn' => 'ИНН', 'inkmaster_kpp' => 'КПП', 'inkmaster_ogrn' => 'ОГРН', 'inkmaster_legal_address' => 'Юридический адрес', 'inkmaster_bank_name' => 'Банк', 'inkmaster_bank_bik' => 'БИК', 'inkmaster_bank_account' => 'Расчётный счёт', 'inkmaster_bank_corr' => 'Корреспондентский счёт'] as $key => $label) {
            echo '<tr><th><label for="' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" type="text" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr(get_user_meta($user->ID, $key, true)) . '"></td></tr>';
        }
        if ($verified === '0' && $token) {
            $url = add_query_arg('inkmaster_activate', $token, home_url('/'));
            echo '<tr><th>Ссылка активации</th><td><input class="large-text code" type="text" readonly value="' . esc_attr($url) . '" onclick="this.select()"><p class="description">Можно передать клиенту или открыть для ручной проверки активации.</p></td></tr>';
        }
        echo '</table>';
    }

    public function save_admin_profile($user_id) {
        if (!current_user_can('manage_options') && !current_user_can('manage_users', $user_id)) return;
        if (!isset($_POST['inkmaster_admin_profile_nonce']) || !wp_verify_nonce($_POST['inkmaster_admin_profile_nonce'], 'inkmaster_admin_profile_' . $user_id)) return;
        update_user_meta($user_id, self::META_TYPE, sanitize_key($_POST['inkmaster_account_type'] ?? 'individual'));
        update_user_meta($user_id, self::META_VERIFIED, isset($_POST['inkmaster_email_verified']) ? '1' : '0');
        foreach (['billing_phone', 'billing_company', 'inkmaster_inn', 'inkmaster_kpp', 'inkmaster_ogrn', 'inkmaster_legal_address', 'inkmaster_bank_name', 'inkmaster_bank_bik', 'inkmaster_bank_account', 'inkmaster_bank_corr'] as $key) {
            if (isset($_POST[$key])) update_user_meta($user_id, $key, sanitize_text_field($_POST[$key]));
        }
    }

    public function user_columns($columns) {
        $columns['inkmaster_type'] = 'Тип клиента';
        $columns['inkmaster_verified'] = 'Email';
        return $columns;
    }

    public function user_column_value($value, $column, $user_id) {
        if ($column === 'inkmaster_type') {
            $type = get_user_meta($user_id, self::META_TYPE, true);
            return $type === 'legal' ? 'Юридическое лицо' : ($type === 'individual' ? 'Физическое лицо' : '—');
        }
        if ($column === 'inkmaster_verified') {
            $verified = get_user_meta($user_id, self::META_VERIFIED, true);
            return $verified === '0' ? 'Не подтверждён' : ($verified === '1' ? 'Подтверждён' : '—');
        }
        return $value;
    }
}

new InkMaster_Accounts();
