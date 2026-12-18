<?php
if (!defined('ABSPATH')) exit;
$status = sanitize_key($_GET['status'] ?? '');
$active_type = sanitize_key($_GET['type'] ?? 'individual');
$notices = [
    'pending' => ['info', 'Регистрация создана. Проверьте почту и перейдите по ссылке для подтверждения email. Без подтверждения вход будет недоступен.'],
    'verified' => ['success', 'Email подтверждён. Теперь вы можете войти в личный кабинет.'],
    'resent' => ['info', 'Если аккаунт существует и ещё не активирован, письмо отправлено повторно.'],
    'email' => ['error', 'Укажите корректный email, который ещё не зарегистрирован.'],
    'password' => ['error', 'Пароль должен содержать не менее 8 символов и совпадать с подтверждением.'],
    'fields' => ['error', 'Заполните обязательные поля и примите условия обработки данных.'],
    'company' => ['error', 'Укажите название компании и корректный ИНН: 10 или 12 цифр.'],
    'rate' => ['error', 'Слишком много попыток регистрации. Попробуйте позже.'],
    'invalid' => ['error', 'Не удалось выполнить запрос. Обновите страницу и попробуйте снова.'],
    'activation_invalid' => ['error', 'Ссылка активации недействительна или уже использована. Запросите новое письмо.'],
    'activation_expired' => ['error', 'Срок действия ссылки истёк. Запросите новое письмо.'],
];
$privacy_id = (int) get_option('wp_page_for_privacy_policy');
$privacy_url = $privacy_id ? get_permalink($privacy_id) : home_url('/politika-konfidencialnosti/');
$agreement_url = home_url('/polzovatelskoe-soglashenie/');
?>
<div class="ink-auth" data-active-type="<?php echo esc_attr($active_type); ?>">
    <div class="ink-auth-heading">
        <span class="ink-eyebrow">Личный кабинет InkMaster</span>
        <h1>Вход и регистрация</h1>
        <p>Выберите тип аккаунта: для частных покупок или для работы от компании.</p>
    </div>
    <?php if (isset($notices[$status])) : ?>
        <div class="ink-notice ink-notice-<?php echo esc_attr($notices[$status][0]); ?>"><?php echo esc_html($notices[$status][1]); ?></div>
    <?php endif; ?>
    <div class="ink-auth-grid">
        <section class="ink-auth-card ink-login-card">
            <span class="ink-card-label">Уже зарегистрированы?</span>
            <h2>Войти в кабинет</h2>
            <form action="<?php echo esc_url(wp_login_url()); ?>" method="post">
                <input type="hidden" name="inkmaster_login" value="1">
                <input type="hidden" name="redirect_to" value="<?php echo esc_url($this->account_url()); ?>">
                <label>Email или логин
                    <input type="text" name="log" autocomplete="username" required>
                </label>
                <label>Пароль
                    <input type="password" name="pwd" autocomplete="current-password" required>
                </label>
                <label class="ink-captcha-label">Проверка: <?php echo esc_html($captcha['question']); ?> = ?
                    <span class="ink-captcha-row">
                        <input type="hidden" name="inkmaster_captcha_token" value="<?php echo esc_attr($captcha['token']); ?>">
                        <input type="text" name="inkmaster_captcha_answer" inputmode="numeric" autocomplete="off" required>
                    </span>
                </label>
                <label class="ink-checkbox"><input type="checkbox" name="rememberme" value="forever"> Запомнить меня</label>
                <button class="ink-button" type="submit" name="wp-submit" value="1">Войти</button>
            </form>
            <a class="ink-text-link" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Забыли пароль?</a>
            <details class="ink-resend">
                <summary>Не пришло письмо активации</summary>
                <form action="<?php echo esc_url(home_url('/')); ?>" method="post">
                    <input type="hidden" name="inkmaster_action" value="inkmaster_resend">
                    <?php wp_nonce_field('inkmaster_resend', 'inkmaster_resend_nonce'); ?>
                    <label>Email регистрации<input type="email" name="email" required></label>
                    <button class="ink-button ink-button-secondary" type="submit">Отправить повторно</button>
                </form>
            </details>
        </section>

        <section class="ink-auth-card ink-register-card">
            <span class="ink-card-label">Новый клиент</span>
            <h2>Создать кабинет</h2>
            <div class="ink-account-tabs" role="tablist">
                <button class="ink-account-tab" type="button" data-type="individual" role="tab">Физическое лицо</button>
                <button class="ink-account-tab" type="button" data-type="legal" role="tab">Юридическое лицо</button>
            </div>
            <div class="ink-register-panel" data-panel="individual">
                <p class="ink-panel-description">Для покупок домой и личных заказов.</p>
                <form action="<?php echo esc_url(home_url('/')); ?>" method="post">
                    <input type="hidden" name="inkmaster_action" value="inkmaster_register">
                    <input type="hidden" name="account_type" value="individual">
                    <?php wp_nonce_field('inkmaster_register_individual', 'inkmaster_register_nonce'); ?>
                    <div class="ink-form-grid">
                        <label>Имя *<input type="text" name="first_name" autocomplete="given-name" required></label>
                        <label>Фамилия *<input type="text" name="last_name" autocomplete="family-name" required></label>
                        <label>Email *<input type="email" name="email" autocomplete="email" required></label>
                        <label>Телефон<input type="tel" name="phone" autocomplete="tel"></label>
                        <label>Пароль, минимум 8 символов *<span class="ink-password-field"><input type="password" name="password" minlength="8" autocomplete="new-password" required><button class="ink-password-toggle" type="button" aria-label="Показать пароль">Показать</button></span></label>
                        <label>Повторите пароль *<span class="ink-password-field"><input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required><button class="ink-password-toggle" type="button" aria-label="Показать пароль">Показать</button></span></label>
                    </div>
                    <div class="ink-password-tools">
                        <button class="ink-generate-password" type="button">Сгенерировать надёжный пароль</button>
                        <button class="ink-copy-password" type="button" hidden>Скопировать</button>
                        <code class="ink-generated-password" hidden></code>
                    </div>
                    <input class="ink-honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <label class="ink-checkbox"><input type="checkbox" name="terms" value="1" required><span class="ink-consent-text">Согласен на обработку персональных данных в соответствии с <a href="<?php echo esc_url($privacy_url); ?>" target="_blank" rel="noopener">Политикой конфиденциальности</a> и принимаю <a href="<?php echo esc_url($agreement_url); ?>" target="_blank" rel="noopener">Пользовательское соглашение</a>.</span></label>
                    <button class="ink-button" type="submit">Зарегистрироваться</button>
                    <small>После регистрации мы отправим письмо для подтверждения email.</small>
                </form>
            </div>
            <div class="ink-register-panel" data-panel="legal">
                <p class="panel-description">Для заказов по договору, счетов и закрывающих документов.</p>
                <form action="<?php echo esc_url(home_url('/')); ?>" method="post">
                    <input type="hidden" name="inkmaster_action" value="inkmaster_register">
                    <input type="hidden" name="account_type" value="legal">
                    <?php wp_nonce_field('inkmaster_register_legal', 'inkmaster_register_nonce'); ?>
                    <div class="ink-form-grid">
                        <label class="ink-field-wide ink-org-search">Название организации или ИП *
                            <input type="text" name="company" id="legal-company" autocomplete="off" aria-autocomplete="list" aria-controls="org-suggestions" required>
                            <div class="ink-org-suggestions" id="org-suggestions" role="listbox" hidden></div>
                            <small class="ink-org-help">Начните вводить название или ИНН — данные подставятся из ЕГРЮЛ</small>
                        </label>
                        <label>ИНН, 10 или 12 цифр *<input type="text" name="inn" inputmode="numeric" pattern="[0-9]{10,12}" required></label>
                        <label>КПП<input type="text" name="kpp" inputmode="numeric" pattern="[0-9]{9}"></label>
                        <label>ОГРН / ОГРНИП<input type="text" name="ogrn" inputmode="numeric"></label>
                        <label class="ink-field-wide">Юридический адрес<input type="text" name="legal_address" autocomplete="street-address"></label>
                        <h3 class="ink-form-section-title">Контактное лицо</h3>
                        <label>Имя *<input type="text" name="first_name" autocomplete="given-name" required></label>
                        <label>Фамилия *<input type="text" name="last_name" autocomplete="family-name" required></label>
                        <label>Email *<input type="email" name="email" autocomplete="email" required></label>
                        <label>Телефон<input type="tel" name="phone" autocomplete="tel"></label>
                        <label>Пароль, минимум 8 символов *<span class="ink-password-field"><input type="password" name="password" minlength="8" autocomplete="new-password" required><button class="ink-password-toggle" type="button" aria-label="Показать пароль">Показать</button></span></label>
                        <label>Повторите пароль *<span class="ink-password-field"><input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required><button class="ink-password-toggle" type="button" aria-label="Показать пароль">Показать</button></span></label>
                    </div>
                    <div class="ink-password-tools">
                        <button class="ink-generate-password" type="button">Сгенерировать надёжный пароль</button>
                        <button class="ink-copy-password" type="button" hidden>Скопировать</button>
                        <code class="ink-generated-password" hidden></code>
                    </div>
                    <input class="ink-honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <label class="ink-checkbox"><input type="checkbox" name="terms" value="1" required><span class="ink-consent-text">Согласен на обработку данных компании в соответствии с <a href="<?php echo esc_url($privacy_url); ?>" target="_blank" rel="noopener">Политикой конфиденциальности</a> и принимаю <a href="<?php echo esc_url($agreement_url); ?>" target="_blank" rel="noopener">Пользовательское соглашение</a>.</span></label>
                    <button class="ink-button" type="submit">Зарегистрировать компанию</button>
                    <small>После регистрации мы отправим письмо для подтверждения email.</small>
                </form>
            </div>
        </section>
    </div>
</div>
