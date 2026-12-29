<?php
if (!defined('QM_BOOT')) exit;

const QM_POST_INDEX = DATA_DIR . '/post-index-v1.php';

// 在写入正文前失效，异常退出也不会留下仍指向旧发布状态的索引。
function qm_drop_post_index() {
    clearstatcache(true, QM_POST_INDEX);
    $key = realpath(QM_POST_INDEX) ?: QM_POST_INDEX;
    unset($GLOBALS['_qm_data_cache'][$key]);
    if (is_file(QM_POST_INDEX) && !@unlink(QM_POST_INDEX)) {
        throw new RuntimeException('无法更新文章索引，请检查 data 目录权限');
    }
    unset($GLOBALS['_qm_data_cache'][QM_POST_INDEX]);
}

function qm_read_post_index() {
    try {
        $rows = load_data(QM_POST_INDEX, null);
    } catch (ParseError $error) {
        return null;
    }
    if (!is_array($rows)) return null;
    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['id']) || (int)$row['id'] < 1) return null;
    }
    return $rows;
}

function qm_public_index() {
    $rows = qm_read_post_index();
    if (is_array($rows)) return $rows;
    return qm_with_write_lock(function () {
        // 其他进程可能刚完成重建。
        $rows = qm_read_post_index();
        if (is_array($rows)) return $rows;
        $rows = [];
        foreach (glob(POSTS_DIR . '/*.php') ?: [] as $file) {
            $post = include $file;
            if (!is_array($post) || ($post['status'] ?? 0) != 1) continue;
            $rows[] = array_intersect_key($post, array_flip(['id','created_at','sticky','title','category_id']));
        }
        usort($rows, fn($a,$b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
        save_data(QM_POST_INDEX, $rows);
        return $rows;
    });
}

function qm_post_window($page, $size = 0) {
    if ($size <= 0) $size = (int)get_setting('posts_per_page', 10);
    // 第三方过滤器可能检查或修改正文，保留其完整文章契约。
    $filters = $GLOBALS['_qm_hooks']['filters']['qm_posts_list'] ?? [];
    foreach ($filters as $group) {
        foreach ($group as $hook) {
            if ($hook !== 'qm_sticky_sort_posts') {
                $posts = load_posts(['status'=>1]);
                $pg = paginate(count($posts), max(1,$page), $size);
                return [array_slice($posts, $pg['offset'], $pg['perPage']), $pg, count($posts)];
            }
        }
    }
    $rows = apply_filters('qm_posts_list', qm_public_index(), ['status'=>1]);
    $pg = paginate(count($rows), max(1,$page), $size);
    $items = [];
    foreach (array_slice($rows, $pg['offset'], $pg['perPage']) as $row) {
        $post = load_post($row['id']);
        if ($post && ($post['status'] ?? 0) == 1) $items[] = $post;
    }
    return [$items, $pg, count($rows)];
}

function qm_count_post_view($id) {
    return qm_with_write_lock(function () use ($id) {
        $post = load_post($id);
        if (!$post || ($post['status'] ?? 0) != 1) return null;
        $post['view_count'] = (int)($post['view_count'] ?? 0) + 1;
        // 阅读数不参与索引，避免每次访问都触发重建。
        save_data(POSTS_DIR . '/' . (int)$id . '.php', $post);
        return $post;
    });
}
