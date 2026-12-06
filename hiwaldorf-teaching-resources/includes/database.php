<?php
if (!defined('ABSPATH')) exit;
final class HTR_Database {
 const VERSION = '1';
 const LEGACY = 'hiwaldorf_teaching_relationships';
 static function table(){global $wpdb;return $wpdb->prefix.'hiwaldorf_teaching_resources';}
 static function install(){
  global $wpdb; $t=self::table(); $charset=$wpdb->get_charset_collate();
  require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE $t (
resource_id varchar(100) NOT NULL,
post_id bigint(20) unsigned NOT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (resource_id,post_id),
KEY idx_post_id (post_id)
) ENGINE=InnoDB $charset;");
  if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($t)))!==$t) throw new RuntimeException('无法创建教学资源表');
  // Import legacy option only once; keep it as a recovery backup.
  $legacy=get_option(self::LEGACY,null);
  if(get_option('htr_db_version')!==self::VERSION && is_array($legacy)){
   self::transaction(function() use($legacy,$wpdb,$t){
    foreach($legacy as $key=>$ids){if(!isset(HiWaldorf_TR::nodes()[$key])||!is_array($ids))continue;
     foreach($ids as $id){$id=absint($id);if(!$id||get_post_type($id)!=='post')continue;
      self::query($wpdb->prepare("INSERT INTO $t (resource_id,post_id,created_at) VALUES (%s,%d,%s) ON DUPLICATE KEY UPDATE post_id=VALUES(post_id)",$key,$id,current_time('mysql',true)));
     }
    }
   });
  }
  update_option('htr_db_version',self::VERSION,false);
 }
 static function maybe_upgrade(){if(get_option('htr_db_version')!==self::VERSION && current_user_can('manage_options')){try{self::install();}catch(Throwable $e){add_action('admin_notices',function(){echo '<div class="notice notice-error"><p>教学资源数据库初始化失败，请检查数据库权限。</p></div>';});}}}
 static function query($sql){global $wpdb;$r=$wpdb->query($sql);if($r===false)throw new RuntimeException('教学资源数据库操作失败');return $r;}
 static function transaction($fn){self::query('START TRANSACTION');try{$fn();self::query('COMMIT');}catch(Throwable $e){global $wpdb;$wpdb->query('ROLLBACK');throw $e;}}
 static function relations(){global $wpdb;$t=self::table();$rows=$wpdb->get_results("SELECT resource_id,post_id FROM $t ORDER BY resource_id,post_id",ARRAY_A);if($wpdb->last_error)throw new RuntimeException('无法读取关联数据');$r=[];foreach($rows as $row)$r[$row['resource_id']][]=(int)$row['post_id'];return $r;}
 static function replace($r,$key=null){global $wpdb;$t=self::table();self::transaction(function()use($r,$key,$wpdb,$t){
  $old=self::relations();$keys=$key===null?array_unique(array_merge(array_keys($old),array_keys($r))):[$key];
  foreach($keys as $k){$before=$old[$k]??[];$after=$r[$k]??[];
   foreach(array_diff($before,$after) as $id)self::query($wpdb->prepare("DELETE FROM $t WHERE resource_id=%s AND post_id=%d",$k,$id));
   foreach(array_diff($after,$before) as $id)self::query($wpdb->prepare("INSERT INTO $t (resource_id,post_id,created_at) VALUES (%s,%d,%s) ON DUPLICATE KEY UPDATE post_id=VALUES(post_id)",$k,$id,current_time('mysql',true)));
  }
 });}
 static function delete_post($id){global $wpdb;if(get_option('htr_db_version')===self::VERSION)$wpdb->delete(self::table(),['post_id'=>(int)$id],['%d']);}
}
