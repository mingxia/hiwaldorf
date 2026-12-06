<?php
if (!defined('ABSPATH')) exit;
trait HTR_Frontend {
 static function shortcode(){
  try {$r=self::relations();} catch(Throwable $e){return '<p>教学资源暂时不可用。</p>';}
  $posts=self::posts($r); $groups=self::groups(); $prefix=wp_unique_id('htr-');
  $catalog=self::catalog(); $external=[]; $linked=[]; foreach($catalog as $entry){ foreach($entry['nodes'] as $node)$external[$node][]=$entry; if(!empty($entry['post_id']) && self::public_post($entry['post_id']))$linked[$entry['post_id']]=true; }
  $grade_count=0; $course_count=0; $cross_count=0; $visible=[]; $used=[];
  foreach($groups as $g){
   if($g['id']==='cross-grade') $cross_count+=count($g['courses']);
   elseif($g['id']!=='vertical') {$grade_count++; $course_count+=count($g['courses']);}
   foreach($g['courses'] as $c){
    $visible[$c['id']]=array_values(array_intersect($r[$c['id']]??[],array_keys($posts)));
    foreach($visible[$c['id']] as $id) $used[$id]=true;
   }
  }
  $total=count($visible); $covered=0; foreach($visible as $node=>$ids)if($ids||!empty($external[$node]))$covered++; $unique=count(array_diff_key($used,$linked))+count($catalog); $translated=count(array_filter($catalog,function($e){return $e['status']==='full' && self::public_post($e['post_id']);}));
  $percent=$total ? 100*$covered/$total : 0;
  $percent_label=$covered===$total && $total>0 ? '100' : ($covered ? number_format(floor($percent*10)/10,1,'.','') : '0');
  $grade_number=0;
  wp_enqueue_style('htr-frontend',plugins_url('assets/frontend.css',dirname(__DIR__).'/hiwaldorf-teaching-resources.php'),[],'2.0.0');
  ob_start(); ?>
  <section class="htr" aria-label="华德福十二年课程资源库">
   <div class="htr-intro">
    <p>汇集国内外华德福教师的教学经验、课程设计、课堂实录与教学素材，为教师的备课与教学实践提供参考。</p>
    <div class="htr-stats">
     <?php foreach([[$grade_count,'年级'],[$course_count,'分年级课程'],[$cross_count,'跨年级主题'],[$unique,'已收录资源']] as $stat): ?>
      <div><strong><?php echo esc_html($stat[0]); ?></strong><span><?php echo esc_html($stat[1]); ?></span></div>
     <?php endforeach; ?>
    </div>
    <p class="htr-catalog-stat">外部原文索引 <?php echo esc_html(count($catalog)); ?> 项 · 其中中文全文 <?php echo esc_html($translated); ?> 项</p>
    <div class="htr-progress">
     <div class="htr-progress-heading"><strong>教学资源库建设进度</strong><strong><?php echo esc_html($percent_label); ?>%</strong></div>
     <progress max="<?php echo esc_attr(max(1,$total)); ?>" value="<?php echo esc_attr($covered); ?>" aria-label="课程及主题覆盖进度"></progress>
     <div class="htr-progress-caption"><span>已覆盖 <?php echo esc_html($covered); ?> / <?php echo esc_html($total); ?> 个课程及主题</span><span>持续建设中</span></div>
    </div>
   </div>
   <aside class="htr-support" aria-label="支持教学资源库建设">
    <div><h2>从一个人的发起，到一个社群的共建</h2><p>教学资源库是 HiWaldorf 的长期建设项目。您的支持，将帮助我们持续开展全球教学资源的搜集、翻译、整理与分享。</p></div>
    <a href="<?php echo esc_url(home_url('/support')); ?>">加入捐赠人+ <span aria-hidden="true">→</span></a>
   </aside>
   <nav class="htr-nav" aria-label="年级导航">
    <?php foreach($groups as $g): ?><a class="<?php echo $g['id']==='cross-grade'?'htr-nav-cross':''; ?>" href="#<?php echo esc_attr($prefix.$g['id']); ?>"><?php echo esc_html($g['name']); ?></a><?php endforeach; ?>
   </nav>
   <p class="htr-legend"><span class="htr-legend-dot"></span> 暖色课程已有资源，点击查看资源；其余课程持续建设中。</p>

   <?php foreach($groups as $g): $cross=$g['id']==='cross-grade'; $vertical=$g['id']==='vertical'; if($g['id']==='grade-01') echo '<h2 class="htr-section-title">分年级教学资源</h2>'; ?>
    <section class="htr-group<?php echo $cross?' htr-cross':''; ?>" id="<?php echo esc_attr($prefix.$g['id']); ?>">
     <div class="htr-group-heading">
      <?php if($vertical): ?><h2 class="htr-section-title">学科纵向课程指南</h2><?php elseif($cross): ?><h2 class="htr-section-title">跨年级教学资源</h2><?php else: ?><h3><span class="htr-grade-number" aria-hidden="true"><?php echo esc_html(sprintf('%02d',++$grade_number)); ?></span><?php echo esc_html($g['name']); ?></h3><?php endif; ?>
      <span><?php echo esc_html(count($g['courses'])); ?> <?php echo ($cross||$vertical)?'个主题':'门课程'; ?></span>
     </div>
     <?php if($vertical): ?><p>从整体发展脉络认识各学科的课程体系与教学实践。尚无资源的学科暂不展示。</p><?php endif; ?>
     <div class="htr-grid">
      <?php foreach($g['courses'] as $c): $ids=$visible[$c['id']]; $entries=$external[$c['id']]??[]; $represented=array_column($entries,'post_id'); $ids=array_values(array_diff($ids,$represented)); if($vertical&&!$ids&&!$entries)continue; ?>
       <?php if(!$ids&&!$entries): ?>
        <div class="htr-course htr-empty"><span><?php echo esc_html($c['name']); ?></span></div>
       <?php else: ?>
        <details class="htr-course htr-filled">
         <summary><span><?php echo esc_html($c['name']); ?></span><small><?php echo esc_html(count($ids)+count($entries)); ?> 项资源</small></summary>
         <ul><?php foreach($ids as $id): ?><li><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a></li><?php endforeach; foreach($entries as $entry)self::render_entry($entry); ?></ul>
        </details>
       <?php endif; ?>
      <?php endforeach; ?>
     </div>
    </section>
   <?php endforeach; ?>
  </section>
  <?php return ob_get_clean();
 }
}
