<?php
if (!defined('ABSPATH')) exit;
trait HTR_Catalog {
 static function catalog(){ $r=get_option('htr_external_catalog_v2',[]); return is_array($r)?$r:[]; }
 static function public_post($id){$p=$id?get_post($id):null;return $p && $p->post_type==='post' && $p->post_status==='publish' && !$p->post_password;}
 static function validate_catalog($raw){
  $rows=json_decode($raw,true,512,JSON_THROW_ON_ERROR); if(!is_array($rows)||array_values($rows)!==$rows)throw new Exception('资源必须为 JSON 数组');
  $out=[];$urls=[];$posts=[];$nodes=self::nodes();
  foreach($rows as $row){
   if(!is_array($row))throw new Exception('无效资源');
   $id=sanitize_key($row['id']??'');$title=sanitize_text_field($row['title']??'');$url=esc_url_raw($row['url']??'',['http','https']);
   if(!$id||isset($out[$id])||!$title||!filter_var($url,FILTER_VALIDATE_URL)||isset($urls[$url]))throw new Exception('资源 ID、标题或原文链接无效或重复');
   $keys=$row['nodes']??[];if(!is_array($keys)||!$keys)throw new Exception('请选择课程或主题');foreach($keys as $key)if(!is_string($key)||!isset($nodes[$key]))throw new Exception('未知课程');
   $pid=absint($row['post_id']??0);if($pid&&(get_post_type($pid)!=='post'||!current_user_can('edit_post',$pid)||isset($posts[$pid])))throw new Exception('关联文章无效或重复');
   $status=$row['status']??'original';if(!in_array($status,['original','guide','full'],true)||($status!=='original'&&!$pid))throw new Exception('译介状态无效，导读及全文需要关联文章');
   $rights=$row['rights']??'unknown';if(!in_array($rights,['unknown','pending','granted','open','denied'],true))throw new Exception('授权状态无效');
   $e=['id'=>$id,'title'=>$title,'url'=>$url,'nodes'=>array_values(array_unique($keys)),'post_id'=>$pid,'status'=>$status,'rights'=>$rights];
   foreach(['original_title','author','source','date','language','country','edition','type','grade_range'] as $field)$e[$field]=sanitize_text_field($row[$field]??'');$e['summary']=sanitize_textarea_field($row['summary']??'');
   $out[$id]=$e;$urls[$url]=true;if($pid)$posts[$pid]=true;
  }
  return array_values($out);
 }
 static function persist_catalog($value){if(!update_option('htr_external_catalog_v2',$value,false)&&self::catalog()!==$value)throw new Exception('资源保存失败');
 }

 static function save_catalog($raw){self::persist_catalog(self::validate_catalog($raw));}
 static function plan_import($raw,$mode,$old){
  if(!in_array($mode,['append','update','replace'],true))throw new Exception('未知导入模式');
  $incoming=self::validate_catalog($raw);$out=$mode==='replace'?[]:$old;$ids=[];$urls=[];$added=0;$updated=0;$skipped=0;
  foreach($out as $i=>$e){$ids[$e['id']]=$i;$urls[$e['url']]=$i;}
  foreach($incoming as $e){
   $a=$ids[$e['id']]??null;$b=$urls[$e['url']]??null;
   if($a!==null&&$b!==null&&$a!==$b)throw new Exception('ID 与 URL 指向不同资源：'.$e['id']);
   $i=$a??$b;
   if($i!==null){if($mode==='append'){$skipped++;continue;}
    $prev=$out[$i];if($a===null||$b===null)throw new Exception('更新时 ID 或 URL 不一致：'.$e['id']);
    foreach(['post_id','status','rights'] as $k)$e[$k]=$prev[$k];
    $e['nodes']=array_values(array_unique(array_merge($prev['nodes'],$e['nodes'])));
    if($e===$prev){$skipped++;continue;}$out[$i]=$e;$updated++;
   }else{$ids[$e['id']]=count($out);$urls[$e['url']]=count($out);$out[]=$e;$added++;}
  }
  $out=self::validate_catalog(wp_json_encode($out));
  return ['rows'=>$out,'message'=>sprintf('新增 %d，更新 %d，跳过 %d；导入前 %d，导入后 %d 项',$added,$updated,$skipped,count($old),count($out))];
 }
 static function import_catalog(){
  $raw=wp_unslash($_POST['catalog']??'');$mode=sanitize_key($_POST['catalog_mode']??'append');$old=self::catalog();
  $plan=self::plan_import($raw,$mode,$old);$key='htr_import_'.get_current_user_id();
  if(($_POST['catalog_step']??'')==='commit'){
   $preview=get_transient($key);if(!is_array($preview)||!hash_equals($preview['hash'],hash('sha256',serialize([$old,$raw,$mode]))))throw new Exception('预检已失效或数据已变化，请重新预检');
   if($mode==='replace'&&($_POST['confirm_replace']??'')!=='1')throw new Exception('请确认覆盖');
   self::persist_catalog($plan['rows']);delete_transient($key);return '导入完成：'.$plan['message'];
  }
  set_transient($key,['hash'=>hash('sha256',serialize([$old,$raw,$mode])),'raw'=>$raw,'mode'=>$mode,'message'=>$plan['message']],600);return '预检通过：'.$plan['message'].'。尚未写入，请确认导入。';
 }
 static function export_catalog(){
  if(!current_user_can('manage_options'))wp_die('无权限');check_admin_referer('htr_export');nocache_headers();header('Content-Type: application/json; charset=UTF-8');header('Content-Disposition: attachment; filename="hiwaldorf-external-resources-'.gmdate('Ymd-His').'.json"');echo wp_json_encode(self::catalog(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;
 }
 static function mutate_entry($mode){
  $rows=self::catalog(); $id=sanitize_key(wp_unslash($_POST['entry_id']??'')); $index=null;
  foreach($rows as $k=>$row)if($row['id']===$id)$index=$k;
  if($id!==''&&$index===null)throw new Exception('资源不存在，请刷新页面');
  if($mode==='entry_delete'){if($index===null)throw new Exception('请选择资源');unset($rows[$index]);}
  else {
   $e=['id'=>$id?:wp_generate_uuid4()];
   foreach(['title','url','original_title','author','source','date','language','country','edition','type','grade_range','summary','post_id','status','rights'] as $f){$v=wp_unslash($_POST[$f]??'');if(!is_string($v))throw new Exception('字段格式无效');$e[$f]=$v;}
   $e['nodes']=wp_unslash($_POST['nodes']??[]);
   if($index===null)$rows[]=$e;else $rows[$index]=$e;
  }
  self::save_catalog(wp_json_encode(array_values($rows)));
 }
 static function entry_admin(){
  $base=add_query_arg('tab','external',admin_url('tools.php?page=hiwaldorf-tr'));$rows=self::catalog();$nodes=self::nodes();
  $edit=sanitize_key($_GET['edit']??'');$entry=[];foreach($rows as $e)if($e['id']===$edit)$entry=$e;
  $q=sanitize_text_field(wp_unslash($_GET['q']??''));$filter=sanitize_key($_GET['node']??'');
  echo '<h2>外部资源管理 <a class="page-title-action" href="'.esc_url(add_query_arg('edit','new',$base)).'">新增资源</a></h2>';
  if($edit==='new'||$entry){
   echo '<h3>'.($entry?'编辑资源':'新增资源').'</h3><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('htr_save');echo '<input type="hidden" name="action" value="htr_save"><input type="hidden" name="mode" value="entry_save"><input type="hidden" name="entry_id" value="'.esc_attr($entry['id']??'').'"><table class="form-table">';
   foreach(['title'=>'中文标题','url'=>'原文链接','original_title'=>'原文标题','author'=>'作者','source'=>'来源机构','date'=>'发表时间','language'=>'原始语言','country'=>'国家或地区','edition'=>'出版版本','type'=>'资源类型','grade_range'=>'年级范围','post_id'=>'关联站内文章 ID'] as $f=>$label){$required=in_array($f,['title','url'],true);echo '<tr><th><label for="htr-'.$f.'">'.esc_html($label).($required?' *':'').'</label></th><td><input class="regular-text" id="htr-'.$f.'" name="'.$f.'" type="'.($f==='url'?'url':($f==='post_id'?'number':'text')).'" '.($required?'required':'').' value="'.esc_attr($entry[$f]??'').'"></td></tr>';}
   echo '<tr><th><label for="htr-summary">中文简介</label></th><td><textarea id="htr-summary" name="summary" rows="5" class="large-text">'.esc_textarea($entry['summary']??'').'</textarea></td></tr>';
   foreach(['status'=>['original'=>'原文索引','guide'=>'中文导读','full'=>'中文全文'],'rights'=>['unknown'=>'尚未核实','pending'=>'待授权','granted'=>'已授权','open'=>'开放许可','denied'=>'未获授权']] as $f=>$opts){echo '<tr><th><label for="htr-'.$f.'">'.($f==='status'?'译介状态':'授权状态').'</label></th><td><select id="htr-'.$f.'" name="'.$f.'">';foreach($opts as $k=>$v)echo '<option value="'.$k.'" '.selected($entry[$f]??array_key_first($opts),$k,false).'>'.esc_html($v).'</option>';echo '</select></td></tr>';}
   echo '<tr><th>关联课程或主题 *</th><td><p>可跨组多选，至少选择一项。</p>';foreach(self::groups() as $g){echo '<details '.(array_intersect(array_column($g['courses'],'id'),$entry['nodes']??[])?'open':'').'><summary>'.esc_html($g['name']).'</summary><div style="display:flex;flex-wrap:wrap;gap:12px;padding:10px">';foreach($g['courses'] as $c)echo '<label><input type="checkbox" name="nodes[]" value="'.esc_attr($c['id']).'" '.checked(in_array($c['id'],$entry['nodes']??[],true),true,false).'>'.esc_html($c['name']).'</label>';echo '</div></details>';}echo '</td></tr></table><button class="button button-primary">保存资源</button> <a class="button" href="'.esc_url($base).'">取消</a></form><hr>';
  }
  echo '<form method="get"><input type="hidden" name="page" value="hiwaldorf-tr"><input type="hidden" name="tab" value="external"><input type="search" name="q" placeholder="标题、作者、来源或链接" value="'.esc_attr($q).'"><select name="node"><option value="">全部课程</option>';foreach(self::groups() as $g){echo '<optgroup label="'.esc_attr($g['name']).'">';foreach($g['courses'] as $c)echo '<option value="'.esc_attr($c['id']).'" '.selected($filter,$c['id'],false).'>'.esc_html($c['name']).'</option>';echo '</optgroup>';}echo '</select> <button class="button">筛选</button></form><table class="widefat striped"><thead><tr><th>资源</th><th>课程</th><th>译介状态</th><th>操作</th></tr></thead><tbody>';
  $count=0;foreach($rows as $e){if($filter&&!in_array($filter,$e['nodes'],true))continue;if($q!==''&&stripos(implode(' ',[$e['title'],$e['original_title'],$e['author'],$e['source'],$e['url']]),$q)===false)continue;$count++;$labels=[];foreach($e['nodes'] as $n)$labels[]=$nodes[$n]??$n;echo '<tr><td><strong>'.esc_html($e['title']).'</strong><br><a href="'.esc_url($e['url']).'" target="_blank" rel="noopener noreferrer">阅读原文</a></td><td>'.esc_html(implode('、',$labels)).'</td><td>'.esc_html(['original'=>'原文索引','guide'=>'中文导读','full'=>'中文全文'][$e['status']]??'').'</td><td><a href="'.esc_url(add_query_arg('edit',$e['id'],$base)).'">编辑</a> <form style="display:inline" method="post" action="'.esc_url(admin_url('admin-post.php')).'" onsubmit="return confirm(&quot;确认删除此资源？&quot;)">';wp_nonce_field('htr_save');echo '<input type="hidden" name="action" value="htr_save"><input type="hidden" name="mode" value="entry_delete"><input type="hidden" name="entry_id" value="'.esc_attr($e['id']).'"><button class="button-link-delete">删除</button></form></td></tr>';}
  if(!$count)echo '<tr><td colspan="4">暂无匹配资源。</td></tr>';echo '</tbody></table><p>显示 '.esc_html($count).' / '.esc_html(count($rows)).' 项资源</p>';
 }
 static function catalog_admin(){
  $preview=get_transient('htr_import_'.get_current_user_id());$mode=$preview['mode']??'append';
  echo '<h2>外部资源导入与备份</h2><p>当前 '.count(self::catalog()).' 项。默认增量导入，已有资源不会被覆盖。更新模式保留译介、授权、关联文章及已有课程关联。</p><p><a class="button" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=htr_export_catalog'),'htr_export')).'">下载完整 JSON 备份</a></p><details><summary>可用课程 ID</summary><pre>'.esc_html(wp_json_encode(self::nodes(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre></details><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('htr_save');echo '<input type="hidden" name="action" value="htr_save"><input type="hidden" name="mode" value="catalog"><label>导入模式 <select name="catalog_mode">';foreach(['append'=>'增量导入（默认）','update'=>'更新导入','replace'=>'覆盖导入（危险）'] as $k=>$v)echo '<option value="'.$k.'" '.selected($mode,$k,false).'>'.esc_html($v).'</option>';echo '</select></label><textarea name="catalog" rows="15" class="large-text code" placeholder="粘贴 JSON 数组">'.esc_textarea($preview['raw']??'').'</textarea><button name="catalog_step" value="preview" class="button button-primary">预检 JSON</button>';
  if(is_array($preview)){echo '<p>'.esc_html($preview['message']).'（尚未写入）</p>';if($mode==='replace')echo '<p><label><input type="checkbox" name="confirm_replace" value="1">确认完全替换当前外部资源</label></p>';echo '<button name="catalog_step" value="commit" class="button">确认导入</button>';}
  echo '</form>';
 }
 static function render_entry($e){
  echo '<li class="htr-external"><strong>'.esc_html($e['title']).'</strong>';
  if($e['original_title'])echo '<div class="htr-meta">'.esc_html($e['original_title']).'</div>';
  $meta=implode(' · ',array_filter([$e['author'],$e['source'],$e['date'],$e['language'],$e['country'],$e['edition'],$e['grade_range']]));if($meta)echo '<div class="htr-meta">'.esc_html($meta).'</div>';
  if($e['summary'])echo '<p>'.esc_html($e['summary']).'</p>';
  echo '<a href="'.esc_url($e['url']).'" rel="noopener noreferrer">阅读原文</a>';
  if(self::public_post($e['post_id']))echo ' · <a href="'.esc_url(get_permalink($e['post_id'])).'">'.esc_html($e['status']==='full'?'中文全文':($e['status']==='guide'?'中文导读':'站内相关文章')).'</a>';else echo ' <span class="htr-meta">原文索引</span>';
  echo '</li>';
 }
}
