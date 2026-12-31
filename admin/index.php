<?php
// Only opt into parallel reads for pages with no GET mutations.
$readPage=$_GET['page']??'dashboard';
if ((($_SERVER['REQUEST_METHOD']??'')==='GET' &&
    (in_array($readPage,['dashboard','post-edit','folio'],true)
     || ($readPage==='posts' && !array_diff(array_keys($_GET),['page','page_num','state','keyword','cat']))))
    || ($readPage==='folio' && ($_GET['tab']??'home')==='home' && isset($_POST['preview']))) {
    define('QM_PUBLIC_READ',true);
}
require_once '../includes/functions.php';
qm_session_start();
require_login();

// 标记：以下页面通过路由加载（页面文件可直接访问时的鉴权见各页面顶部）
if (!defined('QM_ADMIN_LOADED')) {
    define('QM_ADMIN_LOADED', true);
}

// 注销
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . qm_admin_login_url());
    exit;
}

$page = $_GET['page'] ?? 'dashboard';
$allowed = ['navigation','folio', 'dashboard', 'posts', 'post-edit', 'categories', 'comments', 'messages', 'links', 'themes', 'plugins', 'settings', 'password', 'about-edit', 'update'];
if (!in_array($page, $allowed)) {
    $page = 'dashboard';
}

include $page . '.php';
