<?php
// Restore a trusted content export into an uninstalled, offline copy only.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array($argc,[2,3],true)||!is_file($argv[1]))exit("Usage: php folio-import.php content.zip [https://new.example/blog]\n");
if(glob(__DIR__.'/data/*.php')||glob(__DIR__.'/data/posts/*.php')||is_dir(__DIR__.'/assets/uploads')){
    fwrite(STDERR,"目标已有数据，请使用全新、未安装的程序副本。\n");exit(1);
}
$zip=new ZipArchive();
if($zip->open($argv[1])!==true)throw new RuntimeException('无法读取 ZIP');
$payload=json_decode($zip->getFromName('content.json'),true,512,JSON_THROW_ON_ERROR);
if(($payload['schema']??0)!==1)throw new RuntimeException('格式不兼容');
foreach(['posts','comments','categories','folio','about'] as $k)
    if(!is_array($payload[$k]??null))throw new RuntimeException('数据缺失 '.$k);
$newUrl=rtrim($argv[2]??'','/');
if($newUrl!=='' && !preg_match('~^https?://[a-z0-9.-]+(?::[0-9]+)?(?:/[a-z0-9._%-]+)*$~iD',$newUrl))throw new RuntimeException('目标网址格式无效');
$oldUrl=rtrim((string)($payload['site_url']??''),'/');
if($oldUrl!==''){
    foreach(['posts','comments','messages','folio','about'] as $section){
        if(!isset($payload[$section]))continue;
        array_walk_recursive($payload[$section],static function(&$value)use($oldUrl,$newUrl){
            if(is_string($value))$value=str_replace($oldUrl.'/assets/uploads/',($newUrl===''?'':$newUrl.'/').'assets/uploads/',$value);
        });
    }
}
$ids=[];
foreach($payload['posts'] as $p){
    $id=$p['id']??0;
    if(!is_int($id)||$id<1||isset($ids[$id]))throw new RuntimeException('文章编号异常');
    $ids[$id]=true;
}
$counts=[];
foreach($payload['comments'] as $c){
    $id=$c['post_id'];
    if(!isset($ids[$id]))throw new RuntimeException('评论没有对应文章');
    $counts[$id]=($counts[$id]??0)+1;
}
require __DIR__.'/includes/functions.php';
for($i=0;$i<$zip->numFiles;$i++){
    $path=$zip->getNameIndex($i);
    if($path==='content.json')continue;
    if(!preg_match('~^assets/uploads/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(jpg|jpeg|webp|png|gif)$~iD',$path))throw new RuntimeException('请检查文件名 '.$path);
    $dest=ROOT_DIR.'/'.$path;
    if(!is_dir(dirname($dest)))mkdir(dirname($dest),0755,true);
    $blob=$zip->getFromIndex($i);
    if(!$blob||!@getimagesizefromstring($blob)||file_exists($dest)||file_put_contents($dest,$blob)!==strlen($blob))throw new RuntimeException('图片异常 '.$path);
}
save_categories($payload['categories']);
foreach($payload['posts'] as $post){
    $post['comment_count']=$counts[$post['id']]??0;
    save_post($post['id'],$post);
}
save_comments($payload['comments']);
save_messages($payload['messages']??[]);
save_links($payload['links']??[]);
save_data(DATA_DIR.'/counter.php',max(array_merge([0],array_keys($ids))));
save_data(DATA_DIR.'/folio.php',$payload['folio']);
save_data(DATA_DIR.'/about.php',$payload['about']);
$pass=bin2hex(random_bytes(12));
save_users([['id'=>1,'username'=>'admin','password'=>password_hash($pass,PASSWORD_DEFAULT),'email'=>'','created_at'=>time()]]);
save_config(['site_title'=>'轻墨 · 恢复站','site_description'=>'内容迁移副本','theme'=>'default','posts_per_page'=>10,'site_url'=>$newUrl,'allow_comments'=>1,'active_plugins'=>[]]);
echo count($ids)." 篇文章，".count($payload['comments'])." 条评论。请登录后修改密码并设置站点信息。\nadmin / ".$pass."\n";
