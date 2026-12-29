# 轻墨 3.0 Alpha 3 主题开发

默认主题继续使用原版 assets/style.css。assets/folio-classic.css 只补充新组件的显示规则。新主题单建目录，避免改动默认主题和核心。主题包含可执行的 PHP，请只使用可信来源的代码。

## 起步

在 themes 下建立 my-blog 文件夹。theme.php 返回主题资料，style.css 编写前台样式。目录名只用英文字母、数字、下划线或连字符。后台「首页模板」选择主题即可预览。右侧预览禁用脚本，测试交互时点击「预览效果」打开完整页面。确认后点「应用模板」。

~~~php
<?php
return [
    'name'=>'纸页', 'version'=>'1.0.0', 'author'=>'作者名',
    'description'=>'我的阅读主题', 'dark_support'=>0
];
~~~

hooks.php、views 及主题 JS 均可选。为保持可移植性，避免用站点根路径开头的固定地址。输出标题、摘要和 URL 属性使用 e() 转义。主题 PHP 入口应有 defined('ROOT_DIR') || exit;。不要在 hooks.php 顶层直接输出内容，也不要在预览或 GET 中修改数据。

## 视图

每个视图是一个独立 PHP 文件，输出 HTML。$ctx 为当前上下文，$default 为原渲染结果。缺失文件自动回退。要隐藏某个区域，可以提供空视图；要保留插件生成的内容，使用 $default。主题控制视图，不改变核心登录校验和公开状态判断。

| 文件（相对主题目录） | 上下文 |
|---|---|
| views/layout.php | header、main、sidebar、footer 四段 HTML，以及 page、title、preview。可完全重排，也可以不输出侧栏 |
| views/header.php、sidebar.php、footer.php | page、title、preview。后两个文件也位于 views 下 |
| views/navigation.php | menu 数组，顶层项有 label、url、children，二级项有 label、url |
| views/home.php | blocks 为按区块名索引的 HTML，layout 为候选顺序，modes 为模板名数组，mixed 标记组合。空内容区块可能没有 HTML |
| views/blocks/区块名.php | key、items、modes、mixed。支持 profile、posts、moments、albums、projects、books。profile 的第一项含 title、body。posts 为所有公开文章，应自行限制显示数量 |
| views/article.php | post、tags；只接管标题、元信息、正文及标签。章节导航、版权页脚和评论由核心保留 |
| views/post-card.php | post，文章列表单项 |
| views/post-list.php | items、pagination，文章流内层 |
| views/archive.php | items，按时间排序的公开文章 |
| views/pages/类型.php | items、detail。类型为 pages、moments、albums、projects、books，找不到内容时仍使用核心 404 |

示例：views/layout.php 只保留单栏。页面 head 和核心脚本由系统生成。

~~~php
<?php defined('ROOT_DIR') || exit; ?>
<div class="reading">
    <?= $ctx['header'] ?>
    <main class="main"><?= $ctx['main'] ?></main>
    <?= $ctx['footer'] ?>
</div>
~~~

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

## 两个可运行的示例

- themes/nocturne 将导航放在左侧，用 views/blocks/albums.php 绘制相册，原图通过 f_media() 的 ID 映射查找，列表用 f_thumb()。
- themes/press 重排版面，在 views/blocks/posts.php 绘制头条和目录，文章页复用 $default，hooks.php 加入刊尾和文章结束标记。

旧站未保存首页布局时保留原始文章流。要使用区块视图，先在首页模板中应用一次。建议同时测试无图片、无文章、多层评论、手机、子目录、暗色和不同模板组合。
