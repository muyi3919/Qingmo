<?php
require_once __DIR__ . '/_guard.php';
$adminPageTitle = '文章管理';

$msg = $_SESSION['qm_posts_notice'] ?? '';
unset($_SESSION['qm_posts_notice']);

// 插件扩展点：文章管理页顶部动作（用于置顶切换等请求，鉴权后、输出前执行）
do_action('qm_admin_posts_head');

// 删除
if (isset($_GET['delete'])) {
    if (!isset($_GET['token']) || !verify_csrf($_GET['token'] ?? '')) {
        die('安全验证失败');
    }
    $id = (int)$_GET['delete'];
    delete_post($id);
    refresh_all_categories();
    $_SESSION['qm_posts_notice'] = '文章已删除。';
    $back = array_intersect_key($_GET, array_flip(['page_num','state','keyword','cat']));
    header('Location: index.php?' . http_build_query(['page'=>'posts'] + array_filter($back, 'is_string')), true, 303);
    exit;
}

// The public index omits drafts. Read only unindexed files and the visible page.
// Third-party list filters may expect full posts, including their bodies.
$useIndex = !qm_has_full_filters() && is_file(QM_POST_INDEX);
if ($useIndex) {
    $published = array_column(qm_public_index(), null, 'id');
    $posts = [];
    foreach (glob(POSTS_DIR . '/*.php') ?: [] as $file) {
        $row = $published[(int)basename($file, '.php')] ?? load_data($file);
        if (is_array($row)) $posts[] = $row;
    }
    usort($posts, static fn($a,$b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
    $posts = apply_filters('qm_posts_list', $posts, []);
} else {
    $posts = load_posts();
}
$keyword=trim((string)($_GET['keyword']??''));
$state=(string)($_GET['state']??'');
$filterCat=(int)($_GET['cat']??0);
$posts=array_values(array_filter($posts,static function($article)use($keyword,$state,$filterCat){
    return ($state===''||(int)$article['status']===(int)$state)
        && (!$filterCat||(int)$article['category_id']===$filterCat)
        && ($keyword===''||stripos($article['title'],$keyword)!==false);
}));
$perPage = 15;
$p = (int)($_GET['page_num'] ?? 1);
$total = count($posts);
$pg = paginate($total, $p, $perPage);
$returnQuery = e(http_build_query(['page_num'=>$pg['page'],'state'=>$state,'cat'=>$filterCat,'keyword'=>$keyword]));
$posts = array_slice($posts, $pg['offset'], $pg['perPage']);

if ($useIndex) {
    $posts = array_filter(array_map(static fn($row) => load_post($row['id']), $posts));
}
$cats = load_categories();
$catMap = array_column($cats, 'name', 'id');
$token = csrf_token();

include __DIR__ . '/_header.php';
?>



<?php if ($msg): ?>
    <div class="msg success"><?php echo e($msg); ?></div>
<?php endif; ?>

<form class="post-filter" method="get" action="index.php">
<input type="hidden" name="page" value="posts">
<input type="search" name="keyword" placeholder="搜索文章标题" aria-label="搜索文章标题" value="<?=e($keyword)?>">
<select name="state" aria-label="状态"><option value="">全部状态</option><option value="1" <?=$state==='1'?'selected':''?>>已发布</option><option value="0" <?=$state==='0'?'selected':''?>>草稿</option></select>
<select name="cat" aria-label="分类"><option value="">全部分类</option><?php foreach($catMap as $cid=>$cname):?><option value="<?=(int)$cid?>" <?=$filterCat===$cid?'selected':''?>><?=e($cname)?></option><?php endforeach?></select>
<button>筛选</button><a href="index.php?page=posts">重置</a></form>
<p>共 <?=$total?> 篇文章</p>
<table class="admin-table post-rows">
    <tr><th>标题</th><th>分类</th><th>状态</th><th>更新日期</th><th>操作</th></tr>
    <?php foreach ($posts as $p):
        // 插件扩展点：每行操作区（编辑/删除 之后可追加，如「置顶」）
        $rowActions = '<a href="index.php?page=post-edit&id=' . $p['id'] . '">编辑</a> | '
            . '<a href="index.php?page=posts&delete=' . $p['id'] . '&token=' . $token . '&amp;' . $returnQuery . '" onclick="return confirm(\'确定删除？\')" style="color:red">删除</a>';
        $rowActions = apply_filters('qm_post_row_actions', $rowActions, $p, $token);
    ?>
    <tr>

        <td>
            <?php if (!empty($p['sticky'])): ?><strong style="color:#c62828;" title="置顶中">[置顶]</strong> <?php endif; ?>
            <a href="index.php?page=post-edit&id=<?=(int)$p['id']?>"><?php echo e($p['title']); ?></a>
        </td>
        <td><?php echo e($catMap[$p['category_id']] ?? '未分类'); ?></td>
        <td><?php echo ($p['status'] ?? 0) ? '已发布' : '草稿'; ?></td>
        <td><?=date('Y-m-d',$p['updated_at']??$p['created_at'])?></td>
        <td><details><summary>操作</summary><div><?=$rowActions?><?php if($p['status']):?> · <a href="../index.php?page=post&id=<?=(int)$p['id']?>" target="_blank">查看</a><?php endif?><br>阅读 <?=(int)($p['view_count']??0)?> · 评论 <?=(int)($p['comment_count']??0)?></div></details></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php echo pagination_html($pg, 'index.php?page=posts&'.http_build_query(['state'=>$state,'cat'=>$filterCat,'keyword'=>$keyword])); ?>

<?php include __DIR__ . '/_footer.php'; ?>
