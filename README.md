<div align="center">

# 轻墨 Qingmo

**一个轻量纯粹的纯文件博客系统。无数据库、无框架，解压即用。**

用 PHP 搭建个人博客、相册或作品集。文章和评论保存在自己的服务器上，
一个个文件就是全部数据，搬家就是打包带走。

[![Version](https://img.shields.io/badge/version-3.0.0-teal)](https://github.com/muyi3919/Qingmo)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![Stars](https://img.shields.io/github/stars/muyi3919/Qingmo?style=flat)](https://github.com/muyi3919/Qingmo/stargazers)
[![Last Commit](https://img.shields.io/github/last-commit/muyi3919/Qingmo)](https://github.com/muyi3919/Qingmo/commits/main)

**[下载 v3.0.0 正式版](https://github.com/muyi3919/Qingmo/archive/refs/heads/main.zip)** ·
[快速开始](#快速开始) ·
[更新日志](docs/CHANGELOG.md) ·
[升级与回滚](FOLIO.md) ·
[问题反馈](https://github.com/muyi3919/Qingmo/issues)

</div>

---

## 目录

- [v3.0.0 有什么新东西](#v300-有什么新东西)
- [界面一览](#界面一览)
- [性能实测](#性能实测)
- [快速开始](#快速开始)
- [升级](#升级)
- [主题](#主题)
- [文档](#文档)
- [已知限制](#已知限制)
- [License](#license)

---

## v3.0.0 有什么新东西

v3 从测试分支合并进 `main`，成为正式版。旧版网站升级前请先备份，再按[升级与回滚指南](FOLIO.md)操作。

### ⚡ 性能：把活儿一件件拆掉

旧版慢不是 PHP 慢，是每次请求干的活太多。v3 没换语言、没上数据库，就是少读文件、少排队、少发请求：

- **轻量索引**：已发布文章建索引，只存 id、标题、分类、标签、时间、置顶，不存正文。首页、归档、分类、RSS 先在索引里筛选、分页，只读当前页那几篇的正文，不再把全部文章逐个读进来。
- **搜索缓存**：标题、正文、摘要、标签提前抽成纯文本缓存，一篇文章一行。搜索时逐行扫缓存找命中的 id，不再现翻正文；保存文章只更新缓存里那一行。
- **锁拆分**：前台只读请求不拿全站独占锁，可以并行跑；写数据才拿写锁，阅读计数按文章分开锁，不堵全站。数据写入走临时文件原子替换，写完主动让 OPcache 失效。
- **表情懒加载**：表情面板的图片先只写 `data-src`，点开面板、滚动到附近才真正加载，不再一次载入上百张图。

### 📚 内容形态：不止文章列表

- **专题书架**：把一组文章编成一本书，书架页陈列、目录页按章阅读，支持上一章 / 下一章。连载、系列教程、更新日志都适合。
- **相册**：照片成册展示，图片走媒体库管理。
- **项目卡**：作品、项目以卡片陈列，适合作品集首页。
- **说说**：短动态，和长文章分开。
- **自定义页**：比如「现在」页，内容自己写、自己维护。
- **首页工坊**：首页由区块拼装——最新文章、专题书架、相册、项目卡、说说、名片，想怎么排怎么排。内置三套预设，区别在区块组合：**博客预设**以文章为主，**摄影预设**以相册大图为主，**作品集预设**以项目卡为主，主题还是同一个。

### 🛠️ 后台：顺手

- **安装向导**：建管理员、填站名、选主题、完成，四步开站。
- **Ctrl+K**（或 ⌘K）：后台全局搜索文章、功能和设置。
- **专注写作**：写作时只剩正文，按 Esc 退出。支持 Markdown 和富文本，草稿与修订可回滚。
- **媒体回收站**：删掉的媒体先进回收站，可恢复、可永久清理；缩略图按需生成。
- **folio 升级工具**：升级前先检查改动与冲突，写入前自动建还原点，出问题可回滚；也支持导出内容搬家包、从其他程序导入。

---

## 界面一览

### 专题书架

<div align="center">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-bookshelf.png" width="49%" alt="专题书架">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-book-index.png" width="49%" alt="专题目录">
<br>
<sub>专题书架 · 专题目录</sub>
</div>

### 首页三套预设

<div align="center">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-preset-blog.png" width="32%" alt="博客预设">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-preset-photo.png" width="32%" alt="摄影预设">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-preset-portfolio.png" width="32%" alt="作品集预设">
<br>
<sub>博客预设 · 文章为主　|　摄影预设 · 相册为主　|　作品集预设 · 项目卡为主</sub>
</div>

### 新主题

<div align="center">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-theme-folio.png" width="32%" alt="松间 Folio">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-theme-press.png" width="32%" alt="活字 Press">
<img src="https://kina.ink/assets/uploads/202612/qingmo-v3-theme-nocturne.png" width="32%" alt="暗房 Nocturne">
<br>
<sub>松间 Folio　|　活字 Press　|　暗房 Nocturne</sub>
</div>

---

## 性能实测

同一台机器，v2.9.4 对 v3.0.0，3000 篇文章样本库，中位耗时（毫秒）：

| 页面 | v2.9.4 | v3.0.0 | 变化 |
| --- | ---: | ---: | ---: |
| 首页 | 155.63 | 15.50 | -90.0% |
| 文章页 | 188.86 | 16.35 | -91.3% |
| 归档 | 310.01 | 15.48 | -95.0% |
| 分类 | 224.78 | 15.63 | -93.0% |
| RSS | 154.57 | 15.37 | -90.1% |
| 搜索 | 325.21 | 30.67 | -90.6% |

8 并发吞吐（请求/秒）：

| 场景 | v2.9.4 | v3.0.0 | 倍数 |
| --- | ---: | ---: | ---: |
| 3000 篇 · 首页 | 3.5 | 599.9 | 171 倍 |
| 3000 篇 · 文章页 | 4.4 | 272 | 62 倍 |
| 300 篇 · 首页 | 75.4 | 859.7 | 11 倍 |
| 300 篇 · 文章页 | 81.7 | 352.2 | 4.3 倍 |

> 测试环境：Windows，i9-13900HX，16GB，PHP 8.2.31，OPcache 开启，本地 HTTP 请求，不含浏览器渲染和公网传输时间。
> 文章少时差距没这么夸张；首次搜索需要先建缓存。删除文章后返回列表这类写操作没有变快，300 篇时还慢了约 8%。

---

## 快速开始

1. 准备 **PHP 8.0+**，将源码解压到空目录。服务器部署请看[安装教程](docs/INSTALL.md)。
2. 本地试用：在包含 `index.php` 的目录运行：

   ```bash
   php -S 127.0.0.1:8319 local-router.php
   ```

3. 打开首页，按安装向导依次创建管理员、填写网站信息、选择主题。
4. 安装完成后删除 `install.php` 和 `gen-test.php`，登录管理后台（`/admin/`）。

## 升级

已有网站（v2.x 或 v3 测试版）升级到 v3.0.0：

1. **先完整备份**站点文件和 `data/` 目录。
2. 按[升级与回滚指南](FOLIO.md)用 folio 升级工具先检查（check），看改动与冲突，确认后再 apply；写入前会自动建还原点。
3. 升级后删除索引缓存（如有）让程序重建，并检查首页、文章、评论、后台是否正常。
4. 出问题用还原点回滚，或恢复第 1 步的备份。

主题、插件和数据不在程序文件覆盖范围内；但改过核心文件的站点，升级前请对照改动清单手动合并。

---

## 主题

共 7 套主题，v3 新主题为推荐选择：

| 主题 | 风格 | 适合 |
| --- | --- | --- |
| 松间 Folio | 松绿纸面，书卷气 | 专题、长文 |
| 活字 Press | 活字印刷排版感，标题醒目 | 文章型博客 |
| 暗房 Nocturne | 暗色画廊 | 摄影、相册 |
| 轻现代 Modern | 干净现代 | 项目卡、作品集 |
| 纸面 Paper | 浅色纸感 | 日常记录 |
| 樱 Sakura | 樱粉轻盈 | 个人博客 |
| 复古经典 Default | 旧版默认主题，保留兼容 | 未按 v3 规范优化，不推荐新站使用 |

主题开发见 [THEMES.md](THEMES.md)。

## 文档

| 文档 | 内容 |
| --- | --- |
| [FOLIO.md](FOLIO.md) | 升级、回滚、导入与搬家 |
| [THEMES.md](THEMES.md) | 主题开发 |
| [PLUGINS.md](PLUGINS.md) | 插件开发 |
| [WIKI.md](WIKI.md) | 开发 Wiki |
| [docs/INSTALL.md](docs/INSTALL.md) | 安装教程 |
| [docs/REFERENCE.md](docs/REFERENCE.md) | 功能与插件参考 |
| [docs/CHANGELOG.md](docs/CHANGELOG.md) | 更新日志 |
| [CONTRIBUTING.md](CONTRIBUTING.md) | 参与贡献 |

## 已知限制

- **更新包签名验证未实现**：升级工具还不能验证更新包来源真伪，请只从本仓库官方渠道下载，并自行核对。
- 真实 SMTP 发信、远程更新需要在各自部署环境联调验证，代码已备，效果以实际服务器为准。
- 全站写锁在写入与索引重建时仍需排队；高并发写入场景不是轻墨的定位。
- 复古经典（Default）主题未按 v3 规范优化，新功能区块在该主题下表现有限。

---

## License

[MIT License](LICENSE) © [kina](https://kina.ink)

感谢 <img src="https://github.com/Kaeiang.png" width="22" height="22" alt="開陽"> [開陽](https://github.com/Kaeiang) 提供邮件原文与截图，帮助定位通知邮件正文空白问题（FIX-2026-001）。
