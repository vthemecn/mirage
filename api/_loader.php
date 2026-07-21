<?php
/**
 * API 入口文件
 *
 * @author vtheme <mail@vtheme.cn>
 * @link https://vtheme.cn
 */

if (!defined('ABSPATH')) exit;


require_once THEME_DIR . '/api/users.php';
require_once THEME_DIR . '/api/accounts.php';


new vtheme\api\Accounts();
new vtheme\api\Users();
