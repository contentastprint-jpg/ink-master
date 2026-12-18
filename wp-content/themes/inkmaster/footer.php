<?php
if (!defined('ABSPATH')) exit;
$phone = get_theme_mod('inkmaster_phone', '+7 925 945 5565');
$email = get_theme_mod('inkmaster_email', 'info@ink-master.ru');
?>
<footer class="site-footer" id="contacts">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/logo.png'); ?>" alt="<?php bloginfo('name'); ?>" width="166" height="32"></a>
            <p><?php bloginfo('description'); ?></p>
            <a class="footer-chat" href="https://max.ru/u/f9LHodD0cOK7C0YaMEWWWSkY16BLxau2BkcDVxBGDZVJCXJIBAAPega5elE" target="_blank" rel="noopener"><?php echo inkmaster_icon('chat'); ?> Чат поддержки</a>
        </div>
        <div>
            <h2>О нас</h2>
            <ul>
                <li><a href="<?php echo esc_url(home_url('/#about')); ?>">О компании</a></li>
                <li><a href="<?php echo esc_url(home_url('/kontakty/')); ?>">Контакты</a></li>
                <li><a href="<?php echo esc_url(home_url('/zadat-vopros/')); ?>">Задать вопрос</a></li>
            </ul>
        </div>
        <div>
            <h2>Покупателям</h2>
            <ul>
                <li><a href="<?php echo esc_url(home_url('/#delivery')); ?>">Доставка и оплата</a></li>
                <li><a href="<?php echo esc_url(home_url('/garantiya/')); ?>">Гарантия и возврат</a></li>
                <li><a href="<?php echo esc_url(home_url('/dlya-biznesa/')); ?>">Программа для бизнеса</a></li>
                <li><a href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Подобрать товар</a></li>
            </ul>
        </div>
        <div class="footer-contacts">
            <h2>Контакты</h2>
            <a class="footer-phone" href="tel:<?php echo esc_attr(preg_replace('/[^+\d]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
            <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
            <p>ООО «ТИС КОМПАНИ»<br>105120, Москва, Таганский р-н,<br>ул. Сергия Радонежского, 15–17, стр. 8,<br>помещ. I, ком. 4</p>
            <span>ИНН 9702010126 · КПП 770901001 · ОГРН 1197746677699</span>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?php echo date('Y'); ?> InkMaster</span>
        <span>Работаем по договору · Счета и закрывающие документы для юрлиц</span>
        <span class="footer-legal"><a href="<?php echo esc_url(home_url('/politika-konfidencialnosti/')); ?>">Политика конфиденциальности</a> · <a href="<?php echo esc_url(home_url('/polzovatelskoe-soglashenie/')); ?>">Пользовательское соглашение</a></span>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
