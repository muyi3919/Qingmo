<?php
/** 后台公共头部（侧边栏布局版）：请先设置 $adminPageTitle 再 include 本文件 */
if (!isset($adminPageTitle)) $adminPageTitle = '管理后台';
$qmPage = $_GET['page'] ?? 'dashboard';
$qmGroups=[
 '内容'=>['posts'=>'所有文章','categories'=>'文章分类','folio:pages'=>'独立页面','folio:books'=>'专题','folio:moments'=>'说说','folio:projects'=>'项目'],
 '媒体'=>['folio:media'=>'媒体库','folio:albums'=>'相册'],
 '互动'=>['comments'=>'评论','messages'=>'留言板','links'=>'友链'],
 '设置'=>['navigation'=>'网站导航','settings'=>'站点信息','about-edit'=>'关于页面','themes'=>'外观主题','plugins'=>'插件','password'=>'修改密码','update'=>'更新','folio:move'=>'升级与搬家']
];
$qmIcons=['内容'=>'M5 3h10l4 4v14H5z M9 11h6M9 15h5','媒体'=>'M3 4h18v16H3z M3 16l6-6 5 5 3-3 4 4M16 8h1','互动'=>'M4 4h16v13H9l-5 4z M8 9h8m-8 4h4','设置'=>'M4 7h5m4 0h7M4 17h10m4 0h2M9 5h4v4H9zM14 15h4v4h-4z'];
if($qmPage==='folio')$qmPage.=':'.($_GET['tab']??'home');

require_once ROOT_DIR.'/includes/folio.php';
$qmLayout=folio()['layout'];
$qmOptional=['folio:books'=>'books','folio:moments'=>'moments','folio:projects'=>'projects','folio:albums'=>'albums'];
$qmShort=[];
foreach($qmOptional as $qmRoute=>$qmBlock){
    if($qmLayout && !in_array($qmBlock,$qmLayout,true))$qmShort[]=$qmRoute;
}
// 后台基准地址：避免从 /admin（末尾无斜杠）进入时，相对链接被解析到站点根目录
if (!function_exists('qm_admin_base_path')) {
    function qm_admin_base_path() {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'));
        $dir = rtrim(dirname($script), '/');
        if ($dir === '' || $dir === '.' || $dir === '/') $dir = '/admin';
        return $dir;
    }
}
$qmAdminBase = qm_admin_base_path();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo e($qmAdminBase); ?>/">
    <title><?php echo e($adminPageTitle); ?> - 轻墨 · 后台</title>
    <link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="../assets/folio.css">
<script defer src="../assets/menus.js"></script>
<link rel="stylesheet" href="../assets/studio.css">
<link rel="stylesheet" href="../assets/workspace.css">
<script defer src="../assets/workspace.js"></script>
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-side">
        <div class="admin-brand"><a href="index.php"><svg viewBox="0 0 36 36" width="32"><path d="M3 30Q14 8 32 3Q30 25 9 26M9 25L24 12M15 19L16 13M18 17L24 17M4 33Q15 30 29 32"/></svg>轻墨</a>
        <button type="button" class="mobile-menu" aria-expanded="false" onclick="this.setAttribute('aria-expanded',this.closest('aside').classList.toggle('expanded'))">菜单 ☰</button></div>
        <button type="button" id="openJump">搜索 <kbd>Ctrl K</kbd></button>
        <dialog id="jump"><header><input type="search" autocomplete="off" placeholder="查找功能、文章或设置" aria-label="后台搜索"><button type="button">关闭</button></header><div></div><small>↑ ↓ 选择　 Enter 打开　 Esc 退出</small></dialog>
        <nav class="admin-menu">
            <a href="index.php?page=post-edit" class="admin-menu-item write">＋　写文章</a>
            <a href="index.php" class="admin-menu-item <?=$qmPage==='dashboard'?'active':''?>"><svg viewBox="0 0 24 24"><path d="M3 10l9-7 9 7v11h-6v-7H9v7H3z"/></svg>工作台</a>
            <a href="index.php?page=folio&tab=home" class="admin-menu-item <?=$qmPage==='folio:home'?'active':''?>"><svg viewBox="0 0 24 24"><path d="M3 4h18v16H3zM3 10h18M11 10v10"/></svg>首页模板</a>
            <?php foreach($qmGroups as $qmLabel=>$qmGroup):?>
            <details class="qm-sidegroup" name="admin-menu" <?=isset($qmGroup[$qmPage])?'open':''?>>
                <summary class="admin-menu-item"><svg viewBox="0 0 24 24"><path d="<?=$qmIcons[$qmLabel]?>"/></svg><?=e($qmLabel)?></summary>
                <div>
                <?php foreach($qmGroup as $qmTarget=>$qmText):?>
                <a <?=in_array($qmTarget,$qmShort,true)?'data-extra="true"':''?> class="admin-menu-item <?=$qmTarget===$qmPage?'active':''?>" href="index.php?page=<?=str_replace(':','&amp;tab=',$qmTarget)?>"><?=e($qmText)?></a>
                <?php endforeach?>
                </div>
            </details>
            <?php endforeach;?>
        </nav>
        <div class="admin-side-extra">
            <?php if($qmShort):?><button type="button" id="menuScope" aria-pressed="false">全部功能</button><?php endif?>

            <a href="index.php?logout=1" class="danger">退出登录</a>
        </div>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar"><span><?=e(get_setting("site_title"))?></span><a href="../index.php" target="_blank">访问网站 ↗</a></div>
        <div class="admin-content"><?php if($qmPage!=="dashboard"):?><h1 class="page-heading"><?=e($adminPageTitle)?></h1><?php endif?>
