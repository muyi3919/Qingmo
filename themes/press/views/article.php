<?php defined('ROOT_DIR')||exit; ?>
<div class="story"><div class="dateline">第 <?=sprintf('%03d',$ctx['post']['id'])?> 篇 ／ <?=date('Y 年 m 月 d 日',$ctx['post']['created_at'])?></div><?=$default?></div>
