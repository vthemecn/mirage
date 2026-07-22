<?php
if (!defined('ABSPATH')) exit;

/**
 * 主模版文件
 *
 * @author: vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

get_header();

$home_config = vt_get_config('home_layout', ['enabled' => []]);
$home_layout_enabled = !empty($home_config['enabled']) && is_array($home_config['enabled']) ? $home_config['enabled'] : [];

$template_whitelist = [
    'hot',
    'last',
    'links',
    'notices',
    'slider'
];

if($home_layout_enabled){
    foreach($home_layout_enabled AS $k=>$v){
        $k = trim($k);
        // 校验是否在白名单内，不在直接跳过
        if (!in_array($k, $template_whitelist, true)) {
            continue;
        }
        $file_path = THEME_DIR . '/templates/home/'. $k .'.php';
        
        if(file_exists($file_path) && is_file($file_path)){
            require_once $file_path;
        }
    }
}
?>

<?php
get_footer();