<?php
if (!defined('ABSPATH')) exit;
trait HTR_Admin {
 static function menu(){add_management_page('教学资源库','教学资源库','manage_options','hiwaldorf-tr',[__CLASS__,'admin']);}
 static function save(){
  if(!current_user_can('manage_options')) wp_die('无权限'); check_admin_referer('htr_save');
  try { $r=[]; $mode=sanitize_key($_POST['mode']??'');
   if(in_array($mode,['entry_save','entry_delete'],true)) { self::mutate_entry($mode); }
   elseif($mode==='catalog') { self::save_catalog(wp_unslash($_POST['catalog']??'')); }
   elseif($mode==='import') { $r=json_decode(wp_unslash($_POST['json']??''),true,512,JSON_THROW_ON_ERROR); }
   elseif($mode==='course') { $key=sanitize_key($_POST['course']??''); if(!isset(self::nodes()[$key]))throw new Exception('未知课程'); $raw=trim(wp_unslash($_POST['ids']??'')); if($raw!==''&&!preg_match('/^\d+(?:[\s,]+\d+)*$/D',$raw))throw new Exception('请输入以逗号或空格分隔的数字 ID'); $r[$key]=$raw===''?[]:array_map('intval',preg_split('/[\s,]+/',$raw)); }
   else throw new Exception('未知操作');
   if(!in_array($mode,['catalog','entry_save','entry_delete'],true)){ $r=self::clean($mode==='course'?[$key=>$r[$key]]:$r); HTR_Database::replace($r,$mode==='course'?$key:null); } $msg='已保存';
  }catch(Throwable $e){$msg='未保存：'.$e->getMessage();}
  set_transient('htr_notice_'.get_current_user_id(),$msg,60); wp_safe_redirect(add_query_arg('tab',in_array($mode??'',['entry_save','entry_delete'],true)?'external':(in_array($mode??'',['catalog','import'],true)?'backup':'courses'),admin_url('tools.php?page=hiwaldorf-tr')));exit;
 }
 static function search(){if(!current_user_can('manage_options'))wp_send_json_error([],403);check_ajax_referer('htr_search');$q=sanitize_text_field(wp_unslash($_GET['q']??''));$out=[];if($q!=='')foreach(get_posts(['post_type'=>'post','post_status'=>['publish','draft','pending','private','future'],'s'=>$q,'numberposts'=>20]) as $p)if(current_user_can('edit_post',$p->ID))$out[]=['id'=>$p->ID,'title'=>$p->post_title];wp_send_json_success($out);}
 static function admin(){
  try {$r=self::relations();} catch(Throwable $e){echo '<div class="notice notice-error"><p>教学资源数据库不可用，请检查插件安装。</p></div>';return;} $posts=self::posts($r);$all=self::nodes();$external=[];foreach(self::catalog() as $e)foreach($e['nodes'] as $node)$external[$node][]=$e; $covered=0;foreach($all as $id=>$name)if(array_intersect($r[$id]??[],array_keys($posts))||!empty($external[$id]))$covered++;
  $notice=get_transient('htr_notice_'.get_current_user_id());delete_transient('htr_notice_'.get_current_user_id());
  echo '<div class="wrap"><h1>华德福十二年课程资源库</h1>';if($notice)echo '<p role="status">'.esc_html($notice).'</p>';$tab=sanitize_key($_GET['tab']??'overview'); if(!in_array($tab,['overview','courses','external','backup'],true))$tab='overview';
  echo '<nav class="nav-tab-wrapper">';foreach(['overview'=>'建设概览','courses'=>'课程关联','external'=>'外部资源','backup'=>'导入与备份'] as $k=>$label)echo '<a class="nav-tab '.($tab===$k?'nav-tab-active':'').'" href="'.esc_url(add_query_arg('tab',$k,admin_url('tools.php?page=hiwaldorf-tr'))).'">'.esc_html($label).'</a>';echo '</nav>';
  if($tab==='overview'){echo '<p>公开资源覆盖：'.esc_html($covered.' / '.count($all)).'；未覆盖：'.(count($all)-$covered).'</p><p>外部资源：'.count(self::catalog()).' 项</p><p>短代码：<code>[hiwaldorf_teaching_resources]</code></p></div>';return;}
  if($tab==='external'){self::entry_admin();echo '</div>';return;}
  if($tab==='courses'){echo ' <h2>查找文章 ID</h2><input id="htr-search" type="search" placeholder="文章标题"><button type="button" class="button" id="htr-search-btn">搜索</button><div id="htr-results" aria-live="polite"></div>';
  foreach(self::groups() as $g){echo '<h2>'.esc_html($g['name']).'</h2>';foreach($g['courses'] as $c){$id=$c['id'];$a=$r[$id]??[];$valid=array_intersect($a,array_keys($posts));echo '<details><summary>'.esc_html($c['name'].'（'.(count(array_diff($valid,array_column($external[$id]??[],'post_id')))+count($external[$id]??[])).' 项公开资源）').'</summary><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('htr_save');echo '<input type="hidden" name="action" value="htr_save"><input type="hidden" name="mode" value="course"><input type="hidden" name="course" value="'.esc_attr($id).'"><label>文章 ID <input name="ids" class="regular-text" value="'.esc_attr(implode(', ',$a)).'"></label> <button class="button">保存关联</button></form><ul>';foreach($a as $pid)echo '<li>'.esc_html($pid.' — '.(get_the_title($pid)?:'文章不存在')).'</li>';echo '</ul></details>';}}
  }
  if($tab==='backup'){self::catalog_admin();
  echo '<h2>JSON 备份与导入</h2><p>导入将替换全部关联，请先复制当前数据备份。</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('htr_save');echo '<input type="hidden" name="action" value="htr_save"><input type="hidden" name="mode" value="import"><textarea name="json" rows="12" class="large-text code">'.esc_textarea(wp_json_encode((object)$r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</textarea><button class="button" onclick="return confirm(\'确认替换全部关联？\')">导入 JSON</button></form>'; } echo '</div>';
  if($tab!=='courses')return; $url=admin_url('admin-ajax.php');$nonce=wp_create_nonce('htr_search');echo '<script>document.getElementById("htr-search-btn").addEventListener("click",async()=>{const out=document.getElementById("htr-results");out.textContent="搜索中…";try{const u=new URL('.wp_json_encode($url).');u.searchParams.set("action","htr_search");u.searchParams.set("_ajax_nonce",'.wp_json_encode($nonce).');u.searchParams.set("q",document.getElementById("htr-search").value);const r=await(await fetch(u)).json();out.textContent="";if(!r.success)throw Error();for(const p of r.data){const e=document.createElement("p");e.textContent=p.id+" — "+p.title;out.append(e);}if(!r.data.length)out.textContent="无结果";}catch(e){out.textContent="搜索失败";}});</script>';
 }

}
