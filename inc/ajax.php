<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

/**
 * 检查用户登录状态
 */
add_action('wp_ajax_check_user_login_status', 'check_user_login_status');
add_action('wp_ajax_nopriv_check_user_login_status', 'check_user_login_status');

function check_user_login_status() {
    // 验证 nonce
    if (!wp_verify_nonce($_POST['nonce'], 'ajax_nonce')) {
        wp_send_json_error(['message' => __('Security verification failed','vt')]);
        return;
    }
    
    $user_id = get_current_user_id();
    $is_logged_in = $user_id > 0;
    
    wp_send_json_success([
        'is_logged_in' => $is_logged_in,
        'user_id' => $user_id
    ]);
}

/**
 * 喜欢功能 AJAX 处理
 */
add_action('wp_ajax_like_action', 'handle_like_action');
add_action('wp_ajax_nopriv_like_action', 'handle_like_action');

function handle_like_action() {
    // 验证 nonce
    if (!wp_verify_nonce($_POST['nonce'], 'ajax_nonce')) {
        wp_send_json_error(['message' => __('Security verification failed','vt')]);
    }

    // ========== 新增限流 5分钟最多10次 ==========
    $ip = get_real_client_ip();
    $rate_key = 'vt_like_limit_' . md5($ip);
    $count = get_transient($rate_key) ?: 0;
    if ($count >= 10) {
        wp_send_json_error(['message' => __('Too many operations, please try again later','vt')],429);
    }
    set_transient($rate_key, $count + 1, 300);

    $object_id = intval($_POST['object_id']);
    $action_type = sanitize_text_field($_POST['action_type']); // 'like' or 'unlike'
    
    if (!$object_id) {
        wp_send_json_error(['message' => 'Invalid object ID']);
        return;
    }
    
    global $wpdb;
    $user_id = get_current_user_id();
    $table_name = $wpdb->prefix . 'vt_star';

    // ========== 统一标识：登录=字符串user_id，游客=ip标识 ==========
    if ($user_id > 0) {
        $user_identifier = (string)$user_id;
    } else {
        $ip = get_real_client_ip();
        $user_identifier = 'ip_' . md5($ip . $_SERVER['HTTP_USER_AGENT']);
    }

    if ($action_type === 'like') {
        // 只用单一条件查询，移除错误 OR
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_name} WHERE user_id = %s AND object_id = %d AND type = 'like'",
            $user_identifier,
            $object_id
        ));
        
        if (!$existing) {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_identifier,
                    'object_id' => $object_id,
                    'type' => 'like',
                    'created_at' => current_time('mysql')
                ),
                array('%s', '%d', '%s', '%s')
            );
            
            if ($result !== false) {
                $like_count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'like'",
                    $object_id
                ));
                
                wp_send_json_success([
                    'message' => 'Liked',
                    'like_count' => $like_count,
                    'liked' => true
                ]);
            } else {
                wp_send_json_error(['message' => 'Like failed']);
            }
        } else {
            wp_send_json_success(['message' => 'Already Liked']);
        }
    } elseif ($action_type === 'unlike') {
        // 删除条件同样使用统一标识符，游客也可以取消点赞
        $result = $wpdb->delete(
            $table_name,
            array(
                'user_id' => $user_identifier,
                'object_id' => $object_id,
                'type' => 'like'
            ),
            array('%s', '%d', '%s')
        );
        
        if ($result !== false) {
            $like_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'like'",
                $object_id
            ));
            
            wp_send_json_success([
                'message' => 'Like removed',
                'like_count' => $like_count,
                'liked' => false,
                'can_unlike' => $user_id > 0
            ]);
        } else {
            wp_send_json_error(['message' => 'Unlike failed']);
        }
    } else {
        wp_send_json_error(['message' => 'Invalid action type']);
    }
}
/**
 * 收藏功能 AJAX 处理
 */
add_action('wp_ajax_star_action', 'handle_star_action');
// 注意：未登录用户禁止收藏，所以不添加 wp_ajax_nopriv_star_action

function handle_star_action() {
    // 验证 nonce
    if (!wp_verify_nonce($_POST['nonce'], 'ajax_nonce')) {
        wp_send_json_error(['message' => __('Security verification failed','vt')]);
        return;
    }
    
    // 检查用户是否登录
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
        wp_send_json_error(['message' => __('Please log in','vt')]);
        return;
    }
    
    $object_id = intval($_POST['object_id']);
    $action_type = sanitize_text_field($_POST['action_type']); // 'star' or 'unstar'
    
    if (!$object_id) {
        wp_send_json_error(['message' => __('Invalid object ID','vt')]);
        return;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'vt_star';
    
    if ($action_type === 'star') {
        // 检查是否已经收藏过
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_name} WHERE user_id = %d AND object_id = %d AND type = 'star'",
            $user_id, $object_id
        ));
        
        if (!$existing) {
            // 插入收藏记录
            $result = $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'object_id' => $object_id,
                    'type' => 'star',
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%d', '%s', '%s')
            );
            
            if ($result !== false) {
                // 获取收藏总数
                $star_count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'star'",
                    $object_id
                ));
                
                wp_send_json_success([
                    'message' => __('Operation Succeeded','vt'),
                    'star_count' => $star_count,
                    'starred' => true
                ]);
            } else {
                wp_send_json_error(['message' => __('Operation Failed','vt')]);
            }
        } else {
            wp_send_json_success(['message' => __('Already Starred','vt') ]);
        }
    } elseif ($action_type === 'unstar') {
        // 取消收藏
        $result = $wpdb->delete(
            $table_name,
            array(
                'user_id' => $user_id,
                'object_id' => $object_id,
                'type' => 'star'
            ),
            array('%d', '%d', '%s')
        );
        
        if ($result !== false) {
            // 获取收藏总数
            $star_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'star'",
                $object_id
            ));
            
            wp_send_json_success([
                'message' => __('Operation Succeeded','vt'),
                'star_count' => $star_count,
                'starred' => false
            ]);
        } else {
            wp_send_json_error(['message' => __('Operation Failed','vt')]);
        }
    } else {
        wp_send_json_error(['message' => __('Invalid action type','vt')]);
    }
}


/**
 * 获取喜欢状态，未启用
 */
add_action('wp_ajax_get_like_status', 'get_like_status');
add_action('wp_ajax_nopriv_get_like_status', 'get_like_status');

function get_like_status() {
    $object_id = intval($_POST['object_id']);
    
    if (!$object_id) {
        wp_send_json_error(['message' => __('Invalid object ID', 'vt')]);
        return;
    }
    
    global $wpdb;
    $user_id = get_current_user_id();
    $table_name = $wpdb->prefix . 'vt_star';
    
    // 获取喜欢总数
    $like_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'like'",
        $object_id
    ));
    
    // 检查当前用户是否已喜欢（包括未登录用户）
    $is_liked = false;
    if ($user_id > 0) {
        // 登录用户检查
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_name} WHERE user_id = %d AND object_id = %d AND type = 'like'",
            $user_id, $object_id
        ));
        $is_liked = !empty($existing);
    } else {
        // 未登录用户检查（基于IP和User-Agent）
        $ip = get_real_client_ip();
        $user_identifier = 'ip_' . md5($ip . $_SERVER['HTTP_USER_AGENT']);
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_name} WHERE user_id = %s AND object_id = %d AND type = 'like'",
            $user_identifier, $object_id
        ));
        $is_liked = !empty($existing);
    }

    update_post_meta($object_id, '_likes_count', $like_count);
    
    wp_send_json_success([
        'like_count' => $like_count,
        'is_liked' => $is_liked,
        'can_unlike' => $user_id > 0 // 只有登录用户可以取消喜欢
    ]);
}

/**
 * 获取收藏状态，未启用
 */
add_action('wp_ajax_get_star_status', 'get_star_status');
// 注意：未登录用户禁止收藏，所以不添加 wp_ajax_nopriv_get_star_status

function get_star_status() {
    $object_id = intval($_POST['object_id']);
    
    if (!$object_id) {
        wp_send_json_error(['message' => __('Invalid object ID', 'vt')]);
        return;
    }
    
    // 检查用户是否登录
    $user_id = get_current_user_id();
    if ($user_id <= 0) {
        wp_send_json_success([
            'star_count' => 0,
            'is_starred' => false,
            'can_star' => false
        ]);
        return;
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'vt_star';
    
    // 获取收藏总数
    $star_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table_name} WHERE object_id = %d AND type = 'star'",
        $object_id
    ));
    
    // 检查当前用户是否已收藏
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$table_name} WHERE user_id = %d AND object_id = %d AND type = 'star'",
        $user_id, $object_id
    ));
    $is_starred = !empty($existing);
    
    wp_send_json_success([
        'star_count' => $star_count,
        'is_starred' => $is_starred,
        'can_star' => true // 登录用户都可以收藏
    ]);
}



/**
 * 评论提交 AJAX（完全安全加固版）
 */
add_action('wp_ajax_nopriv_custom_submit_comment', 'vt_comment_submit');
add_action('wp_ajax_custom_submit_comment', 'vt_comment_submit');
function vt_comment_submit() {
    // 1. 独立专属 Nonce 防止 CSRF 跨操作劫持
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ajax_submit_comment')) {
        wp_send_json_error([
            'message' => __('Security verification failed, please refresh the page and try again.', 'vt')
        ], 403);
    }

    // 限流 5分钟5次
    $key = 'vt_submit_limit_' . md5(get_real_client_ip());
    $count = get_transient($key) ?: 0;
    if ($count >= 500) {
        wp_send_json_error([
            'message' => __('Comment posted too fast. Please wait.', 'vt')
        ], 429);
    }
    set_transient($key, $count + 1, 60*5);

    // 2. 强净化所有输入字段（杜绝恶意入库）
    $raw = wp_unslash($_POST);
    $clean_post = [];
    $clean_post['comment_post_ID'] = absint($raw['comment_post_ID'] ?? get_the_ID());
    $clean_post['comment_parent']   = absint($raw['comment_parent'] ?? 0);
    $clean_post['author']          = sanitize_text_field($raw['author'] ?? '');
    $clean_post['email']           = sanitize_email($raw['email'] ?? '');
    $clean_post['url']             = esc_url_raw($raw['url'] ?? '');
    $clean_post['comment']         = sanitize_textarea_field($raw['comment'] ?? '');

    // 3. 字数校验
    $max_length = 1000;
    $content_length = mb_strlen($clean_post['comment'], 'UTF-8');
    if ($content_length < 1) {
        wp_send_json_error(['message' => __('Comment cannot be empty.', 'vt')]);
    }
    if ($content_length > $max_length) {
        wp_send_json_error([
            'message' => sprintf(__('Comment cannot exceed %d characters.', 'vt'), $max_length)
        ]);
    }

    // 4. WP 原生提交
    $comment = wp_handle_comment_submission($clean_post);
    if (is_wp_error($comment)) {
        wp_send_json_error([
            'code' => $comment->get_error_code(),
            'message' => $comment->get_error_message()
        ], 400);
    }

    $user = wp_get_current_user();
    // 访客写入评论Cookie
    if (empty($user->ID) && apply_filters('comment_cookies_consent', true, $comment, $user)) {
        wp_set_comment_cookies($comment, $user);
    }

    // 审核提示文案
    $status_msg = $comment->comment_approved === '1'
        ? __('Comment published successfully!', 'vt')
        : __('Comment submitted successfully, waiting for administrator review.', 'vt');

    $comment_id = $comment->comment_ID;
    $nickname = get_user_meta($comment->user_id, 'nickname', true);
    $display_name = $nickname ? $nickname : get_comment_author($comment_id);

    // 【核心修复】所有返回前端字段强制转义，彻底杜绝存储型XSS
    $response_data = [
        'message'    => $status_msg,
        'comment_id' => $comment_id,
        'approved'   => $comment->comment_approved,
        'author'     => [
            'name'   => esc_html($display_name),
            'url'    => esc_url(get_comment_author_url($comment_id)),
            'avatar' => get_avatar($comment->user_id, 60)
        ],
        'date'       => esc_html(get_comment_date('Y-m-d H:i', $comment_id)),
        'content'    => esc_html(get_comment_text($comment_id)),
        'user_id'    => $comment->user_id,
        'delete_nonce' => wp_create_nonce('ajax_delete_comment')
    ];

    wp_send_json_success($response_data);
}


/**
 * 评论删除 AJAX（完全安全加固版）
 */
add_action('wp_ajax_delete_comment', 'handle_delete_comment');
function handle_delete_comment() {
    // 1. 独立删除专用 Nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ajax_delete_comment')) {
        wp_send_json_error(['message' => __('Security verification failed', 'vt')]);
    }

    $comment_id = absint($_POST['comment_id'] ?? 0);
    $user_id = get_current_user_id();

    // 未登录拦截
    if ($user_id <= 0) {
        wp_send_json_error(['message' => __('Please log in','vt')]);
    }

    // 评论存在校验
    $comment = get_comment($comment_id);
    if (!$comment) {
        wp_send_json_error(['message' => __('Comment does not exist', 'vt')]);
    }

    // 防止越权：只能删自己的评论
    if ((int)$comment->user_id !== $user_id) {
        wp_send_json_error(['message' => __('No permission to delete this comment', 'vt')]);
    }

    // 防止遍历非法文章评论
    $post = get_post($comment->comment_post_ID);
    if (!$post || $post->post_status !== 'publish') {
        wp_send_json_error(['message' => __('Illegal comment', 'vt')]);
    }

    // 永久删除评论
    $result = wp_delete_comment($comment_id, true);
    if ($result) {
        wp_send_json_success(['message' => __('Comment deleted successfully', 'vt')]);
    } else {
        wp_send_json_error(['message' => __('Delete failed', 'vt')]);
    }
}


/* 评论排序 */
// 平台	      添加位置	评论排序
// WordPress 默认	底部	正序（旧→新）
// Facebook	顶部	倒序（新→旧）
// YouTube	顶部	倒序（新→旧）
// 知乎评论	底部	正序（旧→新）
// Twitter	顶部	倒序（新→旧）
// 微信公众号	底部	正序（旧→新）

