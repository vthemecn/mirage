<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

namespace vtheme\api;

if (!defined('ABSPATH')) exit;


class Accounts {

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    public function register_routes() {
        // 用户登录 /wp-json/vtheme/v1/accounts/login
        register_rest_route('vtheme/v1', '/accounts/login', array(
            'methods' => 'POST',
            'callback' => [$this, 'login'],
            'permission_callback' => 'vt_nonce_check',
        ));
        
        // 用户注册 /wp-json/vtheme/v1/accounts/register
        register_rest_route('vtheme/v1', '/accounts/register', array(
            'methods' => 'POST',
            'callback' => [$this, 'register'],
            'permission_callback' => 'vt_nonce_check',
        ));
        
        // 发送注册验证码 /wp-json/vtheme/v1/accounts/send-verification-code
        register_rest_route('vtheme/v1', '/accounts/send-verification-code', array(
            'methods' => 'POST',
            'callback' => [$this, 'sendVerificationCode'],
            'permission_callback' => 'vt_nonce_check',
        ));
        
        // 忘记密码 /wp-json/vtheme/v1/accounts/forgot-password
        register_rest_route('vtheme/v1', '/accounts/forgot-password', array(
            'methods' => 'POST',
            'callback' => [$this, 'forgotPassword'],
            'permission_callback' => 'vt_nonce_check',
        ));
        
        // 重置密码 /wp-json/vtheme/v1/accounts/reset-password
        register_rest_route('vtheme/v1', '/accounts/reset-password', array(
            'methods' => 'POST',
            'callback' => [$this, 'resetPassword'],
            'permission_callback' => 'vt_nonce_check',
        ));
    
        // 用户登出 /wp-json/vtheme/v1/accounts/logout
        register_rest_route('vtheme/v1', '/accounts/logout', array(
            'methods' => 'POST',
            'callback' => [$this, 'logout'],
            'permission_callback' => 'vt_permission_check',
        ));
        
        // 发送绑定/换绑邮箱验证码 /wp-json/vtheme/v1/accounts/send-bind-email-code
        register_rest_route('vtheme/v1', '/accounts/send-bind-email-code', array(
            'methods' => 'POST',
            'callback' => [$this, 'sendBindEmailCode'],
            'permission_callback' => 'vt_permission_check',
        ));
        
        // 执行绑定/换绑邮箱 /wp-json/vtheme/v1/accounts/bind-email
        register_rest_route('vtheme/v1', '/accounts/bind-email', array(
            'methods' => 'POST',
            'callback' => [$this, 'bindEmail'],
            'permission_callback' => 'vt_permission_check',
        ));
        
        // 验证用户密码（社交账号绑定前身份验证） /wp-json/vtheme/v1/accounts/verify-password
        register_rest_route('vtheme/v1', '/accounts/verify-password', array(
            'methods' => 'POST',
            'callback' => [$this, 'verifyPassword'],
            'permission_callback' => 'vt_permission_check',
        ));
    }
    
    
    /**
     * 检查邮箱发送频率限制
     * @param string $email 目标邮箱
     * @return bool|WP_Error 返回 true 表示允许发送，WP_Error 表示被拦截
     */
    private function checkEmailThrottle($email) {
        // 获取客户端 IP
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        
        // --- 1. IP 每日限制 (防暴力刷) ---
        $ip_count_key = 'email_throttle_ip_' . md5($ip);
        $ip_current_count = get_transient($ip_count_key);
        
        // 每日最大发送次数：10次
        if ($ip_current_count && $ip_current_count >= 10) {
            return new \WP_Error(
                'too_frequent',
                __('This IP has reached the daily sending limit.', 'vt')
            );
        }
        
        // --- 2. 邮箱疲劳度限制 (防骚扰) ---
        $email_count_key = 'email_throttle_count_' . md5($email);
        $current_count = get_transient($email_count_key);
        
        // 每日最大发送次数：5次
        if ($current_count && $current_count >= 5) {
            return new \WP_Error(
                'daily_limit',
                __('This email has reached the daily sending limit.', 'vt')
            );
        }
        
        return true; // 检查通过
    }
    

    /**
     * 记录邮件发送成功
     * @param string $email 目标邮箱
     */
    private function recordEmailSent($email) {
        // 获取客户端 IP
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        
        // 1. 增加 IP 发送计数（每日限制）
        $ip_count_key = 'email_throttle_ip_' . md5($ip);
        $ip_current_count = get_transient($ip_count_key);
        $ip_new_count = $ip_current_count ? $ip_current_count + 1 : 1;
        set_transient($ip_count_key, $ip_new_count, DAY_IN_SECONDS);
        
        // 2. 增加邮箱发送计数
        $email_count_key = 'email_throttle_count_' . md5($email);
        $current_count = get_transient($email_count_key);
        $new_count = $current_count ? $current_count + 1 : 1;
        
        // 存储计数，过期时间设为 24 小时
        set_transient($email_count_key, $new_count, DAY_IN_SECONDS);
    }
    
    /**
     * 用户登录接口 (极简版：内置IP限流 + 模糊错误信息)
     */
    public function login(\WP_REST_Request $request) {
        $username = sanitize_text_field($request->get_param('username'));
        $password = $request->get_param('password');
        
        // 验证输入
        if (empty($username) || empty($password)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_fields',
                    'message' => __('Please fill in all required fields', 'vt')
                ]
            ], 400);
        }
        
        // --- 极简限流逻辑开始 ---
        // 1. 获取客户端IP（优先获取代理后的真实IP）
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        
        // 2. 定义限流Key（限制该IP每分钟最多尝试5次）
        $throttle_key = 'vt_login_limit_' . md5($ip);
        $current_attempts = get_transient($throttle_key) ?: 0;
        
        // 3. 如果超过10次，直接拦截
        if ($current_attempts >= 10) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'too_many_attempts',
                    'message' => __('Too many login attempts. Please try again later.', 'vt')
                ]
            ], 429);
        }
        // --- 极简限流逻辑结束 ---

        // 尝试登录用户
        $credentials = array(
            'user_login' => $username,
            'user_password' => $password,
            'remember' => true
        );
        
        $user = wp_signon($credentials, false);
        
        if (is_wp_error($user)) {
            // 登录失败：增加该IP的失败次数，并设置60秒过期
            set_transient($throttle_key, $current_attempts + 1, 300);

            // 安全修复：统一返回模糊错误信息，防止黑客枚举账号
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'login_failed',
                    'message' => __('Invalid username or password', 'vt')
                ]
            ], 401);
        }
        
        // 登录成功：清除该IP的限流计数
        delete_transient($throttle_key);
        
        // 设置 WordPress 原生认证 Cookie（用于后台和传统页面访问）
        \wp_set_auth_cookie($user->ID, true);
        
        // 生成 JWT token（用于 REST API 认证）
        $jwt_token = v_generate_jwt_token($user->ID);
        
        // 返回用户资源本身
        return new \WP_REST_Response([
            'user_id' => $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'access_token' => $jwt_token
        ], 200);
    }
    

    /**
     * 用户注册接口
     */
    public function register(\WP_REST_Request $request) {
        if (!get_option('users_can_register')) {
            return new \WP_REST_Response([
                'error' => ['code' => 'register_closed', 'message' => __('Registration is closed', 'vt')]
            ], 403);
        }
        
        $username = sanitize_text_field($request->get_param('username'));
        $email = sanitize_email($request->get_param('email'));
        $password = $request->get_param('password');
        $verification_code = sanitize_text_field($request->get_param('verification_code'));
        
        // 1. 验证输入是否为空
        if (empty($username) || empty($email) || empty($password) || empty($verification_code)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_fields',
                    'message' => __('Please fill in all required fields', 'vt')
                ]
            ], 400);
        }
        
        // 2. 验证密码强度
        if (strlen($password) < 6) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'weak_password',
                    'message' => __('Password must be at least 6 characters long', 'vt')
                ]
            ], 400);
        }
        
        // 3. 先检查用户名是否已存在
        if (username_exists($username)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'username_exists',
                    'message' => __('Username already exists', 'vt')
                ]
            ], 409);
        }
        
        // 4. 再检查邮箱是否已存在
        if (email_exists($email)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'email_exists',
                    'message' => __('Email has been registered', 'vt')
                ]
            ], 409);
        }
        
        // 5. 检查验证码 (此时再验证，避免无效消耗)
        $verification_result = vt_verify_email_verification_code($email, $verification_code);
        if (!$verification_result) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_verification_code',
                    'message' => __('Verification code is incorrect or expired', 'vt')
                ]
            ], 400);
        }

        // 6. 验证码验证通过后，立即删除，防止重放攻击
        vt_delete_user_verification_code($email);

        // 7. 创建新用户
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'registration_failed',
                    'message' => $user_id->get_error_message()
                ]
            ], 400);
        }

        // 执行传统的WordPress原生登录
        $user = get_user_by('ID', $user_id);
        if ($user) {
            wp_set_current_user($user_id, $user->user_login);
            wp_set_auth_cookie($user_id, true);
            do_action('wp_login', $user->user_login, $user);
        }
        
        // 生成JWT token
        $jwt_token = v_generate_jwt_token($user_id);
        
        // 返回用户资源本身
        return new \WP_REST_Response([
            'user_id' => $user_id,
            'username' => $username,
            'email' => $email,
            'access_token' => $jwt_token
        ], 201);
    }
    
    
    /**
     * 发送注册验证码接口
     */
    public function sendVerificationCode(\WP_REST_Request $request) {
        $email = sanitize_email($request->get_param('email'));
        
        if (empty($email)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_email',
                    'message' => __('Please enter your email address', 'vt')
                ]
            ], 400);
        }
        
        // 验证邮箱格式
        if (!is_email($email)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_email',
                    'message' => __('Please enter a valid email address', 'vt')
                ]
            ], 400);
        }
        
        // 检查邮箱发送频率限制
        $throttle_check = $this->checkEmailThrottle($email);
        if (is_wp_error($throttle_check)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => $throttle_check->get_error_code(),
                    'message' => $throttle_check->get_error_message()
                ]
            ], 429); // 429 Too Many Requests
        }
        
        // 检查邮箱是否已被注册
        if (email_exists($email)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'email_exists',
                    'message' => __('This email has been registered', 'vt')
                ]
            ], 409);
        }
        
        // 生成验证码
        $code = \vt_generate_verification_code();
        
        // 保存验证码到数据库
        \vt_save_verification_code($email, $code);
        
        // 发送邮件
        $subject = __('Registration Verification Code', 'vt');
        $message = sprintf(__('Your registration verification code is: %s, valid for 10 minutes.', 'vt'), $code);
        
        $sent = wp_mail($email, $subject, $message);
        
        if ($sent) {
            // 录发送成功，更新限流计数
            $this->recordEmailSent($email);
            
            return new \WP_REST_Response([
                'message' => __('Verification code has been sent to your email', 'vt')
            ], 200);
        }
        
        return new \WP_REST_Response([
            'error' => [
                'code' => 'email_send_failed',
                'message' => __('Failed to send verification code, please try again later', 'vt')
            ]
        ], 500);
    }
    
    /**
     * 忘记密码接口（安全修复：消除邮箱枚举 + transient缓存存储）
     */
    public function forgotPassword(\WP_REST_Request $request) {
        $user_email = sanitize_email($request->get_param('email'));
        
        if (empty($user_email)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_email',
                    'message' => __('Please enter your email address', 'vt')
                ]
            ], 400);
        }
        
        // 检查邮箱发送频率限制
        $throttle_check = $this->checkEmailThrottle($user_email);
        if (is_wp_error($throttle_check)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => $throttle_check->get_error_code(),
                    'message' => $throttle_check->get_error_message()
                ]
            ], 429); // 429 Too Many Requests
        }
        
        // 获取用户数据（删除不存在404报错，防止被枚举邮箱）
        $user_data = get_user_by('email', $user_email);
        
        // 仅已注册用户生成验证码，未注册直接走统一返回，无报错差异
        if ($user_data) {
            // 生成验证码
            $code = \vt_generate_verification_code();

            // 重置密码验证码存入transient，10分钟自动过期
            $trans_key = 'reset_password_verification_' . md5($user_email);
            $expiration_time = time() + 600; // 10分钟过期

            $data = array(
                'code' => (string)$code,
                'expires_at' => $expiration_time,
                'user_id' => $user_data->ID
            );

            set_transient($trans_key, $data, 600);
                    
            // 发送邮件
            $subject = __('Password Reset Verification Code', 'vt');
            $message = sprintf(__('You requested to reset your password. Your verification code is: %s, valid for 10 minutes.', 'vt'), $code);
            
            $sent = wp_mail($user_email, $subject, $message);
            
            if ($sent) {
                // 记录发送成功，更新限流计数
                $this->recordEmailSent($user_email);
            }
        }
        
        // 统一模糊返回：无论邮箱是否注册、发送成功与否，返回相同提示，杜绝枚举
        return new \WP_REST_Response([
            'message' => __('If the account exists, the reset verification code has been sent to your email', 'vt')
        ], 200);
    }

    
    /**
     * 重置密码接口
     */
    public function resetPassword(\WP_REST_Request $request) {
        $email = sanitize_email($request->get_param('email'));
        $code = sanitize_text_field($request->get_param('code'));
        $new_password = $request->get_param('new_password');
        
        if (empty($email) || empty($code) || empty($new_password)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'missing_fields',
                    'message' => __('Please fill in all required fields', 'vt')
                ]
            ], 400);
        }
        
        if (strlen($new_password) < 6) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'weak_password',
                    'message' => __('Password must be at least 6 characters long', 'vt')
                ]
            ], 400);
        }
        
        $trans_key = 'reset_password_verification_' . md5($email);
        $stored_data = get_transient($trans_key);
        
        if (!$stored_data || !isset($stored_data['code']) || !isset($stored_data['expires_at']) || !isset($stored_data['user_id'])) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_verification_code',
                    'message' => __('Verification code is incorrect or expired', 'vt')
                ]
            ], 400);
        }
        
        // 检查验证码是否过期
        if ($stored_data['expires_at'] < time()) {
            vt_delete_reset_verification_code($email);
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'verification_code_expired',
                    'message' => __('Verification code has expired, please request a new one', 'vt')
                ]
            ], 400);
        }
        
        // 检查验证码是否匹配
        $expected_code = (string)$stored_data['code'];
        $received_code = (string)$code;
        
        if (!hash_equals($expected_code, $received_code)) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'verification_code_mismatch',
                    'message' => __('Verification code is incorrect', 'vt')
                ]
            ], 400);
        }

        // 防止跨邮箱验证码滥用攻击
        $user = get_user_by('email', $email);
        if (!$user || $user->ID != $stored_data['user_id']) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'invalid_request',
                    'message' => __('Invalid password reset request.', 'vt')
                ]
            ], 400);
        }
        
        // 重置密码
        $user_id = $stored_data['user_id'];
        wp_set_password($new_password, $user_id);
        
        // 删除验证码缓存
        vt_delete_reset_verification_code($email);

        // 即使有一点点安全隐患，执行传统的WordPress原生登录
        $user = get_user_by('ID', $user_id);
        if ($user) {
            // 手动设置当前用户和认证Cookie，确保登录状态能够保持
            wp_set_current_user($user_id, $user->user_login);
            wp_set_auth_cookie($user_id, true); // 设置记住用户为true
            
            // 触发wp_login动作，确保插件和其他功能可以正确处理登录
            do_action('wp_login', $user->user_login, $user);
        }
        
        return new \WP_REST_Response([
            'message' => __('Password reset successful, please log in again', 'vt')
        ], 200);
    }


    /**
     * 用户登出接口
     */
    public function logout(\WP_REST_Request $request) {
        // 检查用户权限
        if (!is_user_logged_in()) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'unauthorized',
                    'message' => __('Please login first', 'vt')
                ]
            ], 401);
        }
        
        $user_id = get_current_user_id();
        wp_logout();
        
        return new \WP_REST_Response([
            'message' => __('Logout successful', 'vt')
        ], 200);
    }
}



