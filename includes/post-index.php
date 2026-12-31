<?php
if (!defined('QM_BOOT')) exit;

const QM_POST_INDEX = DATA_DIR . '/post-index-v1.php';

const QM_SEARCH_INDEX = DATA_DIR . '/post-search-v1.php';

// 在写入正文前失效，异常退出也不会留下仍指向旧发布状态的索引。
function qm_drop_post_index() {
    clearstatcache(true, QM_SEARCH_INDEX);
    if(is_file(QM_SEARCH_INDEX) && !@unlink(QM_SEARCH_INDEX))throw new RuntimeException('无法清除搜索缓存');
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
        if (!is_array($row) || !isset($row['id'],$row['status']) || (int)$row['id'] < 1) return null;
    }
    return $rows;
}

function qm_index_row(array $post): array {
    return array_intersect_key($post, array_flip(['id','created_at','sticky','title','category_id','tags','status']));
}

// Republish a warm index under the same write lock, without opening unrelated posts.
function qm_patch_post_index(?array $rows, int $id, ?array $post): void {
    if ($rows === null) return;
    $row = ($post['status'] ?? 0) == 1 ? qm_index_row($post) : null;
    $next = [];
    foreach ($rows as $old) {
        if ((int)$old['id'] === $id) {
            if ($row !== null && ($old['created_at'] ?? 0) == ($row['created_at'] ?? 0)) {
                $next[] = $row;
                $row = null;
            }
            continue;
        }
        if ($row !== null && ($row['created_at'] ?? 0) > ($old['created_at'] ?? 0)) {
            $next[] = $row;
            $row = null;
        }
        $next[] = $old;
    }
    if ($row !== null) $next[] = $row;
    save_data(QM_POST_INDEX, $next);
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
            $post = qm_include_data($file);
            if (!is_array($post) || ($post['status'] ?? 0) != 1) continue;
            $rows[] = qm_index_row($post);
        }
        usort($rows, fn($a,$b) => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));
        save_data(QM_POST_INDEX, $rows);
        return $rows;
    });
}

function qm_has_full_filters() {
    foreach ($GLOBALS['_qm_hooks']['filters']['qm_posts_list'] ?? [] as $group) {
        foreach ($group as $hook) if ($hook !== 'qm_sticky_sort_posts') return true;
    }
    return false;
}

function qm_post_window($page, $size = 0, $filter = [], ?callable $matches = null, $chronological = false) {
    $size = max(1, $size > 0 ? $size : (int)get_setting('posts_per_page', 10));
    $filter['status'] = 1;
    $full = qm_has_full_filters();
    if ($full) {
        // Third-party list filters can inspect or change the full article.
        $rows = load_posts($filter);
        if ($chronological) usort($rows, fn($a,$b)=>($b['created_at']??0)<=>($a['created_at']??0));
    } else {
        $rows = qm_public_index();
        if (isset($filter['category_id'])) {
            $rows = array_values(array_filter($rows,fn($r)=>($r['category_id']??0)==$filter['category_id']));
        }
        if (!$chronological) $rows = apply_filters('qm_posts_list', $rows, $filter);
    }
    if ($matches) $rows = array_values(array_filter($rows, $matches));
    $pg = paginate(count($rows), max(1,$page), $size);
    $items = [];
    foreach (array_slice($rows, $pg['offset'], $pg['perPage']) as $row) {
        $post = $full ? $row : load_post($row['id']);
        if ($post && ($post['status'] ?? 0) == 1) $items[] = $post;
    }
    return [$items, $pg, count($rows)];
}

// A separate plain-text cache keeps article bodies out of the homepage index.
// Read one JSON line at a time so long articles do not accumulate in memory.
function qm_search_line(int $id, array $post): string {
    $texts = [];
    foreach (['title','content','summary'] as $field) {
        $texts[] = mb_strtolower(strip_tags($post[$field]??''));
    }
    return json_encode([$id,$texts,array_map('mb_strtolower',$post['tags']??[])],
        JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)."\n";
}

// Prepare a replacement while the old cache is still readable. A cold or
// malformed cache falls back to the normal rebuild on the next search.
function qm_prepare_search_patch(int $id, ?array $post): ?string {
    if (($GLOBALS['_qm_lock_mode'] ?? null) !== LOCK_EX || !is_file(QM_SEARCH_INDEX)) return null;
    $in = @fopen(QM_SEARCH_INDEX, 'rb');
    if (!$in) return null;
    $tmp = tempnam(DATA_DIR, '.qm-');
    if (!$tmp) { fclose($in); return null; }
    $out = @fopen($tmp, 'wb');
    if (!$out) { fclose($in); @unlink($tmp); return null; }
    // Also discard unpublished patches on a failed save or early exit.
    register_shutdown_function(static function () use ($tmp) {
        if (is_file($tmp)) @unlink($tmp);
    });
    $ready = false;
    try {
        $header = "<?php exit; __halt_compiler();\n";
        if (fgets($in) !== $header || fwrite($out, $header) !== strlen($header)) return null;
        $prefix = '[' . $id . ',';
        $buffer = '';
        while (($line = fgets($in)) !== false) {
            if (!str_ends_with($line, "\n") || !str_starts_with($line, '[')) return null;
            if (str_starts_with($line, $prefix)) continue;
            $buffer .= $line;
            if (strlen($buffer) >= 524288) {
                if (fwrite($out, $buffer) !== strlen($buffer)) return null;
                $buffer = '';
            }
        }
        if (!feof($in) || ($buffer !== '' && fwrite($out, $buffer) !== strlen($buffer))) return null;
        if (($post['status'] ?? 0) == 1) {
            $line = qm_search_line($id, $post);
            if (fwrite($out, $line) !== strlen($line)) return null;
        }
        $ready = fflush($out);
        return $ready ? $tmp : null;
    } finally {
        fclose($in);
        fclose($out);
        if (!$ready) @unlink($tmp);
    }
}

function qm_publish_search_patch(?string $tmp): void {
    if ($tmp !== null && !@rename($tmp, QM_SEARCH_INDEX)) @unlink($tmp);
}

function qm_search_ids(string $term): array {
    if (!is_file(QM_SEARCH_INDEX)) {
        qm_with_write_lock(static function () {
            if (is_file(QM_SEARCH_INDEX)) return;
            $temp = tempnam(DATA_DIR, '.qm-');
            $out = $temp ? fopen($temp, 'wb') : false;
            if (!$out) throw new RuntimeException('无法创建搜索缓存');
            try {
                $write = static function ($line) use ($out) {
                    if (fwrite($out,$line)!==strlen($line)) throw new RuntimeException('搜索缓存写入失败');
                };
                $write("<?php exit; __halt_compiler();\n");
                foreach (qm_public_index() as $row) {
                    $id = (int)$row['id'];
                    $post = qm_include_data(POSTS_DIR.'/'.$id.'.php');
                    if (($post['status']??0)!=1) continue;
                    $write(qm_search_line($id, $post));
                }
                fclose($out);
                if (!rename($temp,QM_SEARCH_INDEX)) throw new RuntimeException('无法保存搜索缓存');
            } finally {
                if (is_resource($out)) fclose($out);
                if (file_exists($temp)) @unlink($temp);
            }
        });
    }
    $in = @fopen(QM_SEARCH_INDEX,'rb');
    if (!$in) {
        // A concurrent edit may have invalidated the cache between stat and open.
        return array_fill_keys(array_column(search_posts($term),'id'),true);
    }
    $ids = [];
    $term = mb_strtolower(trim($term));
    try {
        fgets($in);
        while (($line = fgets($in)) !== false) {
            $row=json_decode($line,true);
            if (!is_array($row) || !is_int($row[0]??null) || !is_array($row[1]??null) || !is_array($row[2]??null)) {
                return array_fill_keys(array_column(search_posts($term),'id'),true);
            }
            [$id,$text,$tags]=$row;
            if (in_array($term,$tags,true) || str_contains(implode("\0",$text),$term)) $ids[$id]=true;
        }
    } finally { fclose($in); }
    return $ids;
}

function qm_count_post_view($id) {
    return qm_resource_lock('post',(string)(int)$id,function () use ($id) {
        qm_forget_file(POSTS_DIR.'/'.(int)$id.'.php');
        $post = load_post($id);
        if (!$post || ($post['status'] ?? 0) != 1) return null;
        $post['view_count'] = (int)($post['view_count'] ?? 0) + 1;
        // 阅读数不参与索引，避免每次访问都触发重建。
        save_data(POSTS_DIR . '/' . (int)$id . '.php', $post);
        return $post;
    });
}
