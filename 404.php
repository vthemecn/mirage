<?php
if (!defined('ABSPATH')) exit;

/**
 * 404 模版
 * 
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

get_header();
?>


<div class="page-no-found">
	<img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/images/404.svg" alt="<?php echo esc_attr( '404 ' . __('Page not found','vt') ); ?>">
	<p>404 <?php echo esc_html( __('Page not found','vt') ); ?></p>
	<a href="<?php echo esc_url( home_url('/') ); ?>"><?php echo esc_html( __('Go to home','vt') ); ?></a>
</div>


<?php
get_footer();