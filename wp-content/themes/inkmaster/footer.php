<?php
/** Подвал сайта InkMaster */
if (!defined('ABSPATH')) exit;
$phone = get_theme_mod('inkmaster_phone', '+7 (495) 000-00-00');
$email = get_theme_mod('inkmaster_email', 'info@ink-master.ru');
?>
<footer class="site-footer" id="contacts">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>" alt="<?php bloginfo('name'); ?>">
                <p style="font-size:13px;opacity:.8;max-width:260px;margin-top:14px;">
                    <?php bloginfo('description'); ?>
                </p>
            </div>
            <div>
                <h4>Каталог</h4>
                <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'fallback_cb' => false, 'depth' => 1]); ?>
            </div>
            <div>
                <h4>Покупателям</h4>
                <ul>
                    <li><a href="#delivery">Доставка и оплата</a></li>
                    <li><a href="<?php echo esc_url(home_url('/garantiya')); ?>">Гарантия и возврат</a></li>
                    <li><a href="<?php echo esc_url(home_url('/dlya-biznesa')); ?>">Для бизнеса</a></li>
                </ul>
            </div>
            <div>
                <h4>Контакты</h4>
                <ul>
                    <li><a href="tel:<?php echo esc_attr(preg_replace('/[^+\d]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a></li>
                    <li><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></li>
                    <li>Москва, ул. Примерная, д. 1</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?php echo date('Y'); ?> InkMaster. Все права защищены.</span>
            <span>Работаем по договору · Счета и закрывающие документы для юрлиц</span>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
