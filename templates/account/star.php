<?php
/**
 * 页面：/account/edit
 * 
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

 if (!defined('ABSPATH')) exit;

get_header();

// 获取全局变量
global $wp_query;
global $current_user;
global $wpdb;
global $post;


// 使用当前登录用户
$param_user_id = get_current_user_id();
$param_user = get_user_by('id', $param_user_id);

// 获取用户性别
$user_meta = get_user_meta($param_user_id);
$gender = isset($user_meta['gender'][0]) ? $user_meta['gender'][0] : '0';

// 获取当前用户会员等级
$param_user_level = get_user_meta($param_user->ID, 'membership_level', true);
$param_user_level = $param_user_level !== "" ? $param_user_level : 'free';

$levels = array(
        'free' => __('Regular User', 'vt'),
        'vip' => __('VIP User', 'vt'),
        'svip' => __('SVIP User', 'vt')
);
$level_text = $levels[$param_user_level];

?>

<?php
global $wpdb;

// 【删除重复变量定义】
// 每页显示条数
$pageSize = 6;
// 数据总数
$sql = "SELECT COUNT(s.id) FROM {$wpdb->prefix}vt_star AS s
        WHERE s.type='star' AND s.user_id=%d";
$count_query = $wpdb->prepare($sql, $param_user_id);
$counter = $wpdb->get_var($count_query);

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$start = $pageSize * ($page - 1);

$sql = "SELECT s.id AS star_id, s.user_id, s.object_id, p.post_title FROM {$wpdb->prefix}vt_star AS s
        LEFT JOIN {$wpdb->prefix}posts AS p ON p.ID=s.object_id 
        WHERE s.type='star' AND s.user_id=%d
        ORDER BY s.id DESC LIMIT %d OFFSET %d";
$list = $wpdb->get_results($wpdb->prepare($sql, $param_user_id, $pageSize, $start));

// 分页类
// 计算总页数
$max_num_pages = ceil($counter / $pageSize);
?>


<div class="vt-account-banner">
    <div class="title"><?php echo esc_html(__('Account','vt')); ?></div>
</div>


<?php require_once THEME_DIR . '/templates/account/tab.php'; ?>


<div class="vt-account-container">
    <div class="vt-account-wrapper">
        <div class="vt-account-panel">
            <div class="vt-account-panel-title"><?php echo esc_html(__('Star', 'vt')); ?></div>

            <?php foreach($list as $k=>$v): ?>
                <?php
                $post = get_post($v->object_id);
                if (!empty($post)) {
                    setup_postdata($post);
                    require THEME_DIR . '/templates/card.php';
                    wp_reset_postdata();
                }
                ?>
            <?php endforeach; ?>

            <?php if($list && $max_num_pages > 1): ?>
            <div class="vt-captain-pagination pagination-container">
                <?php
                // 修正：当前参数是 page 不是 paged
                $base = remove_query_arg('page');
                if (strpos($base, '?') === false) {
                    $base .= '?page=%#%';
                } else {
                    $base .= '&page=%#%';
                }

                echo paginate_links([
                    'base'      => $base,
                    'current'   => $page,
                    'total'     => $max_num_pages,
                    'prev_text' => '<i class="fas fa-chevron-left"></i>',
                    'next_text' => '<i class="fas fa-chevron-right"></i>',
                    'type'      => 'list',
                    'end_size'  => 2,
                    'mid_size'  => 2,
                ]);
                ?>
            </div>
            <?php endif; ?>

            <?php if(!$list): ?>
                <div class="vt-account-no-content">
                    <img src="<?php echo esc_url(THEME_URL.'/assets/images/empty.png'); ?>" alt="">
                    <div class="title"><?php echo esc_html(__('No Content','vt')); ?></div>
                </div>
            <?php endif; ?>
            
        </div>
    </div>

</div>


<?php
$account_ajax_object = array(
    'update_user_api_url' => home_url('/wp-json/vtheme/v1/users/'.$param_user_id)
);
?>

<script type="text/javascript">
var account_ajax_object = <?php echo json_encode($account_ajax_object); ?>;
console.log('account_ajax_object', account_ajax_object);
</script>


<?php get_footer(); ?>