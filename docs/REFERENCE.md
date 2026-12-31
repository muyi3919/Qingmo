# 功能与目录参考

[返回轻墨首页](../README.md)

以下保留了 v2 功能与目录示例。v3 的首页配置和扩展接口见[成册计划](../FOLIO.md)与[主题开发](../THEMES.md)。

## 功能特性

- **文章管理**：发布、编辑、删除文章
- **文章编辑器**：Markdown / 可视化富文本 / HTML 三模式，图片拖拽上传
- **分类系统**：文章分类管理
- **标签系统**：标签归类与检索
- **评论系统**：评论审核、嵌套回复、表情输入、@提及提醒
- **邮件通知**：SMTP 发送（新评论 / @提及 / 测试邮件）
- **文章搜索**：全文搜索
- **文章归档**：按时间归档
- **分页浏览**：列表分页
- **RSS 订阅**：自动生成 RSS 输出
- **后台仪表盘**：管理概览
- **密码修改**：后台安全设置
- **关于页面**：自定义内容
- **阅读计数**：文章浏览统计
- **文章页脚**：每篇文章底部显示标题/链接/作者/使用协议（后台可配置）
- **响应式布局**：适配移动端
- **CSRF 保护**：表单安全验证
- **主题系统**：文件夹式主题，后台一键切换
- **插件系统**：动作/过滤器钩子，后台启停插件

---

## 项目结构

```
轻墨/
├── index.php              # 前台入口（自动检测安装状态）
├── install.php            # 安装脚本（用完删）
├── rss.php                # RSS 2.0 订阅（实时生成）
├── atom.php               # Atom 1.0 订阅（实时生成）
├── includes/
│   ├── functions.php      # 核心函数（含主题/插件/钩子系统、Markdown 渲染）
│   ├── mailer.php         # 轻量 SMTP 客户端与统一发信
│   ├── emotions.php       # 评论表情包（默认组 + qm_emotion_list 过滤器）
│   ├── header.php         # 页面头部（含搜索框）
│   ├── footer.php         # 页面底部
│   └── db.php             # 占位
├── assets/
│   ├── style.css          # 全局样式（后台 + 默认主题回退）
│   └── uploads/           # 编辑器图片上传目录（自动生成）
├── themes/                # 主题目录（每个子目录一个主题）
│   ├── default/           # 默认主题（复古经典，使用 assets/style.css）
│   │   └── theme.php      # 主题元信息
│   ├── paper/             # 主题（简约淡雅，自带 style.css）
│   │   ├── theme.php
│   │   └── style.css
│   ├── modern/            # 主题（轻现代卡片，支持深色模式）
│   │   ├── theme.php      # dark_support=1 声明深色能力
│   │   └── style.css
│   └── sakura/            # 主题（樱笺·粉彩纸感，衬线标题 + 樱粉点缀）
│       ├── theme.php
│       └── style.css
├── plugins/               # 插件目录（每个子目录一个插件）
│   ├── post-copyright/    # 示例：文章版权尾巴（过滤器钩子）
│   ├── sidebar-notice/    # 侧栏公告（后台可填写内容，含 admin.php 设置页）
│   ├── qingmo-sticky/     # 文章置顶（后台一键置顶/取消）
│   ├── comment-geo/       # 评论归属地（轻墨版 Easy Location，记录 IP + 在线查归属地）
│   ├── qingmo-seo/        # SEO 优化（canonical/OG/Twitter/JSON-LD + 生成 sitemap.xml）
│   └── qingmo-antispam/   # 反垃圾评论（限频/黑名单/链接上限）
├── data/                  # 数据目录
│   ├── .htaccess          # 禁止外部访问
│   ├── config.php         # 站点设置
│   ├── users.php          # 管理员
│   ├── categories.php     # 分类
│   ├── comments.php       # 评论
│   ├── about.php          # 关于页面内容
│   ├── counter.php        # ID计数器
│   └── posts/             # 文章文件
└── admin/                 # 后台管理
    ├── index.php          # 路由
    ├── login.php          # 登录
    ├── dashboard.php      # 仪表盘
    ├── posts.php          # 文章管理
    ├── post-edit.php      # 写文章（Markdown/HTML 编辑器 + 图片上传）
    ├── upload.php         # 图片上传接口
    ├── categories.php     # 分类管理
    ├── comments.php       # 评论管理（含楼中楼回复）
    ├── themes.php         # 主题管理（切换主题）
    ├── plugins.php        # 插件管理（启停插件）
    ├── settings.php       # 站点设置
    ├── password.php       # 修改密码
    └── about-edit.php     # 编辑关于页面
```

## 使用方法

### 后台功能

| 功能 | 地址 |
|------|------|
| 仪表盘 | `admin/index.php` |
| 写文章 | `admin/index.php?page=post-edit` |
| 文章管理 | `admin/index.php?page=posts` |
| 分类管理 | `admin/index.php?page=categories` |
| 评论管理 | `admin/index.php?page=comments` |
| 友链管理 | `admin/index.php?page=links` |
| 主题市场 | `admin/index.php?page=themes` |
| 插件市场 | `admin/index.php?page=plugins` |
| 系统更新 | `admin/index.php?page=update` |
| 站点设置 | `admin/index.php?page=settings` |
| 关于页面 | `admin/index.php?page=about-edit` |
| 修改密码 | `admin/index.php?page=password` |
| 退出 | `admin/index.php?logout=1` |

### 主题系统

主题存放在站点根目录 `themes/` 下，**每个子文件夹就是一个主题**：

```text
themes/paper/
├── theme.php      # 主题元信息（返回数组：name/description/version/author）
└── style.css      # 主题样式（可选；缺省时前台回退到 assets/style.css）
```

后台「外观主题」页面可随时启用/切换主题，刷新前台即生效。系统内置 `default`（复古经典）、`paper`（简约淡雅）、`modern`（轻现代卡片，支持深色模式）与 `sakura`（樱笺·粉彩纸感）等主题。v3 还提供松间、暗房和活字。

`modern` 主题深色模式：页面右上角 🌓 一键切换，首次访问自动跟随系统偏好（`prefers-color-scheme`），选择会记忆在浏览器中（localStorage）。主题 `theme.php` 中声明 `'dark_support' => 1` 即可启用深色能力，其余主题不受影响。

制作新主题：复制任意主题文件夹改名放入 `themes/`，修改 `style.css` 与 `theme.php` 即可。

### 插件系统

[从零编写插件](../PLUGINS.md) · [主题开发](../THEMES.md) · [开发 Wiki](https://github.com/muyi3919/Qingmo/wiki)

插件存放在站点根目录 `plugins/` 下，**每个子文件夹就是一个插件**：

```text
plugins/my-plugin/
├── plugin.json   # 元信息（JSON：name/description/version/author）
├── plugin.php    # 插件入口（include 后注册钩子）
└── admin.php     # 可选：后台「设置」页（启用后插件市场会出现「设置」入口）
```

`plugin.php` 示例：

```php
<?php
if (!defined('QM_BOOT')) { exit('Access denied'); }

// 过滤器：改写文章正文
add_filter('qm_post_content', function ($content, $post) {
    return $content . '<p>— 来自我的插件</p>';
}, 10);
```

`admin.php` 负责输出设置表单并保存（页面已登录鉴权，表单记得 `csrf_field()`；保存的数据建议用 `load_data/save_data` 存到 `data/` 下自己的文件）。参考实现见 `plugins/sidebar-notice/admin.php`。

备案号、版权声明和备案链接统一在「站点设置 → 页脚自定义」中填写，支持 HTML，不再内置「页脚备案信息」插件。旧版用户请先将插件中的文字复制到页脚自定义，再停用旧插件；覆盖升级不会自动删除旧插件文件。

后台「插件市场」页面可启用/停用插件，启用且带 `admin.php` 的插件会额外显示「设置」入口。系统内置以下钩子：

| 钩子 | 类型 | 说明 |
|------|------|------|
| `qm_head` | 动作 | 前台 `<head>` 内，可注入 CSS/JS |
| `qm_sidebar` | 动作 | 侧边栏小部件之后 |
| `qm_sidebar_top` | 动作 | 侧栏顶部 |
| `qm_footer` | 动作 | 页脚区域 |
| `qm_post_content` | 过滤器 | 单篇文章正文（参数：内容、文章数组） |
| `qm_admin_footer` | 动作 | 后台页面底部 |

安装新主题/插件：把文件夹直接放进 `themes/` / `plugins/` 目录即可，无需改代码。

### RSS 订阅

地址：`http://你的域名/rss.php`
