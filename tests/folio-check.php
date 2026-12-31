<?php
if(PHP_SAPI!=='cli'||!defined('QM_BOOT')||QM_VERSION!=='test')exit;
require dirname(__DIR__).'/includes/folio-upgrade.php';
require_once dirname(__DIR__).'/admin/draft-key.php';
$draftDir=DATA_DIR.'/folio-drafts-1-';
$draftA=qm_draft_key(0);
$draftB=qm_draft_key(0);
save_data($draftDir.$draftA.'.php',['text'=>'A']);
save_data($draftDir.$draftB.'.php',['text'=>'B']);
$GLOBALS['_qm_data_cache']=[];
check(load_data($draftDir.qm_draft_key(0,$draftA).'.php')['text']==='A'
    && load_data($draftDir.qm_draft_key(0,$draftB).'.php')['text']==='B','two unsaved articles keep separate drafts');
check(qm_draft_key(0,'0')==='0' && qm_draft_key(7,$draftA)==='7','legacy drafts and existing post IDs remain accessible');
$denied=false;
try{qm_draft_key(0,'7');}catch(InvalidArgumentException $err){$denied=true;}
check($denied,'new drafts cannot address an existing post draft');
$testSource=ROOT_DIR.'/demo-source';
$testTarget=ROOT_DIR.'/demo-target';
foreach([$testSource,$testTarget] as $dir){
    mkdir($dir.'/includes',0700,true);
    mkdir($dir.'/data',0700);
    mkdir($dir.'/assets/uploads',0700,true);
    file_put_contents($dir.'/index.php',$dir);
    file_put_contents($dir.'/includes/functions.php',"<?php define('QM_VERSION','3.0.0-alpha.3'); // ".$dir);
    file_put_contents($dir.'/data/example.php',$dir);
    file_put_contents($dir.'/assets/uploads/keep.png',$dir);
}
file_put_contents($testSource.'/assets/new.css','new');
$up=new FolioUpgrade($testTarget);
$sourceCode=file_get_contents($testSource.'/includes/functions.php');
file_put_contents($testSource.'/includes/functions.php',"<?php define('QM_VERSION','2.9.4');");
$blocked=false;
try{$up->install($testSource);}catch(RuntimeException $ex){$blocked=str_contains($ex->getMessage(),'降级到 2.9.4');}
check($blocked&&!$up->latest(),'v3 refuses v2 package before making changes');
file_put_contents($testSource.'/includes/functions.php',$sourceCode);
file_put_contents($testTarget.'/data/post-index-v1.php','old');
file_put_contents($testTarget.'/data/post-search-v1.php','old');
check($up->install($testSource)===3,'upgrade skips data and uploads');
$point=$up->latest()['id'];
check(!is_file($testTarget.'/data/post-index-v1.php')&&!is_file($testTarget.'/data/post-search-v1.php'),'upgrade invalidates old indexes');
file_put_contents($testTarget.'/data/post-index-v1.php','new');
file_put_contents($testTarget.'/assets/new.css','manual');
$refused=false;
try{$up->rollback($point);}catch(RuntimeException $e){$refused=true;}
check($refused&&file_get_contents($testTarget.'/index.php')===$testSource,'rollback stops before overwriting manual edits');
file_put_contents($testTarget.'/assets/new.css','new');
check($up->rollback($point)===3&&!file_exists($testTarget.'/assets/new.css'),'rollback removes only introduced files');
check(file_get_contents($testTarget.'/index.php')===$testTarget&&file_get_contents($testTarget.'/data/example.php')===$testTarget&&file_get_contents($testTarget.'/assets/uploads/keep.png')===$testTarget,'rollback preserves article and upload data');
check(!is_file($testTarget.'/data/post-index-v1.php'),'rollback clears stale post index');
foreach([$testSource,$testTarget] as $dir){
    mkdir($dir.'/plugins/stats',0700,true);
    file_put_contents($dir.'/plugins/stats/plugin.php',$dir);
}
$up->install($testSource);
unlink($testTarget.'/plugins/stats/plugin.php');
rmdir($testTarget.'/plugins/stats');
$up->rollback($up->latest()['id']);
check(!is_dir($testTarget.'/plugins/stats')&&!$up->latest(),'removed extension does not prevent rollback');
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
if(function_exists('imagejpeg') && function_exists('exif_read_data')){
    $pic=imagecreatetruecolor(1200,600);
    ob_start();
    imagejpeg($pic,null,90);
    $bytes=ob_get_clean();
    // Minimal little-endian TIFF header with Orientation = 6 (clockwise).
    $exif="Exif\0\0II".pack('vVv',42,8,1).pack('vvVvvV',274,3,1,6,0,0);
    $jpeg='assets/uploads/portrait.jpg';
    file_put_contents(ROOT_DIR.'/'.$jpeg,substr($bytes,0,2)."\xff\xe1".pack('n',strlen($exif)+2).$exif.substr($bytes,2));
    $thumbnail=ROOT_DIR.'/'.f_thumb($jpeg);
    $dims=getimagesize($thumbnail);
    check($dims[0]===210 && $dims[1]===420,'JPEG thumbnail honors EXIF rotation');
    check($dims['mime']==='image/jpeg' && filesize($thumbnail)<filesize(ROOT_DIR.'/'.$jpeg),'JPEG thumbnail remains compact');
}
if(function_exists('imagewebp') && function_exists('imagecreatefromwebp')){
    $webp='assets/uploads/land.webp';
    $land=imagecreatetruecolor(1600,1200);
    for($x=0;$x<1600;$x+=4)imageline($land,$x,0,$x,1199,$x*7919);
    imagewebp($land,ROOT_DIR.'/'.$webp,92);
    $smallWebp=f_thumb($webp,160);
    check($webp!==$smallWebp && getimagesize(ROOT_DIR.'/'.$smallWebp)['mime']==='image/webp','WebP thumbnail stays WebP');
}
if(function_exists('imagepng')){
    $flat='assets/uploads/flat.png';
    $im=imagecreate(500,500);
    imagecolorallocate($im,255,255,255);
    imagepng($im,ROOT_DIR.'/'.$flat,9);
    $skip=ROOT_DIR.'/assets/thumbs/'.hash('sha256',$flat).'-'.f_thumb_key($flat,ROOT_DIR.'/'.$flat,420).'.png.original';
    check(f_thumb($flat)===$flat && is_file($skip),'larger thumbnail records original fallback');
    touch($skip,1000);
    check(f_thumb($flat)===$flat && filemtime($skip)===1000,'fallback reused without re-encoding');
    f_trash(substr(hash('sha256',$flat),0,16),folio());
    check(!is_file($skip),'removing original clears fallback marker');
}
if(isset($thumbnail)){
    $legacy=ROOT_DIR.'/assets/thumbs/'.f_thumb_key($jpeg,ROOT_DIR.'/'.$jpeg,1080).'.jpg';
    copy($thumbnail,$legacy);
    $custom=ROOT_DIR.'/'.f_thumb($jpeg,160);
    f_trash(substr(hash('sha256',$jpeg),0,16),folio());
    check(!file_exists($thumbnail)&&!file_exists($custom)&&!file_exists($legacy),'trash purges JPEG sizes and legacy URLs');
    $oldId=substr(hash('sha256',$jpeg),0,16);
    copy(DATA_DIR.'/media-bin/'.$oldId.'.bin',$legacy);
    f_clean_old_bin([$oldId=>['path'=>$jpeg]]);
    check(!is_file($legacy),'old recycle bin records remove residual JPEG thumbnails');
}
check(str_contains(md_to_html('![p](assets/uploads/2026/hello-1.jpg)'),'<img '),'relative migrated uploads render in Markdown');
check(!qm_is_safe_url('assets/uploads/../private.php')&&!qm_is_safe_url('javascript:alert(1)'),'relative upload exception stays narrow');
$demo=folio();
save_data($draftDir.$draftA.'.php',['title'=>'A draft','text'=>$photo,'version'=>'new']);
$ref=f_references(f_media(),$demo)[$mid];
check(count($ref)===1 && str_contains($ref[0],'A draft'),'media references name the draft');
check(!qm_delete_new_draft(1,$draftA,'old')&&!qm_delete_new_draft(2,$draftA,'new'),'draft deletion rejects stale versions and different owner');
check(qm_delete_new_draft(1,$draftA,'new') && !f_references(f_media(),$demo)[$mid] && is_file($draftDir.$draftB.'.php'),'delete only selected draft and release image');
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
