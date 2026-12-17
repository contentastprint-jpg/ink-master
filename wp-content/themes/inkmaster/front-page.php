<?php
/** Главная страница InkMaster — структура по мотивам cartridge.ru */
if (!defined('ABSPATH')) exit;
get_header();
?>

<main>
    <!-- Главный баннер с поиском по модели устройства -->
    <section class="hero">
        <div class="container">
            <h1>Картриджи, чернила и услуги печати для офиса и дома</h1>
            <p class="lead">
                Подберём расходные материалы под ваш принтер, выполним заправку и восстановление
                картриджей, организуем доставку по Москве и всей России.
            </p>
            <form class="hero-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                <input type="search" name="s" placeholder="Введите модель принтера или код картриджа…">
                <button type="submit">Подобрать</button>
            </form>
            <div class="hero-hints">
                <span>Популярное:</span>
                <a href="?s=HP+85A">HP 85A</a>
                <a href="?s=Canon+725">Canon 725</a>
                <a href="?s=Kyocera+TK-1200">Kyocera TK-1200</a>
                <a href="?s=Brother+TN-2375">Brother TN-2375</a>
            </div>
        </div>
    </section>

    <!-- Направления -->
    <section class="section" id="directions">
        <div class="container">
            <h2 class="section-title"><span class="title-accent">Наши направления</span></h2>
            <p class="section-sub">
                Полный цикл работ с расходными материалами: от подбора и поставки — до заправки,
                восстановления и обслуживания печатающей техники.
            </p>
            <div class="dir-grid">
                <article class="dir-card">
                    <div class="dir-icon"><?php echo inkmaster_icon('cartridge'); ?></div>
                    <h3><a href="<?php echo esc_url(home_url('/katalog/kartridzhi')); ?>">Картриджи и расходные материалы</a></h3>
                    <p>
                        Оригинальные и совместимые картриджи для принтеров и МФУ Canon, HP, Brother,
                        Kyocera, Pantum, Xerox, Epson и других брендов.
                    </p>
                    <ul>
                        <li>подбор по модели устройства — бесплатно;</li>
                        <li>совместимые аналоги с гарантией;</li>
                        <li>оптом и в розницу, работа по договору.</li>
                    </ul>
                    <a class="dir-more" href="<?php echo esc_url(home_url('/katalog/kartridzhi')); ?>">Перейти в каталог →</a>
                </article>

                <article class="dir-card">
                    <div class="dir-icon"><?php echo inkmaster_icon('drop'); ?></div>
                    <h3><a href="<?php echo esc_url(home_url('/zapravka-kartridzhej')); ?>">Заправка и восстановление картриджей</a></h3>
                    <p>
                        Профессиональная заправка лазерных и струйных картриджей с проверкой качества
                        печати на каждом этапе.
                    </p>
                    <ul>
                        <li>тонер и чернила проверенных производителей;</li>
                        <li>замена чипов, фотобарабанов и роликов;</li>
                        <li>гарантия на выполненную работу.</li>
                    </ul>
                    <a class="dir-more" href="<?php echo esc_url(home_url('/zapravka-kartridzhej')); ?>">Подробнее об услуге →</a>
                </article>

                <article class="dir-card">
                    <div class="dir-icon"><?php echo inkmaster_icon('wrench'); ?></div>
                    <h3><a href="<?php echo esc_url(home_url('/servis-orgtehniki')); ?>">Сервис и обслуживание оргтехники</a></h3>
                    <p>
                        Диагностика, ремонт и регламентное обслуживание принтеров, МФУ и копиров
                        для офисов любого масштаба.
                    </p>
                    <ul>
                        <li>выезд специалиста по Москве;</li>
                        <li>абонентское обслуживание для компаний;</li>
                        <li>прозрачная смета до начала работ.</li>
                    </ul>
                    <a class="dir-more" href="<?php echo esc_url(home_url('/servis-orgtehniki')); ?>">Подробнее об услуге →</a>
                </article>
            </div>
        </div>
    </section>

    <!-- Условия: логистика и работа с клиентами -->
    <section class="section alt" id="delivery">
        <div class="container">
            <h2 class="section-title"><span class="title-accent">Условия работы и доставка</span></h2>
            <p class="section-sub">
                Налаженная логистика и гибкие условия для частных и корпоративных клиентов.
            </p>
            <div class="features">
                <div class="feature">
                    <div class="dir-icon"><?php echo inkmaster_icon('truck'); ?></div>
                    <h4>Быстрая доставка</h4>
                    <p>Отправляем заказы день в день. Доставка по Москве — от 1 дня, по России — в пункты выдачи или курьером до двери.</p>
                </div>
                <div class="feature">
                    <div class="dir-icon"><?php echo inkmaster_icon('shield'); ?></div>
                    <h4>Гарантия качества</h4>
                    <p>На все товары и услуги действует гарантия. Перед отгрузкой проверяем совместимость и комплектность.</p>
                </div>
                <div class="feature">
                    <div class="dir-icon"><?php echo inkmaster_icon('users'); ?></div>
                    <h4>Для бизнеса</h4>
                    <p>Работаем по договору, предоставляем закрывающие документы, закрепляем персонального менеджера и предлагаем специальные условия постоянным клиентам.</p>
                </div>
                <div class="feature">
                    <div class="dir-icon"><?php echo inkmaster_icon('printer'); ?></div>
                    <h4>Экспертная поддержка</h4>
                    <p>Поможем подобрать картридж или материал по модели устройства, проконсультируем по любым вопросам печати.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Популярные категории -->
    <section class="section">
        <div class="container">
            <h2 class="section-title"><span class="title-accent">Популярные категории</span></h2>
            <p class="section-sub">Перейдите в нужный раздел или воспользуйтесь поиском по модели принтера.</p>
            <div class="cat-grid">
                <a class="cat-tile" href="<?php echo esc_url(home_url('/product-category/kartridzhi/')); ?>">Картриджи<small>оригинальные и совместимые</small></a>
                <a class="cat-tile" href="<?php echo esc_url(home_url('/product-category/zapchasti-dlya-printerov-i-mfu/')); ?>">Запчасти для принтеров и МФУ<small>печки, узлы, ролики</small></a>
                <a class="cat-tile" href="<?php echo esc_url(home_url('/product-category/fotobarabany/')); ?>">Фотобарабаны<small>DK, DR, Imaging Units</small></a>
                <a class="cat-tile" href="<?php echo esc_url(home_url('/product-category/chernila-dlya-printerov/')); ?>">Чернила для принтеров<small>для заправки и СНПЧ</small></a>
                <a class="cat-tile" href="<?php echo esc_url(home_url('/product-category/3d-plastik-i-smoly/')); ?>">3D-пластик и смолы<small>PLA, PETG, ABS, фотополимеры</small></a>
                <a class="cat-tile" href="<?php echo esc_url(home_url('/zapravka-kartridzhej/')); ?>">Заправка картриджей<small>с гарантией качества</small></a>
            </div>
        </div>
    </section>

    <!-- SEO / о компании -->
    <section class="section alt">
        <div class="container">
            <h2 class="section-title"><span class="title-accent">О компании InkMaster</span></h2>
            <div class="entry-content">
                <p>
                    InkMaster — поставщик расходных материалов и провайдер услуг печати. Мы подбираем
                    картриджи, чернила и комплектующие под конкретные модели принтеров и МФУ,
                    выполняем заправку и восстановление картриджей, обслуживаем офисную технику.
                </p>
                <p>
                    В каталоге представлены оригинальные расходные материалы и совместимые аналоги
                    с гарантией. Для каждого товара указываются совместимые устройства и ресурс
                    печати, чтобы вы могли сравнить варианты по цене и характеристикам.
                </p>
                <p>
                    Работаем с частными клиентами, компаниями и партнёрами по всей России:
                    организуем доставку, оформляем документы для юридических лиц и предлагаем
                    специальные условия при регулярных заказах.
                </p>
            </div>
        </div>
    </section>
</main>

<?php get_footer(); ?>
