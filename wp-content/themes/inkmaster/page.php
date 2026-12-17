<?php
/** Универсальный шаблон страницы / записи */
if (!defined('ABSPATH')) exit;
get_header();
?>
<main class="section">
    <div class="container">
        <?php while (have_posts()) : the_post(); ?>
            <nav class="breadcrumbs">
                <a href="<?php echo esc_url(home_url('/')); ?>">Главная</a> &nbsp;/&nbsp; <?php the_title(); ?>
            </nav>
            <h1 class="section-title"><?php the_title(); ?></h1>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        <?php endwhile; ?>
    </div>
</main>
<?php get_footer(); ?>
