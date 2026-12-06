<?php
if (!defined('ABSPATH')) exit;
trait HTR_Curriculum {
 static function groups() {
  static $groups = null;
  if ($groups !== null) return $groups;
  $d = json_decode(file_get_contents(dirname(__DIR__).'/data/curriculum.json'), true);
  $groups = array_merge([['id'=>'vertical','name'=>'学科纵向课程指南','courses'=>$d['vertical']]], $d['grades']); $groups[] = ['id'=>'cross-grade','name'=>'跨年级教学资源','courses'=>$d['cross_grade']]; return $groups;
 }
 static function nodes() { $n=[]; foreach(self::groups() as $g) foreach($g['courses'] as $c) $n[$c['id']]=$c['name']; return $n; }

}
