<?php
/**
 * Plugin Name: HiWaldorf Teaching Resources
 * Description: JSON 课程框架与文章关联索引。
 * Version: 2.1.0
 * Requires PHP: 7.4
 * Requires at least: 6.0
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/database.php';
foreach (['curriculum','relationships','catalog','admin','frontend'] as $module) require_once __DIR__.'/includes/'.$module.'.php';
final class HiWaldorf_TR {
 use HTR_Curriculum, HTR_Relationships, HTR_Catalog, HTR_Admin, HTR_Frontend;


}
add_action('admin_menu',['HiWaldorf_TR','menu']);add_action('admin_post_htr_save',['HiWaldorf_TR','save']);add_action('wp_ajax_htr_search',['HiWaldorf_TR','search']);add_shortcode('hiwaldorf_teaching_resources',['HiWaldorf_TR','shortcode']);

register_activation_hook(__FILE__, ['HTR_Database','install']);
add_action('before_delete_post',['HTR_Database','delete_post']);
add_action('admin_init',['HTR_Database','maybe_upgrade']);

add_action('admin_post_htr_export_catalog',['HiWaldorf_TR','export_catalog']);
