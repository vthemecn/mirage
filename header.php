<?php
if (!defined('ABSPATH')) exit;

/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

$current_url = home_url(add_query_arg(array(), $wp->request));

/* 暗黑模式 */
$dark_mode_config = vt_init_dark_mode();
$is_dark_mode = $dark_mode_config['is_dark_mode'];
$dark_mode_class = $dark_mode_config['dark_mode_class'];

$sticky_header = vt_get_config('sticky_header', false) ? 'sticky-header' : '';

$current_user = wp_get_current_user();
?>


<!DOCTYPE html>
<html lang="zh">

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="api-url" content="<?php echo esc_url(home_url()); ?>">
    
    <?php
    require_once THEME_DIR . '/templates/css.php';
    require_once THEME_DIR . '/templates/seo.php';
    ?>

    <?php wp_head(); ?>

</head>


<body class="<?php echo esc_attr($dark_mode_class); ?>" 
    <?php echo esc_attr($sticky_header); ?>>
    
    <?php wp_body_open(); ?>

    <header class="header">
        <div class="header-container">
            <div class="header-nav">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="logo" title="" rel="home">
                    <?php if(vt_get_config('site_logo', '') == ''):?>
                        <?php echo esc_html(get_bloginfo('name')); ?>
                    <?php else: ?>
                        <img light src="<?php echo esc_url(vt_get_config('site_logo', '')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
                        <img darkness src="<?php echo esc_url(vt_get_config('site_logo_darkness', '')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
                    <?php endif; ?>
                </a>

                <a class="top-nav-button search-button hide-on-tablet" href="javascript:;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </a>

                <?php if(vt_get_config('dark_mode_type', 2) != 0): ?>
                    <a class="top-nav-button dark-mode-button <?php echo esc_attr($is_dark_mode ? 'dark' : ''); ?> hide-on-tablet">
                        <i class="fa-solid fa-sun sun"></i>
                        <i class="fa-solid fa-moon moon"></i>
                    </a>
                <?php endif; ?>

                <a class="top-nav-button menu-button hide-on-tablet" href="javascript:;">
                    <i class="fa-solid fa-bars"></i>
                </a>
            </div>

            <div class="vt-menu-widget">
                <div class="action-widget hide-on-tablet">
                    <a class="action-button close" href="javascript:;">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                </div>

                <?php
                $theme_location = "primary";
                if (has_nav_menu('header_main')) {
                    $theme_location = "header_main";
                }
                $nav_str = wp_nav_menu(array(
                    'theme_location'    => $theme_location, 
                    'menu'              => '', 
                    'container'         => false,
                    'container_class'   => '', 
                    'container_id'      => '', 
                    'menu_class'        => 'menu-ul', 
                    'menu_id'           => '',  
                    'echo'              => false, 
                    'fallback_cb'       => 'MyMenu::fallback',  
                    'before'            => '',
                    'after'             => '',
                    'link_before'       => '<span>',
                    'link_after'        => '</span>',
                    'items_wrap'        => '<ul id="%1$s" class="%2$s">%3$s</ul>',  
                    'depth'             => 2, 
                    'walker'            => new MyMenu()
                ));
                echo $nav_str;
                ?>


                <?php
                if ($current_user->ID) {
                    $nickname = esc_html(get_user_meta($current_user->ID, 'nickname', true));
                    $avatar = vt_get_custom_avatar_url($current_user->ID);
                }
                ?>
                
                <div class="lg-action-widget hide-on-mobile">
                    <a class="lg-action-button search-button" href="javascript:;">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </a>

                    <?php if(vt_get_config('dark_mode_type', 2) != 0): ?>
                        <a class="lg-action-button top-nav-button dark-mode-button <?php echo esc_attr($is_dark_mode ? 'dark' : ''); ?>" href="javascript:;">
                            <i class="fa-solid fa-sun sun"></i>
                            <i class="fa-solid fa-moon moon"></i>
                        </a>
                    <?php endif; ?>

                    <!-- <a class="lg-action-button" href="javascript:;">
                        <i class="fa-solid fa-xmark"></i>
                    </a> -->
                    
                    <?php if ($current_user->ID) : ?>
                        <div class="lg-action-avatar">
                            <?php echo get_avatar($current_user->ID, 80); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ( get_option('users_can_register') && !$current_user->ID ): ?>
                    <div class="vt-menu-auth-action">
                        <div class="btn btn-primary-sec signin open-login-dialog">登录</div>
                        <?php if( vt_get_config('signup_button') != false ): ?>
                            <div class="btn btn-primary signup open-login-dialog" data-tab='signup'>注册</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                
                <?php if ($current_user->ID) : ?>
                    <div class="menu-user-widget">
                        <div class="menu-user-header">
                            <?php echo get_avatar($current_user->ID, 80); ?>
                            <div class="meta">
                                <div class="user-nickname"><?php echo $nickname; ?></div>
                                <?php /* ?><div></div><?php */ ?>
                            </div>
                        </div>
                        <div class="menu-user-links">
                            <?php if (user_can($current_user, 'manage_options')) :?>
                                <a href="<?php echo esc_url(admin_url()); ?>">
                                    <i class="fa-solid fa-gauge"></i><?php echo esc_html(__('Dashboard','vt')); ?>
                                </a>
                            <?php endif ?>

                            <a href="<?php echo esc_url(home_url('/account')); ?>">
                                <i class="fa-solid fa-user"></i><?php echo esc_html(__('Profile','vt')); ?>
                            </a>

                            <a href="<?php echo esc_url(home_url('/account/like')); ?>">
                                <i class="fa-solid fa-heart"></i>喜欢
                            </a>

                            <a href="<?php echo esc_url(home_url('/account/star')); ?>">
                                <i class="fa-solid fa-star"></i>收藏
                            </a>

                            <a href="<?php echo esc_url(wp_logout_url($current_url)); ?>">
                                <i class="fa-solid fa-right-from-bracket"></i><?php echo esc_html(__('Logout','vt')); ?>
                            </a>
                        </div>
                    </div>
                <?php endif ?>

            </div>
        </div>
    </header>

    
    <!-- 搜索对话框 -->
    <div class="vt-dialog search-dialog" id="search-dialog">
        <div class="dialog-widget">
            <a class="close close-button" href="javascript:;">
                <i class="fa-solid fa-xmark"></i>
            </a>
            <div class="dialog-header"><?php echo esc_html(__('Search','vt')); ?></div>
            <div class="dialog-body">
                <form action="<?php echo esc_url(home_url('/')); ?>" method="get">
                    <div class="field field-text">
                        <input type="text" name="s" value="" placeholder="<?php echo esc_attr(__('Search','vt')); ?>...">
                    </div>
                    <div class="field field-button">
                        <button type="submit" class="btn btn-primary"><?php echo esc_html(__('Search','vt')); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
