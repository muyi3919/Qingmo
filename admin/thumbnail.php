<?php
// Only serve thumbnails of authenticated users' local uploads.
define('QM_PUBLIC_READ',true);
require_once __DIR__.'/_guard.php';
session_write_close();
require_once ROOT_DIR.'/includes/folio-media.php';
$path=$_GET['path']??'';
$base=realpath(ROOT_DIR.'/assets/uploads');
if(!is_string($path)||!$base||!preg_match('~^assets/uploads/(?:[^/\\\\\x00:]+/)*[^/\\\\\x00:]+\.(?:jpe?g|png|gif|webp)$~iD',$path)){
    http_response_code(404);exit;
}
$src=realpath(ROOT_DIR.'/'.$path);
if(!$src||!str_starts_with($src,$base.DIRECTORY_SEPARATOR)||!is_file($src)){
    http_response_code(404);exit;
}
$file=ROOT_DIR.'/'.f_thumb($path);
$type=@getimagesize($file)['mime']??'';
if(!in_array($type,['image/jpeg','image/png','image/webp','image/gif'],true)){
    http_response_code(404);exit;
}
header('Content-Type: '.$type);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');
readfile($file);
