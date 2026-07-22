<?php
if (!defined('ABSPATH')) exit;

global $current_user;
$current_user = wp_get_current_user();

$footer_bg_type = vt_get_config('footer_bg_type', 'light') == 'darkness' ? 'darkness' : 'light';
$sns_items = vt_get_config('sns_items', []);
$footer_links = vt_get_config('footer_links', []);
$footer_copyright = vt_get_config('footer_copyright', '');
$page_data_type = vt_get_config('page_data_type', 0);
$footer_js = vt_get_config('footer_js', '');

$current_theme = wp_get_theme();
$version = $current_theme->get('Version');
?>


<footer class="footer <?php echo esc_attr($footer_bg_type); ?>" >

    <?php if(vt_get_config('sns_items') && count($sns_items)):?>
        <div class="footer-sns">
            <?php foreach($sns_items as $k => $v): ?>
                <?php
                $link    = esc_url($v['link'] ?? '');
                $title   = esc_attr($v['title'] ?? '');
                $img_src = esc_url($v['image'] ?? '');
                ?>
                <a href="<?php echo $link; ?>" target="_blank" rel="nofollow" title="<?php echo $title; ?>">
                    <img src="<?php echo $img_src; ?>" alt="">
                </a>
            <?php endforeach;?>
        </div>
    <?php endif; ?>

    <?php if( vt_get_config('footer_links') && count($footer_links) ):?>
        <div class="footer-links">
            <?php foreach($footer_links as $k => $v): ?>
                <?php
                $link  = esc_url($v['link'] ?? '');
                $text  = esc_html($v['title'] ?? '');
                ?>
                <a href="<?php echo $link; ?>" target="_blank" rel="nofollow"><?php echo $text; ?></a>
            <?php endforeach;?>
        </div>
    <?php endif; ?>

    <div class="footer-container">
        <?php echo wp_kses_post($footer_copyright); ?>
        <span>
            Theme by <a href="https://vtheme.cn/mirage" copyright target="_blank">Mirage</a>
        </span>
        <?php if($page_data_type == 1): ?>
            <span><?php echo esc_html(__('Query Count','vt')); ?>:<?php echo esc_html(get_num_queries()); ?>  </span>
            <span><?php echo esc_html(__('Execution Time','vt')); ?>:<?php echo esc_html(timer_stop( false, 3 )); ?> </span>
        <?php elseif($page_data_type == 2): ?>
            <?php
            $query_text = esc_js( __('Query Count','vt') .':'. get_num_queries() .' '.__('Execution Time','vt') .':'. timer_stop( false, 3 ) );
            ?>
            <script> console.log('<?php echo $query_text; ?>') </script>
        <?php endif ?>
    </div>
</footer>


<?php
require_once(THEME_DIR . "/templates/bar.php");

if (!$current_user->ID) {
    require_once(THEME_DIR . "/templates/login.php");
}

?>

<script src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/lib/qrcode.js"></script>
<script src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/lib/html2canvas.js"></script>
<!-- <script src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/js/index.js?v=<?php echo esc_attr($version); ?>"></script> -->

<?php wp_footer(); ?>

<?php
// footer_js 允许JS，仅后台管理员可控；若想严格限制改为注释下面一行，不输出
echo $footer_js;
?>

</body>
</html>