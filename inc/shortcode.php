<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;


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
                    <a href="javascript:void(0)" class="privilege-btn open-login-dialog">立即登录</a>
                </div>
            </div>
        </div>';
    }

    // 获取当前登录用户对象
    $user = wp_get_current_user();
    
    // 从用户元数据中获取会员等级
    $membership_level = get_user_meta($user->ID, 'membership_level', true);
    
    // 检查会员等级是否为 vip 或 svip
    if ($membership_level === 'vip' || $membership_level === 'svip') {
        // 如果是 VIP 或 SVIP，显示内容
        return '<div class="privilege-content-wrapper vip-required">' .
                    '<div class="privilege-indicator"><i class="fa-solid fa-lock"></i>VIP可见</div>'
                    . do_shortcode($content) . '</div>';
    }

    // 如果不是 VIP 或 SVIP，显示提示信息
    return '<div class="privilege-content-wrapper vip-required">
        <div class="privilege-indicator">VIP可见</div>
        <div class="privilege-content">
            <div class="privilege-title">
                <i class="fa-solid fa-gem"></i>此内容仅限VIP会员查看
            </div>
        </div>
    </div>';
}
add_shortcode('vip', 'vip_visible_shortcode');


/**
 * 评论后可见内容短代码
 * 用法: [comment]隐藏内容[/comment]
 */
function comment_visible_shortcode($atts, $content = null) {
    // 1. RSS / AJAX 中不处理
    if (is_feed() || wp_doing_ajax()) {
        return '';
    }

    // 2. 内容为空直接返回
    if (empty($content)) {
        return '';
    }

    global $post;
    if (empty($post->ID)) {
        return '';
    }

    $post_id = $post->ID;

    // 3. 管理员/博主始终可见
    if (current_user_can('edit_post', $post_id)) {
        return '<div class="privilege-content-wrapper comment-required">'
             . '<div class="privilege-indicator"><i class="fa-solid fa-lock-open"></i> 隐藏内容</div>'
             . do_shortcode($content)
             . '</div>';
    }

    // 4. 检查是否已评论（带缓存）
    $has_commented = _user_has_commented_post($post_id);

    // 5. 已评论 → 显示内容
    if ($has_commented) {
        return '<div class="privilege-content-wrapper comment-required">'
             . '<div class="privilege-indicator"><i class="fa-solid fa-lock-open"></i> 评论可见</div>'
             . do_shortcode($content)
             . '</div>';
    }

    // 6. 未登录 → 提示登录
    if (!is_user_logged_in()) {
        return '<div class="privilege-content-wrapper comment-required">
                    <div class="privilege-indicator"><i class="fa-solid fa-lock"></i> 评论可见</div>
                    <div class="privilege-content">
                        <div class="privilege-title"><i class="fa-solid fa-comment"></i>评论后可查看隐藏内容</div>
                        <div class="privilege-action">
                            <a href="javascript:void(0)" class="privilege-btn open-login-dialog">立即登录</a>
                        </div>
                    </div>
                </div>';
    }

    // 7. 已登录但未评论 → 提示评论
    return '<div class="privilege-content-wrapper comment-required">
                <div class="privilege-indicator"><i class="fa-solid fa-lock"></i> 评论可见</div>
                <div class="privilege-content">
                    <div class="privilege-title"><i class="fa-solid fa-comment"></i>评论后可查看隐藏内容</div>
                </div>
            </div>';
}
add_shortcode('comment', 'comment_visible_shortcode');

/**
 * 判断当前用户是否已评论指定文章（带请求级缓存）
 * 兼容登录用户和游客（通过 Cookie 中的邮箱匹配）
 */
function _user_has_commented_post($post_id) {
    static $cache = [];

    if (isset($cache[$post_id])) {
        return $cache[$post_id];
    }

    $email = '';

    if (is_user_logged_in()) {
        $email = wp_get_current_user()->user_email;
    } elseif (isset($_COOKIE['comment_author_email_' . COOKIEHASH])) {
        // 游客：从 WordPress 默认评论 Cookie 中获取邮箱
        $email = sanitize_email(str_replace('%40', '@', $_COOKIE['comment_author_email_' . COOKIEHASH]));
    }

    if (empty($email)) {
        $cache[$post_id] = false;
        return false;
    }

    // 只查1条，避免全表扫描
    $comments = get_comments([
        'post_id'      => $post_id,
        'author_email' => $email,
        'status'       => 'approve',
        'number'       => 1,       // ← 关键：只取1条，性能更好
        'count'        => false,   // ← 不需要 COUNT，直接判断结果
    ]);

    $cache[$post_id] = !empty($comments);
    return $cache[$post_id];
}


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

