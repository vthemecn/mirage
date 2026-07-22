<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;


/**
 * @param  $atts    shortcode 的各个参数
 * @param  $content 标签内的内容
 * @return          html string
 */
function test_shortcode($atts, $content = null){
    $args = shortcode_atts(array( "title" => '标题' ), $atts);
    $title = esc_html($args['title']);
    $inner = wp_kses_post($content);

    return '<div class="myshortcode">
            <h3>'. $title .'</h3>
            <p>'. $inner .'</p>
        </div>';
}
 
add_shortcode("test", "test_shortcode");


// 评论后可见内容
function comment_visible_shortcode($atts, $content = null) {
    if (is_feed() || wp_doing_ajax()) {
        return '';
    }
    
    if (is_user_logged_in()) {
        // 已登录用户：检查是否有评论
        global $current_user, $post;
        if ( empty($post->ID) ) return '';

        $user_email = $current_user->user_email;
        $comment_count = get_comments([
            'post_id' => $post->ID,
            'author_email' => $user_email,
            'count' => true,
            'status' => 'approve'
        ]);
        if ($comment_count > 0) {
            return '<div class="privilege-content-wrapper comment-required">
                        <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>评论可见</div>' . do_shortcode($content) . '</div>';
        }
    } else {
        // 未登录游客：检查当前会话是否在此文章发表过评论
        global $post;
        // if ( ! session_id() ) session_start();
        $session_key = 'comment_unlock_article_'.$post->ID;
        if ( !empty($_SESSION[$session_key]) ) {
            return '<div class="privilege-content-wrapper comment-required">
                        <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>评论可见</div>' . do_shortcode($content) . '</div>';
        }
    }

    return json_encode($_SESSION) . '<div class="privilege-content-wrapper comment-required">
        <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>评论可见</div>
        <div class="privilege-content">
            <div class="privilege-title">
                <i class="fa-solid fa-comment"></i>评论后可查看隐藏内容
            </div>
            <div class="privilege-action">
                <a href="javascript:void(0)" class="privilege-btn open-login-dialog">发表评论</a>
            </div>
        </div>
    </div>';
}
add_shortcode('comment', 'comment_visible_shortcode');


// 登录用户可见内容
function logged_in_visible_shortcode($atts, $content = null) {
    if (is_feed() || wp_doing_ajax()) {
        return '';
    }
    
    if (is_user_logged_in()) {
        return '<div class="privilege-content-wrapper login-required">
                    <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>登录可见</div>' . do_shortcode($content) . '</div>';
    } else {
        return '<div class="privilege-content-wrapper login-required">
            <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>登录可见</div>
            <div class="privilege-content">
                <div class="privilege-title">
                    <i class="fa-solid fa-lock"></i>本内容需登录后查看
                </div>
                <div class="privilege-action">
                    <a href="javascript:void(0)" class="privilege-btn open-login-dialog">立即登录</a>
                </div>
            </div>
        </div>';
    }
}
add_shortcode('login', 'logged_in_visible_shortcode');


// VIP用户或特定角色用户可见内容
function vip_visible_shortcode($atts, $content = null) {
    if (is_feed() || wp_doing_ajax()) {
        return '';
    }
    
    if (!is_user_logged_in()) {
        return '<div class="privilege-content-wrapper vip-required">
            <div class="privilege-indicator"><i class="fa-solid fa-lock"></i>VIP可见</div>
            <div class="privilege-content">
                <div class="privilege-title">
                    <i class="fa-solid fa-crown"></i>VIP会员专享内容
                </div>
                <div class="privilege-action">
                    <a href="javascript:void(0)" class="privilege-btn open-login-dialog">登录查看</a>
                </div>
            </div>
        </div>';
    }

    $user = wp_get_current_user();
    
    // 检查是否具有特定权限或角色
    $atts = shortcode_atts(array(
        'role' => '',
        'capability' => ''
    ), $atts);
    
    if (!empty($atts['role'])) {
        // 检查用户角色
        if (in_array($atts['role'], (array) $user->roles)) {
            return '<div class="privilege-content-wrapper vip-required">' . do_shortcode($content) . '</div>';
        }
    } elseif (!empty($atts['capability'])) {
        // 检查用户权限
        if (current_user_can($atts['capability'])) {
            return '<div class="privilege-content-wrapper vip-required">' . do_shortcode($content) . '</div>';
        }
    } else {
        // 默认检查用户是否具有特殊权限
        if (current_user_can('read_vip_content') || in_array('vip', (array) $user->roles) || in_array('administrator', (array) $user->roles)) {
            return '<div class="privilege-content-wrapper vip-required">
                        <div class="privilege-indicator">VIP可见</div>' . do_shortcode($content) . '</div>';
        }
    }

    return '<div class="privilege-content-wrapper vip-required">
        <div class="privilege-indicator">VIP可见</div>
        <div class="privilege-content">
            <div class="privilege-title">
                <i class="fa-solid fa-gem"></i>此内容仅限VIP会员查看
            </div>
            <div class="privilege-action">
                <a href="javascript:void(0)" class="privilege-btn open-login-dialog">登录升级</a>
            </div>
        </div>
    </div>';
}
add_shortcode('vip', 'vip_visible_shortcode');


function custom_clean_excerpt($content) {
    // 移除短代码及其内容，替换为提示
    $content = preg_replace('/\[login\].*?\[\/login\]/s', '[部分内容仅限登录用户查看]', $content);
    $content = preg_replace('/\[vip\].*?\[\/vip\]/s', '[部分内容仅限VIP用户查看]', $content);
    $content = preg_replace('/\[comment\].*?\[\/comment\]/s', '[部分内容评论后查看]', $content);
    
    // 移除其他短代码标签
    $content = strip_shortcodes($content);
    $content = wp_strip_all_tags($content);
    
    return trim($content);
}
add_filter('get_the_excerpt', 'custom_clean_excerpt', 5);


add_filter('the_excerpt', 'vt_clean_the_excerpt', 1);
function vt_clean_the_excerpt($content) {
    $protected = ['login', 'vip', 'comment'];

    // 循环移除保护短代码（简单场景可用；复杂嵌套短代码无法完美正则处理）
    foreach ($protected as $shortcode) {
        // 移除成对短代码内容
        $pattern = '/\[' . preg_quote($shortcode, '/') . '\].*?\[\/' . preg_quote($shortcode, '/') . '\]/s';
        while (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, '', $content);
        }
        // 移除孤立自闭合短代码
        $content = preg_replace('/\[' . preg_quote($shortcode, '/') . '\]/', '', $content);
    }

    $content = strip_shortcodes($content);
    $content = wp_strip_all_tags($content);

    return trim($content);
}


add_action('comment_post', function($comment_id, $approved, $commentdata){
    // 仅游客评论
    if( empty($commentdata['user_id']) ){
        if ( ! session_id() ) session_start();
        // 标记当前会话在此文章已评论
        $key = 'comment_unlock_article_'.$commentdata['comment_post_ID'];
        $_SESSION[$key] = true;
    }
},10,3);
