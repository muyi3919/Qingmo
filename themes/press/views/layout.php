<?php defined('ROOT_DIR')||exit; ?>
<div class="edition">
<div class="mast"><span>独立刊物　／　<?=date('Y.m.d')?></span><a href="rss.php">RSS 订阅 ↗</a></div>
<?=$ctx['header']?>
<div class="columns"><main class="main"><?=$ctx['main']?></main>
<?php if($ctx['page']!=='home'):?><?=$ctx['sidebar']?><?php endif?></div>
<?=$ctx['footer']?></div>
