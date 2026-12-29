<?php
if(!defined('QM_ADMIN_LOADED')||!isset($f))exit;
if(!class_exists('ZipArchive'))throw new Exception('需要 PHP ZIP 扩展。');
$tmp=tempnam(sys_get_temp_dir(),'folio');
register_shutdown_function(static function()use($tmp){@unlink($tmp);});
$zip=new ZipArchive();
if($zip->open($tmp,ZipArchive::OVERWRITE|ZipArchive::CREATE)!==true)throw new Exception('无法创建压缩包');
$comments=[];
foreach(load_comments() as $comment){
    if(($comment['status']??0)!=1)continue;
    $comments[]=array_intersect_key($comment,array_flip(['id','post_id','parent_id','author_name','author_url','content','created_at','status','author','name']));
}
$bundle=['schema'=>1,'posts'=>load_posts(),'categories'=>load_categories(),'comments'=>$comments,'folio'=>$f,'about'=>load_about()];
$bundle['site_url']=site_base_url();
$bundle['links']=load_links();
$bundle['messages']=[];
foreach(load_messages(1) as $message){
    $bundle['messages'][]=array_intersect_key($message,array_flip(['id','parent_id','author_name','author_url','content','created_at','status','author','name']));
}
$zip->addFromString('content.json',json_encode($bundle,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
foreach($media as $path)if(!$zip->addFile(ROOT_DIR.'/'.$path,$path))throw new Exception('图片读取失败');
if(!$zip->close())throw new Exception('打包失败');
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="qingmo-content.zip"');
clearstatcache(true,$tmp);
header('Content-Length: '.filesize($tmp));
session_write_close();
qm_storage_lock(LOCK_UN);
readfile($tmp);
