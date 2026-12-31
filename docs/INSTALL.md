# 安装轻墨

[返回轻墨首页](../README.md)

已有网站请先看[升级与回滚](../FOLIO.md)。以下步骤适用于空白目录。

启用 OPcache 时，请在 Web 服务使用的 php.ini 中保留 opcache.validate_timestamps=1。关闭时间检查可能让访客持续看到旧文章。修改后请重启对应的 PHP 服务。

## 本地试用

安装 PHP 8.0 或更高版本，在包含 `index.php` 的目录打开终端，运行以下命令。

```sh
php -S 127.0.0.1:8319 local-router.php
```

打开 [本地首页](http://127.0.0.1:8319/)。如果端口被占用，将命令和网址中的 `8319` 一起改为其他空闲端口。按 Ctrl+C 停止服务。

## 部署到服务器

1. 准备 PHP 8.0+ 和 Apache 或 Nginx。建议启用 GD、ZIP 和 mbstring，分别用于缩略图、压缩包和多字节文本处理。
2. 把解压后内层目录的内容上传到网站根目录，保留隐藏文件。确保 PHP 进程可以写入 `data/`、`data/posts/` 和 `assets/uploads/`，或能在上级目录创建它们。
3. 禁止通过浏览器访问 `data/`。安装前限制外部访问，避免其他人抢先注册管理员。正式站点请配置 HTTPS。

## 三步安装向导

打开首页，新站会自动进入 `install.php`。

1. **管理员**　创建用户名和独立密码。用户名支持 3–32 位字母、数字、下划线和短横线，密码至少 6 个字符。
2. **网站信息**　填写网站名称和一句话介绍。
3. **外观**　选择主题。博客、摄影和作品集可以单选或组合，之后可在后台调整。

安装成功后删除 `install.php` 和 `gen-test.php`，访问 `/admin/`，用刚创建的账号登录。若提示已安装，请确认当前目录是否已有 `data/config.php`。想重新体验向导时，请另用空白目录。

## Nginx 配置

以下是站点根目录部署示例。按实际环境调整域名、路径和 PHP-FPM 套接字。

```nginx
server {
    listen 80;
    server_name blog.example.com;
    root /var/www/qingmo;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ^~ /data/ {
        deny all;
    }
}
```
