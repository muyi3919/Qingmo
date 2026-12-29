<?php
defined('QM_BOOT') || exit;

function qm_extension_dir(string $kind, bool $trash=false): string {
    $base=match($kind){'themes'=>THEMES_DIR,'plugins'=>PLUGINS_DIR,default=>throw new RuntimeException('未知扩展类型')};
    if($trash)$base=DATA_DIR.'/extension-bin/'.$kind;
    if(is_link($base)||($trash&&(is_link(DATA_DIR)||is_link(DATA_DIR.'/extension-bin'))))throw new RuntimeException('不支持链接目录。');
    return $base;
}

function qm_extension_guard(string $kind,string $slug): void {
    if(!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$slug))throw new RuntimeException('目录名称无效。');
    $locked=$kind==='themes'?['default',get_active_theme()]:get_active_plugins();
    foreach($locked as $active){
        if(strcasecmp($active,$slug)===0)throw new RuntimeException('默认主题和启用中的主题或插件不可删除。');
    }
}

function qm_extension_change(string $kind,string $action,string $entry): void {
    $base=qm_extension_dir($kind);
    $bin=qm_extension_dir($kind,true);
    if($action==='remove'){
        $slug=$entry;
        qm_extension_guard($kind,$slug);
        if(!in_array($slug,scandir($base),true)||($kind==='plugins'&&!is_file($base.'/'.$slug.'/plugin.json')))throw new RuntimeException('未找到这个扩展。');
        $from=$base.'/'.$slug;
        if(!is_dir($bin)&&!@mkdir($bin,0700,true))throw new RuntimeException('无法创建回收站，请检查 data 目录权限。');
        $to=$bin.'/'.date('YmdHis').'-'.bin2hex(random_bytes(5)).'-'.$slug;
    }else{
        if(!in_array($action,['restore','purge'],true)||!preg_match('/^[0-9]{14}-[a-f0-9]{10}-([a-zA-Z0-9_-]{1,64})$/D',$entry,$match))throw new RuntimeException('回收站记录无效。');
        $slug=$match[1];
        $from=$bin.'/'.$entry;
        $to=$base.'/'.$slug;
    }
    if(!is_dir($from)||is_link($from)||realpath(dirname($from))!==dirname(realpath($from)))throw new RuntimeException('目录不存在或为链接。');
    if($action==='purge'){
        $paths=[];
        $root=realpath($from).DIRECTORY_SEPARATOR;
        $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach($files as $file){
            if($file->isLink()||!str_starts_with((string)$file->getRealPath(),$root))throw new RuntimeException('目录包含链接，已停止清理。');
            $paths[]=[$file->getPathname(),$file->isDir()];
        }
        unset($files);
        foreach($paths as [$file,$directory]){
            if(!($directory?@rmdir($file):@unlink($file)))throw new RuntimeException('清理未完成，请检查文件权限后重试。');
        }
        if(!@rmdir($from))throw new RuntimeException('目录清理未完成。');
        return;
    }
    if(file_exists($to)||is_link($to))throw new RuntimeException('已有同名目录，为避免覆盖，操作已取消。');
    if(!@rename($from,$to))throw new RuntimeException('无法移动目录，请检查文件权限和磁盘位置。');
}

function qm_extension_request(string $kind): array {
    if($_SERVER['REQUEST_METHOD']==='POST'){
        try{
            if(!verify_csrf($_POST['csrf_token']??''))throw new RuntimeException('验证失败，请刷新页面。');
            $action=(string)($_POST['operation']??'');
            qm_extension_change($kind,$action,(string)($_POST['entry']??''));
            $_SESSION['extension_notice'][$kind]=match($action){
                'remove'=>'已移入回收站，可在本页恢复。',
                'restore'=>'已恢复文件，请按需重新启用。',
                'purge'=>'已永久删除回收站中的文件。'
            };
        }catch(Throwable $ex){
            $_SESSION['extension_error'][$kind]=$ex instanceof RuntimeException?$ex->getMessage():'操作失败，请检查目录权限。';
        }
        header('Location: index.php?page='.$kind,true,303);
        exit;
    }
    $notice=$_SESSION['extension_notice'][$kind]??'';
    $error=$_SESSION['extension_error'][$kind]??'';
    unset($_SESSION['extension_notice'][$kind],$_SESSION['extension_error'][$kind]);
    return [$notice,$error];
}

function qm_extension_action($kind,$action,$entry,$name){
    $label=['remove'=>'删除','restore'=>'恢复','purge'=>'永久删除'][$action];
    $prompt=match($action){
        'remove'=>'将「'.$name.'」移入回收站？可以稍后恢复，站点数据保留。',
        'purge'=>'永久删除「'.$name.'」的整个目录及其中所有文件？此操作无法撤销。',
        default=>''
    };
    ?>
    <form class="ext-action" method="post" action="index.php?page=<?=$kind?>" data-prompt="<?=e($prompt)?>" onsubmit="return !this.dataset.prompt || confirm(this.dataset.prompt)">
        <?php csrf_field(); ?>
        <input type="hidden" name="entry" value="<?=e($entry)?>">
        <button name="operation" value="<?=$action?>" type="submit" aria-label="<?=e($label.' '.$name)?>"><?=$label?></button>
    </form>
    <?php
}

function qm_extension_bin($kind){
    $bin=qm_extension_dir($kind,true);
    $entries=is_dir($bin)?array_reverse(scandir($bin)):[];
    $items=[];
    foreach($entries as $entry){
        if(preg_match('/^([0-9]{14})-[a-f0-9]{10}-([a-zA-Z0-9_-]{1,64})$/D',$entry,$m)&&is_dir($bin.'/'.$entry))$items[$entry]=[$m[1],$m[2]];
    }
    if(!$items)return;
    ?>
    <details class="setting-section ext-bin"><summary>回收站（<?=count($items)?>）</summary>
        <p>恢复后需重新启用。永久删除会清除扩展目录内的全部文件，保留站点 data 中的独立配置。</p>
        <?php foreach($items as $entry=>[$stamp,$name]):?>
            <div><strong><?=e($name)?></strong> <time><?=date('Y-m-d H:i',strtotime($stamp))?></time>
            <?php qm_extension_action($kind,'restore',$entry,$name);qm_extension_action($kind,'purge',$entry,$name);?></div>
        <?php endforeach?>
    </details>
    <?php
}
