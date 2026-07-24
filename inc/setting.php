<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

vt_footer_check();

/**
 * 添加相关资源
 */
function vt_custom_js_and_css() {
    $version = wp_get_theme()->get('Version');

    wp_enqueue_style('mirage', THEME_URL . '/assets/css/style.css', array(), $version, 'all');

    wp_enqueue_style('fontawesome', THEME_URL . '/assets/lib/fontawesome/css/fontawesome.min.css', array(), $version, 'all');
    wp_enqueue_style('fontawesome-solid', THEME_URL . '/assets/lib/fontawesome/css/solid.min.css', array('fontawesome'), $version, 'all');

    wp_enqueue_style('swiper', THEME_URL . '/assets/lib/swiper/swiper-bundle.min.css', array(), $version, 'all');
    wp_enqueue_script('swiper', THEME_URL . '/assets/lib/swiper/swiper-bundle.min.js', array(), $version, true);

    wp_enqueue_script('qrcode', THEME_URL . '/assets/lib/qrcode.js', array(), $version, true);
    wp_enqueue_script('html2canvas', THEME_URL . '/assets/lib/html2canvas.js', array(), $version, true);

    wp_enqueue_script('mirage', THEME_URL . '/assets/js/index.js', ['swiper', 'qrcode', 'html2canvas'], $version, true);

    // wp_localize_script('mirage', 'i18n', vt_i18n_strings());
    wp_localize_script('mirage', 'i18n', vt_get_translations_cached());
}
add_action('wp_enqueue_scripts', 'vt_custom_js_and_css');



function add_theme_support_all()
{
    //文章编辑页，没有页面属性选择模板，添加注释 Template Name
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    set_post_thumbnail_size(1200, 9999);
}
add_action('after_setup_theme', 'add_theme_support_all');



/**
 * 支持文章排序
 */
function vt_add_post_attributes()
{
  add_post_type_support('post', 'page-attributes');
}
add_action('init', 'vt_add_post_attributes', 500);

function vt_pre_insert_post($post, \WP_REST_Request $request)
{
  $body = $request->get_body();
  if ($body) {
    $body = json_decode($body);
    if (isset($body->menu_order)) {
      $post->menu_order = $body->menu_order;
    }
  }
  return $post;
}
add_filter('rest_pre_insert_post', 'vt_pre_insert_post', 12, 2);

function vt_prepare_post(\WP_REST_Response $response, $post, $request)
{
  $response->data['menu_order'] = $post->menu_order;
  return $response;
}
add_filter('rest_prepare_post', 'vt_prepare_post', 12, 3);



// 不显示顶部的工具栏
if(vt_get_config('show_admin_bar', 2) != 1){
  show_admin_bar(false);
}


// function smartwp_reverse_comment_order( $comments ) {
//  return array_reverse( $comments );
// }
// add_filter ('comments_array', 'smartwp_reverse_comment_order');

/**
 * 设置显示字数
 */
add_filter('excerpt_length', 'vt_excerpt_length', 999);
function vt_excerpt_length($length) {
    return 200;
}


/**
 * 禁用更新
 */
if(vt_get_config('update_is_on', 1) == 0){
    add_filter( 'pre_site_transient_update_core', '__return_null'); // 移除版本更新提示
    add_filter( 'pre_site_transient_update_plugins', '__return_null'); // 移除插件更新提示
    add_filter('pre_site_transient_update_themes', '__return_null'); // 关闭插件提示
    
    remove_action('admin_init', '_maybe_update_core');    // 禁用 WordPress 检查更新
    remove_action('admin_init', '_maybe_update_plugins'); // 禁用 WordPress 更新插件
    remove_action('admin_init', '_maybe_update_themes');  // 禁用 WordPress 更新主题
    // add_filter( 'automatic_updater_disabled', '__return_true' );
    remove_action( 'load-update-core.php', 'wp_update_plugins' );
    remove_action ('load-update-core.php', 'wp_update_themes'); 
    
    function vt_remove_php_nag() {
        remove_meta_box( 'dashboard_php_nag', 'dashboard', 'normal' );// 建议更新PHP版本
    }
    add_action( 'wp_dashboard_setup', 'vt_remove_php_nag' );
}


/**
 * 是否禁用古腾堡编辑器，启用经典编辑器
 */
if (vt_get_config('editor_type', 1) == 0) {
    /* Disable Gutenberg Block Editor */
    add_filter('use_block_editor_for_post', '__return_false', 10);
    /* Disable Widgets Block Editor */
    // add_filter( 'use_widgets_block_editor', '__return_false' );
    
    //添加HTML编辑器自定义快捷标签按钮
    add_action('after_wp_tiny_mce', 'add_button_mce');
    function add_button_mce($mce_settings)
    {
        ?>
        <script type="text/javascript">
        QTags.addButton( 'hr', 'hr', "<hr />", "" );
        QTags.addButton( 'h1', 'h1', "<h1>", "</h1>" );
        QTags.addButton( 'h2', 'h2', "<h2>", "</h2>" );
        QTags.addButton( 'h3', 'h3', "<h3>", "</h3>" );
        QTags.addButton( 'p', 'p', "<p>", "</p>" );
        QTags.addButton( 'pre', 'pre', "<pre>", "</pre>" );
        </script>
        <?php
    }
    
    // 修改编辑器内容样式
    function vt_add_editor_style( $mceInit ) {
      $styles = "#tinymce{ font-family: -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen-Sans,Ubuntu,Cantarell,'Helvetica Neue',sans-serif; } pre { font-size:13px; background-color:#f0f0f0; padding:8px;border-radius:3px}";
    
      if ( !isset( $mceInit['content_style'] ) ) {
        $mceInit['content_style'] = $styles . ' ';
      } else {
        $mceInit['content_style'] .= ' ' . $styles . ' ';
      }
      return $mceInit;
    }
    add_filter( 'tiny_mce_before_init', 'vt_add_editor_style' );

    // 设置经典编辑器默认可视化
    // add_filter('wp_default_editor', create_function('', 'return "tinymce";'));
    add_filter('wp_default_editor', function(){return 'tinymce';});
}


/* 删除登录页面底部的语言切换 */
add_filter('login_display_language_dropdown', '__return_false');


/* 修改登录页的样式 */
function custom_loginlogo() {
    if(vt_get_config('site_logo', '')=='') return;
    echo '<style type="text/css">
    h1 a {
        background-image: url('. vt_get_config('site_logo', '') .') !important;
        width:260px !important;
        height:80px !important;
        margin: 0 auto !important;
        background-size: contain !important;
        background-position: center center !important;
    }
    /* #loginform{  border-radius: 5px; } */
    </style>';
}
add_action('login_head', 'custom_loginlogo'); 
//自定义登录页面logo链接
// add_filter('login_headerurl', create_function(false,"return get_bloginfo('url');"));
add_filter('login_headerurl', 'login_headerurl_action');
function login_headerurl_action(){ return get_bloginfo('url'); }


/* 文章自动保存 */
if(vt_get_config('editor_revision', 1) == 0){
    //禁用文章自动保存
    add_action('wp_print_scripts','vt_not_autosave');
    function vt_not_autosave(){
        wp_deregister_script('autosave');
    }
    //禁用文章修订版本
    add_filter( 'wp_revisions_to_keep', 'vt_revisions_to_keep', 10, 2 );
    function vt_revisions_to_keep( $num, $post ) {
        return 0;
    }
}

/**
 * 自定义图片名称 upload rename
 */
add_filter('wp_handle_upload_prefilter', 'vt_upload_filter');
function vt_upload_filter($file)
{
    $info = pathinfo($file['name']);
    $ext = $info['extension'];

    global $current_user;

    $filedate = date('YmdHis') . rand(10, 99) . $current_user->ID; //为了避免时间重复，再加一段2位的随机数
    $file['name'] = $filedate . '.' . $ext;
    return $file;
}


/**
 * 自定义 SMTP
 */
if (vt_get_config('smtp_is_on', 0) == 1) {
    add_action('phpmailer_init', 'mail_smtp');
    function mail_smtp($phpmailer)
    {
        $phpmailer->IsSMTP();
        $phpmailer->SMTPAuth     = true;
        $phpmailer->SMTPSecure   = "ssl";
        $phpmailer->Port         = vt_get_config('smtp_port', '465');
        $phpmailer->Host         = vt_get_config('smtp_host', '');
        $phpmailer->Username     = vt_get_config('smtp_username', '');
        $phpmailer->Password     = vt_get_config('smtp_password', '');
    }

    add_filter('wp_mail_from', 'vt_wp_mail_from');
    function vt_wp_mail_from()
    {
        return vt_get_config('smtp_username', '');
    }

    add_filter('wp_mail_from_name', 'mail_from_name');
    function mail_from_name()
    {
        return vt_get_config('smtp_nicename', '');
    }

    // 保存邮件发送错误信息
    add_action('wp_mail_failed', 'vt_add_mail_error');
    function vt_add_mail_error($wp_error)
    {
        update_option('vt_mail_error', $wp_error->get_error_message('wp_mail_failed'));
    }
}


/**
 * 限制登录尝试次数
 * 使用 transient 实现 IP 级别失败次数限制，1 小时后自动重置
 */
if(vt_get_config('attempts_is_on', 0)){
    add_filter('authenticate', 'vt_authenticate_action', 1, 3);
}

/**
 * 登录前置拦截：达到失败上限直接拒绝登录
 */
function vt_authenticate_action($user, $username, $password){
    $ip = get_real_client_ip();
    $transient_key = 'vt_login_failed_' . md5($ip);
    $failed_count = intval(get_transient($transient_key));

    // 失败次数到达阈值，直接拦截登录请求
    if ($failed_count >= 20) {
        remove_filter('authenticate', 'wp_authenticate_username_password', 20, 3);
        remove_filter('authenticate', 'wp_authenticate_email_password', 20, 3);
        return new WP_Error(
            'too_many_retries',
            __('Too many failures. Wait 1 hour', 'vt')
        );
    }

    return $user;
}

/**
 * 登录失败时，累加失败计数
 */
function vt_login_failed_action($username){
    $ip = get_real_client_ip();
    $transient_key = 'vt_login_failed_' . md5($ip);
    $failed_count = get_transient($transient_key);

    if ($failed_count === false) {
        $failed_count = 0;
    }

    set_transient(
        $transient_key,
        intval($failed_count) + 1,
        HOUR_IN_SECONDS
    );
}
/**
 * 记录登录失败次数
 * 使用 transient 存储，1 小时后自动过期
 */
if(vt_get_config('attempts_is_on', 0)){
    add_action('wp_login_failed', 'vt_login_failed_action');
}


/**
 * 登录框摇晃
 */
add_filter('shake_error_codes', function ($error_codes) {
    $error_codes[]  = 'too_many_retries';
    return $error_codes;
});


function vt_admin_jscss() {
 wp_enqueue_style( 'vt-jscss', get_template_directory_uri() . '/assets/css/admin.css' );
 // wp_enqueue_script('vt-jscss', get_template_directory_uri() . '/js/test.js' );
}
add_action('admin_head', 'vt_admin_jscss');


/**
 * TinyMCE 增加 codesample 插件
 * 参考： https://vtheme.cn/archives/1090
 */
function code_sample_add_external_plugin($mce_plugins)
{
    // $mce_plugins['codesample'] = 'https://cdn.jsdelivr.net/npm/tinymce@4.9.11/plugins/codesample/plugin.min.js';
    $mce_plugins['codesample'] = get_template_directory_uri() . '/assets/lib/tinymce/codesample/plugin.min.js';
    return $mce_plugins;
}
function code_sample_button($mce_buttons)
{
    $mce_buttons[] = 'codesample';
    return $mce_buttons;
}


/**
 * 添加 TinyMCE 插件, 插入代码
 */
add_filter('mce_external_plugins', 'code_sample_add_external_plugin', 999, 1);
add_filter('mce_buttons', 'code_sample_button', 999, 1);


/**
 * 禁止定期管理员邮箱验证
 */
add_filter( 'admin_email_check_interval', '__return_false' );



/**
 * 生成文章目录（TOC）
 */
function create_table_of_contents($content) {
    $matches = array();
    $regexp = "/<h([2-6])>(.*?)<\/h[2-6]>/";
    $regexp = '/<h([2-6]).*?\>(.*?)<\/h[2-6]>/is';

    $toc = '';
    if (preg_match_all($regexp, $content, $matches)) {
        $toc = '<ul class="toc_list">';
        foreach ($matches[0] as $key => $match) {
            $heading_level = intval($matches[1][$key]);
            $heading_text = wp_kses($matches[2][$key], '');
            $anchor = sanitize_title($heading_text);
            $content = str_replace($match, '<h' . $heading_level . ' id="' . $anchor . '">' . $heading_text . '</h' . $heading_level . '>', $content);
            $toc .= '<li class="level-'.$heading_level.'"><a href="#' . $anchor . '"> ' . $heading_text . '</a></li>';
        }
        $toc .= '</ul>';
    }
    return $toc;
}


/**
 * 识别文章中所有的 <h2> 到 <h6> 标签；
 * 为每个标题添加唯一的 id（基于标题内容生成）；
 */
function add_heading_ids_to_content($content) {
    if (is_single() || is_page() ) {
        // 匹配所有 h2 到 h6 标签
        $pattern = '/<h([2-6])>([^<]+)<\/h[2-6]>/i';
        $pattern = '/<h([2-6]).*?\>(.*?)<\/h[2-6]>/is';

        // 替换回调函数
        $callback = function($matches) {
            $heading_level = $matches[1]; // h2-h6
            $heading_text = strip_tags($matches[2]); // 标题文字
            $id = sanitize_title($heading_text); // 生成安全的 id

            // 返回带 id 的新标题
            return "<h{$heading_level} id=\"{$id}\">{$heading_text}</h2>";
        };

        // 执行正则替换
        $content = preg_replace_callback($pattern, $callback, $content);
    }

    return $content;
}
add_filter('the_content', 'add_heading_ids_to_content');


/**
 * 后台添加自定义 js
 */
function vt_add_admin_js(){ 
    wp_enqueue_media();
    $theme_version = wp_get_theme()->get('Version');
    wp_enqueue_script('vt-uploader', THEME_URL.'/assets/lib/admin.js', array('jquery'), $theme_version, true );
    
    // 将主题版本等信息注入到前端 JS
    wp_localize_script('vt-uploader', 'vt_admin_data', array(
        'theme_version' => $theme_version,
        'site_url' => site_url(),
        'admin_url' => admin_url()
    ));
}
add_action('admin_enqueue_scripts', 'vt_add_admin_js');


/**
 * 默认用户访问 ?attachment_id=1156 → 自动跳转到该图片所属的文章页面
 * 一下访问附件页面（包括爬虫），可强制返回 404
 * [gallery ids="1156,1154,1152" link="none" size="large"]，可以不添加超链接
 */
function disable_attachment_pages() {
    if (is_attachment()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        include get_query_template('404');
        exit;
    }
}
add_action('template_redirect', 'disable_attachment_pages');


/* 登录后跳转控制 */
function vt_login_redirect( $redirect_to, $request, $user ) {
    // 如果登录成功并且用户是管理员，则跳转到后台管理页面
    if ( isset( $user->roles ) && in_array( 'administrator', $user->roles ) ) {
        return admin_url();
    } else {
        // 如果有 redirect_to 参数，则跳转到该地址
        if (!empty($request)) {
            return $request;
        }
        // 否则跳转到首页
        return home_url('/');
    }
}

add_filter( 'login_redirect', 'vt_login_redirect', 10, 3 );


// 开启 WordPress 隐藏的友情链接功能
if(vt_get_config('links_switcher')){
    add_filter( 'pre_option_link_manager_enabled', '__return_true' );
}


/**
 * 增强链接编辑页面的图片上传功能
 * 在原有的 link_image 输入框基础上添加图片上传按钮
 */
add_action('admin_footer-link.php', 'vt_enhance_link_image_field');
function vt_enhance_link_image_field() {
    // 只在链接编辑/添加页面加载
    global $pagenow;
    if ($pagenow !== 'link.php') {
        return;
    }
    ?>
    <script>
    jQuery(document).ready(function($) {
        // 查找 link_image 输入框
        var $imageInput = $('input[name="link_image"]');
        
        if ($imageInput.length > 0) {
            // 获取父容器
            var $parent = $imageInput.closest('tr');
            
            // 添加上传按钮
            var uploadBtnHtml = '<p class="description">' +
                '<button type="button" class="button" id="link-image-upload-btn">' +
                '<?php echo esc_js(__('选择或上传图片', 'vt')); ?>' +
                '</button>' +
                '</p>';
            
            $parent.find('td').append(uploadBtnHtml);
            
            // 添加图片预览区域
            var previewHtml = '<div id="link-image-preview" style="margin-top: 10px;">';
            var currentImageUrl = $imageInput.val();
            if (currentImageUrl) {
                previewHtml += '<img src="' + currentImageUrl + '" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px;" />';
            }
            previewHtml += '</div>';
            
            $parent.find('td').append(previewHtml);
            
            // 媒体上传器
            var frame;
            $('#link-image-upload-btn').on('click', function(e) {
                e.preventDefault();
                
                if (frame) {
                    frame.open();
                    return;
                }
                
                frame = wp.media({
                    title: '<?php echo esc_js(__('选择或上传链接图片', 'vt')); ?>',
                    button: {
                        text: '<?php echo esc_js(__('使用此图片', 'vt')); ?>'
                    },
                    multiple: false
                });
                
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    
                    // 更新输入框的值
                    $imageInput.val(attachment.url);
                    
                    // 更新预览
                    $('#link-image-preview').html(
                        '<img src="' + attachment.url + '" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px;" />'
                    );
                });
                
                frame.open();
            });
            
            // 当手动修改 URL 时，更新预览
            $imageInput.on('change', function() {
                var url = $(this).val();
                if (url) {
                    $('#link-image-preview').html(
                        '<img src="' + url + '" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px;" />'
                    );
                } else {
                    $('#link-image-preview').html('');
                }
            });
        }
    });
    </script>
    
    <style>
    #link-image-preview img {
        display: block;
        margin-top: 10px;
    }
    </style>
    <?php
}


/**
 * 样式兼容 WordPress 7.0 和 6.0
 */
add_action('admin_head', function() {
    global $wp_version;

    if (version_compare($wp_version, '7.0', '>=')) {
        echo '<style>
            .csf .button {
                min-height: 30px !important;
            }
        </style>';
    } 
    elseif (version_compare($wp_version, '6.0', '>=')) {
        echo '<style>
            /* 在这里写 6.0 专属的 CSS */
        </style>';
    }
});


// 拦截页面原生同步提交评论
add_filter('pre_comment_on_post', function(){
    if(isset($_POST['action']) && $_POST['action'] === 'custom_submit_comment'){
        return;
    }
    wp_die(esc_html__('Please enable JavaScript to post comments.', 'vt'));
});


// 屏蔽WP原生用户枚举接口
add_filter('rest_endpoints', function($endpoints) {
    if (isset($endpoints['/wp/v2/users'])) {
        unset($endpoints['/wp/v2/users']);
    }
    if (isset($endpoints['/wp/v2/users/(?P<id>[\d]+)'])) {
        unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    if (isset($endpoints['/wp/v2/comments'])) {
        unset($endpoints['/wp/v2/comments']);
    }
    if (isset($endpoints['/wp/v2/comments/(?P<id>[\d]+)'])) {
        unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

// 关闭XML-RPC防暴力破解
add_filter('xmlrpc_enabled', '__return_false');

// 移除版本号暴露
remove_action('wp_head', 'wp_generator');

// Cookie安全加固
add_filter('auth_cookie_secure', '__return_true');
add_filter('auth_cookie_samesite', function() { return 'Lax'; });


/**
 * 防止漏洞 wp2shell CVE-2026-63030 与 CVE-2026-60137
 * https://www.aliyun.com/notice/118470
 */
add_filter('rest_endpoints', function($endpoints) {
    if (isset($endpoints['/batch/v1'])) {
        unset($endpoints['/batch/v1']);
    }
    return $endpoints;
});

/**
 * 禁用 wp-login.php 的密码重置和注册功能
 */
function disable_wp_login_register_and_reset() {
    if ( !vt_get_config('login_page_protection', false) ) return;
    
    if ( strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false ) {
        $action = isset( $_GET['action'] ) ? $_GET['action'] : '';
        // 1. 禁用注册功能：如果 action 为 register，则重定向回登录页
        if ( $action === 'register' ) {
            wp_redirect( wp_login_url() );
            exit;
        }

        // 2. 禁用密码重置功能：如果 action 为 lostpassword 或 retrievepassword
        if ( in_array( $action, array( 'lostpassword', 'retrievepassword' ) ) ) {
            wp_redirect( wp_login_url() );
            exit;
        }
    }
}
add_action( 'login_init', 'disable_wp_login_register_and_reset' );

// add_filter( 'lost_password_html_link', '__return_false' );
// add_filter( 'register', '__return_empty_string' );


/**
 * 禁用 Gravatar，优先显示自定义头像，否则显示默认头像
 */
add_filter('get_avatar_url', 'custom_no_gravatar_logic', 10, 3);
function custom_no_gravatar_logic($url, $id_or_email, $args) {
    $default_avatar_url = THEME_URL . '/assets/images/avatar.jpg';
    $custom_avatar_url = '';
    $user_id = 0;

    // 兼容不同的传入参数，提取出用户ID
    if (is_numeric($id_or_email)) {
        $user_id = (int) $id_or_email;
    } elseif ($id_or_email instanceof WP_Comment) {
        $user_id = (int) $id_or_email->user_id;
    } elseif ($id_or_email instanceof WP_User) {
        $user_id = (int) $id_or_email->ID;
    }

    // 如果是注册用户，去查询自定义头像
    if ($user_id > 0) {
        $custom_avatar_url = get_user_meta($user_id, 'user_avatar_attachment_id', true);
    }

    if (!empty($custom_avatar_url)) {
        return $custom_avatar_url;
    } else {
        return $default_avatar_url;
    }
}