<?php
define('QM_PUBLIC_READ', in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET','HEAD'], true));
foreach(['page','q','slug','act','route','date'] as $field){
    if(isset($_GET[$field])&&!is_string($_GET[$field])){
        http_response_code(400);exit('请求参数格式错误');
    }
}
require_once 'includes/functions.php';
qm_session_start();
if (QM_PUBLIC_READ && session_status() === PHP_SESSION_ACTIVE) {
    csrf_token();
    $flash = $_SESSION['flash_msg'] ?? null;
    if (in_array($_GET['page'] ?? '', ['post','guestbook'], true)) unset($_SESSION['flash_msg']);
    session_write_close();
    if (isset($flash)) $_SESSION['flash_msg'] = $flash;
}

// 未安装时自动跳转
if (!file_exists(DATA_DIR . '/config.php') && basename($_SERVER['PHP_SELF']) !== 'install.php') {
    header('Location: install.php');
    exit;
}

$page = $_GET['page'] ?? 'home';
require_once __DIR__.'/includes/folio.php';
qm_boot_theme();

// ===== 免刷新 AJAX 接口（新评论 / 新文章，返回 JSON）=====
if ($page === 'ajax') {
    header('Content-Type: application/json; charset=utf-8');
    $act = $_GET['act'] ?? '';
    $out = ['ok' => false];
    if ($act === 'comments') {
        $cid = (int)($_GET['id'] ?? 0);
        $cpost = load_post($cid);
        if ($cpost && ($cpost['status'] ?? 0) == 1) {
            $ct = build_comment_tree($cid);
            $n = count($ct['by_id'] ?? []);
            $inner = '<h3>评论 (' . $n . ')</h3>' . "\n";
            $inner .= $n > 0 ? qm_render_comment_items($ct, $n) : '<p class="comment-empty">还没有评论，来抢沙发吧~</p>' . "\n";
            $out = ['ok' => true, 'count' => $n, 'html' => $inner];
        }
    } elseif ($act === 'messages') {
        // 留言板免刷新
        $msgs = load_messages(1);
        $n = count($msgs);
        $inner = '<h3>全部留言 (' . $n . ')</h3>' . "\n";
        $inner .= $n > 0 ? qm_render_message_items($msgs) : '<p class="comment-empty">还没有留言，来写第一条吧~</p>' . "\n";
        $out = ['ok' => true, 'count' => $n, 'html' => $inner];
    } elseif ($act === 'posts') {
        $route = (($_GET['route'] ?? 'home') === 'archive') ? 'archive' : 'home';
        if ($route === 'archive') {
            $r = qm_render_archive_groups_html();
        } else {
            $num = max(1, (int)($_GET['num'] ?? 1));
            $r = qm_render_posts_list_page($route, $num);
        }
        $out = ['ok' => true, 'total' => $r['total'], 'html' => $r['html']];
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset(F_TYPES[$page])) { f_route($page); exit; }
switch ($page) {
    case 'home':
    case 'archive':
        // 首页/文章列表
        $perPage = (int)get_setting('posts_per_page', 10);
        $p = (int)($_GET['page_num'] ?? 1);
        if ($page === 'home') {
            $window = qm_post_window($p, $perPage);
            [$posts, $pg, $total] = $window;
        }
        $pageTitle = $page === 'archive' ? '文章归档' : '首页';
        include 'includes/header.php';
        
        ob_start();
        echo '<div class="post-list" id="qmPostList" data-page="' . e($page) . '" data-num="' . $p . '">';
        echo '<div id="qmPostListInner">';
        if ($page === 'archive') {
            // 归档：按日期分组（x月x日 + 年份），纯时间新→旧，忽略置顶
            echo '<h2>文章归档</h2>';
            echo qm_view('archive',qm_render_archive_groups_html()['html'],['items'=>qm_load_posts_chronological()]);
        } else {
            echo qm_view('post-list',qm_render_posts_list_page($page, $p, $perPage, $window)['html'],['items'=>$posts,'pagination'=>$pg]);
        }
        echo '</div>';
        echo '</div>';
        
        $articles=ob_get_clean();
        $homeSettings=folio();
        if($page==='home' && $p===1 && $homeSettings['layout']) f_home($homeSettings,$articles);
        else echo $articles;
        include 'includes/footer.php';
        break;

    case 'post':
        // 文章详情
        $id = (int)($_GET['id'] ?? 0);
        $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            ? qm_count_post_view($id) : load_post($id);
        if (!$post || ($post['status'] ?? 0) != 1) {
            http_response_code(404);
            $pageTitle = '文章不存在';
            include 'includes/header.php';
            echo '<div class="post-content"><h1>文章不存在</h1><p>你要找的文章可能已被删除或尚未发布。</p><p><a href="index.php">返回首页</a></p></div>';
            include 'includes/footer.php';
            exit;
        }

        $tags = get_post_tags($id);
        $cats = load_categories();
        $catMap = array_column($cats, 'name', 'id');
        $pageTitle = $post['title'];
        
        // 处理评论提交
        $msg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && get_setting('allow_comments', '1') == '1') {
            $name = trim($_POST['author_name'] ?? '');
            $email = trim($_POST['author_email'] ?? '');
            $url = trim($_POST['author_url'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $parentId = (int)($_POST['parent_id'] ?? 0);
            $parentValid = $parentId === 0;
            foreach (load_comments($id) as $parent) {
                if ((int)$parent['id'] === $parentId && (int)$parent['status'] === 1) $parentValid = true;
            }
            
            if ($name === '' || $email === '' || $content === '') {
                $msg = '请填写昵称、邮箱和评论内容。';
            } elseif (!$parentValid) {
                $msg = '回复的评论不存在或尚未审核。';
            } elseif (strlen($content) > 20000 || strlen($name) > 200 || strlen($url) > 2048) {
                $msg = '评论内容或个人资料过长。';
            } elseif ($url !== '' && !preg_match('#^https?://#i', $url)) {
                $msg = '个人主页必须使用 http:// 或 https://。';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $msg = '邮箱格式不正确。';
            } else {
                if (!verify_csrf($_POST['csrf_token'] ?? '')) {
                    $msg = '安全验证失败，请刷新页面重试。';
                } else {
                    $status = get_setting('comment_moderation', '0') == '1' ? 0 : 1;
                    $newComment = [
                        'post_id' => $id,
                        'parent_id' => $parentId > 0 ? $parentId : 0,
                        'author_name' => $name,
                        'author_email' => $email,
                        'author_url' => $url,
                        'content' => $content,
                        'status' => $status,
                    ];
                    // 插件扩展点：写入前的评论数据（归属地插件在此补 IP/地区、反垃圾插件可校验拦截）
                    $newComment = apply_filters('qm_comment_data', $newComment, $post);
                    if ($newComment === false) {
                        // 插件可通过 $GLOBALS['qm_comment_error'] 提供具体拒绝原因
                        $rejectMsg = isset($GLOBALS['qm_comment_error'])
                            ? (string)$GLOBALS['qm_comment_error']
                            : '评论未通过校验，请检查后重试。';
                        $_SESSION['flash_msg'] = $rejectMsg;
                        header('Location: index.php?page=post&id=' . $id);
                        exit;
                    }
                    if (add_comment($newComment) === false) {
                        // 写入失败（通常是 data 目录/文件无写权限）：不假装成功，也不发邮件
                        $_SESSION['flash_msg'] = '评论保存失败：data 目录无写入权限，请联系管理员检查文件权限。';
                        header('Location: index.php?page=post&id=' . $id);
                        exit;
                    }
                    // 重算已审核评论数，保证前后台计数一致
                    $post = load_post($id);
                    recount_comment_count($id);
                    // 数据已落盘，不让 SMTP 等待阻塞其他请求。
                    qm_storage_lock(LOCK_UN);
                    // 管理员邮件通知（后台开启时）
                    qm_notify_new_comment($newComment, $post);
                    // @提及提醒：给评论中 @ 到的历史评论者发邮件
                    qm_notify_mentions($newComment, $post);
                    // 回复提醒：点“回复”时给被回复的评论者发邮件
                    qm_notify_reply($newComment, $post);
                    // 用 cookie 记住访客昵称/邮箱/主页，方便下次留言
                    $guestProfile = base64_encode(json_encode(['n' => $name, 'e' => $email, 'u' => $url], JSON_UNESCAPED_UNICODE));
                    @setcookie('qm_guest', $guestProfile, time() + 31536000, '/', '', false, true);
                    $_SESSION['flash_msg'] = $status ? '评论提交成功！' : '评论已提交，等待审核。';
                    header('Location: index.php?page=post&id=' . $id);
                    exit;
                }
            }
        }
        
        if (isset($_SESSION['flash_msg'])) {
            $msg = $_SESSION['flash_msg'];
            unset($_SESSION['flash_msg']);
        }
        
        // 获取已审核评论（按 parent_id 组装成回复树）
        $commentTree = build_comment_tree($id);
        $comments = $commentTree['by_id'];
        $totalComments = count($comments);
        
        include 'includes/header.php';
        ?>
        <div class="post-content">
            <?php f_chapter_nav($id);do_action("qm_before_article",$post);ob_start(); ?>
            <h1><?php echo e($post['title']); ?></h1>
            <div class="post-meta">
                作者：<?php echo e(qm_author_display_name($post)); ?> | 
                发表于 <?php echo format_date($post['created_at']); ?> | 
                分类：<a href="index.php?page=category&id=<?php echo $post['category_id']; ?>"><?php echo e($catMap[$post['category_id']] ?? '未分类'); ?></a> | 
                阅读：<?php echo $post['view_count']; ?> | 
                评论：<?php echo $post['comment_count']; ?>
            </div>
            <div class="content">
                <?php echo apply_filters('qm_post_content', $post['content'], $post); ?>
            </div>
            <?php if ($tags): ?>
            <div class="tag-list">
                <strong>标签：</strong>
                <?php foreach ($tags as $i => $tag): ?>
                    <a href="index.php?page=tag&slug=<?php echo urlencode($tag['slug']); ?>"><?php echo e($tag['name']); ?></a><?php if ($i < count($tags) - 1) echo ', '; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php echo qm_view('article',ob_get_clean(),['post'=>$post,'tags'=>$tags]);
            do_action('qm_after_article',$post);
            echo render_post_footer($post); ?>
        </div>
        
        <div class="comment-list">
            <div id="qmCommentArea" data-post="<?php echo $id; ?>" data-count="<?php echo $totalComments; ?>">
            <h3>评论 (<?php echo $totalComments; ?>)</h3>
            <?php if ($msg): ?>
                <div class="msg <?php echo (strpos($msg, '成功') !== false || strpos($msg, '审核') !== false) ? 'success' : 'error'; ?>">
                    <?php echo e($msg); ?>
                </div>
            <?php endif; ?>
            <?php echo $totalComments > 0 ? qm_render_comment_items($commentTree, $totalComments) : '<p class="comment-empty">还没有评论，来抢沙发吧~</p>'; ?>
            </div>

            <?php if (get_setting('allow_comments', '1') == '1'): ?>
            <?php
            // 从 cookie 读取上次填写的访客信息
            $qmGuest = ['n' => '', 'e' => '', 'u' => ''];
            if (!empty($_COOKIE['qm_guest'])) {
                $g = json_decode(base64_decode((string)$_COOKIE['qm_guest']), true);
                if (is_array($g)) $qmGuest = $g + $qmGuest;
            }
            // B站风格随机俏皮话（评论框占位提示，每次聚焦随机换一句）
            $qmCommentTips = qm_comment_tips();
            $qmCommentTip = qm_random_comment_tip();
            ?>
            <div class="comment-form" id="commentFormBox">
                <h4 id="commentFormTitle">发表评论</h4>
                <form method="post" action="" id="commentForm">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="parent_id" id="commentParentId" value="0">
                    <label>昵称 *</label>
                    <input type="text" name="author_name" value="<?php echo e($qmGuest['n']); ?>" required>
                    <label>邮箱 *（必填，仅用于接收回复/提及通知，不会公开展示）</label>
                    <input type="email" name="author_email" value="<?php echo e($qmGuest['e']); ?>" required>
                    <label>个人主页</label>
                    <input type="text" name="author_url" value="<?php echo e($qmGuest['u']); ?>" placeholder="http://">
                    <label>内容 *</label>
                    <?php echo qm_emotion_picker_html(); ?>
                    <textarea name="content" id="commentContent" required placeholder="<?php echo e($qmCommentTip); ?>"></textarea>
                    <input type="submit" value="提交评论">
                    <button type="button" id="commentCancelReply" style="display:none;">取消回复</button>
                </form>
            </div>
            <?php else: ?>
                <p>评论已关闭。</p>
            <?php endif; ?>
        </div>

        <script>
        (function () {
            var form = document.getElementById('commentForm');
            if (!form) return;
            var parentId = document.getElementById('commentParentId');
            var title = document.getElementById('commentFormTitle');
            var cancelBtn = document.getElementById('commentCancelReply');
            var contentInput = document.getElementById('commentContent');
            var replyToName = '';

            // 回复按钮：事件委托（AJAX 刷新出新评论后依然可用）
            document.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('.reply-btn') : null;
                if (!btn || !document.body.contains(btn)) return;
                parentId.value = btn.getAttribute('data-id');
                replyToName = btn.getAttribute('data-name') || '';
                title.textContent = '回复 @' + replyToName;
                cancelBtn.style.display = 'inline-block';
                document.getElementById('commentFormBox').scrollIntoView({ behavior: 'smooth', block: 'center' });
                contentInput.focus();
            });
            cancelBtn.addEventListener('click', function () {
                parentId.value = '0';
                replyToName = '';
                title.textContent = '发表评论';
                cancelBtn.style.display = 'none';
            });
            // B站风格：每次聚焦评论框，占位提示随机换一句（后缀固定提示 md）
            var qmCommentTips = <?php echo isset($qmCommentTips) ? json_encode(array_map(function ($t) { return $t . '（支持md格式哦）'; }, $qmCommentTips), JSON_UNESCAPED_UNICODE) : '[]'; ?>;
            if (qmCommentTips.length && contentInput) {
                contentInput.addEventListener('focus', function () {
                    var cur = contentInput.placeholder || '';
                    var next = qmCommentTips[Math.floor(Math.random() * qmCommentTips.length)];
                    if (cur === next && qmCommentTips.length > 1) {
                        next = qmCommentTips[(qmCommentTips.indexOf(next) + 1) % qmCommentTips.length];
                    }
                    contentInput.placeholder = next;
                });
            }
            // 表情包：可折叠，点击按钮展开/收起面板
            var emotionToggle = document.getElementById('emotionToggle');
            var emotionPanel = document.getElementById('emotionPanel');
            if (emotionToggle && emotionPanel) {
                emotionToggle.addEventListener('click', function () {
                    var hidden = emotionPanel.style.display === 'none';
                    emotionPanel.style.display = hidden ? '' : 'none';
                    if (hidden) qmLoadStickers(emotionPanel);
                    emotionToggle.setAttribute('aria-expanded', hidden ? 'true' : 'false');
                });
                // 表情包：text 直接插入；sticker 插入 :code:（展示时替换为图片）
                emotionPanel.addEventListener('click', function (e) {
                    var btn = e.target.closest ? e.target.closest('button.em') : null;
                    if (!btn) return;
                    var ins = btn.getAttribute('data-kind') === 'sticker'
                        ? ':' + btn.getAttribute('data-code') + ':'
                        : btn.getAttribute('data-val');
                    if (ins == null) return;
                    var s = contentInput.selectionStart, end = contentInput.selectionEnd;
                    var v = contentInput.value;
                    contentInput.value = v.slice(0, s) + ins + v.slice(end);
                    contentInput.focus();
                    contentInput.setSelectionRange(s + ins.length, s + ins.length);
                });
                // 表情包：顶部分类名 tab 切换，下方只显示当前组的表情
                var emotionTabs = emotionPanel.querySelectorAll('.emotion-tab');
                var emotionPages = emotionPanel.querySelectorAll('.emotion-page');
                if (emotionTabs.length > 1) {
                    emotionTabs.forEach(function (tab) {
                        tab.addEventListener('click', function () {
                            var g = tab.getAttribute('data-group');
                            emotionTabs.forEach(function (t) {
                                var on = t.getAttribute('data-group') === g;
                                t.style.borderColor = on ? '#3a3a3a' : '#d8d8d8';
                                t.style.background = on ? '#3a3a3a' : '#fff';
                                t.style.color = on ? '#fff' : '#777';
                                t.setAttribute('aria-selected', on ? 'true' : 'false');
                            });
                            emotionPages.forEach(function (p) {
                                p.style.display = p.getAttribute('data-group') === g ? 'flex' : 'none';
                                if (p.style.display === 'flex') qmLoadStickers(p);
                            });
                        });
                    });
                }
            }
        })();
        // 回复折叠/展开（楼层默认收起；一次展开 10 层，收起重置子孙）
        (function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest ? e.target.closest('.qm-replies-toggle') : null;
                if (!btn) return;
                var div = document.getElementById(btn.getAttribute('data-target'));
                if (!div) return;
                var openLevels = function (box, levels) {
                    box.style.display = '';
                    if (levels <= 1) return;
                    box.querySelectorAll(':scope > .comment-item > .qm-replies-toggle').forEach(function (b) {
                        var d = document.getElementById(b.getAttribute('data-target'));
                        if (!d) return;
                        b.setAttribute('aria-expanded', 'true');
                        b.textContent = '收起回复';
                        openLevels(d, levels - 1);
                    });
                };
                var closeAll = function (box) {
                    box.style.display = 'none';
                    box.querySelectorAll('.comment-children').forEach(function (d) { d.style.display = 'none'; });
                    box.querySelectorAll('.qm-replies-toggle').forEach(function (b) {
                        b.setAttribute('aria-expanded', 'false');
                        b.textContent = '展开回复（' + (b.getAttribute('data-count') || '') + ' 条）';
                    });
                };
                var isOpen = div.style.display !== 'none';
                if (isOpen) { closeAll(div); } else { openLevels(div, 10); }
                btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                btn.textContent = isOpen
                    ? '展开回复（' + (btn.getAttribute('data-count') || '') + ' 条）'
                    : '收起回复';
            });
        })();
        </script>
        <?php
        include 'includes/footer.php';
        break;

    case 'guestbook':
        // ===== 留言板（独立数据，复用评论的校验/表情/Markdown/插件钩子）=====
        $gbMsg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $gName = trim($_POST['author_name'] ?? '');
            $gEmail = trim($_POST['author_email'] ?? '');
            $gUrl = trim($_POST['author_url'] ?? '');
            $gContent = trim($_POST['content'] ?? '');
            $gParent = (int)($_POST['parent_id'] ?? 0);

            // 回复对象必须存在且已通过审核
            $gParentValid = ($gParent === 0);
            if (!$gParentValid) {
                foreach (load_messages(1) as $pm) {
                    if ((int)$pm['id'] === $gParent) { $gParentValid = true; break; }
                }
            }

            if ($gName === '' || $gEmail === '' || $gContent === '') {
                $gbMsg = '请填写昵称、邮箱和留言内容。';
            } elseif (!$gParentValid) {
                $gbMsg = '要回复的留言不存在或尚未通过审核。';
            } elseif (strlen($gContent) > 20000 || strlen($gName) > 200 || strlen($gUrl) > 2048) {
                $gbMsg = '留言内容或个人资料过长。';
            } elseif ($gUrl !== '' && !preg_match('#^https?://#i', $gUrl)) {
                $gbMsg = '个人主页必须使用 http:// 或 https://。';
            } elseif (!filter_var($gEmail, FILTER_VALIDATE_EMAIL)) {
                $gbMsg = '邮箱格式不正确。';
            } elseif (!verify_csrf($_POST['csrf_token'] ?? '')) {
                $gbMsg = '安全验证失败，请刷新页面重试。';
            } else {
                $gStatus = get_setting('comment_moderation', '0') == '1' ? 0 : 1;
                $newMessage = [
                    'parent_id' => $gParent > 0 ? $gParent : 0,
                    'author_name' => $gName,
                    'author_email' => $gEmail,
                    'author_url' => $gUrl,
                    'content' => $gContent,
                    'status' => $gStatus,
                ];
                // 插件扩展点：归属地/设备信息补字段，反垃圾可拦截（与评论同一套钩子）
                $newMessage = apply_filters('qm_comment_data', $newMessage, ['id' => 0, 'title' => '留言板']);
                if ($newMessage === false) {
                    $reject = $GLOBALS['qm_comment_error'] ?? '留言未通过校验，请检查后重试。';
                    $_SESSION['flash_msg'] = $reject;
                    header('Location: index.php?page=guestbook');
                    exit;
                }
                if (add_message($newMessage) === false) {
                    $_SESSION['flash_msg'] = '留言保存失败：data 目录无写入权限，请联系管理员检查文件权限。';
                    header('Location: index.php?page=guestbook');
                    exit;
                }
                qm_storage_lock(LOCK_UN);
                qm_notify_new_message($newMessage);
                // 回复提醒：点“回复”时给被回复的留言者发邮件（待审核时函数内拦截，审核通过后补发）
                qm_notify_message_reply($newMessage);
                $guestProfile = base64_encode(json_encode(['n' => $gName, 'e' => $gEmail, 'u' => $gUrl], JSON_UNESCAPED_UNICODE));
                @setcookie('qm_guest', $guestProfile, time() + 31536000, '/', '', false, true);
                $_SESSION['flash_msg'] = $gStatus ? '留言发布成功！' : '留言已提交，等待审核。';
                header('Location: index.php?page=guestbook');
                exit;
            }
        }
        if (isset($_SESSION['flash_msg'])) {
            $gbMsg = (string)$_SESSION['flash_msg'];
            unset($_SESSION['flash_msg']);
        }

        $pageTitle = '留言板';
        $messages = load_messages(1);
        include 'includes/header.php';
        ?>
        <div class="post-content">
            <h1>留言板</h1>
            <div class="content" style="font-size:14px;color:#666;">
                这里是留言板：想说什么都可以，支持 Markdown、表情包与图片。共 <?php echo count($messages); ?> 条留言。
            </div>
        </div>

        <div class="comment-list">
            <div id="qmGuestbookArea" data-count="<?php echo count($messages); ?>">
            <h3>全部留言 (<?php echo count($messages); ?>)</h3>
            <?php if ($gbMsg): ?>
                <div class="msg <?php echo (strpos($gbMsg, '成功') !== false || strpos($gbMsg, '审核') !== false) ? 'success' : 'error'; ?>">
                    <?php echo e($gbMsg); ?>
                </div>
            <?php endif; ?>
            <?php echo $messages ? qm_render_message_items($messages) : '<p class="comment-empty">还没有留言，来写第一条吧~</p>'; ?>
            </div>
            <?php echo qm_guestbook_form_html(); ?>
        </div>

        <script>
        (function () {
            var form = document.getElementById('commentForm');
            if (!form) return;
            var contentInput = document.getElementById('commentContent');
            var parentId = document.getElementById('commentParentId');
            var title = document.getElementById('commentFormTitle');
            var cancelBtn = document.getElementById('commentCancelReply');
            var replyToName = '';

            // 回复某条留言：写入 parent_id 并滚动到表单
            document.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('.reply-btn') : null;
                if (!btn) return;
                parentId.value = btn.getAttribute('data-id');
                replyToName = btn.getAttribute('data-name') || '';
                title.textContent = '回复 @' + replyToName;
                cancelBtn.style.display = 'inline-block';
                document.getElementById('commentFormBox').scrollIntoView({ behavior: 'smooth', block: 'center' });
                contentInput.focus();
            });
            cancelBtn.addEventListener('click', function () {
                parentId.value = '0';
                replyToName = '';
                title.textContent = '写留言';
                cancelBtn.style.display = 'none';
            });

            // 展开/收起某条留言的回复（一次展开 10 层，收起重置子孙）
            document.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('.qm-replies-toggle') : null;
                if (!btn) return;
                var box = document.getElementById(btn.getAttribute('data-target'));
                if (!box) return;
                var openLevels = function (box, levels) {
                    box.style.display = '';
                    if (levels <= 1) return;
                    box.querySelectorAll(':scope > .comment-item > .qm-replies-toggle').forEach(function (b) {
                        var d = document.getElementById(b.getAttribute('data-target'));
                        if (!d) return;
                        b.setAttribute('aria-expanded', 'true');
                        b.textContent = '收起回复';
                        openLevels(d, levels - 1);
                    });
                };
                var closeAll = function (box) {
                    box.style.display = 'none';
                    box.querySelectorAll('.comment-children').forEach(function (d) { d.style.display = 'none'; });
                    box.querySelectorAll('.qm-replies-toggle').forEach(function (b) {
                        b.setAttribute('aria-expanded', 'false');
                        b.textContent = '展开回复（' + (b.getAttribute('data-count') || '') + ' 条）';
                    });
                };
                var isOpen = box.style.display !== 'none';
                if (isOpen) { closeAll(box); } else { openLevels(box, 10); }
                btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                var n = btn.getAttribute('data-count') || '';
                btn.textContent = isOpen ? ('展开回复（' + n + ' 条）') : '收起回复';
            });

            var tips = <?php echo json_encode(array_map(function ($t) { return $t . '（支持md格式哦）'; }, qm_comment_tips()), JSON_UNESCAPED_UNICODE); ?>;
            if (contentInput && tips.length) {
                contentInput.addEventListener('focus', function () {
                    var cur = contentInput.placeholder || '';
                    var next = tips[Math.floor(Math.random() * tips.length)];
                    if (cur === next && tips.length > 1) next = tips[(tips.indexOf(next) + 1) % tips.length];
                    contentInput.placeholder = next;
                });
            }
            var toggle = document.getElementById('emotionToggle');
            var panel = document.getElementById('emotionPanel');
            if (toggle && panel) {
                toggle.addEventListener('click', function () {
                    var hidden = panel.style.display === 'none';
                    panel.style.display = hidden ? '' : 'none';
                    if (hidden) qmLoadStickers(panel);
                    toggle.setAttribute('aria-expanded', hidden ? 'true' : 'false');
                });
                panel.addEventListener('click', function (e) {
                    var btn = e.target.closest ? e.target.closest('button.em') : null;
                    if (!btn) return;
                    var ins = btn.getAttribute('data-kind') === 'sticker'
                        ? ':' + btn.getAttribute('data-code') + ':'
                        : btn.getAttribute('data-val');
                    if (ins == null) return;
                    var s = contentInput.selectionStart, end = contentInput.selectionEnd;
                    var v = contentInput.value;
                    contentInput.value = v.slice(0, s) + ins + v.slice(end);
                    contentInput.focus();
                    contentInput.setSelectionRange(s + ins.length, s + ins.length);
                });
                var tabs = panel.querySelectorAll('.emotion-tab');
                var pages = panel.querySelectorAll('.emotion-page');
                if (tabs.length > 1) {
                    tabs.forEach(function (tab) {
                        tab.addEventListener('click', function () {
                            var g = tab.getAttribute('data-group');
                            tabs.forEach(function (t) {
                                var on = t.getAttribute('data-group') === g;
                                t.style.borderColor = on ? '#3a3a3a' : '#d8d8d8';
                                t.style.background = on ? '#3a3a3a' : '#fff';
                                t.style.color = on ? '#fff' : '#777';
                                t.setAttribute('aria-selected', on ? 'true' : 'false');
                            });
                            pages.forEach(function (p) {
                                p.style.display = p.getAttribute('data-group') === g ? 'flex' : 'none';
                                if (p.style.display === 'flex') qmLoadStickers(p);
                            });
                        });
                    });
                }
            }
        })();
        </script>
        <?php
        include 'includes/footer.php';
        break;

    case 'category':
        // 分类文章
        $id = (int)($_GET['id'] ?? 0);
        $cats = load_categories();
        $cat = null;
        foreach ($cats as $c) {
            if ($c['id'] == $id) { $cat = $c; break; }
        }
        if (!$cat) {
            http_response_code(404);
            $pageTitle = '分类不存在';
            include 'includes/header.php';
            echo '<h2>分类不存在</h2><p>该分类可能已被删除。</p><p><a href="index.php">返回首页</a></p>';
            include 'includes/footer.php';
            exit;
        }
        
        $perPage = (int)get_setting('posts_per_page', 10);
        $p = (int)($_GET['page_num'] ?? 1);
        [$posts,$pg,$total] = qm_post_window($p,$perPage,['category_id'=>$id]);

        $pageTitle = '分类：' . $cat['name'];
        include 'includes/header.php';
        
        echo '<h2>分类：' . e($cat['name']) . '</h2>';
        echo '<p>' . e($cat['description']) . '</p>';
        echo '<div class="post-list">';
        foreach ($posts as $post):
        ?>
            <div class="post-item">
                <h2><a href="index.php?page=post&id=<?php echo $post['id']; ?>"><?php echo e($post['title']); ?><?php if (!empty($post['sticky'])): ?><span style="color:#e53935;font-weight:700;font-size:14px;margin-left:6px;">[置顶]</span><?php endif; ?></a></h2>
                <div class="post-meta">
                    发表于 <?php echo format_date($post['created_at']); ?> | 评论：<?php echo $post['comment_count']; ?> | 阅读：<?php echo $post['view_count']; ?>
                </div>
                <div class="post-summary">
                    <?php echo $post['summary'] ?: make_summary($post['content'], 200); ?>
                </div>
            </div>
        <?php endforeach; 
        echo pagination_html($pg, 'index.php?page=category&id=' . $id);
        echo '</div>';
        
        include 'includes/footer.php';
        break;

    case 'tag':
        // 标签文章
        $slug = $_GET['slug'] ?? '';
        $tag = find_tag($slug);
        if (!$tag) {
            http_response_code(404);
            $pageTitle = '标签不存在';
            include 'includes/header.php';
            echo '<h2>标签不存在</h2><p>没有找到这个标签下的文章。</p><p><a href="index.php">返回首页</a></p>';
            include 'includes/footer.php';
            exit;
        }
        
        $perPage = (int)get_setting('posts_per_page', 10);
        $p = (int)($_GET['page_num'] ?? 1);
        [$posts,$pg,$total] = qm_post_window($p,$perPage,[],static function ($row) use ($slug) {
            foreach ($row['tags']??[] as $tagName) if (slugify($tagName)===$slug) return true;
            return false;
        });

        $pageTitle = '标签：' . $tag['name'];
        include 'includes/header.php';
        
        echo '<h2>标签：' . e($tag['name']) . '</h2>';
        echo '<div class="post-list">';
        foreach ($posts as $post):
        ?>
            <div class="post-item">
                <h2><a href="index.php?page=post&id=<?php echo $post['id']; ?>"><?php echo e($post['title']); ?><?php if (!empty($post['sticky'])): ?><span style="color:#e53935;font-weight:700;font-size:14px;margin-left:6px;">[置顶]</span><?php endif; ?></a></h2>
                <div class="post-meta">
                    发表于 <?php echo format_date($post['created_at']); ?> | 评论：<?php echo $post['comment_count']; ?> | 阅读：<?php echo $post['view_count']; ?>
                </div>
                <div class="post-summary">
                    <?php echo $post['summary'] ?: make_summary($post['content'], 200); ?>
                </div>
            </div>
        <?php endforeach; 
        echo pagination_html($pg, 'index.php?page=tag&slug=' . urlencode($slug));
        echo '</div>';
        
        include 'includes/footer.php';
        break;

    case 'links':
        // 友情链接页（按分类分组，支持图标；排序受“站点设置→友链排序”控制）
        $pageTitle = '友情链接';
        $links = get_links_ordered();
        include 'includes/header.php';
        echo '<div class="links-page">';
        echo '<h2>友情链接</h2>';
        if (empty($links)) {
            echo '<p>暂无友情链接，欢迎联系站长交换友链。</p>';
        } else {
            echo '<p class="links-count">共收录 ' . count($links) . ' 个站点：</p>';
            // 分组：category（空归为“其它”）
            $groups = [];
            foreach ($links as $fl) {
                $cat = trim((string)($fl['category'] ?? ''));
                if ($cat === '') $cat = '其它';
                $groups[$cat][] = $fl;
            }
            foreach ($groups as $catName => $catLinks):
                echo '<h3 class="links-group-title" style="margin:18px 0 8px;font-size:16px;">' . e($catName) . '（' . count($catLinks) . '）</h3>';
                echo '<div class="friend-links">';
                foreach ($catLinks as $fl): ?>
                <div class="friend-link">
                    <?php if (!empty($fl['icon'])): ?>
                        <img class="friend-link-icon" src="<?php echo e($fl['icon']); ?>" alt="" loading="lazy"
                            style="width:28px;height:28px;border-radius:6px;vertical-align:-6px;margin-right:6px;" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <a class="friend-link-name" href="<?php echo e($fl['url']); ?>" target="_blank" rel="noopener nofollow"><?php echo e($fl['name']); ?></a>
                    <?php if (!empty($fl['description'])): ?>
                        <p class="friend-link-desc"><?php echo e($fl['description']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach;
                echo '</div>';
            endforeach;
        }
        echo '</div>';
        include 'includes/footer.php';
        break;

    case 'date':
        // 按日归档页（热力图格子点击进入）
        $rawDate = (string)($_GET['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            $rawDate = '';
        }
        $dStart = $rawDate !== '' ? strtotime($rawDate) : false;
        if ($dStart === false) {
            http_response_code(404);
            $pageTitle = '归档不存在';
            include 'includes/header.php';
            echo '<h2>归档不存在</h2><p>日期格式不正确。</p><p><a href="index.php?page=archive">返回文章归档</a></p>';
            include 'includes/footer.php';
            break;
        }
        $dEnd = $dStart + 86400;

        $p=(int)($_GET['page_num']??1);
        [$datePosts,$pg,$total] = qm_post_window($p,0,[],static function ($row) use ($dStart,$dEnd) {
            $ts=(int)($row['created_at']??0);
            return $ts >= $dStart && $ts < $dEnd;
        });

        $pageTitle = '归档：' . $rawDate;
        include 'includes/header.php';
        ?>
        <h2>归档：<?php echo e($rawDate); ?>（共 <?php echo $total; ?> 篇）</h2>
        <p class="date-nav" style="font-size:13px;">
            <a href="index.php?page=date&date=<?php echo date('Y-m-d', $dStart - 86400); ?>">‹ 前一天</a>
            <?php if ($dStart < time()): ?>
            | <a href="index.php?page=date&date=<?php echo date('Y-m-d', $dEnd); ?>">后一天 ›</a>
            <?php endif; ?>
            | <a href="index.php?page=archive">全部归档</a>
        </p>
        <div class="post-list">
        <?php if ($total === 0): ?>
            <p>这一天没有发布文章。</p>
        <?php endif; ?>
        <?php foreach ($datePosts as $post): ?>
            <div class="post-item">
                <h2><a href="index.php?page=post&id=<?php echo $post['id']; ?>"><?php echo e($post['title']); ?><?php if (!empty($post['sticky'])): ?><span style="color:#e53935;font-weight:700;font-size:14px;margin-left:6px;">[置顶]</span><?php endif; ?></a></h2>
                <div class="post-meta">发表于 <?php echo format_date($post['created_at']); ?></div>
                <div class="post-summary"><?php echo $post['summary'] ?: make_summary($post['content'], 200); ?></div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php
        echo pagination_html($pg, 'index.php?page=date&date=' . $rawDate);
        include 'includes/footer.php';
        break;

    case 'about':
        $about = load_about();
        $pageTitle = $about['title'] ?? '关于';
        include 'includes/header.php';
        echo '<div class="about-page">';
        echo '<h2>' . e($about['title'] ?? '关于') . '</h2>';
        echo $about['content'] ?? '';
        echo '</div>';
        include 'includes/footer.php';
        break;

    case 'search':
        $keyword = trim($_GET['q'] ?? '');
        $pageTitle = '搜索：' . $keyword;
        include 'includes/header.php';

        echo '<h2>搜索：' . e($keyword) . '</h2>';

        if (empty($keyword)) {
            echo '<p>请输入搜索关键词。</p>';
        } else {
            $p=max(1,(int)($_GET['page_num']??1));
            if (qm_has_full_filters()) {
                $results=search_posts($keyword);
                $total=count($results);
                $pg=paginate($total,$p,max(1,(int)get_setting('posts_per_page',10)));
                $results=array_slice($results,$pg['offset'],$pg['perPage']);
            } else {
                $matchIds=qm_search_ids($keyword);
                [$results,$pg,$total]=qm_post_window($p,0,[],fn($r)=>isset($matchIds[$r['id']]));
            }

            if ($total == 0) {
                echo '<p>没有找到相关文章。</p>';
            } else {
                echo '<p>找到 ' . $total . ' 篇相关文章：</p>';
                echo '<div class="post-list">';
                foreach ($results as $post):
                    $cats = load_categories();
                    $catMap = array_column($cats, 'name', 'id');
                ?>
                    <div class="post-item">
                        <h2><a href="index.php?page=post&id=<?php echo $post['id']; ?>"><?php echo e($post['title']); ?><?php if (!empty($post['sticky'])): ?><span style="color:#e53935;font-weight:700;font-size:14px;margin-left:6px;">[置顶]</span><?php endif; ?></a></h2>
                        <div class="post-meta">
                            发表于 <?php echo format_date($post['created_at']); ?> | 
                            分类：<a href="index.php?page=category&id=<?php echo $post['category_id']; ?>"><?php echo e($catMap[$post['category_id']] ?? '未分类'); ?></a> | 
                            评论：<?php echo $post['comment_count']; ?> | 
                            阅读：<?php echo $post['view_count']; ?>
                        </div>
                        <div class="post-summary">
                            <?php echo $post['summary'] ?: make_summary($post['content'], 200); ?>
                        </div>
                    </div>
                <?php endforeach;
                echo pagination_html($pg,'index.php?page=search&q='.rawurlencode($keyword));
                echo '</div>';
            }
        }

        include 'includes/footer.php';
        break;

    default:
        header('Location: index.php');
        exit;
}
