<?php
if (!defined('ABSPATH')) exit;
get_header();
$img = get_template_directory_uri() . '/assets/img/';
$categories = [
    ['Картриджи', 'kartridzhi', 'cartridges.png'],
    ['Чернила', 'chernila-dlya-printerov', 'ink.png'],
    ['Фотобарабаны', 'fotobarabany', 'drum-units.png'],
    ['Печки и фьюзеры', 'fyuzery-pechki-dlya-printera', 'fusers.png'],
    ['Бункера', 'bunker-konteyner-otrabotannogo-tone', 'waste-toner.png'],
    ['Ленты и этикетки', 'lenty-etiketki-bumaga-dlya-termoprint', 'labels.png'],
    ['Печатающие головки', 'pechatayuschie-golovki', 'printheads.png'],
    ['Узлы переноса', 'uzel-perenosa-izobrazheniya', 'transfer-units.png'],
    ['Блоки проявки', 'blok-proyavki', 'developers.png'],
    ['Бумага', 'bumaga', 'paper.png'],
    ['3D-пластик', '3d-plastik-filament', 'filaments.png'],
    ['Фотополимерные смолы', 'fotopolimernaya-smola', 'resins.png'],
];
?>
<main>
    <section class="hero hero-original">
        <div class="container hero-original-grid">
            <div class="hero-original-copy">
                <span class="hero-kicker"><i></i> InkMaster · всё для печати</span>
                <h1>Печатайте больше.<br><span>Ищите меньше.</span></h1>
                <p>Картриджи, чернила и комплектующие с точной проверкой совместимости. Подберём решение для дома и целого офиса.</p>
                <div class="hero-actions">
                    <a class="button" href="<?php echo esc_url(inkmaster_category_url('kartridzhi')); ?>">Перейти в каталог <b>→</b></a>
                    <a class="hero-secondary" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Подобрать по принтеру</a>
                </div>
                <div class="hero-stats">
                    <div><strong>10 000+</strong><span>товаров в каталоге</span></div>
                    <div><strong>28</strong><span>брендов техники</span></div>
                    <div><strong>1 день</strong><span>доставка по Москве</span></div>
                </div>
            </div>
            <div class="hero-original-visual">
                <span class="hero-orbit hero-orbit-one"></span>
                <span class="hero-orbit hero-orbit-two"></span>
                <img src="<?php echo esc_url($img . 'ink.png'); ?>" alt="Чернила InkMaster" width="600" height="1037" fetchpriority="high" decoding="async">
                <a class="hero-picker-card" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">
                    <span>Не знаете артикул?</span>
                    <strong>Найдём по модели<br>вашего принтера</strong>
                    <b>Начать подбор →</b>
                </a>
            </div>
        </div>
    </section>

    <section class="section category-section">
        <div class="container">
            <div class="original-heading">
                <div><span class="eyebrow">Каталог</span><h2>Всё необходимое.<br>Ничего лишнего.</h2></div>
                <p>Выберите тип расходных материалов или комплектующих. Внутри — фильтры и проверенная совместимость.</p>
            </div>
            <div class="home-category-grid original-category-grid">
                <?php foreach ($categories as $index => $category) : ?>
                    <?php if (inkmaster_category_is_hidden($category[1])) continue; ?>
                    <a class="home-category original-category" href="<?php echo esc_url(inkmaster_category_url($category[1])); ?>">
                        <small><?php echo str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT); ?></small>
                        <span><?php echo esc_html($category[0]); ?><b>→</b></span>
                        <img src="<?php echo esc_url($img . 'categories/' . $category[2]); ?>" alt="" loading="lazy" width="210" height="210">
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="brand-band">
        <div class="container brand-band-inner">
            <div><span class="eyebrow">Совместимость</span><h2>Знаем вашу технику</h2></div>
            <div class="original-brands">
                <?php foreach (['Canon', 'HP', 'Brother', 'Kyocera', 'Xerox', 'Pantum', 'Epson'] as $brand) : ?>
                    <a href="<?php echo esc_url(add_query_arg('brand', strtolower($brand), home_url('/index.php'))); ?>"><?php echo esc_html($brand); ?></a>
                <?php endforeach; ?>
                <a class="all-brands" href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">Все бренды →</a>
            </div>
        </div>
    </section>

    <section class="section service-section original-services">
        <div class="container">
            <div class="original-heading">
                <div><span class="eyebrow">Больше чем магазин</span><h2>Поддерживаем вашу печать</h2></div>
                <p>От первого подбора до обслуживания техники — помогаем на каждом этапе.</p>
            </div>
            <div class="original-service-list">
                <a href="<?php echo esc_url(home_url('/podbor-po-printeru/')); ?>">
                    <span class="service-number">01</span><span class="service-icon"><?php echo inkmaster_icon('search'); ?></span>
                    <span class="service-copy"><strong>Подбор расходных материалов</strong><p>Точная совместимость по бренду и модели устройства.</p></span><b>Найти →</b>
                </a>
                <a href="https://zapravka-kartridzhey.act-print.ru/" target="_blank" rel="noopener">
                    <span class="service-number">02</span><span class="service-icon"><?php echo inkmaster_icon('drop'); ?></span>
                    <span class="service-copy"><strong>Заправка картриджей</strong><p>Продлеваем срок службы картриджей и проверяем качество печати.</p></span><b>Узнать больше →</b>
                </a>
                <a href="https://remont-printerov.act-print.ru/" target="_blank" rel="noopener">
                    <span class="service-number">03</span><span class="service-icon"><?php echo inkmaster_icon('wrench'); ?></span>
                    <span class="service-copy"><strong>Ремонт лазерных принтеров</strong><p>Диагностика и обслуживание принтеров, МФУ и копиров.</p></span><b>Узнать больше →</b>
                </a>
            </div>
        </div>
    </section>

    <section class="section original-benefits" id="delivery">
        <div class="container benefits-grid">
            <div><?php echo inkmaster_icon('truck'); ?><h3>Доставим удобно</h3><p>По Москве и в регионы России, курьером или в пункт выдачи.</p></div>
            <div><?php echo inkmaster_icon('shield'); ?><h3>Отвечаем за качество</h3><p>Гарантия на товары, заправку и сервисные работы.</p></div>
            <div><?php echo inkmaster_icon('briefcase'); ?><h3>Работаем с бизнесом</h3><p>Договор, закрывающие документы и персональный менеджер.</p></div>
            <div><?php echo inkmaster_icon('chat'); ?><h3>Всегда на связи</h3><p>Поможем выбрать и ответим на вопросы о совместимости.</p></div>
        </div>
    </section>

    <section class="section about-section original-about" id="about">
        <div class="container about-grid">
            <div><span class="eyebrow">Наш подход</span><h2>Печать должна быть простой</h2></div>
            <div class="entry-content">
                <p><strong>InkMaster объединяет каталог расходных материалов, экспертный подбор и сервисную поддержку.</strong></p>
                <p>Мы показываем характеристики и совместимость каждого товара, чтобы вы заранее знали, что он подойдёт вашему устройству. Для организаций доступны поставки по договору и обслуживание парка техники.</p>
                <a class="text-link" href="<?php echo esc_url(home_url('/kontakty/')); ?>">Познакомиться и связаться →</a>
            </div>
        </div>
    </section>
</main>
<?php get_footer(); ?>
