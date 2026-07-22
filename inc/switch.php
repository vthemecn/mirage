<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

/**
 * 主题启用和切换时执行的操作
 */

// 主题启用执行
add_action('after_switch_theme', 'vt_after_switch_action');
function vt_after_switch_action()
{
    /**
     * 创建数据表
     */
    global $wpdb;

    // 创建收藏表
    $table_name = $wpdb->prefix . "vt_star";
    // 移除不安全的 show tables 查询，dbDelta 自带幂等能力，表存在不会重复创建
    $sql = "CREATE TABLE `" . $table_name . "` ( 
                `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `user_id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
                `object_id` bigint(20) NOT NULL DEFAULT '0' COMMENT '相关文章或者评论的ID',
                `type` varchar(10) NOT NULL COMMENT 'like 喜欢、star 收藏等',
                `created_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
                PRIMARY KEY (`id`),
                KEY `type` (`type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    require_once(ABSPATH . "wp-admin/includes/upgrade.php");
    dbDelta($sql);


    /**
     * 创建侧边小工具
     */
    // 增加初始化标记，只执行一次，避免覆盖用户已经手动调整过的小部件配置
    if ( get_option('vt_widget_init_finished') !== 'yes' ) {
        $sidebars_widgets = get_option('sidebars_widgets', []);
        if(!isset($sidebars_widgets['default-sidebar']) || !$sidebars_widgets['default-sidebar']) {
            $new_widgets = array(
                'wp_inactive_widgets' => [],
                'default-sidebar' => array(
                    'hot-list-2',
                    'image-article-list-2',
                    'tags-widget-2'
                ),
                'posts-sidebar' => array(
                    'user-widget-3',
                    'image-article-list-3',
                    'tags-widget-3'
                ),
                'array_version' => 3
            );
            update_option('sidebars_widgets', $new_widgets);
            
            // 添加小工具的数据
            $widget = get_option('widget_image-article-list', []);
            $widget = $widget ? $widget : [];
            $widget[2] = array('title' => '', 'posts_per_page'=>'', 'cat_id'=>'');
            $widget[3] = array('title' => '');
            update_option('widget_image-article-list', $widget);

            $widget = get_option('widget_hot-list', []);
            $widget = $widget ? $widget : [];
            $widget[2] = array('title' => '');
            update_option('widget_hot-list', $widget);

            $widget = get_option('widget_tags-widget', []);
            $widget = $widget ? $widget : [];
            $widget[2] = array('title' => '');
            $widget[3] = array('title' => '');
            update_option('widget_tags-widget', $widget);

            $widget = get_option('widget_user-widget', []);
            $widget = $widget ? $widget : [];
            $widget[3] = array('title' => '');
            update_option('widget_user-widget', $widget);
        }
        // 标记初始化完成，后续切换主题不再重复执行侧边栏初始化
        update_option('vt_widget_init_finished', 'yes');
    }
}

// 切换其他主题以后，执行
// add_action('switch_theme', 'rt_switch_action');
// function rt_switch_action()
// {

// }