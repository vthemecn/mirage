<?php
if (!defined('ABSPATH')) exit;

/**
 * 文章列表页 按类别请求帖子时，将使用类别模板
 * 
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

get_header();

$category = get_term($cat);
// 防止分类不存在报错
if ( empty($category) || is_wp_error($category) ) {
    get_template_part( '404' );
    get_footer();
    return;
}

$full_width = get_term_meta( $cat, 'vt_full_width', true );
$full_width_class = $full_width==1 ? 'full-width' : '';

$vt_list_type = get_term_meta( $cat, 'vt_list_type', true );
$vt_list_type_class = '';
if($vt_list_type > 0){
    $vt_columns_num = vt_get_config('vt_columns', 3);
    $vt_list_type_class = 'vt-column vt-column-' . $vt_columns_num;
}

// 获取分类第一篇文章的缩略图或者图片
$banner_image = get_template_directory_uri() . '/assets/images/banner.jpg';

$term_meta_thumbnail = get_term_meta($cat, 'vt-thumbnail', true);
if($term_meta_thumbnail){
    $banner_image = $term_meta_thumbnail;
} else {
    $args = array(
        'cat' => $cat,
        'orderby' => array("menu_order" => "desc",'date' => "desc"),
        'posts_per_page'=>1
    );
    $query_posts = new WP_Query($args);
    if($query_posts->posts){
        $thumbnail = wp_get_attachment_image_src(get_post_thumbnail_id($query_posts->posts[0]->ID), 'medium');
        $banner_image = $thumbnail ? $thumbnail[0] : $banner_image;
    }
}
?>


<div class="banner" style="background-image: url(<?php echo esc_url($banner_image); ?>)">
    <div class="banner-container">
        <div class="title"><?php echo esc_html($category->name); ?></div>
        <?php if(!empty($category->description)): ?>
            <div class="description"><?php echo wp_kses_post($category->description); ?></div>
        <?php endif; ?>
    </div>
</div>


<div class="main-container" class="<?php echo esc_attr($full_width_class); ?>">
    <div class="main-widget">
        <?php
        // 获取基础参数
        $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
        $posts_per_page = get_option('posts_per_page');
        
        // 单一主循环 + ignore_sticky_posts => 1
        // 使用单一查询获取所有文章，并通过设置ignore_sticky_posts => 1来忽略置顶文章的特殊排序行为
        $main_args = array(
            'cat' => $cat,
            'posts_per_page' => $posts_per_page,
            'ignore_sticky_posts' => 1,  // 忽略置顶文章的特殊排序行为
            'orderby' => 'date',
            'order' => 'DESC',
            'paged' => $paged
        );

        $main_query = new WP_Query($main_args);
        ?>

        <div class="media-list <?php echo esc_attr($vt_list_type_class); ?>">
            <?php 
            if ($main_query->have_posts()) {
                while ($main_query->have_posts()) { 
                    $main_query->the_post(); 
                    $vt_post_type = get_post_meta(get_the_ID(), 'vt_post_type', true);
                    get_template_part('templates/card');
                }
            } else if ($paged == 1) {
            ?>
                <div class="no-content">
                    <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/images/empty.png" alt="">
                    <p><?php echo esc_html(__('Not content','vt')); ?></p>
                </div>
            <?php 
            }
            wp_reset_postdata();
            ?>  
        </div>

        <?php
        $pagination = paginate_links([
            'current'   => $paged,
            'total'     => $main_query->max_num_pages,
            'prev_text' => '<i class="fas fa-chevron-left"></i>',
            'next_text' => '<i class="fas fa-chevron-right"></i>',
            'type'      => 'list',
            'end_size'  => 2,
            'mid_size'  => 2,
        ]);
        ?>

        <div class="vt-captain-pagination pagination-container">
            <?php echo $pagination; ?>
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