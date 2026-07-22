<?php
if (!defined('ABSPATH')) exit;

/**
 * API 入口文件
 *
 * @author vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */


require_once THEME_DIR . '/api/users.php';
require_once THEME_DIR . '/api/accounts.php';


new vtheme\api\Accounts();
new vtheme\api\Users();
