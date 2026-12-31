# 主题开发 · 写一个单栏阅读主题

[开发 Wiki](https://github.com/muyi3919/Qingmo/wiki) · [插件开发](PLUGINS.md) · 适用版本 v3.0.0

本例创建「纸页」主题。它保留站点导航、文章、评论和页脚，隐藏侧栏，并在文章末尾显示订阅链接。所有改动都放在自己的主题目录中，切回默认主题即可恢复原版外观。

**章节导航**

[1. 建立目录](#chapter-1) · [2. 用视图改成单栏](#chapter-2) · [3. 在文章末尾添加入口](#chapter-3)

[4. 启用并验收](#chapter-4) · [5. 看懂一次页面渲染](#chapter-5) · [6. 实战：把首页改成摄影画册](#chapter-6)

[7. 页面和数据速查](#chapter-7) · [8. 深色模式、脚本与缓存](#chapter-8) · [9. 上线前逐项排查](#chapter-9)

<a id="chapter-1"></a>

## 1. 建立目录

~~~text
themes/paper-note/
├── theme.php
├── style.css
├── hooks.php
└── views/
    └── layout.php
~~~

目录名是主题标识，使用 1–64 位英文字母、数字、下划线或短横线。先写下面两个文件即可预览，后两个文件演示如何改变页面结构和行为。

### theme.php

~~~php
<?php
defined('ROOT_DIR') || exit;
return [
    'name' => '纸页',
    'description' => '单栏排版，文末提供订阅入口',
    'version' => '1.0.0',
    'author' => 'kina',
    'dark_support' => 0,
];
~~~

### style.css

存在独立样式表时，系统优先加载它。没有该文件时，系统回退到默认的 `assets/style.css`。

~~~css
body.theme-paper-note {
    background: #faf8f2;
    color: #252f32;
    font: 18px/1.9 Georgia, "Songti SC", SimSun, serif;
    margin: 0;
}
.theme-paper-note .reading {
    max-width: 42rem;
    margin: auto;
    padding: 2rem 5vw;
    overflow-wrap: anywhere;
}
.theme-paper-note a { color: #006b66; }
.theme-paper-note img { max-width: 100%; height: auto; }
.theme-paper-note pre { overflow-x: auto; }
.theme-paper-note .subscribe { border-top: 1px solid #d7d8cf; padding-top: 1rem; }
~~~

<a id="chapter-2"></a>

## 2. 用视图改成单栏

### views/layout.php

~~~php
<?php defined('ROOT_DIR') || exit; ?>
<div class="reading">
    <?= $ctx['header'] ?>
    <main class="main"><?= $ctx['main'] ?></main>
    <?= $ctx['footer'] ?>
</div>
~~~

这里省略了 `$ctx['sidebar']`，因此侧栏插件也不会出现。要恢复侧栏，在主内容之后输出该片段。系统负责页面的 head 和核心脚本，无需再写第二套 HTML 文档。

<a id="chapter-3"></a>

## 3. 在文章末尾添加入口

### hooks.php

~~~php
<?php
defined('ROOT_DIR') || exit;
add_action('qm_after_article', static function ($post) {
    echo '<p class="subscribe"><a href="rss.php">订阅以后的文章</a></p>';
}, 20);
~~~

<a id="chapter-4"></a>

## 4. 启用并验收

在后台「首页模板」选择「纸页」，先预览，再点击「应用模板」。打开一篇文章，确认单栏、订阅入口和评论区都正常。右侧预览禁用脚本，需要测试交互时打开完整页面。

若只想改变文章卡片，保留 `theme.php`，仅覆盖 `views/post-card.php`。输出标题、属性等动态文本时使用 `e()`，例如 `<?= e($ctx['post']['title']) ?>`。不要对系统已渲染的 HTML 片段重复转义。

## 视图

每个视图是一个独立 PHP 文件，输出 HTML。$ctx 为当前上下文，$default 为原渲染结果。缺失文件自动回退。要隐藏某个区域，可以提供空视图；要保留插件生成的内容，使用 $default。主题控制视图，不改变核心登录校验和公开状态判断。

| 文件（相对主题目录） | 上下文 |
|---|---|
| views/layout.php | header、main、sidebar、footer 四段 HTML，以及 page、title、preview。可完全重排，也可以不输出侧栏 |
| views/header.php、sidebar.php、footer.php | page、title、preview。后两个文件也位于 views 下 |
| views/navigation.php | menu 数组，顶层项有 label、url、children，二级项有 label、url |
| views/home.php | blocks 为按区块名索引的 HTML，layout 为候选顺序，modes 为模板名数组，mixed 标记组合。空内容区块可能没有 HTML |
| views/blocks/区块名.php | key、items、modes、mixed。支持 profile、posts、moments、albums、projects、books。profile 的第一项含 title、body。posts 为首页首批公开文章，数量上限为每页设置与 5 的较大值 |
| views/article.php | post、tags；只接管标题、元信息、正文及标签。章节导航、版权页脚和评论由核心保留 |
| views/post-card.php | post，文章列表单项 |
| views/post-list.php | items、pagination，文章流内层 |
| views/archive.php | items，按时间排序的公开文章 |
| views/pages/类型.php | items、detail。类型为 pages、moments、albums、projects、books，找不到内容时仍使用核心 404 |

## 动作与过滤器

hooks.php 在主题启动时载入，使用已有 add_action、add_filter，第三个参数为优先级，默认 10，数字小的先执行。

- qm_theme_ready(themeSlug)、qm_body_start(ctx)、qm_before_main(ctx)、qm_after_main(ctx)、qm_body_end(ctx)。
- qm_before_home(layout)、qm_after_home(layout)、qm_before_block(key,ctx)、qm_after_block(key,ctx)。
- qm_before_article(post)、qm_after_article(post)。原有 qm_head、qm_sidebar_top、qm_footer 等钩子继续可用。
- qm_navigation(menu)、qm_home_layout(layout,modes)、qm_theme_blocks(callbackMap,modes)。
- qm_view_视图名(html,ctx) 先调用，qm_view(html,part,ctx) 后调用。嵌套视图保留斜杠，例如 qm_view_blocks/posts。
- 过滤器必须返回新值。动作可输出内容。替换整个布局时，如果没有输出某一段，该段内的动作输出也不会显示。

示例：在 hooks.php 中注册主题独有的订阅区块。自定义区块使用 theme- 前缀和小写英文字母、数字、短横线。由主题决定出现位置，不写入用户的模板配置，也不会出现在通用排序清单中。

~~~php
<?php
defined('ROOT_DIR') || exit;
add_filter('qm_theme_blocks', static function($map) {
    $map['theme-feed']=static fn($ctx)=>'<p><a href="rss.php">订阅新文章</a></p>';
    return $map;
});
add_filter('qm_home_layout', static fn($layout)=>[...$layout,'theme-feed']);
~~~

## 内置案例

- [暗房](themes/nocturne)将导航放在左侧，用 views/blocks/albums.php 绘制相册，原图通过 f_media() 的 ID 映射查找，列表用 f_thumb()。
- [活字](themes/press)重排版面，在 views/blocks/posts.php 绘制头条和目录，文章页复用 $default，hooks.php 加入刊尾和文章结束标记。

旧站未保存首页布局时保留原始文章流。要使用区块视图，先在首页模板中应用一次。建议同时测试无图片、无文章、多层评论、手机、子目录、暗色和不同模板组合。

<a id="chapter-5"></a>

## 5. 看懂一次页面渲染

先用浏览器打开 `index.php?page=post&id=1`。如果站内没有编号 1 的公开文章，从首页点进任意公开文章即可。按下面的顺序查代码，能定位一段 HTML 究竟是谁生成的。

| 顺序 | 调用位置 | 发生了什么 |
| --- | --- | --- |
| 1 | [前台入口](index.php) | 载入核心和启用的插件，读取路由，启动主题。后台预览可指定临时主题 |
| 2 | [qm_boot_theme](includes/folio-views.php) | 每个请求只启动一次，加载当前主题的 hooks.php，触发 qm_theme_ready |
| 3 | [页头](includes/header.php) | 输出 head、加载样式与头部脚本，生成导航与 header 视图，开启正文缓冲 |
| 4 | [文章路由](index.php) | 章节导航 → qm_before_article → 正文过滤 → article 视图 → qm_after_article → 版权与评论 |
| 5 | [页脚](includes/footer.php) | 收集 main、sidebar、footer，交给 layout 重新排列，触发 qm_body_end，随后加载尾部脚本 |

**替换局部时先确认输出范围。** 在 `views/article.php` 里再写一套评论表单，会与核心表单重复。只想给标题和正文加边框时，用下例包住默认片段即可。

### views/article.php

~~~php
<?php defined('ROOT_DIR') || exit; ?>
<div class="paper-article" data-post-id="<?= (int)$ctx['post']['id'] ?>">
    <?= $default ?>
</div>
~~~

`$default` 是系统已经生成的 HTML，其中包含正文过滤器的修改。若直接输出 `$ctx['post']['content']`，会丢掉这些修改。不要再对 `$default` 手动调用一次正文过滤器，否则寄语、广告等可能重复。

### 视图查找和兜底

以 `blocks/albums` 为例，系统先生成默认相册，再查找当前主题的 `views/blocks/albums.php`。有文件时捕获它输出的 HTML，没有时使用原结果。接着依次执行 `qm_view_blocks/albums($html, $ctx)` 和 `qm_view($html, $part, $ctx)`。最后一个返回值才会被输出。

- 文件中直接 `echo` 或写 HTML。只写 `return '内容';` 会导致缓冲区为空。
- 视图在独立函数作用域内执行。只依赖 `$ctx` 和 `$default`，不要假设入口的 `$post` 在这里可见。
- 需要暂时撤销某个覆盖时，把对应文件移到网站目录外，或通过版本控制还原文件。不要在公网目录保留 PHP 源码备份。

<a id="chapter-6"></a>

## 6. 实战：把首页改成摄影画册

目标是首页显示两列相册封面，手机显示一列，进入相册后仍保留原图浏览。先在后台创建两个公开相册，各上传一张图。在「首页模板」勾选摄影，把相册区块排到前面并保存。下列路径都相对于 `themes/paper-note/`。

### views/blocks/albums.php

~~~php
<?php
defined('ROOT_DIR') || exit;
$library = f_media();
$shown = 0;
?>
<section class="paper-albums" aria-label="近期相册">
<?php foreach ($ctx['items'] as $id => $album):
    $cover = null;
    foreach ($album['images'] ?? [] as $mediaId) {
        if (isset($library[$mediaId])) {
            $cover = $library[$mediaId];
            break;
        }
    }
    if (!$cover) continue;
    $title = trim((string)($album['title'] ?? '')) ?: '未命名相册';
?>
    <a href="index.php?page=albums&amp;id=<?= (int)$id ?>">
        <img loading="lazy" src="<?= e(f_thumb($cover, 720)) ?>" alt="">
        <span><?= e($title) ?></span>
    </a>
<?php if (++$shown >= 4) break; endforeach; ?>
</section>
<?php if (!$shown) echo $default; ?>
~~~

**为什么使用数组的键？** `f_public()` 保留原始 ID，先按 rank 升序，再按 time 降序。使用 `array_values()` 会丢失 ID，导致封面打开错误的相册。截取前四项也可以用 `array_slice($items, 0, 4, true)`，但这样遇到缺图时可能不足四张。

**为什么先查媒体库？** `images` 中保存的是媒体 ID。一次调用 `f_media()` 获取 ID 到相对路径的映射，循环查找第一张仍存在的图片。不要把 ID 直接写进 src，也不要在每次循环中扫描上传目录。`f_thumb()` 在 GD 缺失、目录不可写或原图足够小时可能返回原图路径。

**没有相册时会怎样？** 核心会跳过没有公开内容的相册区块，根本不调用该视图。上例的兜底只处理有公开记录但所有图片都失效的情况。图片旁已有同一链接内的标题，因此使用空 alt 避免重复朗读。

### 追加到 style.css

~~~css
.paper-albums {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.5rem;
}
.paper-albums a { display: grid; gap: .4rem; }
.theme-paper-note .paper-albums img {
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
}
.paper-albums a:focus-visible { outline: 3px solid currentColor; }
@media (max-width: 580px) {
    .paper-albums { grid-template-columns: 1fr; }
}
~~~

### 控制首页顺序

只要把相册提前，推荐在原 `hooks.php` 末尾追加以下过滤器。它只处理选择了摄影且布局中有相册的站点。用户主动移除相册后，主题不会强行加回。

~~~php
add_filter('qm_home_layout', static function ($layout, $modes) {
    if (!in_array('摄影', $modes, true) || !in_array('albums', $layout, true)) {
        return $layout;
    }
    return array_merge(['albums'], array_diff($layout, ['albums']));
}, 15);
~~~

如果需要两栏、跨栏等结构，再考虑覆盖 `views/home.php`。以下是可选的替代方案，使用处理后的区块 HTML，保留未识别的第三方区块。

~~~php
<?php defined('ROOT_DIR') || exit; ?>
<div class="paper-home">
<?php foreach ($ctx['layout'] as $key):
    if (!isset($ctx['blocks'][$key])) continue; ?>
    <div class="paper-slot paper-slot-<?= e($key) ?>">
        <?= $ctx['blocks'][$key] ?>
    </div>
<?php endforeach; ?>
</div>
~~~

注意，直接重组 blocks 会舍弃原外层容器和在区块前后额外输出的内容。要兼容这些输出，保留 `$default`，只用 CSS 调整布局。首页第一页且已保存布局时才使用 home 视图；翻到第二页看文章列表应调试 `post-list.php`。

<a id="chapter-7"></a>

## 7. 页面和数据速查

| 要改的地址 | 首选文件 | 取值和边界 |
| --- | --- | --- |
| `index.php` | views/home.php | layout 是候选顺序，blocks 只包含已生成内容。旧站无布局时走文章列表 |
| `index.php?page=home&page_num=2` | views/post-list.php | pagination 有 page、perPage、totalPages、offset、hasPrev、hasNext。替换默认片段后需自行保留翻页链接 |
| `index.php?page=post&id=3` | views/article.php | post 为单篇公开文章，tags 为标签数组。文章不存在时走核心 404 |
| `index.php?page=albums` | views/pages/albums.php | detail 为 0，items 为公开相册集合 |
| `index.php?page=albums&id=3` | views/pages/albums.php | detail 为 3，使用 `$ctx['items'][$ctx['detail']]` 读取当前记录 |
| `index.php?page=pages&slug=about-me` | views/pages/pages.php | 先按 slug 查找，传入视图的 detail 是匹配记录的键。缺失时不调用视图 |
| `index.php?page=archive` | views/archive.php | 时间倒序，独立于首页置顶顺序。items 仅包含公开文章元数据，如需单篇正文请按 ID 调用 load_post() |

区块视图 `views/blocks/albums.php` 只改首页的一块，页面视图 `views/pages/albums.php` 同时负责相册列表和详情。排查「写了没生效」时先分清这两个入口。

<a id="chapter-8"></a>

## 8. 深色模式、脚本与缓存

把 theme.php 中的 `dark_support` 改为 1，保留默认 header 或在自定义 header 中提供 `<button type="button" id="themeToggle">切换配色</button>`。系统在 html 元素上设置 data-theme，用户选择保存在浏览器的 qm-theme 键中。切换按钮只负责切状态，颜色仍需主题提供。

~~~css
html[data-theme="dark"] body.theme-paper-note {
    background: #142127;
    color: #e0eee9;
    color-scheme: dark;
}
html[data-theme="dark"] .theme-paper-note a { color: #8cdbd2; }
~~~

| 加载点 | theme.php 字段 | 自动探测文件 |
| --- | --- | --- |
| head 内 | js_head | header.js、assets/header.js |
| 页面尾部 | js | script.js、theme.js、assets/script.js |

字段值可以是文件名或数组，例如 `'js' => ['assets/gallery.js', 'assets/reader.js']`。路径相对主题目录，不能含两个连续的点。声明文件与自动探测文件会合并，在同一加载点按路径去重。避免把同一个逻辑复制到多个文件中。CSS 和 JS 的版本参数来自核心 QM_VERSION，单独更改主题版本后可能仍需强制刷新。

以下可选的 `script.js` 为文章页增加一枚返回顶部按钮。用键盘激活后焦点回到标题，未启用 JS 时不影响正文。

~~~js
const heading = document.querySelector('.paper-article h1');
if (heading && !document.querySelector('.paper-top')) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'paper-top';
    button.textContent = '返回文章开头';
    button.addEventListener('click', () => {
        heading.tabIndex = -1;
        heading.focus();
        heading.scrollIntoView();
    });
    heading.closest('.paper-article').append(button);
}
~~~

<a id="chapter-9"></a>

## 9. 上线前逐项排查

| 现象 | 先看哪里 | 修正方式 |
| --- | --- | --- |
| 主题出现在列表但页面无样式 | 浏览器网络面板中的 style.css | 检查大小写、路径和响应状态；独立样式表不会自动继承复古主题 |
| 自定义区块消失 | qm_theme_blocks、qm_home_layout | 键用 theme- 前缀，回调必须可调用，布局也要包含同一个键 |
| 手机版横向滚动 | 图片、代码块、网格子项 | 图片限制宽度，代码块局部滚动，网格列用 minmax(0,1fr) |
| 预览里按钮无效 | 后台预览 iframe | 在完整前台测试 JS，确认按钮 ID 唯一 |
| 主题切换后后台仍能打开但前台报错 | PHP 错误日志和最近修改的视图 | 从后台切回复古经典，再检查 PHP 语法和路径 |
| 评论或插件输出不见了 | layout、article 和 home | 逐个恢复默认视图，定位被舍弃的片段 |

发布时保留 `paper-note/` 这一层目录。手动安装后应直接看到 `themes/paper-note/theme.php`。切换到其他主题后才能删除当前主题，内置默认主题受保护。升级前单独备份自定义目录。
