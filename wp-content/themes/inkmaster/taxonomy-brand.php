<?php
/** Список товаров (архив категории / все товары) */
if (!defined('ABSPATH')) exit;
get_header();
?>
<main class="section">
    <div class="container">
        <div class="cat-header">
            <?php
            $thumb_id = get_term_meta(get_queried_object_id(), 'thumbnail_id', true);
            if ($thumb_id) : ?>
                <div class="cat-cover"><?php echo wp_get_attachment_image($thumb_id, 'medium'); ?></div>
            <?php endif; ?>
            <div class="cat-heading">
                <h1 class="section-title"><?php single_term_title(); ?></h1>
                <?php if (term_description()) : ?><div class="cat-desc"><?php echo term_description(); ?></div><?php endif; ?>
            </div>
        </div>

        <?php
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => get_queried_object_id()]);
        if (is_wp_error($terms)) $terms = [];
        if (!$terms) $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0]);
        if (!is_wp_error($terms) && $terms && is_tax('product_cat') && get_queried_object()->parent == 0) : ?>
            <div class="cat-grid" style="margin:24px 0 40px;">
                <?php foreach ($terms as $t) : ?>
                    <a class="cat-tile" href="<?php echo esc_url(get_term_link($t)); ?>"><?php echo esc_html($t->name); ?>
                        <small><?php echo esc_html($t->count); ?> тов.</small></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (have_posts()) : ?>
            <div class="product-grid">
                <?php while (have_posts()) : the_post();
                    $price      = get_post_meta(get_the_ID(), '_price', true);
                    $assortment = get_post_meta(get_the_ID(), '_assortment', true);
                    $in_assortment = $assortment === '' || $assortment === 'В наличии' || $assortment === 'Под заказ';
                    $ozon  = get_post_meta(get_the_ID(), '_link_ozon', true);
                    $wb    = get_post_meta(get_the_ID(), '_link_wb', true);
                    $ym    = get_post_meta(get_the_ID(), '_link_ym', true);
                    $own   = get_post_meta(get_the_ID(), '_link_own', true);
                    $show_buy = $in_assortment && ($ozon || $wb || $ym || $own);
                ?>
                    <article class="product-tile">
                        <a class="product-tile-img" href="<?php the_permalink(); ?>">
                            <?php if (has_post_thumbnail()) : the_post_thumbnail('medium'); else : ?><span>InkMaster</span><?php endif; ?>
                        </a>
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <?php if ($price) : ?>
                            <div class="product-price"><?php echo esc_html($price); ?> ₽</div>
                        <?php endif; ?>
                        <?php if ($assortment && !$in_assortment) : ?>
                            <div class="product-ref-sm">Нет в наличии · справочная карточка</div>
                        <?php elseif (!$show_buy) : ?>
                            <div class="product-ref-sm">Справочная карточка</div>
                        <?php endif; ?>
                        <?php if ($show_buy) : ?>
                        <div class="buy-buttons buy-buttons-sm">
                            <?php if ($ozon) : ?><a class="buy-btn btn-ozon" href="<?php echo esc_url($ozon); ?>" target="_blank" rel="noopener nofollow">Ozon</a><?php endif; ?>
                            <?php if ($wb) : ?><a class="buy-btn btn-wb" href="<?php echo esc_url($wb); ?>" target="_blank" rel="noopener nofollow">Wildberries</a><?php endif; ?>
                            <?php if ($ym) : ?><a class="buy-btn btn-ym" href="<?php echo esc_url($ym); ?>" target="_blank" rel="noopener nofollow">Яндекс.Маркет</a><?php endif; ?>
                            <?php if ($own) : ?><a class="buy-btn btn-own" href="<?php echo esc_url($own); ?>" target="_blank" rel="noopener nofollow">ink-master</a><?php endif; ?>
                        </div>
                        <?php else : ?>
                            <a class="product-more-link" href="<?php the_permalink(); ?>">Совместимость →</a>
                        <?php endif; ?>
                    </article>
                <?php endwhile; ?>
            </div>
            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <p>Товары в этом разделе скоро появятся.</p>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
