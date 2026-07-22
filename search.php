<?php
if (!defined('ABSPATH')) exit;

/**
 * 文章列表页 按类别请求帖子时，将使用类别模板
 * 
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */
get_header();
global $post;

/**
 * 分类页 Banner
 */
$vt_options = vt_get_config();

$full_width = 0;
$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

// 获取分类第一篇文章的缩略图或者图片
$banner_image = THEME_URL . '/assets/images/banner.jpg';
?>


<div class="banner" style="background-image: url(<?php echo esc_url($banner_image); ?>)">
    <div class="banner-container">
        <div class="title"><?php echo esc_html(__('Search','vt')); ?></div>
        <div class="description">
            <?php echo esc_html(__('Search','vt')); ?>
            "<?php echo esc_html(get_search_query()); ?>"
            <?php echo esc_html(__('results','vt')); ?>
        </div>
    </div>
</div>


<div class="main-container">
    <div class="main-widget">
        <?php if (have_posts()) : ?>
            <div class="media-list">
                <?php while (have_posts()) : the_post(); ?>
                    <?php $vt_post_type = get_post_meta( $post->ID, 'vt_post_type', true ); ?>
                    <?php get_template_part( 'templates/card' ); ?>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <div class="no-content">
                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/images/empty.png" alt="">
                <p><?php echo esc_html(__('Not content','vt')); ?></p>
            </div>
        <?php endif; ?>

        <?php
        $pagination = paginate_links([
            'current'   => $paged,
            'prev_text' => '<i class="fas fa-chevron-left"></i>',
            'next_text' => '<i class="fas fa-chevron-right"></i>',
            'type'      => 'list',
            'end_size'  => 2,
            'mid_size'  => 2,
        ]);
        ?>

        <div class="vt-captain-pagination pagination-container">
            <?php echo $pagination ?>
        </div>
    </div>


    <?php if(!$full_width):?>
        <div class="sider">
            <?php if ( is_active_sidebar( 'default-sidebar' ) ) { ?>
                <?php dynamic_sidebar( 'default-sidebar' ); ?>
            <?php } ?>

            <?php echo vt_theme_ad('ad_sidebar'); ?>
        </div>
    <?php endif; ?>
</div>


<?php get_footer(); ?>