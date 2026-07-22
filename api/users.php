<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

namespace vtheme\api;

if (!defined('ABSPATH')) exit;

if (!function_exists('wp_handle_upload')) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
}

class Users
{

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    public function register_routes() {
        // 更新用户信息 /wp-json/vtheme/v1/users/:id
        register_rest_route('vtheme/v1', '/users/(?P<id>\d+)', array(
            'methods' => 'POST',
            'callback' => [$this, 'update'],
            'permission_callback' => 'vt_permission_check'
        ));

        // 获取当前用户信息 /wp-json/vtheme/v1/users/current-user
        register_rest_route('vtheme/v1', '/users/current-user', array(
            'methods' => 'GET',
            'callback' => [$this, 'getCurrentUser'],
            'permission_callback' => 'vt_permission_check',
        ));

        // 上传头像 /wp-json/vtheme/v1/users/upload-avatar
        register_rest_route('vtheme/v1', '/users/upload-avatar', array(
            'methods' => 'POST',
            'callback' => [$this, 'uploadAvatar'],
            'permission_callback' => 'vt_permission_check',
        ));
    }


    /**
     * 更新用户接口
     * 白名单过滤 + 权限校验 + 输入清洗
     */
    public function update($request)
    {
        $user_id = (int)$request->get_param('id');
        $current_user_id = get_current_user_id();

        // 接口限流 60秒最多10次
        $rate_check = vt_rate_limit_check('user_update_limit_' . $current_user_id, 10, 60);
        if (is_wp_error($rate_check)) {
            return $rate_check;
        }

        // 验证用户权限：仅本人或超级管理员可修改
        if ($current_user_id != $user_id && !current_user_can('manage_options')) {
            return new \WP_Error('unauthorized', __('No permission to modify this user', 'vt'), array('status' => 401));
        }

        // 验证用户ID是否存在
        $user = get_user_by('id', $user_id);
        if (!$user) {
            return new \WP_Error('user_not_found', __('User does not exist', 'vt'), array('status' => 404));
        }

        // 使用WP原生方法获取JSON参数，自动校验Content-Type与JSON合法性
        $params = $request->get_json_params();
        if (!is_array($params)) {
            return new \WP_Error('invalid_json', __('Invalid JSON format', 'vt'), ['status' => 400]);
        }

        // 参数白名单，只允许可控字段
        $allow_fields = ['nickname', 'description', 'gender'];
        $params = array_intersect_key($params, array_flip($allow_fields));

        $update_data = array();

        // 昵称校验
        if (isset($params['nickname'])) {
            if (!is_string($params['nickname'])) {
                return new \WP_Error('nickname_invalid', __('Nickname must be text', 'vt'), ['status' => 400]);
            }
            $nickname = sanitize_text_field(trim($params['nickname']));
            $min_nick = 2;
            $max_nick = 15;
            $nick_len = mb_strlen($nickname);

            if ($nick_len < $min_nick || $nick_len > $max_nick) {
                return new \WP_Error(
                    'nickname_length_invalid',
                    sprintf(__('Nickname must be between %d and %d characters', 'vt'), $min_nick, $max_nick),
                    ['status' => 400]
                );
            }
            $update_data['nickname'] = $nickname;
            $update_data['display_name'] = $nickname;
        }

        // 简介校验
        if (isset($params['description'])) {
            if (!is_string($params['description'])) {
                return new \WP_Error('desc_invalid', __('Description must be text', 'vt'), ['status' => 400]);
            }
            $desc = sanitize_textarea_field($params['description']);
            $max_desc = 100;
            $desc_len = mb_strlen($desc);

            if ($desc_len > $max_desc) {
                return new \WP_Error(
                    'description_max_length',
                    sprintf(__('Description cannot exceed %d characters', 'vt'), $max_desc),
                    ['status' => 400]
                );
            }
            $update_data['description'] = $desc;
        }

        // 执行用户基础信息更新
        if (!empty($update_data)) {
            $update_data['ID'] = $user_id;
            $result = wp_update_user($update_data);
            if (is_wp_error($result)) {
                return new \WP_Error('update_failed', $result->get_error_message(), array('status' => 500));
            }
        }

        // 性别元数据，限定固定值
        if (isset($params['gender'])) {
            $gender = sanitize_text_field($params['gender']);
            if (in_array($gender, array('0', '1', '2'), true)) {
                update_user_meta($user_id, 'gender', $gender);
            }
        }

        // 返回脱敏后的用户信息
        $updated_user = get_user_by('id', $user_id);
        $user_data = array(
            'id' => $updated_user->ID,
            'display_name' => $updated_user->display_name,
            'description' => $updated_user->description,
            'gender' => get_user_meta($user_id, 'gender', true),
        );

        return new \WP_REST_Response($user_data, 200);
    }


    /**
     * 上传头像接口
     */
    public function uploadAvatar(\WP_REST_Request $request) {
        $user_id = get_current_user_id();

        // 0. 限流
        $rate_check = vt_rate_limit_check('avatar_upload_limit_' . $user_id, 10, 60*10);
        if (is_wp_error($rate_check)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => $rate_check->get_error_code(),
                    'message' => $rate_check->get_error_message()
                ]
            ], 429);
        }

        // 1. 检查VIP权限
        $vip_avatar_upload = vt_get_config('vip_avatar_upload', false);
        $membership_level = get_user_meta($user_id, 'membership_level', true);
        $membership_level = $membership_level !== "" ? $membership_level : 'free';
        if ($vip_avatar_upload && $membership_level === 'free') {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'unauthorized',
                    'message' => __('You do not have permission to upload avatar', 'vt')
                ]
            ], 401);
        }
        
        // 2. 检查是否有上传的文件
        if (!$request->get_file_params() || !isset($request->get_file_params()['avatar'])) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_file',
                    'message' => __('Please select an avatar file to upload', 'vt')
                ]
            ], 400);
        }
        
        $file = $request->get_file_params()['avatar'];
        
        // 3. 使用 wp_check_filetype_and_ext 进行安全的文件类型验证
        // 此函数通过检查文件的“魔数”（magic bytes）来判断真实类型，而非依赖客户端发送的 MIME 类型
        $filetype_check = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        
        // 定义允许的文件扩展名
        $allowed_extensions = ['jpg', 'jpeg', 'png'];

        if (!$filetype_check['ext'] || !in_array($filetype_check['ext'], $allowed_extensions)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_file_type',
                    'message' => __('Only JPG or PNG format images are allowed', 'vt')
                ]
            ], 400);
        }

        // 4. 二进制魔数强校验，仅放行真实JPG/PNG/GIF，拦截伪装成PNG的SVG
        $tmp_path = $file['tmp_name'];
        $fh = fopen($tmp_path, 'rb');
        if (!$fh) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_image_content',
                    'message' => __('The uploaded file is not a valid image', 'vt')
                ]
            ], 400);
        }

        $header = fread($fh, 8);
        $header = str_pad($header, 8, "\x00");
        fclose($fh);
        
        $valid = false;
        // JPG 头部标记
        if (str_starts_with($header, "\xFF\xD8\xFF")) $valid = true;
        // PNG 头部标记
        elseif (str_starts_with($header, "\x89PNG")) $valid = true;

        if (!$valid) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_image_content',
                    'message' => __('The uploaded file is not a valid image', 'vt')
                ]
            ], 400);
        }
        
        // 5. 验证文件大小 (最大5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'file_too_large',
                    'message' => __('Avatar file size cannot exceed 5MB', 'vt')
                ]
            ], 400);
        }
        
        // 6. 上传文件
        $upload_overrides = [
            'test_form' => false,
            'mimes' => [
                'jpg|jpeg|jpe' => 'image/jpeg',
                'png' => 'image/png'
            ]
        ];
        
        $movefile = \wp_handle_upload($file, $upload_overrides);

        if ($movefile && !isset($movefile['error'])) {
            $upload_file = $movefile['file'];
            $max_size = 300;

            // 加载图片编辑器
            $img_editor = wp_get_image_editor($upload_file);
            if (!is_wp_error($img_editor)) {
                $size = $img_editor->get_size();
                $src_w = $size['width'];
                $src_h = $size['height'];

                // 取最短边作为裁剪正方形基准
                $crop_side = min($src_w, $src_h);
                $offset_x = ($src_w - $crop_side) / 2;
                $offset_y = ($src_h - $crop_side) / 2;

                // 1. 居中裁剪正方形
                $img_editor->crop($offset_x, $offset_y, $crop_side, $crop_side);
                // 2. 缩放到 300×300
                $img_editor->resize($max_size, $max_size, false);
                // 3. 覆盖原上传文件保存，质量90
                $img_editor->set_quality(90);
                $save_result = $img_editor->save($upload_file);

                // 裁剪失败则直接返回上传错误
                if (is_wp_error($save_result)) {
                    return new \WP_REST_Response([
                        'error' => [
                            'code' => 'crop_failed',
                            'message' => __('Avatar crop failed', 'vt')
                        ]
                    ], 500);
                }
            }

            // 7. 将上传的文件作为附件插入媒体库
            $attachment_id = $this->attachmentUpload($upload_file, $user_id);

            // 7.5 删除用户之前绑定的旧头像附件ID
            $old_attachment_id = get_user_meta($user_id, 'user_avatar_attachment_id', true);
            if ($old_attachment_id && $old_attachment_id != $attachment_id) {
                $attach_owner = get_post_field('post_author', $old_attachment_id);
                if ((int)$attach_owner === $user_id) {
                    wp_delete_attachment($old_attachment_id, true);
                }
            }

            // 8. 保存头像附件ID到用户元数据
            update_user_meta($user_id, 'user_avatar_attachment_id', $attachment_id);
            
            // 9. 返回资源本身
            return new \WP_REST_Response([
                'avatar_url' => vt_get_custom_avatar_url($user_id)
            ], 200);
        }
        
        return new \WP_REST_Response([
            'error' => [
                'code' => 'upload_failed',
                'message' => $movefile['error']
            ]
        ], 500);
    }

    
    /**
     * 将已上传的文件添加到媒体库
     */
    private function attachmentUpload($file_path, $post_id = 0) {
        $file_name = basename($file_path);
        
        // 获取文件类型
        $wp_filetype = wp_check_filetype($file_name, null);

        // 创建附件对象
        $attachment = array(
            'post_mime_type' => $wp_filetype['type'],
            'post_title' => sanitize_file_name($file_name),
            'post_content' => 'avatar',
            'post_status' => 'inherit'
        );

        // 插入附件
        // $file_path 已经是正确位置，无需再 copy
        $attach_id = wp_insert_attachment($attachment, $file_path, $post_id);

        // 生成缩略图
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
        wp_update_attachment_metadata($attach_id, $attach_data);

        return $attach_id;
    }

    
    /**
     * 获取当前用户信息接口
     */
    public function getCurrentUser(\WP_REST_Request $request) {
        if (!is_user_logged_in()) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'unauthorized',
                    'message' => __('Please login first', 'vt')
                ]
            ], 401);
        }
        
        $user_id = get_current_user_id();
        $user = get_user_by('ID', $user_id);
        
        if (!$user) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'user_not_found',
                    'message' => __('User does not exist', 'vt')
                ]
            ], 404);
        }
        
        // 脱敏，移除敏感隐私字段
        return new \WP_REST_Response([
            'user_id' => $user->ID,
            'display_name' => $user->display_name,
            'avatar_url' => vt_get_custom_avatar_url($user_id),
        ], 200);
    }

}