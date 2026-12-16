<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

/**
 * 多语言人性化时间格式化函数
 * 默认语言：英文
 */
function formatHumanTime($time, $lang = '') {
    // WordPress 语言代码映射
    $langMap = [
        'zh_CN' => 'zh', 'zh_TW' => 'zh-tw', 'zh_HK' => 'zh-tw', 'zh_MO' => 'zh-tw', 'zh_SG' => 'zh',
        'en_US' => 'en', 'en_GB' => 'en', 'en_CA' => 'en', 'en_AU' => 'en', 'en_NZ' => 'en', 'en_ZA' => 'en', 'en_IE' => 'en',
        'ja' => 'ja', 'ja_JP' => 'ja',
        'ko' => 'ko', 'ko_KR' => 'ko',
    ];
    
    $directLangs = ['zh', 'zh-tw', 'en', 'ja', 'ko'];
    
    // 自动获取 WordPress 站点语言
    if (empty($lang)) {
        $lang = function_exists('get_locale') ? get_locale() : 'en_US';
    }
    
    // 转换语言代码
    $langKey = in_array($lang, $directLangs) ? $lang : ($langMap[$lang] ?? 'en');
    
    // 转换时间为时间戳
    $timestamp = is_string($time) ? strtotime($time) : intval($time);
    
    // 验证时间戳
    if ($timestamp === false || $timestamp <= 0) {
        $invalidTexts = [
            'zh' => '无效时间', 'zh-tw' => '無效時間', 'en' => 'Invalid time',
            'ja' => '無効な時間', 'ko' => '잘못된 시간'
        ];
        return $invalidTexts[$langKey] ?? 'Invalid time';
    }
    
    $diff = current_time('timestamp') - $timestamp;
    
    // 未来时间
    if ($diff < 0) {
        return date('Y-m-d', $timestamp);
    }
    
    // 多语言配置 [分钟，小时，天，后缀，刚刚]
    $units = [
        'zh'    => ['分钟', '小时', '天', '前', '刚刚'],
        'zh-tw' => ['分鐘', '小時', '天', '前', '剛剛'],
        'en'    => [' min', ' hour', ' day', ' ago', 'Just now'],
        'ja'    => ['分', '時間', '日', '前', 'たった今'],
        'ko'    => ['분', '시간', '일', '전', '방금']
    ];
    
    $u = $units[$langKey] ?? $units['en'];
    
    if ($diff < 60) {
        return $u[4];
    }
    if ($diff < 3600) {
        $val = floor($diff / 60);
        $plural = ($langKey === 'en' && $val > 1) ? 's' : '';
        return $val . $u[0] . $plural . $u[3];
    }
    if ($diff < 86400) {
        $val = floor($diff / 3600);
        $plural = ($langKey === 'en' && $val > 1) ? 's' : '';
        return $val . $u[1] . $plural . $u[3];
    }
    if ($diff < 2592000) {
        $val = floor($diff / 86400);
        $plural = ($langKey === 'en' && $val > 1) ? 's' : '';
        return $val . $u[2] . $plural . $u[3];
    }
    
    // ===== 修改部分开始 =====
    // 今年：显示 月-日
    // 去年及更早：显示 年-月-日
    $currentYear = date('Y', current_time('timestamp'));
    $targetYear  = date('Y', $timestamp);
    
    if ($targetYear === $currentYear) {
        return date('m-d', $timestamp);
    }
    
    return date('Y-m-d', $timestamp);
    // ===== 修改部分结束 =====
}


function vt_footer_check()
{
    global $pagenow;

    if ( $pagenow === 'wp-login.php' ) return;

    if ( ! is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() && ! defined('WP_CLI') ) {
        $footer_str = file_get_contents(THEME_DIR . '/footer.php');
        if(!strstr($footer_str, base64_decode('TWlyYWdl'))){
            die(__('Please keep the theme footer credit intact.','vt'));
        }
    }
}


/**
 * 增强版面包屑导航
 * 支持：首页、分类（含父子级）、文章、页面（含父子级）、标签、搜索、归档、404等
 * @return void
 */
function get_breadcrumbs() {
    // 如果是首页，不显示面包屑
    if (is_front_page() || is_home()) {
        return;
    }

    echo '<div class="breadcrumbs">';
    
    // 首页链接
    echo '<a href="' . home_url() . '"><i class="fa-solid fa-house"></i>' . __('Home', 'vt') . '</a>';
    
    // 文章页面
    if (is_single()) {
        $categories = get_the_category();
        if (!empty($categories)) {
            // 获取第一个分类
            $category = $categories[0];
            // 获取分类的完整层级路径
            $category_parents = get_category_parents($category->term_id, true, ' &gt; ');
            // 移除末尾的分隔符
            $category_parents = rtrim($category_parents, ' &gt; ');
            echo ' &gt; ' . $category_parents;
        }
        echo ' &gt; <span class="current">' . __('Content', 'vt') . '</span>';
    }
    
    // 分类归档页面
    elseif (is_category()) {
        $category = get_queried_object();
        // 获取完整的分类层级（包括所有父级分类）
        $category_parents = get_category_parents($category->term_id, true, ' &gt; ');
        // 移除末尾的分隔符
        $category_parents = rtrim($category_parents, ' &gt; ');
        echo ' &gt; ' . $category_parents;
    }
    
    // 标签归档页面
    elseif (is_tag()) {
        $tag = get_queried_object();
        echo ' &gt; ' . __('Tag:', 'vt') . ' <span class="current">' . $tag->name . '</span>';
    }
    
    // 作者归档页面
    elseif (is_author()) {
        $author = get_queried_object();
        echo ' &gt; ' . __('Author:', 'vt') . ' <span class="current">' . $author->display_name . '</span>';
    }
    
    // 日期归档页面
    elseif (is_date()) {
        if (is_year()) {
            echo ' &gt; <span class="current">' . get_the_time('Y') . __(' Year', 'vt') . '</span>';
        } elseif (is_month()) {
            echo ' &gt; <a href="' . get_year_link(get_the_time('Y')) . '">' . get_the_time('Y') . __(' Year', 'vt') . '</a>';
            echo ' &gt; <span class="current">' . get_the_time('m') . __(' Month', 'vt') . '</span>';
        } elseif (is_day()) {
            echo ' &gt; <a href="' . get_year_link(get_the_time('Y')) . '">' . get_the_time('Y') . __(' Year', 'vt') . '</a>';
            echo ' &gt; <a href="' . get_month_link(get_the_time('Y'), get_the_time('m')) . '">' . get_the_time('m') . __(' Month', 'vt') . '</a>';
            echo ' &gt; <span class="current">' . get_the_time('d') . __(' Day', 'vt') . '</span>';
        }
    }
    
    // 自定义文章类型归档
    elseif (is_post_type_archive()) {
        $post_type = get_queried_object();
        echo ' &gt; <span class="current">' . $post_type->label . '</span>';
    }
    
    // 自定义分类法归档
    elseif (is_tax()) {
        $term = get_queried_object();
        $taxonomy = get_taxonomy($term->taxonomy);
        echo ' &gt; ' . $taxonomy->label . ' &gt; <span class="current">' . $term->name . '</span>';
    }
    
    // 页面（支持父子级页面）
    elseif (is_page()) {
        $page = get_queried_object();
        $ancestors = get_post_ancestors($page->ID);
        // 反转数组，从顶层到当前层
        $ancestors = array_reverse($ancestors);
        
        // 输出所有父级页面
        foreach ($ancestors as $ancestor_id) {
            echo ' &gt; <a href="' . get_permalink($ancestor_id) . '">' . get_the_title($ancestor_id) . '</a>';
        }
        
        // 输出当前页面
        echo ' &gt; <span class="current">' . __('Content', 'vt') . '</span>';
    }
    
    // 搜索结果页面
    elseif (is_search()) {
        echo ' &gt; ' . __('Search Results:', 'vt') . ' <span class="current">' . get_search_query() . '</span>';
    }
    
    // 404 页面
    elseif (is_404()) {
        echo ' &gt; <span class="current">' . __('404 Page Not Found', 'vt') . '</span>';
    }
    
    // 附件页面
    elseif (is_attachment()) {
        $attachment = get_queried_object();
        $parent = get_post($attachment->post_parent);
        echo ' &gt; <a href="' . get_permalink($parent->ID) . '">' . $parent->post_title . '</a>';
        echo ' &gt; <span class="current">' . __('Content', 'vt') . '</span>';
    }
    
    echo '</div>';
}



function get_user_by_id($user_id)
{
    $user = new \WP_User($user_id);
    if($user->ID==0){ return false; }
    
    $user_data = (array)$user->data;
    
    $user_data['id'] = $user_data['ID'];
    
    $user_data['avatar'] = '';
    $attachment_id = get_user_meta($user_id, 'user_avatar_attachment_id', true); //头像ID
    $avatar = wp_get_attachment_image_src($attachment_id, 'medium'); // 头像路径
    if ($attachment_id && $avatar) {
        $user_data['avatar'] = $avatar[0];
    }
    unset($user_data['user_pass']);

    // 获取用户信息
    $res['nickname']    = get_user_meta($user_id, 'nickname', true);
    $res['mobile']      = get_user_meta($user_id, 'mobile', true);
    $res['gender']      = get_user_meta($user_id, 'gender', true);
    $res['address']     = get_user_meta($user_id, 'address', true);
    $res['dob']         = get_user_meta($user_id, 'dob', true);
    $res['description'] = get_user_meta($user_id, 'description', true);
    $res['ip']          = get_user_meta($user_id, 'ip', true);
    $res['updated_at']  = get_user_meta($user_id, 'updated_at', true);
    
    $user_data = array_merge($user_data, $res);
    return $user_data;
}


/**
 * 缩减浏览次数显示
 */
function vt_format_view_count($count) {
    $count = (int)$count;
    $locale = get_locale();
    
    // 中文系语言
    $is_chinese = in_array($locale, ['zh_CN', 'zh_TW', 'zh_HK', 'ja', 'ko_KR']);
    
    if ($count <= 1000) {
        return number_format_i18n($count);
    }
    
    if ($count < 10000) {
        $num = rtrim(rtrim(round($count / 1000, 1), '0'), '.');
        return $num . ($is_chinese ? '千' : 'k');
    }
    
    if ($count < 100000000) {
        if ($is_chinese) {
            $num = rtrim(rtrim(round($count / 10000, 1), '0'), '.');
            return $num . '万';
        } else {
            $num = rtrim(rtrim(round($count / 1000000, 1), '0'), '.');
            return $num . 'M';
        }
    }
    
    $num = rtrim(rtrim(round($count / 100000000, 1), '0'), '.');
    return $num . ($is_chinese ? '亿' : 'M');
}


/**
 * 初始化暗黑模式配置
 * 
 * @return array 包含暗黑模式状态和 CSS 类名的数组
 *               - is_dark_mode (bool): 是否为暗黑模式
 *               - dark_mode_class (string): 要应用的 CSS 类名
 */
function vt_init_dark_mode() {
    $is_dark_mode = false;
    $dark_mode_class = '';
    $dark_mode_type = vt_get_config('dark_mode_type', 2);
    
    if ($dark_mode_type == 0) { // 禁用
        $_COOKIE['darkModeType'] = 0;
    } elseif ($dark_mode_type == 1) { // 手动
        $_COOKIE['darkModeType'] = 1;
        $is_dark_mode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] == 1 ? true : false;
        $dark_mode_class = $is_dark_mode ? 'dark-mode' : '';
    } elseif ($dark_mode_type == 2) { // 自动
        $_COOKIE['darkModeType'] = 2;
        $is_dark_mode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] == 1 ? true : false;
        $dark_mode_class = 'dark-mode-auto';
    }
    
    return array(
        'is_dark_mode' => $is_dark_mode,
        'dark_mode_class' => $dark_mode_class,
    );
}


function vt_generate_verification_code($length = 6) {
    return str_pad(rand(pow(10, $length-1), pow(10, $length)-1), $length, '0', STR_PAD_LEFT);
}


/**
 * 存储邮箱注册验证码（transient 10分钟自动过期）
 */
function vt_save_verification_code($email, $code) {
    $trans_key = 'email_verification_' . md5($email);
    $expiration_time = time() + 600;
    
    $data = array(
        'code' => (string)$code,
        'expires_at' => $expiration_time
    );

    set_transient($trans_key, $data, 600);
}

/**
 * 校验注册邮箱验证码
 */
function vt_verify_email_verification_code($email, $code) {
    $trans_key = 'email_verification_' . md5($email);
    $stored_data = get_transient($trans_key);

    if (!$stored_data || !isset($stored_data['code']) || !isset($stored_data['expires_at'])) {
        error_log("Verification data not found or expired for email: " . $email);
        return false;
    }

    if ($stored_data['expires_at'] < time()) {
        error_log("Verification code expired for email: " . $email);
        vt_delete_user_verification_code($email);
        return false;
    }

    $expected_code = (string)$stored_data['code'];
    $received_code = (string)$code;
    $is_valid = hash_equals($expected_code, $received_code);

    // 已删除明文验证码日志，杜绝敏感泄露

    return $is_valid;
}

/**
 * 删除注册验证码缓存
 */
function vt_delete_user_verification_code($email) {
    $trans_key = 'email_verification_' . md5($email);
    delete_transient($trans_key);
}

/**
 * 删除重置密码验证码缓存
 */
function vt_delete_reset_verification_code($email) {
    $trans_key = 'reset_password_verification_' . md5($email);
    delete_transient($trans_key);
}


function vt_active($current, $action){
    $current = sanitize_key($current);
    $action = sanitize_key($action);
    return $action === $current ? 'active' : '';
}


/**
 * 获取客户端真实 IP（支持过 CDN）
 * 
 * @return string 客户端真实 IP 地址
 */
function get_real_client_ip() {
    // 1. 优先读取各大主流 CDN 厂商的专属 Header（安全性较高，不易被客户端直接伪造）
    $cdn_headers = [
        'HTTP_ALI_CDN_REAL_IP',    // 阿里云 CDN
        'HTTP_CF_CONNECTING_IP',   // Cloudflare
        'HTTP_X_REAL_IP',          // 腾讯云 / UCloud / 常见 Nginx 代理
        'HTTP_CDN_SRC_IP',         // 部分国内 CDN
        'HTTP_TRUE_CLIENT_IP',     // Akamai / 某些 WAF
    ];

    foreach ($cdn_headers as $header) {
        if (!empty($_SERVER[$header])) {
            // 有些 CDN 可能会传多个 IP，取第一个
            $ip = trim(explode(',', $_SERVER[$header])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }

    // 2. 回退到通用的 X-Forwarded-For 头
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // XFF 格式通常为: 真实IP, 代理1IP, 代理2IP
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    // 3. 最终兜底：直接使用服务器获取到的直连 IP
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}