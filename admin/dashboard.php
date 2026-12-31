<?php
require_once __DIR__.'/_guard.php';
require_once ROOT_DIR.'/includes/folio.php';
$adminPageTitle='工作台';
$recent=load_posts();
usort($recent,fn($a,$b)=>($b['updated_at']??0)<=>($a['updated_at']??0));
$draftCount=count(array_filter($recent,fn($a)=>empty($a['status'])));
$waiting=count(array_filter(load_comments(),fn($c)=>empty($c['status'])));
include __DIR__.'/_header.php';
?>
<div class="desk">
<div class="welcome"><div><h1>工作台</h1>
<p><?=count($recent)-$draftCount?> 篇已发布　·　<?=$draftCount?> 篇草稿<?php if($waiting):?>　·　<a href="index.php?page=comments"><?=$waiting?> 条评论待审核</a><?php endif?></p></div>
<a class="mobile-write" href="index.php?page=post-edit">＋ 写文章</a></div>
<?php
$deskSettings=folio();
$deskModes=f_selection($deskSettings);
$deskMedia=in_array('摄影',$deskModes)?f_media():[];
?>
<div class="desk-modules">
<?php foreach($deskModes as $mode):?>
<?php if($mode==='博客'):?>
<a href="index.php?page=posts"><strong>整理文章 ↗</strong><span><?=$draftCount?> 篇草稿 · <?=count($deskSettings['books'])?> 本专题</span></a>
<?php elseif($mode==='摄影'):?>
<a href="index.php?page=folio&tab=albums"><strong>整理相册 ↗</strong><span><?=count($deskMedia)?> 张图片 · <?=count($deskSettings['albums'])?> 本相册</span></a>
<?php else:?>
<a href="index.php?page=folio&tab=projects"><strong>管理项目 ↗</strong><span><?=count($deskSettings['projects'])?> 个项目 · <?=count($deskSettings['pages'])?> 个独立页面</span></a>
<?php endif;endforeach?>
</div>
<?php foreach(['摄影'=>'albums','作品集'=>'projects'] as $mode=>$type):
if(!in_array($mode,$deskModes,true)||!$deskSettings[$type])continue;?>
<section class="desk-picks"><h2><?=$mode==='摄影'?'最近相册':'项目一览'?></h2>
<?php foreach(array_slice(array_reverse($deskSettings[$type],true),0,3,true) as $pk=>$record):?>
<a href="index.php?page=folio&tab=<?=$type?>&edit=<?=(int)$pk?>">
<?php if(isset($deskMedia[$record['images'][0]??''])):?><img alt="" src="thumbnail.php?path=<?=rawurlencode($deskMedia[$record['images'][0]])?>"><?php endif?>
<?=e($record['title'])?><?=$record['public']?'':'（未公开）'?></a>
<?php endforeach?></section><?php endforeach?>
<section class="recent"><header><h2>最近编辑</h2><a href="index.php?page=posts">全部文章 →</a></header>
<?php foreach(array_slice($recent,0,in_array('博客',$deskModes)?6:2) as $item):?>
<a class="entry" href="index.php?page=post-edit&amp;id=<?=(int)$item['id']?>">
<svg viewBox="0 0 24 24"><path d="M5 3h10l4 4v14H5zM14 3v5h5M9 12h6m-6 4h4"/></svg>
<span><?=e($item['title'])?></span><?php if(!$item['status']):?><small>草稿</small><?php endif?>
<time><?=date('m/d H:i',$item['updated_at']??$item['created_at'])?></time></a>
<?php endforeach;if(!$recent):?><p>还没有文章，<a href="index.php?page=post-edit">写下第一篇</a>。</p><?php endif?>
</section>
<a class="template-link" href="index.php?page=folio&tab=home"><div><strong>首页模板</strong><p>当前布局 · <?=e(isset(folio()['templates'])?implode(' + ',f_selection(folio())):(folio()['layout']?'自定义':'默认'))?></p></div><span>选择模板 →</span></a>
</div>
<?php include __DIR__.'/_footer.php';?>
