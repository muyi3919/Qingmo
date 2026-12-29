# 轻墨 Qingmo

用 PHP 搭建个人博客、相册或作品集。文章和评论保存在自己的服务器上，无需数据库。

**[下载 v3 测试版](https://github.com/muyi3919/Qingmo/archive/refs/heads/v3-Beta.zip)** · [下载 v2.9.4](https://github.com/muyi3919/Qingmo/archive/713e14a4847a21a00f9af088148006a62ef939e0.zip) · [更新日志](docs/CHANGELOG.md)

当前分支 `v3-Beta`，程序版本 `3.0.0-alpha.3`。已有网站请先备份，再按[升级与回滚指南](FOLIO.md)操作。

## 第一次安装

1. 准备 PHP 8.0+，将源码解压到空目录。服务器部署请看[安装教程](docs/INSTALL.md)。
2. 在包含 `index.php` 的目录运行 `php -S 127.0.0.1:8319 local-router.php`。
3. 打开[本地首页](http://127.0.0.1:8319/)，依次创建管理员、填写网站信息、选择外观。
4. 安装完成后删除 `install.php` 和 `gen-test.php`，登录[管理后台](http://127.0.0.1:8319/admin/)。

## 开始使用

- **写文章**　支持 Markdown 和富文本。开启专注写作后，按 Esc 退出。
- **搭首页**　默认使用复古经典主题。在「首页模板」里任选博客、摄影、作品集，也可以多选，边调整边预览。
- **找功能**　在后台按 Ctrl+K 或 ⌘K，搜索文章、功能和设置。

[功能与插件](docs/REFERENCE.md) · [开发 Wiki](WIKI.md) · [主题开发](THEMES.md) · [插件开发](PLUGINS.md) · [经典主题美化](docs/APPEARANCE.md) · [参与贡献](CONTRIBUTING.md) · [问题反馈](https://github.com/muyi3919/Qingmo/issues)

---

[kina](https://kina.ink) · [MIT License](LICENSE) · 感谢 <img src="https://github.com/Kaeiang.png" width="22" height="22" alt="開陽"> [開陽](https://github.com/Kaeiang) 提供邮件原文与截图，帮助定位通知邮件正文空白问题（FIX-2026-001）。
