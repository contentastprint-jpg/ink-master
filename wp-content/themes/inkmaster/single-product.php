<?php
/** Карточка товара InkMaster — структура по мотивам cartridge.ru:
 * галерея | панель покупки (наличие, цена, кнопки маркетплейсов),
 * затем секции: описание, характеристики, совместимость. */
if (!defined('ABSPATH')) exit;
get_header();

$sku        = get_post_meta(get_the_ID(), '_sku', true);
$price      = get_post_meta(get_the_ID(), '_price', true);
$props_json = get_post_meta(get_the_ID(), '_props', true);
$props      = $props_json ? json_decode($props_json, true) : [];
$compatible = get_post_meta(get_the_ID(), '_compatible', true);
$assortment = get_post_meta(get_the_ID(), '_assortment', true); // В наличии | Под заказ | Нет в наличии
$brand      = get_post_meta(get_the_ID(), 'inkmaster_brand', true);
// в ассортименте = продаётся (кнопки «Купить»); вне ассортимента = справочная карточка
$in_assortment = $assortment === '' || $assortment === 'В наличии' || $assortment === 'Под заказ';
$availability_label = $assortment ?: 'В наличии';
$avail_class = $in_assortment ? ($assortment === 'Под заказ' ? 'is-order' : 'is-in') : 'is-out';
$search_query = $sku ?: get_the_title();
$links = [
    'own'  => [
        'label' => 'Купить на Ink-master',
        'url' => get_post_meta(get_the_ID(), '_link_own', true) ?: add_query_arg('add-to-cart', get_the_ID(), home_url('/')),
        'cls' => 'btn-own',
        'external' => false,
    ],
    'wb'   => [
        'label' => 'Купить на Wildberries',
        'url' => get_post_meta(get_the_ID(), '_link_wb', true) ?: add_query_arg('search', $search_query, 'https://www.wildberries.ru/catalog/0/search.aspx'),
        'cls' => 'btn-wb',
        'external' => true,
    ],
    'ozon' => [
        'label' => 'Купить на Ozon',
        'url' => get_post_meta(get_the_ID(), '_link_ozon', true) ?: add_query_arg(['text' => $search_query, 'from_global' => 'true'], 'https://www.ozon.ru/search/'),
        'cls' => 'btn-ozon',
        'external' => true,
    ],
    'ym'   => [
        'label' => 'Купить на Яндекс.Маркет',
        'url' => get_post_meta(get_the_ID(), '_link_ym', true) ?: add_query_arg('text', $search_query, 'https://market.yandex.ru/search'),
        'cls' => 'btn-ym',
        'external' => true,
    ],
];
$has_links = $in_assortment;
?>
<main class="section product-page">
    <div class="container">
        <?php while (have_posts()) : the_post(); ?>
        <nav class="breadcrumbs">
            <a href="<?php echo esc_url(home_url('/')); ?>">Главная</a> &nbsp;/&nbsp;
            <a href="<?php echo esc_url(home_url('/katalog/')); ?>">Каталог</a>
            <?php
            $terms = get_the_terms(get_the_ID(), 'product_cat');
            if ($terms && !is_wp_error($terms)) :
                $t = array_shift($terms); ?>
                &nbsp;/&nbsp; <a href="<?php echo esc_url(get_term_link($t)); ?>"><?php echo esc_html($t->name); ?></a>
            <?php endif; ?>
            &nbsp;/&nbsp; <?php the_title(); ?>
        </nav>

        <div class="product-top">
            <!-- Галерея -->
            <div class="product-gallery-single">
                <?php if (has_post_thumbnail()) : the_post_thumbnail('large'); else : ?>
                    <div class="product-noimg"><?php echo esc_html($brand ?: 'InkMaster'); ?></div>
                <?php endif; ?>
            </div>

            <!-- Панель покупки -->
            <aside class="product-aside">
                <h1 class="product-title"><?php the_title(); ?></h1>
                <div class="product-meta-line">
                    <?php if ($sku) : ?><span class="product-sku">Артикул: <?php echo esc_html($sku); ?></span><?php endif; ?>
                    <?php if ($brand) : ?><span class="product-brand-tag"><?php echo esc_html($brand); ?></span><?php endif; ?>
                </div>

                <div class="product-availability <?php echo esc_attr($avail_class); ?>">
                    <span class="dot"></span><?php echo esc_html($availability_label); ?>
                </div>

                <?php if ($price) : ?>
                    <div class="product-price"><?php echo esc_html($price); ?> ₽</div>
                <?php endif; ?>
                <?php if (!$in_assortment) : ?>
                    <div class="product-reference">Позиция отсутствует в ассортименте — карточка носит справочный характер</div>
                <?php elseif (!$price) : ?>
                    <div class="product-reference">Справочная карточка: цену и наличие уточняйте у менеджера</div>
                <?php endif; ?>

                <?php if ($has_links) : ?>
                <div class="buy-buttons">
                    <?php foreach ($links as $l) :
                        if (!$l['url']) continue; ?>
                        <a class="buy-btn <?php echo esc_attr($l['cls']); ?>" href="<?php echo esc_url($l['url']); ?>"
                           <?php if ($l['external']) : ?>target="_blank" rel="noopener nofollow"<?php endif; ?>><?php echo esc_html($l['label']); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="product-quick-links">
                    <?php if ($props) : ?><a href="#characteristics">Все характеристики</a><?php endif; ?>
                    <?php if ($compatible) : ?><a href="#compatible">Совместимость с принтерами</a><?php endif; ?>
                    <a href="#description">Описание</a>
                </div>

                <div class="product-footnote">
                    <strong>Обратите внимание!</strong>
                    Сверяйте совместимость расходника: на рынке присутствует печатная техника параллельного импорта.
                </div>
            </aside>
        </div>

        <!-- Секции -->
        <?php if (get_the_content()) : ?>
        <section class="product-section" id="description">
            <h2 class="section-title-sm">Описание</h2>
            <div class="entry-content"><?php the_content(); ?></div>
        </section>
        <?php endif; ?>

        <?php if ($props) : ?>
        <section class="product-section" id="characteristics">
            <h2 class="section-title-sm">Характеристики</h2>
            <div class="table-scroll">
            <table class="props-table">
                <?php foreach ($props as $k => $v) : ?>
                    <tr><th><?php echo esc_html($k); ?></th><td><?php echo esc_html($v); ?></td></tr>
                <?php endforeach; ?>
            </table>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($compatible) : ?>
        <section class="product-section" id="compatible">
            <h2 class="section-title-sm">Совместимость с принтерами</h2>
            <div class="compat-chips">
                <?php foreach (array_map('trim', explode(',', $compatible)) as $model) :
                    if (!$model) continue; ?>
                    <span class="compat-chip"><?php echo esc_html($model); ?></span>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        <?php endwhile; ?>
    </div>
</main>
<?php get_footer(); ?>
