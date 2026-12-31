<?php
require_once __DIR__ . '/_guard.php';
$adminPageTitle = '评论管理';

$msg = '';

// 审核
if (isset($_GET['approve'])) {
    if (!isset($_GET['token']) || !verify_csrf($_GET['token'] ?? '')) {
        die('安全验证失败');
    }
    $id = (int)$_GET['approve'];
    $comments = load_comments();
    $approvedComment = null;
    foreach ($comments as &$c) {
        if ($c['id'] == $id && (int)$c['status'] !== 1) {
            $c['status'] = 1;
            $approvedComment = $c;
        }
    }
    unset($c);
    save_comments($comments);
    if ($approvedComment) {
        recount_comment_count((int)$approvedComment['post_id']);
        $approvedPost = load_post((int)$approvedComment['post_id']);
        if ($approvedPost) {
            qm_notify_mentions($approvedComment, $approvedPost);
            qm_notify_reply($approvedComment, $approvedPost);
        }
    }
    $msg = '评论已通过审核。';
}

// 删除（含其全部子回复）
if (isset($_GET['delete'])) {
    if (!isset($_GET['token']) || !verify_csrf($_GET['token'] ?? '')) {
        die('安全验证失败');
    }
    $id = (int)$_GET['delete'];
    $all = load_comments();
    $postId = null;
    foreach ($all as $c) {
        if ((int)$c['id'] === $id) { $postId = (int)$c['post_id']; break; }
    }
    $toDelete = delete_comment_tree($all, $id);
    $kept = array_filter($all, function ($c) use ($toDelete) {
        return !in_array((int)$c['id'], $toDelete, true);
    });
    save_comments(array_values($kept));

    if ($postId) {
        recount_comment_count($postId);
    }
    $msg = '评论及其子回复已删除（共 ' . count($toDelete) . ' 条）。';
}

$status = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
$comments = load_comments();
if ($status !== null) {
    $comments = array_filter($comments, function ($c) use ($status) { return $c['status'] == $status; });
}
// 新评论在前，方便审核（2026-12-27）
usort($comments, function ($a, $b) {
    return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
});
$comments = array_values($comments);
$totalComments = count($comments);
$perPage = 20;
$totalPages = max(1, (int)ceil($totalComments / $perPage));
$page = min($totalPages, max(1, (int)($_GET['p'] ?? 1)));
$comments = array_slice($comments, ($page - 1) * $perPage, $perPage);

$postTitles = [];
foreach (array_unique(array_column($comments, 'post_id')) as $postId) {
    $p = load_post((int)$postId);
    if ($p) $postTitles[$postId] = $p['title'];
}
$token = csrf_token();
$filterQuery = ($status === null ? '' : '&status=' . $status) . '&p=' . $page;
$pagerBase = 'index.php?page=comments' . ($status === null ? '' : '&status=' . $status) . '&p=';
$btn = 'display:inline-block;min-width:30px;text-align:center;padding:4px 10px;margin:0 2px;border:1px solid #cbd5e1;border-radius:999px;background:#fff;color:#334155;text-decoration:none;font-size:13px;';
$cur = 'display:inline-block;min-width:30px;text-align:center;padding:4px 10px;margin:0 2px;border:1px solid #1f2937;border-radius:999px;background:#1f2937;color:#fff;font-size:13px;font-weight:700;';
$pagerHtml = '<div style="margin:14px 0;display:flex;align-items:center;justify-content:center;gap:4px;flex-wrap:wrap;">'
    . '<span style="color:#888;font-size:13px;margin-right:8px;">共 ' . $totalComments . ' 条 · 第 ' . $page . ' / ' . $totalPages . ' 页</span>';
if ($page > 1) $pagerHtml .= '<a style="' . $btn . '" href="' . $pagerBase . ($page - 1) . '">上一页</a>';
// 页码窗口：首尾 + 当前页前后 2 页，中间省略（100 页也不铺满）
$window = [];
foreach ([1, 2, $page - 2, $page - 1, $page, $page + 1, $page + 2, $totalPages - 1, $totalPages] as $n) {
    if ($n >= 1 && $n <= $totalPages) $window[$n] = true;
}
$window = array_keys($window); sort($window);
$prevN = 0;
foreach ($window as $i) {
    if ($prevN && $i > $prevN + 1) $pagerHtml .= '<span style="color:#94a3b8;padding:0 2px;">…</span>';
    $pagerHtml .= $i === $page
        ? '<span style="' . $cur . '">' . $i . '</span>'
        : '<a style="' . $btn . '" href="' . $pagerBase . $i . '">' . $i . '</a>';
    $prevN = $i;
}
if ($page < $totalPages) $pagerHtml .= '<a style="' . $btn . '" href="' . $pagerBase . ($page + 1) . '">下一页</a>';
$pagerHtml .= '</div>';

include __DIR__ . '/_header.php';
?>

<?php
$tabBtn = 'display:inline-block;padding:5px 16px;margin-right:6px;border:1px solid #cbd5e1;border-radius:999px;background:#fff;color:#334155;text-decoration:none;font-size:13px;';
$tabCur = 'display:inline-block;padding:5px 16px;margin-right:6px;border:1px solid #1f2937;border-radius:999px;background:#1f2937;color:#fff;font-size:13px;font-weight:700;';
?>
<p style="margin:12px 0;">
    <a style="<?php echo $status === null ? $tabCur : $tabBtn; ?>" href="index.php?page=comments">全部</a>
    <a style="<?php echo $status === 1 ? $tabCur : $tabBtn; ?>" href="index.php?page=comments&status=1">已审核</a>
    <a style="<?php echo $status === 0 ? $tabCur : $tabBtn; ?>" href="index.php?page=comments&status=0">待审核</a>
</p>

<?php if ($msg): ?>
    <div class="msg success"><?php echo e($msg); ?></div>
<?php endif; ?>

<?php echo $pagerHtml; ?>
<table class="admin-table">
    <tr>
        <th>ID</th><th>评论者</th><th>邮箱</th><th>内容</th><th>文章</th><th>状态</th><th>时间</th><th>操作</th>
    </tr>
    <?php foreach ($comments as $c): ?>
    <tr>
        <td><?php echo $c['id']; ?></td>
        <td><?php echo e($c['author_name']); ?></td>
        <td><?php echo e($c['author_email']); ?></td>
        <td><?php echo e(make_summary($c['content'], 50)); ?>
            <?php if (!empty($c['parent_id'])): ?><br><span style="color:#888;font-size:12px;">↩ 回复 #<?php echo (int)$c['parent_id']; ?></span><?php endif; ?>
        </td>
        <td><a href="../index.php?page=post&id=<?php echo $c['post_id']; ?>" target="_blank"><?php echo e($postTitles[$c['post_id']] ?? '未知'); ?></a></td>
        <td><?php echo $c['status'] ? '已审核' : '<span style="color:red">待审核</span>'; ?></td>
        <td><?php echo format_date($c['created_at']); ?></td>
        <td>
            <?php if (!$c['status']): ?>
            <a href="index.php?page=comments&approve=<?php echo $c['id']; ?>&token=<?php echo $token . $filterQuery; ?>">通过</a> |
            <?php endif; ?>
            <a href="index.php?page=comments&delete=<?php echo $c['id']; ?>&token=<?php echo $token . $filterQuery; ?>" onclick="return confirm('确定删除？')" style="color:red">删除</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php echo $pagerHtml; ?>

<?php include __DIR__ . '/_footer.php'; ?>
