<?php
if (!defined('ABSPATH')) exit;
$is_legal = $type === 'legal';
$profile_status = sanitize_key($_GET['profile'] ?? '');
$orders_url = wc_get_endpoint_url('orders');
$address_url = wc_get_endpoint_url('edit-address');
$edit_url = wc_get_endpoint_url('edit-account');
$recent_orders = array_slice($orders, 0, 5);
$company = get_user_meta($user->ID, 'billing_company', true);
$initials = mb_substr($user->first_name ?: $user->display_name, 0, 1) . mb_substr($user->last_name, 0, 1);
?>
<div class="ink-cabinet <?php echo $is_legal ? 'ink-cabinet-legal' : 'ink-cabinet-individual'; ?>">
    <header class="ink-cabinet-header">
        <div class="ink-cabinet-person">
            <span class="ink-avatar"><?php echo esc_html(mb_strtoupper($initials)); ?></span>
            <div>
                <span class="ink-eyebrow">Личный кабинет</span>
                <h1><?php echo esc_html($is_legal && $company ? $company : $user->display_name); ?></h1>
                <span class="ink-account-badge"><?php echo $is_legal ? 'Юридическое лицо' : 'Физическое лицо'; ?></span>
            </div>
        </div>
        <a class="ink-logout" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Выйти ↗</a>
    </header>

    <nav class="ink-cabinet-nav" aria-label="Разделы кабинета">
        <a class="active" href="<?php echo esc_url($this->account_url()); ?>">Обзор</a>
        <a href="<?php echo esc_url($orders_url); ?>">Заказы</a>
        <a href="<?php echo esc_url($address_url); ?>">Адреса</a>
        <a href="<?php echo esc_url($edit_url); ?>">Пароль и безопасность</a>
        <?php if ($is_legal) : ?><a href="#documents">Документы</a><?php endif; ?>
    </nav>

    <?php if ($profile_status === 'updated') : ?><div class="ink-notice ink-notice-success">Данные профиля сохранены.</div><?php endif; ?>
    <?php if ($profile_status === 'fields') : ?><div class="ink-notice ink-notice-error">Укажите имя и фамилию.</div><?php endif; ?>
    <?php if ($profile_status === 'company') : ?><div class="ink-notice ink-notice-error">Проверьте название компании и ИНН.</div><?php endif; ?>
    <?php if ($profile_status === 'bank') : ?><div class="ink-notice ink-notice-error">Проверьте банковские реквизиты: БИК — 9 цифр, счета — 20 цифр, название банка обязательно.</div><?php endif; ?>
    <?php if ($profile_status === 'invalid') : ?><div class="ink-notice ink-notice-error">Не удалось сохранить данные. Повторите попытку.</div><?php endif; ?>

    <div class="ink-cabinet-stats">
        <div><span>Заказы</span><strong><?php echo count($orders); ?></strong><a href="<?php echo esc_url($orders_url); ?>">Все заказы →</a></div>
        <div><span>Сумма покупок</span><strong><?php echo wp_kses_post(wc_price($total)); ?></strong><small>Активные и завершённые заказы</small></div>
        <div><span>Статус аккаунта</span><strong class="ink-verified">Email подтверждён</strong><small><?php echo esc_html($user->user_email); ?></small></div>
    </div>

    <div class="ink-cabinet-grid">
        <section class="ink-cabinet-section">
            <div class="ink-section-heading"><div><span class="ink-eyebrow">Настройки</span><h2><?php echo $is_legal ? 'Контактное лицо' : 'Личные данные'; ?></h2></div></div>
            <form class="ink-profile-form" action="<?php echo esc_url(home_url('/')); ?>" method="post">
                <input type="hidden" name="inkmaster_action" value="inkmaster_profile">
                <?php wp_nonce_field('inkmaster_profile', 'inkmaster_profile_nonce'); ?>
                <div class="ink-form-grid">
                    <label>Имя<input type="text" name="first_name" value="<?php echo esc_attr($user->first_name); ?>" required></label>
                    <label>Фамилия<input type="text" name="last_name" value="<?php echo esc_attr($user->last_name); ?>" required></label>
                    <label>Телефон<input type="tel" name="phone" value="<?php echo esc_attr(get_user_meta($user->ID, 'billing_phone', true)); ?>"></label>
                    <label>Email<input type="email" value="<?php echo esc_attr($user->user_email); ?>" disabled></label>
                </div>
                <?php if ($is_legal) : ?>
                    <h3 class="ink-profile-subheading">Реквизиты компании</h3>
                    <div class="ink-form-grid">
                        <label class="ink-field-wide">Название организации или ИП<input type="text" name="company" value="<?php echo esc_attr($company); ?>" required></label>
                        <label>ИНН<input type="text" name="inn" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_inn', true)); ?>" required></label>
                        <label>КПП<input type="text" name="kpp" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_kpp', true)); ?>"></label>
                        <label>ОГРН / ОГРНИП<input type="text" name="ogrn" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_ogrn', true)); ?>"></label>
                        <label>Юридический адрес<input type="text" name="legal_address" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_legal_address', true)); ?>"></label>
                    </div>
                    <h3 class="ink-profile-subheading">Банковские реквизиты</h3>
                    <div class="ink-form-grid">
                        <label class="ink-field-wide">Название банка<input type="text" name="bank_name" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_bank_name', true)); ?>" placeholder="Например: ПАО «Сбербанк»"></label>
                        <label>БИК, 9 цифр<input type="text" name="bank_bik" inputmode="numeric" pattern="[0-9]{9}" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_bank_bik', true)); ?>"></label>
                        <label>Расчётный счёт, 20 цифр<input type="text" name="bank_account" inputmode="numeric" pattern="[0-9]{20}" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_bank_account', true)); ?>"></label>
                        <label class="ink-field-wide">Корреспондентский счёт, 20 цифр<input type="text" name="bank_corr" inputmode="numeric" pattern="[0-9]{20}" value="<?php echo esc_attr(get_user_meta($user->ID, 'inkmaster_bank_corr', true)); ?>"></label>
                    </div>
                <?php endif; ?>
                <button class="ink-button" type="submit">Сохранить изменения</button>
            </form>
        </section>

        <aside class="ink-cabinet-help">
            <span class="ink-help-icon">i</span>
            <h2>Нужна помощь?</h2>
            <p><?php echo $is_legal ? 'Менеджер поможет со счетом, договором и документами по заказу.' : 'Поможем с заказом, доставкой и подбором расходных материалов.'; ?></p>
            <a href="mailto:info@ink-master.ru">info@ink-master.ru</a>
            <a href="tel:+79259455565">+7 925 945 5565</a>
        </aside>
    </div>

    <section class="ink-cabinet-section ink-orders-section" id="documents">
        <div class="ink-section-heading">
            <div><span class="ink-eyebrow"><?php echo $is_legal ? 'Документы и покупки' : 'История'; ?></span><h2>Последние заказы</h2></div>
            <a href="<?php echo esc_url($orders_url); ?>">Все заказы →</a>
        </div>
        <?php if ($recent_orders) : ?>
            <div class="ink-order-table-wrap">
                <table class="ink-order-table">
                    <thead><tr><th>Заказ</th><th>Дата</th><th>Статус</th><th>Сумма</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($recent_orders as $order) : ?>
                        <tr>
                            <td><strong>№ <?php echo esc_html($order->get_order_number()); ?></strong></td>
                            <td><?php echo esc_html($order->get_date_created()->date_i18n('d.m.Y')); ?></td>
                            <td><?php echo esc_html(wc_get_order_status_name($order->get_status())); ?></td>
                            <td><?php echo wp_kses_post($order->get_formatted_order_total()); ?></td>
                            <td><a href="<?php echo esc_url($order->get_view_order_url()); ?>">Открыть</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($is_legal) : ?><p class="ink-documents-note">Для получения счёта или УПД напишите менеджеру и укажите номер заказа. <a href="mailto:info@ink-master.ru?subject=Документы%20по%20заказу">Запросить документы</a>.</p><?php endif; ?>
        <?php else : ?>
            <div class="ink-empty-orders"><p>Заказов пока нет. Подберите расходные материалы для вашего устройства.</p><a class="ink-button" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Подобрать товары</a></div>
        <?php endif; ?>
    </section>
</div>
