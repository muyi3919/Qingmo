<?php
require_once __DIR__.'/_guard.php';
require_once ROOT_DIR.'/includes/folio.php';
$adminPageTitle='网站导航';
$f=folio();
$rows=$f['navigation']??qm_menu_defaults();
$version=hash('sha256',serialize($rows));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??''))exit('请刷新页面');
    try{
        if($version!==($_POST['version']??''))throw new Exception('导航已经更新，请刷新。');
        if(isset($_POST['reset']))unset($f['navigation']);
        else{
            $rows=json_decode($_POST['tree'],true,16,JSON_THROW_ON_ERROR);
            if(!$rows||!is_array($rows))throw new Exception('请保留至少一个导航入口。');
            $check=static function($item,$group=false){
                $label=trim($item['label']??'');
                $url=$group?'':trim($item['url']??'');
                if($label===''||(!$group&&!qm_menu_url($url)))throw new Exception('请填写名称和有效地址，可使用站内地址或 https 网址。');
                return compact('label','url');
            };
            $f['navigation']=[];
            foreach($rows as $entry){
                $children=array_map($check,$entry['children']??[]);
                $f['navigation'][]=$check($entry,(bool)$children)+['children'=>$children];
            }
        }
        save_data(DATA_DIR.'/folio.php',$f);
        header('Location: index.php?page=navigation&ok=1');exit;
    }catch(Throwable $e){$error=$e->getMessage();}
}
$options=['index.php'=>'首页','index.php?page=archive'=>'全部文章','index.php?page=books'=>'专题书架','index.php?page=moments'=>'时间线','index.php?page=albums'=>'相册','index.php?page=projects'=>'项目','index.php?page=about'=>'关于','index.php?page=links'=>'友链','index.php?page=guestbook'=>'留言板'];
foreach(load_categories() as $cat)$options['index.php?page=category&id='.$cat['id']]=$cat['name'];
foreach(f_public($f,'pages') as $r)$options['index.php?page=pages&slug='.rawurlencode($r['slug'])]=$r['title'];
include __DIR__.'/_header.php';?>
<div class="studio">
<p>拖动或用箭头排序。添加子项后，父项就会变成下拉菜单。自定义保存后，新页面需要手动添加。</p>
<?php if($error):?><p role="alert"><?=e($error)?></p><?php elseif(isset($_GET['ok'])):?><p>已保存 · <a href="../index.php" target="_blank">查看网站 ↗</a></p><?php endif?>
<form method="post" id="menuEditor">
<?php csrf_field();?>
<input type="hidden" name="version" value="<?=$version?>">
<input type="hidden" name="tree" value="<?=e(json_encode($rows,JSON_UNESCAPED_UNICODE))?>">
<datalist id="destinations"><?php foreach($options as $href=>$title):?><option value="<?=e($href)?>"><?=e($title)?></option><?php endforeach?></datalist>
<div id="menuTree"></div>
<button type="button" id="addEntry">＋ 添加入口</button>
<div class="actions"><button name="reset" formnovalidate onclick="return confirm('恢复自动导航？')">恢复自动导航</button><button class="save" disabled>保存导航</button></div>
</form></div>
<script src="../assets/navigation.js"></script>
<?php include __DIR__.'/_footer.php';?>
