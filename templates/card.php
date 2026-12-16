<?php
if (!defined('ABSPATH')) exit;

global $post;
$target = false ? 'target="_blank"' : '';
$avatar = vt_get_custom_avatar_url($post->post_author);
$post_id = $post->ID;

// 喜欢数量
$like_counter = 0;
$sql = "SELECT count(*) AS num FROM {$wpdb->prefix}vt_star WHERE object_id=%s AND type=%s";
$res = $wpdb->get_row($wpdb->prepare($sql, [$post_id, 'like']), ARRAY_A );
$like_counter = $res['num'];
?>
<div class="vt-card-item">
    <div class="vt-card-thumbnail">
        <a href="<?php the_permalink(); ?>" <?php echo esc_attr($target); ?> >
            <?php 
            $has_thumbnail = has_post_thumbnail(); 
            if ($has_thumbnail) : 
                $thumbnail_id = get_post_thumbnail_id();
                $thumbnail_size = !empty($post->vt_image_size) ? $post->vt_image_size : 'medium_large';
                $thumbnail_url = wp_get_attachment_image_src($thumbnail_id, $thumbnail_size)[0];
                $placeholder_url = THEME_URL . '/assets/images/placeholder.svg';
                ?>
                <img class="lazyload-img" 
                     data-src="<?php echo esc_url($thumbnail_url); ?>" 
                     src="<?php echo esc_url($placeholder_url); ?>" 
                     alt="<?php the_title_attribute(); ?>" />
            <?php else : ?>
                <img src="<?php echo esc_url(THEME_URL . '/assets/images/default.jpg'); ?>" alt="<?php the_title_attribute(); ?>" />
            <?php endif; ?>
            <div class="vt-card-badget-widget">
                <?php if(is_sticky()): ?>
                    <div class="vt-card-badget sticky"><?php echo esc_html(__('Sticky','vt')); ?></div>
                <?php endif; ?>
                <?php /* <div class="vt-card-badget vip">VIP</div> */ ?>
            </div>
        </a>
    </div>
    <div class="vt-card-body">
        <h3 class="vt-card-title">
            <a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>" <?php echo esc_attr($target); ?>>
                <?php the_title(); ?>
            </a>
        </h3>

        <?php
        $excerpt = vt_clean_the_excerpt(get_the_excerpt());
        ?>
        <?php if( $excerpt ):?>
            <div class="vt-card-excerpt">
                <?php echo $excerpt ?>
            </div>
        <?php endif; ?>

        <div class="vt-card-meta no-scrollbar">
            <?php
            $categories = get_the_category();
            if ($categories) :
            ?>
                <?php foreach ($categories as $category) : ?>
                    <a href="<?php echo esc_url(get_category_link($category->term_id)); ?>" class="vt-card-tag vt-category">
                        <i class="fas fa-folder"></i>
                        <?php echo esc_html($category->name); ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php
            $tags = get_the_tags();
            if ($tags) :
            ?>
                <?php foreach ($tags as $tag) : ?>
                    <a href="<?php echo esc_url(get_tag_link($tag->term_id)); ?>" class="vt-card-tag">
                        <i class="fas fa-tag"></i>
                        <?php echo esc_html($tag->name); ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="vt-card-footer">
            
            <?php $profile_url = home_url('/user/' . $post->post_author) ?>
            <a class="vt-card-author" href="<?php echo esc_url($profile_url); ?>">
                <div class="avatar"><img src="<?php echo esc_url($avatar); ?>" alt=""></div>
                <span><?php echo esc_html(get_the_author_meta('display_name', $post->post_author)); ?></span>
            </a>
            
            <div class="vt-card-time"  data-time="<?php echo esc_attr(get_the_time('Y-m-d H:i:s')); ?>">
                <i class="fas fa-clock"></i>
                <?php echo vt_get_time(get_the_time('Y-m-d H:i:s') ); ?>
            </div>
            <div class="vt-card-stats">
                <span class="vt-user-post-stat-item">
                    <i class="fas fa-eye"></i>
                    <?php echo esc_html(vt_format_view_count(get_post_views(get_the_ID()))); ?>
                </span>
                <span class="vt-user-post-stat-item">
                    <i class="fas fa-heart"></i>
                    <?php echo esc_html($like_counter); ?>
                </span>
                <span class="vt-user-post-stat-item">
                    <i class="fas fa-comment"></i>
                    <?php echo esc_html(get_comments_number()); ?> 
                </span>
            </div>
        </div>
    </div>
</div>
