<?php
// php tests/regression.php — isolated storage; never touches the blog data.
if (isset($argv[1])) {
    define('QM_BOOT', true);
    define('QM_VERSION', 'test');
    define('ROOT_DIR', $argv[2]);
    define('DATA_DIR', ROOT_DIR . '/data');
    define('POSTS_DIR', DATA_DIR . '/posts');
    define('THEMES_DIR', ROOT_DIR . '/themes');
    define('PLUGINS_DIR', ROOT_DIR . '/plugins');
    if ($argv[1] === 'reader') define('QM_PUBLIC_READ', true);
    require dirname(__DIR__) . '/includes/functions.php';
    if ($argv[1] === 'reader') {
        qm_count_post_view(1);
        if (($GLOBALS['_qm_lock_mode'] ?? LOCK_UN) !== LOCK_UN) exit(2);
        exit;
    }
    if ($argv[1] === 'editor') {
        $post = load_post(1);
        $post['content'] = 'Concurrent revision';
        save_post(1, $post);
        exit;
    }
    if ($argv[1] === 'worker') {
        $id = next_post_id();
        save_post($id, ['title' => 'Concurrent', 'status' => 1]);
        add_comment(['post_id' => 1, 'parent_id' => 0, 'status' => 1]);
        exit;
    }
    function check($ok, $label) {
        if (!$ok) throw new RuntimeException($label);
        echo "PASS $label\n";
    }
    check(qm_password_error('abc123') === '', 'six character password accepted');
    check(qm_password_error('abc12') !== '', 'short password rejected');
    check(qm_password_error('中文密码') !== '', 'password minimum counts characters');
    check(qm_password_error('中文密码测试') === '', 'six Unicode characters accepted');
    check(qm_password_error(str_repeat('a', 73)) !== '', 'bcrypt truncation prevented');
    check(count(load_posts()) === 12, 'concurrent post IDs remain unique');
    check(count(load_comments()) === 12, 'concurrent comments are retained');
    check(count(array_unique(array_column(load_comments(), 'id'))) === 12, 'comment IDs remain unique');
    check(load_post(1)['view_count'] === 12, 'parallel readers retain every view');
    check(load_post(1)['content'] === 'Concurrent revision', 'concurrent edit survives view updates');
    foreach ([5000, 0, 12] as $views) {
        $edited = load_post(1);
        $edited['view_count'] = $views;
        save_post(1, $edited);
        qm_forget_file(POSTS_DIR . '/1.php');
        check(load_post(1)['view_count'] === $views, "plugin sets views to $views");
    }
    check(qm_feed_images('<img src="assets/uploads/p.jpg">', 'https://example.org/blog/') ===
        '<img src="https://example.org/blog/assets/uploads/p.jpg">', 'feed images use site subdirectory');
    [$slice, $pg, $total] = qm_post_window(2, 5);
    check(count($slice) === 5 && $total === 12 && $pg['offset'] === 5, 'index paginates published posts');
    qm_count_post_view(1);
    check(is_file(QM_POST_INDEX), 'view updates preserve index');
    save_post(99, ['title'=>'Index fixture','content'=>'Private body','status'=>1,'created_at'=>time()]);
    check(qm_post_window(1, 5)[0][0]['id'] === 99 && !str_contains(file_get_contents(QM_POST_INDEX),'Private body'), 'new post indexed without body');
    save_post(99, ['title'=>'Moved','status'=>1,'category_id'=>555,'created_at'=>1]);
    check(is_file(QM_POST_INDEX) && count_category_posts(555) === 1, 'warm index survives category changes');
    $moved = array_column(qm_read_post_index(), null, 'id');
    check($moved[99]['title'] === 'Moved', 'edited title is available before next public request');
    save_post(99, ['title'=>'Unpublished','status'=>0]);
    check(is_file(QM_POST_INDEX) && count_category_posts(555) === 0, 'unpublished post removed from category');
    check(count(qm_public_index()) === 12, 'unpublished post leaves index');
    save_post(99, ['title'=>'Published','status'=>1]);
    qm_public_index();
    save_data(DATA_DIR.'/folio-history-99.php',[['text'=>'old']]);
    check(!isset(qm_search_ids('private body')[99]), 'search index drops stale content');
    save_post(99, ['title'=>'Search marker','status'=>1,'tags'=>['NewTag'],'content'=>'Changed body']);
    check(is_file(QM_SEARCH_INDEX) && isset(qm_search_ids('newtag')[99]) && isset(qm_search_ids('Changed body')[99]), 'warm search updates tags and body');
    save_post(99, ['title'=>'Draft marker','status'=>0]);
    check(is_file(QM_SEARCH_INDEX) && !isset(qm_search_ids('Search marker')[99]) && !isset(qm_search_ids('Draft marker')[99]), 'unpublished post leaves warm search');
    save_post(99, ['title'=>'Restored marker','status'=>1]);
    check(isset(qm_search_ids('Restored marker')[99]), 'republished post returns to search');
    delete_post(99);
    check(is_file(QM_SEARCH_INDEX) && !isset(qm_search_ids('Restored marker')[99]), 'deletion removes only target search row');
    check(!is_file(DATA_DIR.'/folio-history-99.php'),'deleting a post clears its revisions');
    check(isset(qm_search_ids('Concurrent revision')[1]),'search matches article body');
    check(count(qm_post_window(1,3,[],null,true)[0])===3,'chronological feed reads a limited window');
    check(count(qm_public_index()) === 12, 'deleted post leaves index');
    file_put_contents(QM_POST_INDEX, '<?php return [');
    $GLOBALS['_qm_data_cache'] = [];
    check(count(qm_public_index()) === 12, 'broken index rebuilt from post files');
    $picker = qm_emotion_picker_html();
    check(str_contains($picker,'data-src=') && !preg_match('/<img[^>]*\ssrc=/', $picker), 'closed picker has no image requests');
    save_data(DATA_DIR.'/counter.php',1);
    check(next_post_id()===13, 'stale counter skips existing IDs');
    require dirname(__DIR__).'/includes/folio.php';
    check(!folio()['layout'], 'legacy sites keep article layout');
    check(array_keys(f_chapters(['refs'=>[5,200,1]]))===[5,1], 'book order skips missing chapters');
    $samples=['moments'=>[['public'=>false],['public'=>true,'rank'=>0,'time'=>1]]];
    check(array_keys(f_public($samples,'moments'))===[1], 'private moments omitted');
    require __DIR__.'/folio-check.php';
    $hash = password_hash('test-password-long', PASSWORD_DEFAULT);
    save_users([['id' => 1, 'password' => $hash]]);
    $_SESSION = ['admin_id' => 1, 'auth_version' => hash('sha256', $hash)];
    check(is_logged_in(), 'valid session accepted');
    save_users([['id' => 1, 'password' => password_hash('replacement-password', PASSWORD_DEFAULT)]]);
    check(!is_logged_in(), 'password change revokes old session');
    $_SESSION = ['admin_id' => 1];
    check(!is_logged_in(), 'legacy session requires login');
    $node = ['id' => 1, 'parent_id' => 0, 'author_name' => 'Guest', 'author_url' => 'javascript:alert(1)', 'content' => 'Hello', 'created_at' => time(), 'children' => []];
    $html = qm_render_comment_items(['top' => [$node], 'by_id' => [1 => $node]], 1);
    check(strpos($html, 'javascript:') === false, 'unsafe homepage URL omitted');
    save_data(DATA_DIR . '/atomic.php', ['value' => 1]);
    save_data(DATA_DIR . '/atomic.php', ['value' => 2]);
    check((include DATA_DIR . '/atomic.php')['value'] === 2, 'atomic replacement stores complete PHP');
    // 发布 → 留在原页修改 → 重新打开：ID 不变、原正文回显、未选分类归到「未分类」
    save_categories([
        ['id' => 1, 'name' => '未分类', 'slug' => 'uncategorized', 'description' => '默认分类', 'post_count' => 0],
        ['id' => 2, 'name' => '技术', 'slug' => 'tech', 'description' => '', 'post_count' => 0],
    ]);
    $newId = next_post_id();
    save_post($newId, ['title' => 'Rich post', 'content' => '<p>original body</p>', 'format' => 'html',
        'category_id' => 0, 'status' => 1, 'created_at' => time(), 'updated_at' => time()]);
    $published = load_post($newId);
    check((int)$published['category_id'] === 1, 'empty category saved as uncategorized id');
    $published['title'] = 'Rich post edited';
    save_post($newId, $published);
    $reopened = load_post($newId);
    check((int)$reopened['id'] === $newId && count(load_posts()) === 13, 're-save keeps same post id, no duplicate');
    check($reopened['content'] === '<p>original body</p>', 'original rich text body is echoed back');
    // 编辑页行为（无浏览器环境时以源码断言覆盖）：首次发布跳转带 ID 地址、初始显示不覆盖正文
    $editorSrc = file_get_contents(dirname(__DIR__) . '/admin/post-edit.php');
    check(strpos($editorSrc, "header('Location: index.php?page=post-edit&id='") !== false, 'create redirects to edit url with id');
    check(strpos(file_get_contents(dirname(__DIR__) . '/admin/_editor.php'), 'applyView(currentView, true)') !== false, 'editor init does not sync empty area over loaded body');
    // 子目录部署时 site_base_url 保留目录（RSS 链接不丢目录）
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SCRIPT_NAME'] = '/blog/rss.php';
    check(site_base_url() === 'https://example.test/blog', 'subdir rss base url keeps directory');
    $_SERVER['SCRIPT_NAME'] = '/blog/admin/index.php';
    check(site_base_url() === 'https://example.test/blog', 'subdir admin base url keeps directory');
    $_SERVER['SCRIPT_NAME'] = '/rss.php';
    check(site_base_url() === 'https://example.test', 'root base url unchanged');
    // Markdown 扩展：表格对齐 / 任务列表 / 脚注 / 嵌套引用 / 转义 / 裸 URL / 安全行内 HTML
    $md = md_to_html("| a | b |\n| :- | -: |\n| 1 | 2 |\n\n- [x] done\n- [ ] todo\n\n> outer\n> > inner\n\n\\*not italic\\* https://example.com/x. <mark>hi</mark> <script>alert(1)</script> note[^1]\n\n[^1]: footnote text");
    check(strpos($md, '<th style="text-align:left">a</th>') !== false && strpos($md, '<td style="text-align:right">2</td>') !== false, 'markdown table with alignment');
    check(strpos($md, 'class="qm-task"><input type="checkbox" disabled checked') !== false, 'markdown task list checked');
    check(strpos($md, '<blockquote><p>outer</p><blockquote><p>inner</p></blockquote></blockquote>') !== false, 'markdown nested blockquote');
    check(strpos($md, '*not italic*') !== false && strpos($md, '<em>not') === false, 'markdown escaped asterisk stays literal');
    check(strpos($md, '<a href="https://example.com/x"') !== false, 'markdown bare url autolinked');
    check(strpos($md, '<mark>hi</mark>') !== false && strpos($md, '<script>') === false, 'markdown safe inline html only');
    check(strpos($md, 'id="fn-1"') !== false && strpos($md, 'footnote text') !== false, 'markdown footnote rendered');
    // 评论深层嵌套：回复 @父昵称徽标 + 第 6 层起 flat
    $mkNode = function ($id, $pid, $name, $kids) {
        return ['id' => $id, 'parent_id' => $pid, 'author_name' => $name, 'author_email' => '', 'author_url' => '', 'content' => 'c' . $id, 'created_at' => time(), 'children' => $kids];
    };
    $chain = $mkNode(7, 6, 'L7', []);
    for ($d = 6; $d >= 1; $d--) $chain = $mkNode($d, $d - 1, 'L' . $d, [$chain]);
    $byId = []; $walk = function ($n) use (&$walk, &$byId) { $byId[$n['id']] = $n; foreach ($n['children'] as $c) $walk($c); };
    $walk($chain);
    $deepHtml = qm_render_comment_items(['top' => [$chain], 'by_id' => $byId], 7);
    check(strpos($deepHtml, '回复 <a href="#comment-1">@L1</a>') !== false, 'reply badge links parent nickname');
    check(substr_count($deepHtml, 'comment-children flat') === 1, 'deep nesting flattens from layer 6');
    // 后台评论分页 / 前台展开 10 层 / 核心资源（源码断言）
    $adminSrc = file_get_contents(dirname(__DIR__) . '/admin/comments.php');
    check(strpos($adminSrc, '$perPage = 20') !== false && strpos($adminSrc, '($b[') !== false, 'admin comments newest first with pagination');
    check(strpos($adminSrc, '$page - 2') !== false && strpos($adminSrc, '…') !== false, 'admin pager window with ellipsis');
    $indexSrc = file_get_contents(dirname(__DIR__) . '/index.php');
    check(substr_count($indexSrc, 'openLevels(div, 10)') + substr_count($indexSrc, 'openLevels(box, 10)') === 2, 'expand replies opens 10 levels (comments + guestbook)');
    check(file_exists(dirname(__DIR__) . '/assets/qingmo-core.css') && file_exists(dirname(__DIR__) . '/assets/qingmo-core.js'), 'core css/js assets present');
    exit;
}
$root = sys_get_temp_dir() . '/qingmo-test-' . bin2hex(random_bytes(8));
mkdir($root, 0700, true);
$processes = [];
try {
    foreach (['worker', 'reader'] as $mode) {
        $processes = [];
        for ($i = 0; $i < 12; $i++) {
            $processes[] = proc_open([PHP_BINARY, __FILE__, $mode, $root], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
            fclose($pipes[0]);
            if ($mode === 'reader' && $i === 5) {
                $processes[] = proc_open([PHP_BINARY, __FILE__, 'editor', $root], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
                fclose($pipes[0]);
            }
        }
        foreach ($processes as $p) {
            if (proc_close($p) !== 0) throw new RuntimeException('Worker failed');
        }
    }
    $p = proc_open([PHP_BINARY, __FILE__, 'verify', $root], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
    fclose($pipes[0]);
    if (proc_close($p) !== 0) throw new RuntimeException('Verification failed');
} finally {
    // Delete only the unique test directory created above.
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($root);
}
