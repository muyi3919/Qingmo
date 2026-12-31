<?php
require_once __DIR__.'/_guard.php';
require_once ROOT_DIR.'/includes/folio.php';
$tabs=['home'=>'首页工坊']+F_TYPES+['media'=>'媒体库','move'=>'升级与搬家'];
$tab=$_GET['tab']??'home';
if(!isset($tabs[$tab]))exit;
$adminPageTitle=$tab==='home'?'首页模板':$tabs[$tab];
$f=folio();
$media=in_array($tab,['albums','projects','media','books','moments','move'],true)?f_media():[];
$key=(int)($_GET['edit']??0);
$base='index.php?page=folio&tab='.$tab;
$error='';
$version=hash('sha256',serialize([$f,get_active_theme()]));
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??''))exit('请刷新后重试');
    try{
        if(($_POST['version']??'')!==$version)throw new Exception('内容已在其他窗口更新，请刷新后重试。');
        if($tab==='media'){
            if(isset($_POST['trash']))f_trash($_POST['trash'],$f);
            elseif(isset($_POST['restore']))f_untrash($_POST['restore']);
            header('Location: '.$base.'&ok=1');exit;
        }
        if($tab==='move'){require __DIR__.'/folio-export.php';exit;}
        if($tab==='home'){
            $chosen=(string)($_POST['design']??get_active_theme());
            if(!theme_exists($chosen))throw new Exception('请选择有效主题');
            $keys=array_values(array_unique(array_intersect($_POST['layout']??[],array_keys(F_BLOCKS))));
            if(!$keys)throw new Exception('请至少选择一个区块。');
            $f['layout']=$keys;
            $modes=array_values(array_intersect(array_keys(F_PRESETS),(array)($_POST['templates']??[])));
            if(!$modes)throw new Exception('请选择至少一套模板。');
            $f['templates']=$modes;
            unset($f['template']);
            if(!isset($_POST['enhanced']) && $modes!==f_selection(folio()))$f['layout']=F_COMBOS[implode('+',$modes)];
            $f['bio']=trim($_POST['bio']);
            $f['name']=trim($_POST['name']);
            if(isset($_POST['preview'])){
                $GLOBALS['qm_preview_theme']=$chosen;
                $page='home';$pageTitle='首页预览';
                ob_start();include ROOT_DIR.'/includes/header.php';
                header('Cache-Control: no-store');
                $window=qm_post_window(1);
                $postList=qm_render_posts_list_page('home',1,0,$window);
                $list=qm_view('post-list',$postList['html'],['items'=>$window[0],'pagination'=>$window[1]]);
                f_home($f,'<div class="post-list"><div>'.$list.'</div></div>');
                include ROOT_DIR.'/includes/footer.php';
                echo str_replace('<head>','<head><base href="../">',ob_get_clean());
                exit;
            }
        }elseif(isset(F_TYPES[$tab])){
            if(isset($_POST['remove'])&&$key)unset($f[$tab][$key]);
            else{
                $key=$key?:max(array_merge([0],array_keys($f[$tab])))+1;
                $r=['time'=>$f[$tab][$key]['time']??time(),'rank'=>(int)($_POST['rank']??0),'public'=>isset($_POST['public']),'nav'=>isset($_POST['nav'])];
                foreach(['title','body','slug','url'] as $field)$r[$field]=trim($_POST[$field]??'');
                if(array_diff($_POST['images']??[],array_keys($media)))throw new Exception('图片已移动，请还原后重试。');
                $r['images']=array_values(array_unique(array_intersect($_POST['images']??[],array_keys($media))));
                $r['refs']=array_values(array_unique(array_map('intval',$_POST['refs']??[])));
                if($tab==='moments'){
                    if(!$r['body']&&!$r['images'])throw new Exception('请写点文字或选择图片。');
                    if(count($r['images'])>9)throw new Exception('最多九张图片。');
                }elseif(!$r['title'])throw new Exception('请输入标题。');
                if($tab==='albums'&&!$r['images'])throw new Exception('请至少选择一张图片。');
                if($tab==='pages'){
                    $r['format']=($_POST['editor_format']??'md')==='html'?'html':'md';
                    if(!preg_match('/^[a-z0-9_-]+$/D',$r['slug']))throw new Exception('地址请用小写英文、数字、横线或下划线。');
                    foreach($f['pages'] as $pk=>$pr)if($pk!==$key&&$pr['slug']===$r['slug'])throw new Exception('此地址已使用。');
                }
                if($tab==='projects'&&!preg_match('~^(https?://|index\.php\?)~i',$r['url']))throw new Exception('请输入完整网址或 index.php? 开头的页面地址。');
                $f[$tab][$key]=$r;
            }
        }
        save_data(DATA_DIR.'/folio.php',$f);
        if($tab==='home'&&$chosen!==get_active_theme())save_config(array_replace(load_config(),['theme'=>$chosen]));
        header('Location: '.$base.'&ok=1');exit;
    }catch(Exception $ex){$error=$ex->getMessage();}
}
include __DIR__.'/_header.php';
$row=$f[$tab][$key]??['public'=>true,'nav'=>true,'images'=>[],'refs'=>[]];
if($error){
    $row=array_replace($row,$_POST,[
        'format'=>($_POST['editor_format']??'md')==='html'?'html':'md',
        'public'=>isset($_POST['public']),'nav'=>isset($_POST['nav'])
    ]);
}
?>
<div class="studio">
<?php if($error)echo '<p role="alert">'.e($error).'</p>';elseif(isset($_GET['ok']))echo '<p>已保存 · <a href="../index.php" target="_blank">查看网站 ↗</a></p>';?>
<form id="postForm" method="post"  action="<?=e($base.'&edit='.$key)?>">
<?php csrf_field()?><?php if($tab==='media'):?><button type="submit" hidden disabled></button><?php endif?><input type="hidden" name="version" value="<?=$version?>">
<?php if($tab==='home'):?>
<?php $selected=f_selection($f); ?>
<div class="builder"><div class="controls">
<button type="button" id="classicHome" title="选择复古经典主题和文章列表，点击应用后生效">回到经典博客</button>
<label>外观主题<select name="design"><?php foreach(list_themes() as $theme):?><option value="<?=e($theme['slug'])?>" <?=$theme['slug']===get_active_theme()?'selected':''?>><?=e($theme['name'])?></option><?php endforeach?></select></label>
<p class="intro">可单选，也可组合。多选时自动合并相同区块，优先展示精选内容。</p>
<div class="tpl-grid" data-combos='<?=json_encode(F_COMBOS)?>'>
<?php foreach(F_PRESETS as $name=>$preset):
$design=['博客'=>'journal','摄影'=>'gallery','作品集'=>'portfolio'][$name];?>
<label class="tpl">
<input type="checkbox" name="templates[]" value="<?=$name?>" data-preset='<?=json_encode($preset)?>' <?=in_array($name,$selected,true)?'checked':''?>>
<div class="mini <?=$design?>" aria-hidden="true">
<div class="paper"><i></i><div class="scene"></div><b></b><b></b><b></b></div>
</div>
<strong><?=$name?></strong>
<small><?= ['博客'=>'按时间阅读文章与随笔','摄影'=>'大图封面与相册画廊','作品集'=>'个人介绍与双栏项目'][$name]?></small>
</label>
<?php endforeach?></div>
<div class="actions"><button id="resetLayout" type="button">恢复推荐布局</button><span id="combination" aria-live="polite"></span><button type="submit" name="preview" formtarget="_blank">预览效果 ↗</button>
<button type="submit" class="save">应用模板</button></div>
<details class="advanced" open><summary>区块与名片</summary>
<p>勾选区块后可拖动或用箭头排序。未选区块仍可从后台「全部功能」管理。</p>
<div id="layout" data-labels='<?=json_encode(F_BLOCKS)?>'>
<?php $layout=$f['layout']?:['posts'];foreach(array_unique(array_merge($layout,array_keys(F_BLOCKS))) as $k):?>
<div class="line"><label><input type="checkbox" name="layout[]" value="<?=$k?>" <?=in_array($k,$layout)?'checked':''?>> <?=F_BLOCKS[$k]?></label></div>
<?php endforeach?></div>
<label>名片标题<input name="name" value="<?=e($f['name'])?>"></label>
<label>自我介绍<textarea name="bio"><?=e($f['bio'])?></textarea></label>
</details>
</div>
<div class="live"><header><small id="previewStatus" role="status">正在预览</small><button type="button" data-width="100%">电脑</button><button type="button" data-width="768">平板</button><button type="button" data-width="390">手机</button></header>
<div class="viewport"><iframe title="首页实时预览" sandbox=""></iframe></div></div>
</div>
<script defer src="../assets/builder.js"></script>
<?php elseif($tab==='move'):?>
<h2>老站检查报告</h2>
<?php $all=load_posts();$comments=load_comments();$lost=array_filter($comments,fn($c)=>!in_array($c['post_id'],array_column($all,'id'))); ?>
<p><?=count($all)?> 篇文章（含草稿） · <?=count($comments)?> 条评论 · <?=count($media)?> 张图片</p>
<p>缺少对应文章的评论 <?=count($lost)?> 条 · 数据目录<?=is_writable(DATA_DIR)?'可写':'不可写'?> · 当前主题 <?=e(get_active_theme())?></p>
<p>下一篇文章编号基准 <?= (int)load_data(DATA_DIR.'/counter.php',0) ?> · 最大已用编号 <?=max(array_merge([0],array_column($all,'id')))?> · 已启用插件 <?=count((array)get_setting('active_plugins',[]))?> 个</p>
<p>保留 v2 文章、评论与上传路径。下载包包含已保存的文章（含草稿状态）、公开评论、公开留言、友链、分类、相册等内容及原图。请妥善保管。账号、站点配置、插件、未发布的工作副本和修订历史不随包迁移。</p>
<button type="submit" class="save">下载内容搬家包 ZIP</button>
<p>仅在未安装的新版程序副本中运行 <code>php folio-import.php 搬家包路径.zip https://example.org/blog</code>。省略目标网址时，包内本站上传图片改为相对路径。导入后使用新账号检查文章、评论与图片，再切换站点。旧站可保留用于回退。</p>
<?php else:?>
<?php if($key):?><p>正在编辑 · <a href="<?=e($base)?>">返回列表</a></p><?php endif?>
<?php if($tab!=='media'):?>
<?php if($tab!=='moments'):?><label>标题<input name="title" value="<?=e($row['title']??'')?>"></label><?php endif?>
<?php if($tab==='pages'):?><label>页面地址 · index.php?page=pages&amp;slug=<input name="slug" value="<?=e($row['slug']??'')?>"></label>
<label><input type="checkbox" name="nav" <?=$row['nav']?'checked':''?>> 加入导航</label><?php endif?>
<?php if($tab==='projects'):?><label>项目网址<input name="url" value="<?=e($row['url']??'')?>"></label><?php endif?>
<?php if($tab==='pages'):
$isMd=($row['format']??'md')==='md';
$mdValue=$isMd?($row['body']??''):'';
$htmlValue=$isMd?'':$row['body'];?>
<input type="hidden" id="editorFormat" name="editor_format" value="<?=$isMd?'md':'html'?>">
<input type="hidden" id="contentFinal" name="body">
<input type="hidden" id="mdSourceFinal" name="md_source">
<?php include __DIR__.'/_editor.php';else:?>
<textarea name="body"  rows="<?=$tab==='pages'?12:4?>" placeholder="<?=$tab==='pages'?'正文 · Markdown':'写点什么…'?>"><?=e($row['body']??'')?></textarea>
<?php endif; if($tab==='books'):
$posts=array_column(load_posts(), 'title','id');?>
<h3>章节顺序</h3><div>
<?php foreach(array_unique(array_merge($row['refs'],array_keys($posts))) as $pid):?>
<div class="line"><label><input type="checkbox" name="refs[]" value="<?=(int)$pid?>" <?=in_array($pid,$row['refs'])?'checked':''?>> <?=e($posts[$pid]??'已删除')?></label></div>
<?php endforeach?></div>
<?php endif; endif?>
<?php if(in_array($tab,['albums','moments','books','projects','media'])):?>
<p><?=$tab==='media'?'可批量上传公开图片，点击原图查看。':'可以批量上传，勾选后拖动排序，第一张作为封面。'?> 原图链接公开。</p>
<input type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif" id="upload"><output id="notice"></output>
<?php if($tab==='media'):
try{$refs=f_references($media,$f);}catch(Throwable $problem){$refs=array_fill_keys(array_keys($media),['暂时无法核对，禁止移除']);}
$bin=f_bin();
try{f_clean_old_bin($bin);}
catch(RuntimeException $problem){echo '<p role="alert">'.e($problem->getMessage()).' 旧缩略图可能仍可访问。</p>';}
?>
<details class="setting-section"><summary>回收站（<?=count($bin)?>）</summary>
<p>可恢复原文件和地址。浏览器离线草稿、外站链接与自定义主题代码不在引用统计内。</p>
<?php foreach($bin as $bid=>$record):?><p><?=e(basename($record['path']))?> <button name="restore" value="<?=e($bid)?>">恢复原图</button></p><?php endforeach?></details>
<?php endif?>
<input type="search" id="findMedia"  placeholder="按文件名或月份查找" aria-label="查找媒体">
<div id="choices" class="<?=$tab==='media'?'media-grid':''?>">
<?php foreach(array_unique(array_merge($row['images'],array_keys($media))) as $m):if(!isset($media[$m]))continue;?>
<div class="line" data-path="<?=e($media[$m])?>"><label><?php if($tab!=='media'):?><input type="checkbox" name="images[]" value="<?=e($m)?>" <?=in_array($m,$row['images'])?'checked':''?>><?php endif?><img loading="lazy" src="thumbnail.php?path=<?=rawurlencode($media[$m])?>" width="64" alt="<?=e(basename($media[$m]))?>"></label><a target="_blank" href="../<?=e($media[$m])?>">原图 ↗</a>
<?php if($tab==='media'):?>
<?php if($refs[$m]):?><details><summary><?=count($refs[$m])?> 处引用</summary><?php foreach($refs[$m] as $ref):?><small style="display:block"><?=e($ref)?></small><?php endforeach?></details>
<?php else:?><button name="trash" value="<?=e($m)?>" onclick="return confirm('未检测到站内引用。离线草稿或外部网站可能仍在使用，移入回收站？')">移入回收站</button><?php endif?>
<?php endif?></div>
<?php endforeach?></div>
<?php endif?>
<?php if($tab!=='media'):?>
<?php if($tab!=='moments'):?><label>排序（小数值在前）<input type="number" name="rank" value="<?=(int)($row['rank']??0)?>"></label><?php endif?>
<label><input type="checkbox" name="public" <?=$row['public']?'checked':''?>> 公开显示</label>
<button type="submit" class="save">保存<?=$tabs[$tab]?></button>
<?php if($key):?><button type="submit" name="remove" onclick="return confirm('确认删除这条记录？')">删除</button> <a href="<?=e($base)?>">取消编辑</a><?php endif?>
<h3>已有内容</h3>
<?php foreach($f[$tab] as $pk=>$r):?>
<p><a href="<?=e($base.'&edit='.$pk)?>">编辑</a>　<?=$r['public']?'':'[未公开] '?><?=e($r['title']?:mb_substr($r['body'],0,42)?:'图片动态')?> 
<?php if($tab==='pages'&&$r['public']):?><a href="../index.php?page=pages&slug=<?=e($r['slug'])?>" target="_blank">查看 ↗</a><?php endif?></p>
<?php endforeach;endif;endif?>
</form></div>
<script src="../assets/folio.js"></script>
<?php include __DIR__.'/_footer.php';?>
