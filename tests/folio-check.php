<?php
if(PHP_SAPI!=='cli'||!defined('QM_BOOT')||QM_VERSION!=='test')exit;
require dirname(__DIR__).'/includes/folio-upgrade.php';
$testSource=ROOT_DIR.'/demo-source';
$testTarget=ROOT_DIR.'/demo-target';
foreach([$testSource,$testTarget] as $dir){
    mkdir($dir.'/includes',0700,true);
    mkdir($dir.'/data',0700);
    mkdir($dir.'/assets/uploads',0700,true);
    file_put_contents($dir.'/index.php',$dir);
    file_put_contents($dir.'/includes/functions.php',$dir);
    file_put_contents($dir.'/data/example.php',$dir);
    file_put_contents($dir.'/assets/uploads/keep.png',$dir);
}
file_put_contents($testSource.'/assets/new.css','new');
$up=new FolioUpgrade($testTarget);
check($up->install($testSource)===3,'upgrade skips data and uploads');
$point=$up->latest()['id'];
file_put_contents($testTarget.'/assets/new.css','manual');
$refused=false;
try{$up->rollback($point);}catch(RuntimeException $e){$refused=true;}
check($refused&&file_get_contents($testTarget.'/index.php')===$testSource,'rollback stops before overwriting manual edits');
file_put_contents($testTarget.'/assets/new.css','new');
check($up->rollback($point)===3&&!file_exists($testTarget.'/assets/new.css'),'rollback removes only introduced files');
check(file_get_contents($testTarget.'/index.php')===$testTarget&&file_get_contents($testTarget.'/data/example.php')===$testTarget&&file_get_contents($testTarget.'/assets/uploads/keep.png')===$testTarget,'rollback preserves article and upload data');
mkdir($testSource.'/assets/blocked');
file_put_contents($testSource.'/assets/blocked/demo.css','demo');
file_put_contents($testTarget.'/assets/blocked','block');
$failed=false;
try{$up->install($testSource);}catch(Throwable $e){$failed=str_contains($e->getMessage(),'已回滚');}
check($failed&&$up->latest()===null&&file_get_contents($testTarget.'/index.php')===$testTarget,'failed write automatically rolls back');
mkdir(ROOT_DIR.'/assets/uploads',0700,true);
$photo='assets/uploads/test.png';
file_put_contents(ROOT_DIR.'/'.$photo,'test-image');
$mid=substr(hash('sha256',$photo),0,16);
$demo=folio();
$demo['albums'][1]=['images'=>[$mid],'title'=>'Album'];
$blocked=false;
try{f_trash($mid,$demo);}catch(RuntimeException $e){$blocked=true;}
check($blocked&&file_exists(ROOT_DIR.'/'.$photo),'album reference stops removal');
save_data(DATA_DIR.'/folio-history-1.php',[['text'=>'![](/'.$photo.')']]);
$refs=f_references(f_media(),$demo);
check(count($refs[$mid])===2,'revision and album references counted separately');
save_data(DATA_DIR.'/folio-history-1.php',[]);
f_trash($mid,folio());
check(!file_exists(ROOT_DIR.'/'.$photo),'unused image moved to bin');
f_untrash($mid);
check(file_get_contents(ROOT_DIR.'/'.$photo)==='test-image','original file restored at same address');
require_once dirname(__DIR__).'/admin/_extensions.php';
mkdir(THEMES_DIR.'/temp-check',0700,true);
mkdir(PLUGINS_DIR.'/temp-check',0700,true);
file_put_contents(PLUGINS_DIR.'/temp-check/plugin.json','{}');
save_config(['theme'=>'temp-check','active_plugins'=>['temp-check']]);
foreach([['themes','default'],['themes','temp-check'],['plugins','temp-check']] as [$kind,$slug]){
    $protected=false;
    try{qm_extension_guard($kind,$slug);}catch(RuntimeException $e){$protected=true;}
    check($protected,'protected extension '.$kind.'/'.$slug);
}
save_config([]);
foreach(['themes'=>THEMES_DIR,'plugins'=>PLUGINS_DIR] as $kind=>$base){
    qm_extension_change($kind,'remove','temp-check');
    $entry=basename(glob(qm_extension_dir($kind,true).'/*')[0]);
    check(!file_exists($base.'/temp-check'),'removed '.$kind);
    qm_extension_change($kind,'restore',$entry);
    check(is_dir($base.'/temp-check'),'restored '.$kind);
    qm_extension_change($kind,'remove','temp-check');
    $entry=basename(glob(qm_extension_dir($kind,true).'/*')[0]);
    qm_extension_change($kind,'purge',$entry);
    check(!file_exists(qm_extension_dir($kind,true).'/'.$entry),'purged '.$kind);
}
