<?php
if (!defined('ABSPATH')) exit;
$phone = get_theme_mod('inkmaster_phone', '+7 925 945 5565');
$email = get_theme_mod('inkmaster_email', 'info@ink-master.ru');
$account_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
$cart_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('cart') : home_url('/cart/');
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
    <div class="header-top">
        <div class="container header-topline">
            <div class="header-utilities">
                <details class="header-dropdown">
                    <summary>О нас</summary>
                    <div class="header-dropdown-menu">
                        <a href="<?php echo esc_url(home_url('/#about')); ?>">О компании</a>
                        <a href="<?php echo esc_url(home_url('/kontakty/')); ?>">Контакты</a>
                    </div>
                </details>
                <details class="header-dropdown">
                    <summary>Получение и оплата</summary>
                    <div class="header-dropdown-menu">
                        <a href="<?php echo esc_url(home_url('/#delivery')); ?>">Доставка и оплата</a>
                        <a href="<?php echo esc_url(home_url('/garantiya/')); ?>">Гарантия и возврат</a>
                        <a href="<?php echo esc_url(home_url('/dlya-biznesa/')); ?>">Юридическим лицам</a>
                    </div>
                </details>
                <a href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Сервисы и поддержка</a>
            </div>
            <div class="header-contacts-top">
                <a class="support-link" href="https://max.ru/u/f9LHodD0cOK7C0YaMEWWWSkY16BLxau2BkcDVxBGDZVJCXJIBAAPega5elE" target="_blank" rel="noopener"><?php echo inkmaster_icon('chat'); ?> Чат поддержки</a>
                <a class="support-link" href="mailto:<?php echo esc_attr($email); ?>"><?php echo inkmaster_icon('mail'); ?> <?php echo esc_html($email); ?></a>
                <a class="header-phone-top support-link" href="tel:<?php echo esc_attr(preg_replace('/[^+\d]/', '', $phone)); ?>"><?php echo inkmaster_icon('phone'); ?> <?php echo esc_html($phone); ?></a>
            </div>
        </div>
    </div>

    <div class="container header-main">
        <a class="site-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="InkMaster — на главную">
            <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>" alt="<?php bloginfo('name'); ?>" width="190" height="37">
            <?php endif; ?>
        </a>
        <button class="catalog-toggle" id="catalog-toggle" type="button" aria-expanded="false" aria-controls="catalog-menu">
            <?php echo inkmaster_icon('menu'); ?><span>Каталог</span>
        </button>
        <form class="header-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" data-printer-base="<?php echo esc_url(get_template_directory_uri() . '/assets/printers/'); ?>" data-picker-url="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">
            <input type="search" id="header-search-input" name="s" placeholder="Название товара, модель принтера или артикул" aria-label="Поиск по каталогу" autocomplete="off" aria-autocomplete="list" aria-controls="header-search-suggestions">
            <input type="hidden" name="post_type" value="product">
            <button type="submit" aria-label="Найти"><?php echo inkmaster_icon('search'); ?></button>
            <div class="header-search-suggestions" id="header-search-suggestions" hidden></div>
        </form>
        <nav class="header-actions" aria-label="Личный кабинет и корзина">
            <a href="<?php echo esc_url($account_url); ?>"><?php echo inkmaster_icon('user'); ?><span><?php echo is_user_logged_in() ? 'Профиль' : 'Войти'; ?></span></a>
            <a href="<?php echo esc_url($cart_url); ?>"><?php echo inkmaster_icon('cart'); ?><span>Корзина</span><?php if (function_exists('WC') && WC()->cart && WC()->cart->get_cart_contents_count()) : ?><b><?php echo esc_html(WC()->cart->get_cart_contents_count()); ?></b><?php endif; ?></a>
        </nav>
        <button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" aria-label="Открыть меню"><?php echo inkmaster_icon('menu'); ?></button>
    </div>

    <nav class="main-nav" id="primary-navigation" aria-label="Основная навигация">
        <div class="container main-nav-row">
            <?php
            $nav_categories = [
                ['kartridzhi', 'Картриджи'],
                ['chernila-dlya-printerov', 'Чернила'],
                ['fotobarabany', 'Фотобарабаны'],
                ['zapchasti-dlya-printerov-i-mfu', 'Запчасти для принтеров'],
                ['3d-plastik-filament', '3D-пластик'],
                ['lenty-etiketki-bumaga-dlya-termoprint', 'Ленты, этикетки, бумага'],
            ];
            foreach ($nav_categories as $item) :
                if (inkmaster_category_is_hidden($item[0])) continue;
            ?>
                <a href="<?php echo esc_url(inkmaster_category_url($item[0])); ?>"><?php echo esc_html($item[1]); ?></a>
            <?php endforeach; ?>
            <a class="business-nav-link" href="<?php echo esc_url(home_url('/dlya-biznesa/')); ?>"><?php echo inkmaster_icon('briefcase'); ?> Юридическим лицам</a>
            <a class="mobile-nav-link" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Подбор по принтеру</a>
            <a class="mobile-nav-link" href="<?php echo esc_url(home_url('/zapravka-kartridzhej/')); ?>">Заправка картриджей</a>
            <a class="mobile-nav-link" href="<?php echo esc_url(home_url('/servis-orgtehniki/')); ?>">Сервис оргтехники</a>
            <a class="mobile-nav-link" href="<?php echo esc_url(home_url('/kontakty/')); ?>">Контакты</a>
        </div>
    </nav>

    <div class="mega-catalog" id="catalog-menu" hidden>
        <div class="container mega-catalog-grid">
            <div>
                <span class="mega-catalog-title">Для принтеров и МФУ</span>
                <?php
                $printer_categories = [
                    ['kartridzhi', 'Картриджи'],
                    ['chernila-dlya-printerov', 'Чернила'],
                    ['fotobarabany', 'Фотобарабаны'],
                    ['zapchasti-dlya-printerov-i-mfu', 'Запчасти и комплектующие'],
                    ['lenty-etiketki-bumaga-dlya-termoprint', 'Ленты, этикетки, бумага'],
                ];
                foreach ($printer_categories as $item) :
                    if (inkmaster_category_is_hidden($item[0])) continue;
                ?>
                    <a href="<?php echo esc_url(inkmaster_category_url($item[0])); ?>"><?php echo esc_html($item[1]); ?> <span>→</span></a>
                <?php endforeach; ?>
            </div>
            <div>
                <span class="mega-catalog-title">Для 3D-печати</span>
                <?php foreach ([['3d-plastik-filament', '3D-пластик (филаменты)'], ['fotopolimernaya-smola', 'Фотополимерные смолы']] as $item) : ?>
                    <?php if (inkmaster_category_is_hidden($item[0])) continue; ?>
                    <a href="<?php echo esc_url(inkmaster_category_url($item[0])); ?>"><?php echo esc_html($item[1]); ?> <span>→</span></a>
                <?php endforeach; ?>
                <span class="mega-catalog-title mega-catalog-title-services">Услуги</span>
                <a href="<?php echo esc_url(home_url('/zapravka-kartridzhej/')); ?>">Заправка картриджей <span>→</span></a>
                <a href="<?php echo esc_url(home_url('/servis-orgtehniki/')); ?>">Сервис оргтехники <span>→</span></a>
            </div>
            <a class="mega-picker" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">
                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>" alt="" width="130" height="25">
                <strong>Не знаете код картриджа?</strong>
                <span>Подберём расходные материалы по модели вашего принтера</span>
                <b>Начать подбор →</b>
            </a>
        </div>
    </div>
</header>
