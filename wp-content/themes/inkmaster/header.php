<?php
/** Шапка сайта InkMaster */
if (!defined('ABSPATH')) exit;
$phone = get_theme_mod('inkmaster_phone', '+7 (495) 000-00-00');
$email = get_theme_mod('inkmaster_email', 'info@ink-master.ru');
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
        <div class="container">
            <div>
                <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
            </div>
            <div>
                <a href="#delivery">Доставка и оплата</a> &nbsp;·&nbsp;
                <a href="#contacts">Контакты</a>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="header-main">
            <a class="site-logo" href="<?php echo esc_url(home_url('/')); ?>">
                <?php if (has_custom_logo()) : the_custom_logo(); else : ?>
                    <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>" alt="<?php bloginfo('name'); ?>">
                <?php endif; ?>
            </a>
            <form class="header-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                <input type="search" name="s" placeholder="Поиск по названию, коду товара или модели принтера…">
                <button type="submit">Найти</button>
            </form>
            <div class="header-contacts">
                <a class="header-phone" href="tel:<?php echo esc_attr(preg_replace('/[^+\d]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
                <small>пн–пт с 9:00 до 19:00</small>
            </div>
        </div>
    </div>
    <nav class="main-nav">
        <div class="container">
            <?php wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'fallback_cb' => 'inkmaster_fallback_menu', 'depth' => 2]); ?>
        </div>
    </nav>
</header>

<?php
function inkmaster_fallback_menu() {
    echo '<ul><li><a href="' . esc_url(home_url('/')) . '">Главная</a></li></ul>';
}
