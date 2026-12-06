<?php
if (!defined('ABSPATH')) exit;
trait HTR_Relationships {
 static function relations() { return HTR_Database::relations(); }
 static function posts($r,$public=true) {
  $ids=[]; foreach($r as $a) if(is_array($a)) foreach($a as $id) $ids[]=absint($id);
  $ids=array_values(array_unique(array_filter($ids))); if(!$ids)return [];
  $q=get_posts(['post_type'=>'post','post_status'=>$public?'publish':['publish','draft','pending','private','future'],'post__in'=>$ids,'numberposts'=>-1,'orderby'=>'post__in','suppress_filters'=>false]);
  $out=[]; foreach($q as $p) if($public ? !$p->post_password : current_user_can('edit_post',$p->ID)) $out[$p->ID]=$p; return $out;
 }
 static function clean($r) {
  if(!is_array($r)) throw new Exception('关联数据必须是 JSON 对象。');
  $out=[]; $nodes=self::nodes(); foreach($r as $k=>$a) {
   if(!isset($nodes[$k])||!is_array($a)) throw new Exception('未知课程或无效列表：'.$k);
   foreach($a as $id) { if(!is_int($id)||$id<1||get_post_type($id)!=='post'||!current_user_can('edit_post',$id)||get_post_status($id)==='trash') throw new Exception('无效或无权限的文章 ID：'.(is_scalar($id)?$id:'?')); }
   $out[$k]=array_values(array_unique($a));
  } return $out;
 }

}
