<?php
/**
 * Copyright (c) vtheme.cn
 *
 * @author vthemecn <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;

?>

<?php
$current_action = get_query_var('action', 'edit');
?>
<div class="vt-account-tab">
    <a class="vt-account-tab-item <?php echo esc_attr(vt_active($current_action,'edit')); ?>" href="<?php echo esc_url(home_url('/account/edit')); ?>">
        <i class="fa-solid fa-user"></i>
        <?php echo esc_html(__('Profile','vt')); ?>
    </a>
    <a class="vt-account-tab-item <?php echo esc_attr(vt_active($current_action,'like')); ?>" href="<?php echo esc_url(home_url('/account/like')); ?>">
        <i class="fa-solid fa-heart"></i>
        <?php echo esc_html(__('Like','vt')); ?>
    </a>
    <a class="vt-account-tab-item <?php echo esc_attr(vt_active($current_action,'star')); ?>" href="<?php echo esc_url(home_url('/account/star')); ?>">
        <i class="fa-solid fa-star"></i>
        <?php echo esc_html(__('Star','vt')); ?>
    </a>
</div>