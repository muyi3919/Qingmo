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
$draftPath=DATA_DIR.'/folio-drafts-'.(int)$_SESSION['admin_id'].'-'.$id.'.php';
$historyPath=DATA_DIR.'/folio-history-'.$id.'.php';
$draft=load_data($draftPath,[]);
$history=load_data($historyPath,[]);
$baseVersion=f_base($post);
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
