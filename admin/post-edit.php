<?php
require_once __DIR__ . '/_guard.php';
$adminPageTitle = isset($_GET['id']) ? '编辑文章' : '写文章';

$id = (int)($_GET['id'] ?? 0);
if ($id<0) {http_response_code(400);exit('文章编号无效');}
$post = ['title' => '', 'slug' => '', 'content' => '', 'md_source' => '', 'format' => 'md', 'summary' => '', 'category_id' => '', 'status' => 1, 'tags' => []];
$msg = isset($_GET['created']) ? '文章已发布。' : '';
$err = '';

if ($id) {
    $dbPost = load_post($id);
    if ($dbPost) $post = $dbPost;
}

require __DIR__.'/folio-drafts.php';
// 当前编辑格式：md（Markdown）| html（富文本/源码，二者均为 HTML）
$isMd = ($post['format'] ?? '') === 'md';
if (($post['format'] ?? '') === '' && ($post['md_source'] ?? '') !== '') $isMd = true;
if (!$id && ($post['format'] ?? '') === '') $isMd = true; // 新文章默认 Markdown

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $err = '安全验证失败，请刷新页面重试。';
    } else {
        $title = trim($_POST['title'] ?? '');
        $format = ($_POST['editor_format'] ?? 'md') === 'html' ? 'html' : 'md';
        $raw = (string)($_POST['content'] ?? '');       // md 源 或 html
        $rawMd = trim($_POST['md_source'] ?? '');
        if ($format !== 'md') $rawMd = '';

        if ($title === '') {
            $err = '请输入标题。';
        } elseif ($raw === '' && $rawMd === '') {
            $err = '请输入内容。';
        } else {
            if ($format === 'md') {
                $mdSource = $rawMd !== '' ? $rawMd : $raw;
                $htmlContent = md_to_html($mdSource);
            } else {
                $mdSource = '';
                $htmlContent = $raw;
            }

            $data = [
                'title' => $title,
                'slug' => trim($_POST['slug'] ?? ''),
                'content' => $htmlContent,
                'md_source' => $mdSource,
                'format' => $format,
                'summary' => trim($_POST['summary'] ?? ''),
                'category_id' => (int)($_POST['category_id'] ?? 0),
                'status' => (int)($_POST['status'] ?? 1),
                'tags' => array_values(array_filter(array_map('trim', explode(',', trim($_POST['tags'] ?? ''))))),
            ];
            if ($data['slug'] === '') $data['slug'] = slugify($title);

            $idWasExisting = (bool)$id;
            if ($id) {
                $data = array_replace($post, $data);
                $data['author_id'] = $post['author_id'] ?? $_SESSION['admin_id'];
                $data['author_name'] = $post['author_name'] ?? $_SESSION['admin_username'];
                $data['view_count'] = $post['view_count'] ?? 0;
                $data['comment_count'] = $post['comment_count'] ?? 0;
                $data['created_at'] = $post['created_at'] ?? time();
                $data['updated_at'] = time();
                array_unshift($history,f_snapshot($post));
                save_data($historyPath,array_slice($history,0,20));
                save_post($id, $data);
                $msg = '文章已更新。';
            } else {
                $id = next_post_id();
                $data['id'] = $id;
                $data['author_id'] = $_SESSION['admin_id'];
                $data['author_name'] = $_SESSION['admin_username'];
                $data['view_count'] = 0;
                $data['comment_count'] = 0;
                $data['created_at'] = time();
                $data['updated_at'] = time();
                save_post($id, $data);
                $msg = '文章已发布。';
            }

            if(isset($_POST['local_slot'])&&preg_match('/^[a-z0-9-]{1,64}$/D',$_POST['local_slot'])){
                $_SESSION['folio_saved_slot']='qingmo.work.'.hash('sha256',ROOT_DIR.':'.$_SESSION['admin_id'].':'.($idWasExisting?$id:0)).'.'.$_POST['local_slot'];
            }
            if($idWasExisting)save_data($draftPath,[]);
            elseif(is_file($draftPath))unlink($draftPath);
            $draft=[];
            $baseVersion=f_base(load_post($id));
            refresh_all_categories();
            if (!$idWasExisting) {
                // 首次发布后跳转到带文章 ID 的编辑地址，避免留在无 ID 页面再次保存成新文章
                header('Location: index.php?page=post-edit&id=' . $id . '&created=1');
                exit;
            }
            $post = load_post($id);
            $isMd = $format === 'md';
        }
    }
}

$categories = load_categories();
$tagStr = implode(', ', $post['tags'] ?? []);

// 编辑器初值
$mdValue = $isMd ? (string)($post['md_source'] ?? '') : '';
if ($mdValue === '' && !empty($post['md_source'])) $mdValue = (string)$post['md_source'];
$htmlValue = (string)($post['content'] ?? '');

include __DIR__ . '/_header.php';
?>

<?php if ($msg): ?>
    <div class="msg success"><?php echo e($msg); ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="msg error"><?php echo e($err); ?></div>
<?php endif; ?>

<form method="post" class="admin-form qm-editor-form" id="postForm" data-draft-key="<?=e(hash('sha256',ROOT_DIR.':'.$_SESSION['admin_id'].':'.$id))?>">
    <?php csrf_field(); ?>
    <input type="hidden" name="work_id" value="<?=e($draftKey)?>">
    <input type="hidden" name="base_version" value="<?=$baseVersion?>">
    <input type="hidden" name="draft_version" value="<?=e($draft['version']??'')?>">
    <script src="../assets/folio-drafts.js?v=3"></script>
    <input type="hidden" name="editor_format" id="editorFormat" value="<?php echo $isMd ? 'md' : 'html'; ?>">
    <input type="hidden" name="content" id="contentFinal">
    <input type="hidden" name="md_source" id="mdSourceFinal">

    <input class="story-title" type="text" name="title" aria-label="标题" placeholder="输入文章标题" value="<?=e($post['title'])?>" required>
    <?php if(isset($_SESSION['folio_saved_slot'])):?>
    <script>try{localStorage.removeItem(<?=json_encode($_SESSION['folio_saved_slot'],JSON_HEX_TAG)?>)}catch{}</script>
    <?php unset($_SESSION['folio_saved_slot']);endif?>
    <div id="offlineWork"  hidden role="status"></div>
    <div class="draft-strip"><button id="focusMode" type="button">专注写作</button><span id="workStatus" role="status"><?=$draft?'有未发布的工作草稿':'停笔后自动保存草稿'?></span>
    <button type="button" id="saveWork">存草稿</button>
    <details class="versions"><summary>草稿与修订</summary>
    <div>
    <?php if(!$id):
        $pending=[];
        foreach(glob($draftPrefix.'*.php')?:[] as $path){
            $key=substr($path,strlen($draftPrefix),-4);
            if(!preg_match('/^(?:new[a-f0-9]{24}|0)$/D',$key))continue;
            $item=load_data($path,[]);
            if($item)$pending[$key]=['time'=>$item['time'],'title'=>$item['title'],'version'=>$item['version']??''];
        }
        uasort($pending,fn($a,$b)=>$b['time']<=>$a['time']);
        foreach($pending as $key=>$item): ?>
        <p><a href="index.php?page=post-edit&amp;work_id=<?=e((string)$key)?>"><?=e($item['title']?:'未命名草稿')?> · <?=date('m-d H:i:s',$item['time'])?></a>
        <button type="button" data-delete-work="<?=e((string)$key)?>" data-version="<?=e($item['version'])?>">删除草稿</button></p>
        <?php endforeach;endif; ?>
    <?php $choices=($draft?['current'=>$draft]:[])+$history; ?>
    <select id="workList" style="width:auto"><option value="">工作草稿与历史版本</option>
    <?php foreach($choices as $idx=>$snap):?><option value="<?=$idx?>"><?=$idx==='current'?'草稿':'修订'?> · <?=date('m-d H:i:s',$snap['time'])?> <?=e(mb_substr($snap['title'],0,12))?></option><?php endforeach?>
    </select><button type="button" id="loadWork">载入版本</button>
    </div></details></div>
    <?php include __DIR__.'/_editor.php'; ?>
    <details class="meta-options"><summary>文章设置 · 分类、标签与摘要</summary>
    <div style="display:flex;flex-wrap:wrap;gap:14px;">
        <div style="flex:1;min-width:240px;">
            <label>Slug（URL别名，留空自动生成）</label>
            <input type="text" name="slug" value="<?php echo e($post['slug']); ?>">
        </div>
        <div style="flex:1;min-width:180px;">
            <label>分类</label>
            <select name="category_id">
                <option value="">-- 选择分类 --</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ($post['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo e($cat['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

    </div>

    <label>标签（用逗号分隔）</label>
    <input type="text" name="tags" value="<?php echo e($tagStr); ?>" placeholder="PHP, 博客, 教程">

    <label>摘要（留空自动截取正文）</label>
    <textarea name="summary" style="height: 60px;"><?php echo e($post['summary']); ?></textarea>

    </details>
        <div style="flex:0 0 auto;">
            <label>状态</label>
            <select name="status">
                <option value="1" <?php echo ($post['status'] ?? 1) == 1 ? 'selected' : ''; ?>>已发布</option>
                <option value="0" <?php echo ($post['status'] ?? 1) == 0 ? 'selected' : ''; ?>>草稿</option>
            </select>
        </div>
    <p style="margin-top: 15px;">
        <input type="submit" value="<?php echo $id ? '保存修改' : '发布文章'; ?>">
        <a href="index.php?page=posts" style="margin-left: 10px;">返回列表</a>
    </p>
</form>

<?php include __DIR__ . '/_footer.php'; ?>
