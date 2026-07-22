<?php
if (!defined('ABSPATH')) exit;

$slider_height = vt_get_config('slider_height', 300);
$slider_autoplay = vt_get_config('slider_autoplay', 5000);
$slider_items = vt_get_config('slider_items', []);
$slider_effect = vt_get_config('slider_effect', 'slide');

$top_items = vt_get_config('top_items', []);
?>

<style>
@media screen and (min-width:900px) {
    .swiper.swiper-container { height: <?php echo (int)$slider_height; ?>px; }
}


</style>

<div class="main-container top">
    <div class="main-widget">

        <div class="swiper swiper-container" 
            data-autoplay="<?php echo esc_attr($slider_autoplay) ?>"
            data-effect="<?php echo esc_attr($slider_effect) ?>" >
            <div class="swiper-wrapper">
                <?php if ($slider_items) : ?>
                    <?php foreach ($slider_items as $k => $v) : ?>
                        <?php
                        $target = (isset($v['target']) && $v['target']) ? 'target="_blank"' : '';    
                        ?>
                        <a class="swiper-slide" href="<?php echo esc_url(isset($v['link']) ? $v['link'] : '') ?>" <?php echo esc_attr($target) ?> >
                            <img src="<?php echo esc_url($v['image']) ?>" alt="">
                            <?php if (!empty($v['title'])) : ?>
                                <div class="slider-title"><?php echo esc_html($v['title']); ?></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-pagination"></div>
        </div>

        <div class="hot-img-widget">
            <?php if ($top_items) : ?>
                <?php foreach ($top_items as $k => $v) : ?>
                    <?php if($k>1) break; ?>
                    <?php
                    $target = (isset($v['target']) && $v['target']) ? 'target="_blank"' : '';    
                    ?>
                    <a class="item" href="<?php echo esc_url(isset($v['link']) ? $v['link'] : '') ?>" <?php echo esc_attr($target) ?> >
                        <img src="<?php echo esc_url($v['image']) ?>" alt="">
                        <div class="title"><?php echo esc_html($v['title']) ?></div>
                    </a>
                <?php endforeach ?>
            <?php endif ?>
        </div>

    </div>
</div>