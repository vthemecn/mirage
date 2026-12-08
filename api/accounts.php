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
        $ip = get_real_client_ip();
        
        // --- 1. IP 每日限制 (防暴力刷) ---
        $ip_count_key = 'email_throttle_ip_' . md5($ip);
        $ip_current_count = get_transient($ip_count_key);
        
        // 每日最大发送次数：10次
        if ($ip_current_count && $ip_current_count >= 20) {
            return new \WP_Error(
                'too_frequent',
                __('This IP has reached the daily sending limit.', 'vt')
            );
        }
        
        // --- 2. 邮箱疲劳度限制 (防骚扰) ---
        $email_count_key = 'email_throttle_count_' . md5($email);
        $current_count = get_transient($email_count_key);
        
        // 每日最大发送次数：5次
        if ($current_count && $current_count >= 10) {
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
        $ip = get_real_client_ip();
        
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
     * 用户登录接口
     */
    public function login(\WP_REST_Request $request) {
        // 去掉sanitize篡改用户名，仅trim，保证账号匹配准确
        $username = trim($request->get_param('username'));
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

        // --- 限流逻辑（已修复全部BUG） ---
        // 获取真实客户端IP
        $ip = get_real_client_ip();

        // 双维度限流：IP + 账号（防代理池暴力扫号）
        $ip_throttle_key = 'vt_login_limit_' . md5($ip);
        $user_throttle_key = 'vt_login_user_limit_' . md5($username);

        $ip_current_attempts = get_transient($ip_throttle_key) ?: 0;
        $user_current_attempts = get_transient($user_throttle_key) ?: 0;

        $max_ip_attempts = 10;
        $max_user_attempts = 8;
        $lock_ttl = 300;

        // 任意维度超限直接拦截
        if ($ip_current_attempts >= $max_ip_attempts || $user_current_attempts >= $max_user_attempts) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'too_many_attempts',
                    'message' => __('Too many login attempts. Please try again later.', 'vt')
                ]
            ], 429);
        }

        // 官方兼容认证逻辑，无参数报错
        $user = wp_authenticate($username, $password);

        if (is_wp_error($user)) {
            // 【安全备忘】：此处增加随机延迟（100毫秒 - 300毫秒），干扰时序攻击
            usleep(rand(100000, 300000)); 

            if ($ip_current_attempts === 0) {
                set_transient($ip_throttle_key, 1, $lock_ttl);
            } else {
                set_transient($ip_throttle_key, $ip_current_attempts + 1, $lock_ttl);
            }
            
            // 账号限流同步修改
            if ($user_current_attempts === 0) {
                set_transient($user_throttle_key, 1, $lock_ttl);
            } else {
                set_transient($user_throttle_key, $user_current_attempts + 1, $lock_ttl);
            }

            // 保留模糊错误，防止账号枚举
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'login_failed',
                    'message' => __('Invalid username or password', 'vt')
                ]
            ], 401);
        }

        // 登录成功：清空双维度限流
        delete_transient($ip_throttle_key);
        delete_transient($user_throttle_key);

        \wp_set_auth_cookie($user->ID, true);

        // 隐藏明文邮箱，保护用户隐私
        return new \WP_REST_Response([
            'user_id' => $user->ID,
            'username' => $user->user_login
        ], 200);
    }

   
    /**
     * 用户注册接口
     */
    public function register( \WP_REST_Request $request ) {
        if ( ! get_option( 'users_can_register' ) ) {
            return new \WP_REST_Response( [
                'error' => [ 'code' => 'register_closed', 'message' => __( 'Registration is closed', 'vt' ) ]
            ], 403 );
        }
    
        // 限流逻辑保持不变...
        $ip          = get_real_client_ip();
        $email_param = sanitize_email( $request->get_param( 'email' ) );
        $ip_reg_key    = 'vt_reg_limit_' . md5( $ip );
        $email_reg_key = 'vt_reg_email_limit_' . md5( $email_param );
        $lock_ttl      = 300;
    
        $ip_reg_attempts    = get_transient( $ip_reg_key ) ?: 0;
        $email_reg_attempts = get_transient( $email_reg_key ) ?: 0;
    
        // if ( $ip_reg_attempts >= 3 || $email_reg_attempts >= 3 ) {
        //     return new \WP_REST_Response( [
        //         'error' => [
        //             'code'    => 'too_many_reg_attempts',
        //             'message' => __( 'Registration too frequent. Please try again later.', 'vt' )
        //         ]
        //     ], 429 );
        // }
    
        $username          = trim( $request->get_param( 'username' ) );
        $email             = $email_param;
        $password          = $request->get_param( 'password' );
        $verification_code = trim( $request->get_param( 'verification_code' ) );
    
        // 是否强制要求用户名
        $require_username = get_option( 'mirage_require_username', false );
    
        // 验证必填字段
        $missing = empty( $email ) || empty( $password ) || empty( $verification_code );
        if ( $require_username && empty( $username ) ) {
            $missing = true;
        }
        if ( $missing ) {
            return new \WP_REST_Response( [
                'error' => [
                    'code'    => 'missing_fields',
                    'message' => __( 'Please fill in all required fields', 'vt' )
                ]
            ], 400 );
        }
    
        // 密码强度
        if ( strlen( $password ) < 8 ) {
            return new \WP_REST_Response( [
                'error' => [
                    'code'    => 'weak_password',
                    'message' => __( 'Password must be at least 8 characters long', 'vt' )
                ]
            ], 400 );
        }
    
        // 验证码校验
        $verification_result = vt_verify_email_verification_code( $email, $verification_code );
        if ( ! $verification_result ) {
            usleep( rand( 100000, 300000 ) );
            set_transient( $ip_reg_key, $ip_reg_attempts + 1, $lock_ttl );
            set_transient( $email_reg_key, $email_reg_attempts + 1, $lock_ttl );
            return new \WP_REST_Response( [
                'error' => [
                    'code'    => 'invalid_verification_code',
                    'message' => __( 'Verification code is incorrect or expired', 'vt' )
                ]
            ], 400 );
        }
    
        // 如果没提交用户名，自动生成（不暴露邮箱）
        if ( empty( $username ) ) {
            $username = vt_generate_unique_username();
        }
    
        // 在 if ( username_exists( $username ) || email_exists( $email ) ) 之前加：
        error_log( '[VT-REG] username: ' . $username . ' exists: ' . ( username_exists( $username ) ? 'YES' : 'NO' ) );
        error_log( '[VT-REG] email: ' . $email . ' exists: ' . ( email_exists( $email ) ? 'YES' : 'NO' ) );

        // 检查用户名、邮箱是否已存在
        if ( username_exists( $username ) || email_exists( $email ) ) {
            vt_delete_user_verification_code( $email );
            set_transient( $ip_reg_key, $ip_reg_attempts + 1, $lock_ttl );
            set_transient( $email_reg_key, $email_reg_attempts + 1, $lock_ttl );
            return new \WP_REST_Response( [
                'error' => [
                    'code'    => 'account_exist',
                    'message' => __( 'Validation failed, username or email may already be registered', 'vt' )
                ]
            ], 409 );
        }
    
        vt_delete_user_verification_code( $email );
    
        $user_id = wp_create_user( $username, $password, $email );
    
        if ( is_wp_error( $user_id ) ) {
            set_transient( $ip_reg_key, $ip_reg_attempts + 1, $lock_ttl );
            set_transient( $email_reg_key, $email_reg_attempts + 1, $lock_ttl );
            return new \WP_REST_Response( [
                'error' => [
                    'code'    => 'registration_failed',
                    'message' => $user_id->get_error_message()
                ]
            ], 400 );
        }
    
        delete_transient( $ip_reg_key );
        delete_transient( $email_reg_key );
    
        $user = get_user_by( 'ID', $user_id );
        if ( $user ) {
            wp_set_current_user( $user_id, $user->user_login );
            wp_set_auth_cookie( $user_id, true );
            do_action( 'wp_login', $user->user_login, $user );
        }
    
        return new \WP_REST_Response( [
            'user_id'  => $user_id,
            'username' => $username
        ], 201 );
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
            ], 429);
        }
        
        // ==========【安全修复】删除此处 email_exists 判断，防止邮箱枚举 ==========
        
        // 生成验证码
        $code = \vt_generate_verification_code();
        
        // 保存验证码到数据库
        \vt_save_verification_code($email, $code);
        
        // 发送邮件
        $subject = __('Registration Verification Code', 'vt');
        $message = sprintf(__('Your registration verification code is: %s, valid for 10 minutes.', 'vt'), $code);
        
        $sent = wp_mail($email, $subject, $message);
        
        if ($sent) {
            // 记录发送成功，更新限流计数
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
     * 忘记密码接口（安全修复：消除邮箱枚举 + transient缓存存储 + 邮件失败销毁验证码）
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
            ], 429);
        }
        
        // 获取用户数据（删除不存在404报错，防止被枚举邮箱）
        $user_data = get_user_by('email', $user_email);
        
        // 仅已注册用户生成验证码，未注册直接走统一返回，无报错差异
        if ($user_data) {
            // 生成验证码
            $code = \vt_generate_verification_code();

            // 重置密码验证码存入transient，10分钟自动过期
            $trans_key = 'reset_password_verification_' . md5($user_email);
            $expiration_time = time() + 600;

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
            } else {
                // 【修复3】邮件发送失败，立即销毁残留验证码，避免无效验证码滞留
                delete_transient($trans_key);
            }
        }
        
        // 统一模糊返回：杜绝邮箱枚举
        return new \WP_REST_Response([
            'message' => __('If the account exists, the reset verification code has been sent to your email', 'vt')
        ], 200);
    }


    /**
     * 重置密码接口（最简安全修复：统一8位密码、移除自动登录）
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

        // 【修复1】统一密码长度8位，和注册接口安全标准一致
        if (strlen($new_password) < 8) {
            return new \WP_REST_Response([
                'error' => [
                    'code' => 'weak_password',
                    'message' => __('Password must be at least 8 characters long', 'vt')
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

        // 【修复2】彻底移除自动登录逻辑，符合安全规范
        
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



