<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

/**
 * 输出头像隐藏域（所有用户）
 */
function vt_add_profile_fields( $user ) {
    $avatar_id = ($user !== 'add-new-user') ? get_user_meta($user->ID, 'user_avatar_attachment_id', true) : false;
    ?>
    <input type="hidden" name="vt_avatar_id" id="vt_avatar_id" value="<?php echo esc_attr( !empty($avatar_id) ? $avatar_id : '' ); ?>" />
    <?php
}
add_action( 'show_user_profile', 'vt_add_profile_fields' );
add_action( 'edit_user_profile', 'vt_add_profile_fields' );
add_action( 'user_new_form', 'vt_add_profile_fields' );


/*
 * 设置用户自定义头像
 */
add_filter('get_avatar', 'vt_custom_avatar', 1, 5);
function vt_custom_avatar($avatar, $id_or_email, $size, $default, $alt)
{
    $user_id = 0;
    if ( is_numeric( $id_or_email ) ) {
        $user_id = (int)$id_or_email;
    } elseif ( is_object( $id_or_email ) ) {
        if ( ! empty( $id_or_email->user_id ) ) {
            $user_id = (int)$id_or_email->user_id;
        } elseif ( isset( $id_or_email->ID ) ) {
            $user_id = (int)$id_or_email->ID;
        }
    } elseif ( is_string( $id_or_email ) && str_contains( $id_or_email, '@' ) ) {
        $u = get_user_by('email', $id_or_email);
        if($u) $user_id = $u->ID;
    }

    if(!$user_id){
        return $avatar;
    }

    $attachment_id = get_user_meta($user_id, "user_avatar_attachment_id", true);
    $avatar_item = wp_get_attachment_image_src($attachment_id, 'thumbnail');

    if(!$avatar_item) {
        $avatar_src = get_template_directory_uri() . '/assets/images/avatar.jpg';
    } else {
        $avatar_src = $avatar_item[0];
    }
    $avatar = "<img alt='".esc_attr($alt)."' src='".esc_url($avatar_src)."' class='avatar avatar-{$size} photo' height='{$size}' width='{$size}' />";
    return $avatar;
}

/**
 * 头像上传按钮
 */
function set_profile_avatar() {
    if (current_user_can( 'upload_files' ) ) {
        return '<a class="button vt-avatar" id="vt-avatar">'.__('Upload','vt').'</a>';
    } else {
        return '';
    }
}
add_filter( 'user_profile_picture_description', 'set_profile_avatar', 1 );


/*****************************************************************************/

add_action('profile_update', 'v_update_profile', 10, 2);
add_action('user_register', 'v_update_profile');

function v_update_profile($user_id, $old_data = null){
    if ( ! isset( $_POST['update_user_profile_nonce'] ) || 
        ! wp_verify_nonce( $_POST['update_user_profile_nonce'], 'update_user_profile' ) ) {
        return;
    }

    // 头像：所有用户允许保存
    if ( isset($_POST['vt_avatar_id']) ) {
        $avatar_id = absint($_POST['vt_avatar_id']);
        update_user_meta($user_id, 'user_avatar_attachment_id', $avatar_id);
    }

    // 会员等级、封禁账号：仅限拥有edit_users权限管理员修改
    if ( ! current_user_can('edit_users') ) {
        return;
    }

    if (isset($_POST['membership_level'])) {
        $membership_level = sanitize_text_field($_POST['membership_level']);
        update_user_meta($user_id, 'membership_level', $membership_level);
    }

    if (isset($_POST['user_blocked'])) {
        update_user_meta($user_id, 'user_blocked', '1');
    } else {
        delete_user_meta($user_id, 'user_blocked');
    }
}



/**
 * 管理员专属字段：会员等级、封禁、注册时间
 */
function v_add_profile_fields( $user ) {
    $is_new = ( $user === 'add-new-user' );
    $is_admin_editor = current_user_can('edit_users');

    $membership_level = 'free';
    $is_blocked = '';

    if( $is_admin_editor && !$is_new ){
        $membership_level = get_user_meta($user->ID, 'membership_level', true);
        $membership_level = $membership_level !== "" ? $membership_level : 'free';
        $is_blocked = get_user_meta($user->ID, 'user_blocked', true);
        $is_blocked = !empty($is_blocked) ? '1' : '';
    }

    if ( $is_admin_editor ) :
    ?>
    <h3><?php _e('Advanced Settings', 'vt'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="membership_level"><?php _e('User Level', 'vt'); ?></label></th>
            <td>
                <?php
                $levels = array(
                    'free' => __('Regular User', 'vt'),
                    'vip' => __('VIP User', 'vt'),
                    'svip' => __('SVIP User', 'vt')
                );
                foreach ($levels as $level_key => $level_label) :
                    $checked = ($membership_level === $level_key) ? ' checked="checked"' : '';
                ?>
                    <p>
                        <input type="radio" id="level_<?php echo $level_key; ?>" name="membership_level" value="<?php echo $level_key; ?>"<?php echo $checked; ?>>
                        <label for="level_<?php echo $level_key; ?>"><?php echo $level_label; ?></label>
                    </p>
                <?php endforeach; ?>
            </td>
        </tr>
        <tr>
            <th><label for="user_blocked"><?php _e('Block User', 'vt'); ?></label></th>
            <td>
                <label>
                    <input type="checkbox" id="user_blocked" name="user_blocked" value="1"<?php echo ($is_blocked ? ' checked="checked"' : ''); ?>>
                    <?php _e('Blocked', 'vt'); ?>
                </label>
            </td>
        </tr>
        <?php if(!$is_new): ?>
        <tr>
            <th>
                <label><?php _e('Sign-up Time', 'vt'); ?></label>
            </th>
            <td>
                <?php
                    $user_info = get_userdata($user->ID);
                    echo isset($user_info->user_registered) ? date_i18n('Y-m-d H:i', strtotime($user_info->user_registered)) : 'N/A';
                ?>
            </td>
        </tr>
        <?php endif; ?>
    </table>
    <?php wp_nonce_field('update_user_profile', 'update_user_profile_nonce'); ?>
    <?php
    endif;
}
add_action( 'show_user_profile', 'v_add_profile_fields' );
add_action( 'edit_user_profile', 'v_add_profile_fields' );
add_action( 'user_new_form', 'v_add_profile_fields' );


/**
 * 获取用户会员等级
 */
function vt_get_user_membership_level($user_id) {
    $level = get_user_meta($user_id, 'membership_level', true);
    return !empty($level) ? $level : 'free';
}

/**
 * 检查用户是否被禁用
 */
function vt_is_user_blocked($user_id) {
    $blocked = get_user_meta($user_id, 'user_blocked', true);
    return !empty($blocked);
}

/**
 * 用户列表增加列
 */
add_filter('manage_users_columns', 'v_add_membership_level_column');
function v_add_membership_level_column($columns) {
    $columns['membership_level'] = __('User Level', 'vt');
    $columns['user_blocked'] = __('Block User', 'vt');
    return $columns;
}

add_filter('manage_users_custom_column', 'v_show_membership_level_column_content', 10, 3);
function v_show_membership_level_column_content($value, $column_name, $user_id) {
    if ('membership_level' === $column_name) {
        $level = get_user_meta($user_id, 'membership_level', true);
        if (empty($level)) $level = 'free';
        $levels = array(
            'free' => __('Regular User', 'vt'),
            'vip' => __('VIP User', 'vt'),
            'svip' => __('SVIP User', 'vt')
        );
        return isset($levels[$level]) ? $levels[$level] : $levels['free'];
    }
    if ('user_blocked' === $column_name) {
        $blocked = get_user_meta($user_id, 'user_blocked', true);
        return !empty($blocked) ? '<span style="color: red;">' . __('Blocked', 'vt') . '</span>' : '<span style="color: green;">' . __('Active', 'vt') . '</span>';
    }
    return $value;
}

/**
 * 使会员等级列可排序
 */
add_filter('manage_users_sortable_columns', 'v_add_membership_level_column_sortable');
function v_add_membership_level_column_sortable($columns) {
    $columns['membership_level'] = 'membership_level';
    $columns['user_blocked'] = 'user_blocked';
    return $columns;
}

/**
 * 处理用户列表排序
 */
add_action('pre_get_users', 'v_handle_membership_level_column_sorting', 1);
function v_handle_membership_level_column_sorting($query) {
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }
    
    // 检查当前页面是否是 users.php
    global $pagenow;
    if ($pagenow !== 'users.php') {
        return;
    }
    
    // 如果用户手动选择了排序,则不干预
    if (isset($_GET['orderby']) && !empty($_GET['orderby'])) {
        return;
    }

    // 如果是按会员等级排序(保留原有功能)
    if ('membership_level' === $query->get('orderby')) {
        $query->set('meta_key', 'membership_level');
        $query->set('orderby', 'meta_value');
    }
    
    // 如果是按禁用状态排序
    if ('user_blocked' === $query->get('orderby')) {
        $query->set('meta_key', 'user_blocked');
        $query->set('orderby', 'meta_value');
    }
}

/**
 * 备用方案：通过 users_list_table_query_args 过滤器强制设置排序
 */
add_filter('users_list_table_query_args', 'v_force_user_list_order');
function v_force_user_list_order($args) {
    if (!isset($_GET['orderby']) || empty($_GET['orderby'])) {
        $args['orderby'] = 'ID';
        $args['order'] = 'DESC';
    }
    return $args;
}

/**
 * 封禁账号禁止登录
 */
add_filter('wp_authenticate_user', 'vt_block_user_authentication', 10, 2);
function vt_block_user_authentication($user, $password) {
    if (is_wp_error($user)) {
        return $user;
    }
    if (vt_is_user_blocked($user->ID)) {
        return new WP_Error(
            'user_blocked',
            __('Your account has been disabled.', 'vt')
        );
    }
    return $user;
}

/**
 * 封禁用户禁止评论（区分AJAX和普通表单）
 */
add_action('pre_comment_on_post', 'vt_block_user_from_commenting');
function vt_block_user_from_commenting($comment_post_ID) {
    $user_id = get_current_user_id();
    if (!$user_id) {
        return;
    }
    if (vt_is_user_blocked($user_id)) {
        if(wp_doing_ajax()){
            wp_send_json_error([
                'message' => __('Your account has been disabled.', 'vt'),
                'code' => 'user_blocked'
            ], 403);
        }else{
            wp_die(__('Your account has been disabled.', 'vt'));
        }
    }
}

/**
 * 后台加载头像媒体选择JS
 */
add_action('admin_footer', function(){
    $screen = get_current_screen();
    if( !in_array($screen->base, ['profile', 'user-edit', 'user'])) return;
    ?>
<script>
jQuery(document).ready(function() {
  var _orig_send_attachment = wp.media.editor.send.attachment;
  jQuery('.vt-avatar').click(function() {
    var button = jQuery(this);
    wp.media.editor.send.attachment = function(props, attachment) {
        jQuery('#vt_avatar_id').val(attachment.id);
        jQuery('.user-profile-picture .avatar').attr('src', attachment.url);
        wp.media.editor.send.attachment = _orig_send_attachment;
    }
    wp.media.editor.open();
    return false;
  });
});
</script>
<?php
});