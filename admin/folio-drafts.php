<?php
defined('ROOT_DIR') || exit;
function f_base($post){
    unset($post['view_count'],$post['comment_count']);
    return hash('sha256',serialize($post));
}
function f_snapshot($p){
    $md=($p['format']??'')==='md';
    return ['title'=>$p['title'],'slug'=>$p['slug']??'','summary'=>$p['summary']??'','category_id'=>$p['category_id']??0,
        'tags'=>implode(', ',$p['tags']??[]),'format'=>$md?'md':'html','text'=>$md?$p['md_source']:$p['content'],'time'=>time()];
}
if($id&&!isset($dbPost)){http_response_code(404);exit('文章不存在');}
require_once __DIR__.'/draft-key.php';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_work'])){
    header('Content-Type: application/json; charset=utf-8');
    if($id || !is_string($_POST['csrf_token']??null) || !verify_csrf($_POST['csrf_token'])){
        http_response_code(403);exit('{}');
    }
    if(!is_string($_POST['delete_work']) || !is_string($_POST['delete_version']??null)){
        http_response_code(400);exit('{}');
    }
    try{
        if(!qm_delete_new_draft((int)$_SESSION['admin_id'],$_POST['delete_work'],$_POST['delete_version'])){
            http_response_code(409);exit('{}');
        }
        exit('{"deleted":true}');
    }catch(InvalidArgumentException $error){
        http_response_code(400);exit('{}');
    }catch(RuntimeException $error){
        http_response_code(503);exit('{}');
    }
}
$draftPrefix=DATA_DIR.'/folio-drafts-'.(int)$_SESSION['admin_id'].'-';
$key=$_POST['work_id']??$_GET['work_id']??null;
if(!$id && $key===null && isset($_POST['save_work'])){
    http_response_code(409);exit('请先复制正文，再刷新编辑器。');
}
try{
    $draftKey=qm_draft_key($id,$key);
}catch(InvalidArgumentException $error){
    http_response_code(400);exit('草稿编号无效');
}
$draftPath=$draftPrefix.$draftKey.'.php';
$historyPath=DATA_DIR.'/folio-history-'.$id.'.php';
$draft=load_data($draftPath,[]);
$history=load_data($historyPath,[]);
if(!$id && $draft && isset($_GET['work_id'])){
    $post=array_replace($post,$draft);
    $post['tags']=array_filter(array_map('trim',explode(',',(string)$draft['tags'])));
    $post[$draft['format']==='md'?'md_source':'content']=$draft['text'];
}
$baseVersion=$id?f_base($post):f_base([]);
if($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf($_POST['csrf_token']??'')){
    if(($_POST['base_version']??'')!==$baseVersion || ($_POST['draft_version']??'')!==($draft['version']??'')){
        http_response_code(409);exit('另一窗口已更新文章或草稿。请返回保留编辑内容，并在新窗口核对版本。');
    }
    if(isset($_POST['save_work'])){
        $work=['format'=>($_POST['editor_format']??'')==='md'?'md':'html','text'=>(string)$_POST['content'],'version'=>bin2hex(random_bytes(10)),'time'=>time()];
        foreach(['title','slug','summary','category_id','tags'] as $field)$work[$field]=(string)($_POST[$field]??'');
        save_data($draftPath,$work);
        header('Content-Type: application/json');
        exit(json_encode(['version'=>$work['version']]));
    }
}
