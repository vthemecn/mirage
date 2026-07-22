<?php
if (!defined('ABSPATH')) exit;

/**
 * Template Name: Page
 * Template Post Type: page
 * 
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

get_header();
global $post;

$config = vt_get_config();

// 全宽显示
$full_width = get_post_meta($post->ID, '_vt_article_full_width', true);
$full_width_attribute = $full_width ? 'full-width' : '';
?>


<?php if(vt_get_config('breadcrumbs_enabled')):?>
    <div class="main-container" <?php echo esc_attr($full_width_attribute); ?> >
        <div class="main-widget">
            <?php echo get_breadcrumbs(); ?>
        </div>
    </div>
<?php endif;?>


<div class="main-container" <?php echo esc_attr($full_width_attribute); ?>>
    <div class="main-widget">
        <div class="article-widget">
            <div class="page-title">
                <?php the_title(); ?>
            </div>

            <div class="content-action">
                <?php if( current_user_can( 'manage_options' ) ): ?>
                    <?php $edit_url = esc_url(get_edit_post_link(get_the_ID())); ?>
                    <a href="<?php echo $edit_url; ?>" class="widget-action">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span><?php echo esc_html(__('Edit','vt')); ?></span>
                    </a>
                <?php endif ?>
            </div>

            <div class="page-content content-style">
                <?php
                if (have_posts()) {
                    while (have_posts()) {
                        the_post();
                        the_content();
                        // 支持页面内分页 <!--nextpage-->
                        wp_link_pages([
                            'before' => '<div class="page-pagination">',
                            'after'  => '</div>'
                        ]);
                    }
                }
                ?>
            </div>
        </div>
    </div><!-- .main-widget -->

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

