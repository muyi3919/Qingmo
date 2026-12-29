<?php
defined('ROOT_DIR')||exit;
$library=f_media();$i=0;
?>
<section class="reel">
<?php foreach($ctx['items'] as $id=>$album):
$cover=$library[$album['images'][0]??'']??null;if(!$cover)continue;?>
<a class="negative" href="index.php?page=albums&amp;id=<?=(int)$id?>">
<figure><img src="<?=e(f_thumb($cover,1080))?>" alt="<?=e($album['title'])?>">
<figcaption><b><?=sprintf('%02d',++$i)?></b><strong><?=e($album['title'])?></strong><span><?=count($album['images'])?> 张　↗</span></figcaption></figure></a>
<?php if($i>=4)break;endforeach?>
<a href="index.php?page=albums">所有相册 →</a>
</section>
