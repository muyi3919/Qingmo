# 插件开发 · 写一个可设置的文末寄语插件

[开发 Wiki](https://github.com/muyi3919/Qingmo/wiki) · [主题开发](THEMES.md) · 适用版本 v3.0.0

本例在文章详情页追加一句寄语。站长可以从后台修改文字，插件不改动文章文件。只做前两步就能看到默认寄语。

**章节导航**

[1. 注册插件](#chapter-1) · [2. 输出寄语](#chapter-2) · [3. 增加设置页](#chapter-3)

[4. 检查结果](#chapter-4) · [5. 从启用到输出，插件是怎么运行的](#chapter-5) · [6. 钩子参数手册](#chapter-6)

[7. 第二个完整插件：评论链接检查](#chapter-7) · [8. 数据读写与升级](#chapter-8) · [9. 发布与排错](#chapter-9)

<a id="chapter-1"></a>

## 1. 注册插件

在站点根目录建立以下文件。目录名是插件标识，使用 1–64 位英文字母、数字、下划线或短横线。

~~~text
plugins/kina-note/
├── plugin.json
├── plugin.php
└── admin.php
~~~

### plugin.json

~~~json
{
    "name": "文末寄语",
    "description": "在文章末尾显示一段可编辑的纯文本",
    "version": "1.0.0",
    "author": "kina"
}
~~~

<a id="chapter-2"></a>

## 2. 输出寄语

### plugin.php

~~~php
<?php
defined('QM_BOOT') || exit;

function kina_note_text(): string {
    $data = load_data(DATA_DIR . '/plugin_kina_note.php', []);
    return (string)($data['text'] ?? '谢谢你读到这里。');
}

add_action('qm_after_article', static function ($post) {
    $text = kina_note_text();
    if ($text !== '') {
        echo '<p class="kina-note">' . e($text) . '</p>';
    }
}, 10);
~~~

在后台插件列表启用「文末寄语」，打开文章详情。寄语应出现一次，首页摘要不受影响。插件入口在前后台都会加载，顶层只注册回调，避免直接输出 HTML。

<a id="chapter-3"></a>

## 3. 增加设置页

### admin.php

~~~php
<?php
defined('QM_BOOT') || exit;
$kinaNotice = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $text = $_POST['kina_note_text'] ?? null;
    if (!is_string($token) || !verify_csrf($token)) {
        $kinaNotice = '验证失败，请刷新后重试。';
    } elseif (!is_string($text) || strlen($text) > 600) {
        $kinaNotice = '请输入不超过 600 字节的文字。';
    } else {
        $saved = save_data(DATA_DIR . '/plugin_kina_note.php', ['text' => trim($text)]);
        $kinaNotice = $saved ? '寄语已保存。' : '保存失败，请检查目录权限。';
    }
}
?>
<?php if ($kinaNotice !== ''): ?><p><?= e($kinaNotice) ?></p><?php endif; ?>
<form method="post">
    <?php csrf_field(); ?>
    <label for="kina-note-text">文末寄语（留空隐藏）</label>
    <textarea id="kina-note-text" name="kina_note_text" rows="3"><?= e(kina_note_text()) ?></textarea>
    <button type="submit">保存</button>
</form>
~~~

从插件列表点「设置」进入。核心的 [plugin-settings.php](admin/plugin-settings.php) 负责登录校验、检查启用状态并载入表单。请勿直接访问插件内的 PHP 文件。

<a id="chapter-4"></a>

## 4. 检查结果

| 操作 | 预期结果 |
| --- | --- |
| 保存 `你好 <kina>` | 文章末尾按原文显示尖括号，不会解析成标签 |
| 清空寄语并保存 | 文末不再输出寄语段落 |
| 修改后切换主题 | 新主题正常输出主内容时，寄语仍可见 |
| 停用插件 | 寄语消失，独立配置保留，文章原文不变 |

## 如何选钩子

动作通过 `add_action` 注册，可直接输出内容。过滤器通过 `add_filter` 注册，必须返回处理后的值。第三个参数是优先级，默认 10，数值越小越早执行。

| 钩子 | 类型 | 回调收到的参数 |
| --- | --- | --- |
| `qm_after_article` | 动作 | 文章数组 |
| `qm_sidebar_top`、`qm_sidebar` | 动作 | 无，主题须输出侧栏 |
| `qm_head` | 动作 | 页面信息数组，含 title、page、id、url |
| `qm_footer` | 动作 | 无参数，页脚输出 |
| `qm_post_content` | 过滤器 | 正文 HTML、文章数组 |
| `qm_posts_list` | 过滤器 | 完整文章列表、筛选条件 |
| `qm_view` | 过滤器 | HTML、视图名、上下文数组 |

例如，只想包装文章正文时，可用以下代码替换示例中的动作。自定义文章视图需要保留默认正文输出，才能看到这个过滤器的结果。

~~~php
add_filter('qm_post_content', static function ($html, $post) {
    return '<div class="kina-body">' . $html . '</div>';
});
~~~

## 数据与排障

- 插件未出现时，检查文件夹是否多套了一层、JSON 是否有效、入口是否命名为 `plugin.php`。设置入口还要求插件已启用且存在 `admin.php`。
- 配置文件和全局函数使用独有前缀。后台 POST 保存前验证 CSRF，输出用户文字时用 `e()` 转义。
- 前台如需修改计数，用 `qm_with_write_lock()` 包住完整的读取、修改和保存过程。邮件和网络请求放在锁外。参考[访问统计插件](plugins/qingmo-stats/plugin.php)。
- 第三方 `qm_posts_list` 过滤器会让首页回退到读取完整文章列表。只调整单张卡片时，优先选 `qm_view_post-card`。
- 更多示例见[侧栏公告](plugins/sidebar-notice)和[置顶插件](plugins/qingmo-sticky)。

<a id="chapter-5"></a>

## 5. 从启用到输出，插件是怎么运行的

以 `kina-note` 为例，先在后台打开插件列表，再打开一篇文章。两个页面走的是不同入口。

1. **发现插件**　[插件扫描代码](includes/functions.php)遍历 plugins 下的直接子目录，检查目录名和 plugin.json。目录名是内部标识 slug。修改 JSON 中的 name 只影响展示，直接重命名目录会让旧的启用记录找不到入口。
2. **加载入口**　核心按已启用列表加载 plugin.php。相同请求内只载入一次。此时没有保证已解析当前文章，因此不要在文件顶层直接访问 `$post`。
3. **注册回调**　调用 `add_action` 或 `add_filter` 只是登记函数。页面走到对应的 `do_action` 或 `apply_filters` 才会执行。
4. **渲染文章**　文章详情先生成正文，再生成 article 视图，最后执行 qm_after_article。本例此时才读取设置并输出寄语。
5. **修改设置**　访问 `admin/plugin-settings.php?slug=kina-note`。后台检查登录状态、启用状态和文件，再载入 admin.php。表单不指定 action 时提交到当前地址，slug 会保留。
6. **停用**　后续请求不再加载 plugin.php，插件设置文件仍在 data 里。再次启用后可读取原设置。

### 动作和过滤器怎么选

| 目标 | 位置 | 应做的事 |
| --- | --- | --- |
| 正文后独立显示订阅或寄语 | qm_after_article | 输出 HTML。默认正文仍由核心处理 |
| 修改正文包裹结构 | qm_post_content | 返回修改后的 HTML，未命中时原样返回 |
| 只改变文章卡片 | qm_view_post-card | 第一个参数是整张卡片 HTML，第二个参数的 post 是文章 |
| 给文章管理的操作菜单加链接 | qm_post_row_actions | 在现有字符串后追加，保留编辑、删除等按钮 |
| 读取并调整尚未落盘的评论 | qm_comment_data | 返回数组；需要拒绝时返回 false |

**一个容易踩的坑**：在过滤器里 echo 而不 return，下一位插件会收到 null。相反，动作回调的返回值不会自动显示。注册函数的签名是 `add_filter($hook, $callback, $priority = 10)`，动作同理。无需再传第四个「参数数量」。回调参数由触发点决定。

### 两个插件同时修改正文

把下面代码临时追加在测试插件的 plugin.php 末尾。两个回调按 5、20 的顺序处理同一个值。即使交换注册代码的位置，数字小的仍先执行。相同优先级按登记顺序执行。

~~~php
add_filter('qm_post_content', static function ($html, $post) {
    return '<section class="kina-text">' . $html . '</section>';
}, 5);

add_filter('qm_post_content', static function ($html, $post) {
    if (empty($post['sticky'])) return $html;
    return '<p class="kina-flag">置顶文章</p>' . $html;
}, 20);
~~~

打开置顶文章，检查浏览器元素面板。标记应在 section 前面；普通文章只有 section。完成验证后可以移除这两段。若主题完全重写 article、没有输出默认正文，查看 [主题视图说明](THEMES.md)。

<a id="chapter-6"></a>

## 6. 钩子参数手册

以下是当前版本中实际存在的调用点。表中 `A` 为动作，`F` 为过滤器。过滤器的第一个参数既是输入，也是返回值对应的类型。

### 前台页面

| 类型 | 名称与参数 | 使用时机和注意事项 |
| --- | --- | --- |
| A | qm_theme_ready(slug) | 当前主题的 hooks.php 加载完成。slug 是主题目录名 |
| A | qm_head(info) | info 含 title、page、id、url。首页没有 page 查询参数时 page 可为空字符串，title 可为 null |
| A | qm_body_start(ctx)、qm_body_end(ctx) | body 起始、布局结束。ctx 含 page、title、preview |
| A | qm_before_main(ctx)、qm_after_main(ctx) | 主内容缓冲区的开始与结束 |
| A | qm_sidebar_top()、qm_sidebar() | 侧栏开始与末尾。单栏主题可能完全不输出这段内容 |
| A | qm_footer() | 页脚缓冲区内。替换 footer 或 layout 时可能不显示 |
| A | qm_before_article(post)、qm_after_article(post) | 单篇文章视图前后，传入文章数组 |
| F | qm_post_content(html, post) | 文章的 HTML 正文，不是 Markdown 源码 |
| F | qm_post_footer(html, post) | 允许显示文章页脚时修改页脚 HTML |
| F | qm_navigation(menu) | 数组项含 label、url、children；登录用户的管理入口可在过滤后追加 |
| F | qm_posts_list(posts, filter) | 参数二是筛选条件，可能为空。保留文章 ID 和字段，返回文章数组 |
| F | qm_view_视图名(html, ctx)、qm_view(html, part, ctx) | 先局部再全局。part 不含扩展名，例如 blocks/albums |

### 首页面板和扩展区块

| 类型 | 名称与参数 | 返回或输出 |
| --- | --- | --- |
| F | qm_theme_blocks(map, modes) | 键为 theme- 开头的区块名，值为接收 ctx 并返回 HTML 的可调用对象 |
| F | qm_home_layout(layout, modes) | 区块键数组，核心会删除重复项和未知键 |
| A | qm_before_home(layout)、qm_after_home(layout) | 整个组合首页前后输出 |
| A | qm_before_block(key, ctx)、qm_after_block(key, ctx) | 区块前后输出。ctx 含 key、items、modes、mixed |

### 评论、留言和后台

| 类型 | 名称与参数 | 如何使用 |
| --- | --- | --- |
| F | qm_comment_data(data, post) | 提交前校验。data 可能已是 false；留言板的 post.id 为 0 |
| A | qm_comment_meta(row) | 输出单条评论或留言的附加标识。不要输出邮箱、IP 等私密字段 |
| F | qm_emotion_list(groups) | 数组中每组提供 name、list，可选 description。结果在单次请求内复用 |
| A | qm_admin_posts_head() | 后台文章列表入口，可初始化该页功能 |
| F | qm_post_row_actions(html, post, token) | 追加单行操作，token 是后台传入的令牌，禁止写入公开日志 |
| A | qm_admin_footer() | 后台页脚，加载管理端附加功能 |

查找更多细节时，从 [文章和留言入口](index.php)、[首页工坊](includes/folio.php)、[后台文章列表](admin/posts.php)、[表情选择器](includes/emotions.php)反查钩子名。某个名称只出现在旧文档里，却找不到触发调用时，注册它不会产生效果。

<a id="chapter-7"></a>

## 7. 第二个完整插件：评论链接检查

目标是文章评论中出现三条或更多 HTTP 链接时拒绝提交，留言板保持原样。单独建立 `plugins/kina-link-check/`。阈值是演示用的产品选择，不适合当作完整反垃圾策略。

### kina-link-check/plugin.json

~~~json
{
    "name": "评论链接检查",
    "description": "拒绝包含三条及以上 HTTP 链接的文章评论，跳过留言板",
    "version": "1.0.0",
    "author": "kina"
}
~~~

### kina-link-check/plugin.php

~~~php
<?php
defined('QM_BOOT') || exit;

add_filter('qm_comment_data', static function ($data, $post) {
    if ($data === false) return false;
    if ((int)($post['id'] ?? 0) === 0) return $data;

    $text = (string)($data['content'] ?? '');
    $count = preg_match_all('~https?://~i', $text);
    if ($count !== false && $count >= 3) {
        $GLOBALS['qm_comment_error'] = '一条评论最多放两个链接，请精简后再提交。';
        return false;
    }
    return $data;
}, 90);
~~~

**校验发生在哪一步？** 核心先填写文章编号、父评论编号、昵称、邮箱、主页、内容和审核状态，接着调用过滤器。通过后才写入评论并分配新 ID、创建时间。所以此处不要依赖新评论的 id，也不要自行再调用 add_comment。

**为什么先判断 false？** 过滤器会继续把上一个返回值传给下一个回调。如果前一个插件已经拒绝评论，后一个插件不应把 false 重新变成一个可保存的数组。同样，已有待审状态应原样保留。

### 测试表

先在本地副本启用插件，暂时关掉其他可能改变判定的反垃圾插件。填写有效昵称、邮箱等表单必填项。

| 提交位置 | 输入内容 | 本插件的结果 |
| --- | --- | --- |
| 文章 | 今天读完了 | 原样通过 |
| 文章 | https://example.org/a https://example.org/b | 原样通过，仍遵守站点审核配置 |
| 文章 | https://example.org/a https://example.org/b HTTP://example.org/c | 拒绝并显示提示，不新增评论 |
| 留言板 | 与上一行相同 | 跳过检查 |
| 任意 | 前置过滤器返回 false | 保留前置插件的拒绝结果 |

这里统计的是协议前缀出现次数。重复链接会重复计数，纯域名或相对地址不会计入。若要改成「进入审核」，可在命中时设置 `$data['status'] = 0` 并返回数组。当前入口部分提示文字使用过滤前状态，测试时也要核对后台真实状态。

<a id="chapter-8"></a>

## 8. 数据读写与升级

### 配置文件怎样演进

第一版只存 text。假设第二版要加 enabled 开关，旧站点不应因缺少字段而丢失寄语。下面是可替换第一版读取逻辑的独立示例。它只在内存里合并默认值，前台访问不写配置。

~~~php
function kina_note_options(): array {
    $saved = load_data(DATA_DIR . '/plugin_kina_note.php', []);
    if (!is_array($saved)) $saved = [];
    return $saved + ['enabled' => true, 'text' => '谢谢你读到这里。'];
}
~~~

在原回调中读取 `$options = kina_note_options();`，若 `empty($options['enabled'])` 则提前返回。后台表单添加勾选框后，保存时先读取旧数组，只覆盖本表单管理的键。若仍沿用第一版只保存 text 的语句，新加的 enabled 会在每次保存时消失。

### 并发计数

下面只演示临界区。不要直接放在 plugin.php 顶层，否则连后台、接口请求都会计数。先在具体回调中判断是否需要计数。

~~~php
function kina_note_increment(): int {
    return qm_with_write_lock(static function () {
        $file = DATA_DIR . '/plugin_kina_note_stats.php';
        $stats = load_data($file, []);
        $stats['views'] = (int)($stats['views'] ?? 0) + 1;
        if (!save_data($file, $stats)) {
            throw new RuntimeException('无法保存计数');
        }
        return $stats['views'];
    });
}
~~~

先读后抢锁会发生什么？两个请求都读到 8，各自加一并保存，最终只有 9。把读取也放进锁内，后一个请求会读到 9，再写入 10。锁中不要发送邮件、请求远程 API 或生成大图。后台提交已有独占保护，嵌套调用时不要自行解锁。

### 后台表单的五项检查

1. 通过后台设置入口打开，确认未登录时无法编辑。直接请求插件文件应在入口保护处退出。
2. 只有 POST 能保存。令牌由 `csrf_field()` 生成，交给 `verify_csrf()` 验证。校验失败不能继续写入。
3. 先确认输入类型，再限制大小和允许的值。示例用 strlen 检查字节长度，600 字节不等于 600 个中文字符。
4. 保存纯文本，展示时调用 e()。不要先转义再保存，否则多次编辑会重复编码。若允许输入外链，还要校验协议，转义本身不会限定链接目标。
5. 数据路径由插件固定定义，不从请求参数拼接。停用、移入回收站和永久删除扩展目录是不同操作，独立配置文件不会自动随目录清除。

<a id="chapter-9"></a>

## 9. 发布与排错

在独立站点依次测试首次启用、设置保存、切换主题、停用、重新启用。发布时只打包插件自己的目录，包含 plugin.json、plugin.php 和需要的 admin.php、静态资源。不要收录站点 data、用户上传或调试日志。

| 现象 | 如何定位 |
| --- | --- |
| 插件名变成目录名 | 用 JSON 校验工具检查逗号、引号和 BOM。当前实现遇到解析失败会使用默认元信息 |
| 有插件但没有设置按钮 | 确认已启用，admin.php 位于插件根目录，大小写一致 |
| 启用后白屏 | 先看 PHP 日志。若后台也无法打开，将故障插件目录临时移出 plugins，修复函数重名或语法问题再恢复 |
| 修改 HTML 后正文消失 | 检查所有过滤器分支是否 return，确认主题保留默认正文 |
| 后台保存成功但前台不变 | 比对读写文件名与配置键，检查是否在另一个站点上操作 |
| 开启插件后首页变慢 | 搜索 qm_posts_list 注册和全量 load_posts 调用，检查是否把远程请求放进了每次访问的回调 |
