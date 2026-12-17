<?php
/** Карточка товара InkMaster с кнопками маркетплейсов */
if (!defined('ABSPATH')) exit;
get_header();

$sku        = get_post_meta(get_the_ID(), '_sku', true);
$price      = get_post_meta(get_the_ID(), '_price', true);
$compatible = get_post_meta(get_the_ID(), '_compatible', true);
$links = [
    'ozon' => ['label' => 'Купить на Ozon',          'url' => get_post_meta(get_the_ID(), '_link_ozon', true), 'cls' => 'btn-ozon'],
    'wb'   => ['label' => 'Купить на Wildberries',   'url' => get_post_meta(get_the_ID(), '_link_wb', true),   'cls' => 'btn-wb'],
    'ym'   => ['label' => 'Купить на Яндекс.Маркет', 'url' => get_post_meta(get_the_ID(), '_link_ym', true),   'cls' => 'btn-ym'],
    'own'  => ['label' => 'Купить на ink-master',    'url' => get_post_meta(get_the_ID(), '_link_own', true),  'cls' => 'btn-own'],
];
?>
<main class="section">
    <div class="container">
        <?php while (have_posts()) : the_post(); ?>
        <nav class="breadcrumbs">
            <a href="<?php echo esc_url(home_url('/')); ?>">Главная</a> &nbsp;/&nbsp;
            <a href="<?php echo esc_url(home_url('/katalog/')); ?>">Каталог</a> &nbsp;/&nbsp; <?php the_title(); ?>
        </nav>
        <div class="product-card">
            <div class="product-media">
                <?php if (has_post_thumbnail()) : the_post_thumbnail('large'); else : ?>
                    <div class="product-noimg">InkMaster</div>
                <?php endif; ?>
            </div>
            <div class="product-info">
                <?php if ($sku) : ?><div class="product-sku">Артикул: <?php echo esc_html($sku); ?></div><?php endif; ?>
                <h1><?php the_title(); ?></h1>
                <?php if ($price) : ?>
                    <div class="product-price"><?php echo esc_html($price); ?> ₽</div>
                <?php else : ?>
                    <div class="product-reference">Справочная карточка: цену и наличие уточняйте у менеджера</div>
                <?php endif; ?>

                <?php $has_links = array_filter(array_column($links, 'url')); ?>
                <?php if ($has_links) : ?>
                <div class="buy-buttons">
                    <?php foreach ($links as $l) :
                        if (!$l['url']) continue; ?>
                        <a class="buy-btn <?php echo esc_attr($l['cls']); ?>" href="<?php echo esc_url($l['url']); ?>"
                           target="_blank" rel="noopener nofollow"><?php echo esc_html($l['label']); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($compatible) : ?>
                    <div class="product-compat">
                        <h4>Совместимые устройства</h4>
                        <p><?php echo esc_html($compatible); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="entry-content" style="margin-top:40px;">
            <?php the_content(); ?>
        </div>
        <?php endwhile; ?>
    </div>
</main>
<?php get_footer(); ?>
