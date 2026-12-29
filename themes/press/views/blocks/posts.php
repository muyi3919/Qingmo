<?php defined('ROOT_DIR')||exit; ?>
<section class="front-page"><header>文章目录 <a href="index.php?page=archive">查看归档 ↗</a></header>
<?php foreach(array_slice(array_values($ctx['items']),0,6) as $index=>$story):?>
<a class="headline" href="index.php?page=post&amp;id=<?=(int)$story['id']?>">
<small><?=sprintf('%02d',$index+1)?>　/　<?=date('Y.m.d',$story['created_at'])?></small>
<h2><?=e($story['title'])?></h2>
<?php if(!$index):?><p><?=e($story['summary']?:make_summary($story['content'],130))?></p><span>阅读全文 →</span><?php endif?>
</a>
<?php endforeach?></section>
