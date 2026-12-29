# 复古经典主题美化指南

[返回轻墨首页](../README.md)

以下示例适用于默认主题的 `assets/style.css`。升级前请备份自定义样式。独立主题请参考[主题开发指南](../THEMES.md)。

## 背景设置

**纯色背景**

```css
body {
    background: #f0f0f0;
}
```

**图片平铺**

```css
body {
    background: #e0e0e0 url("bg.jpg") repeat;
}
```

**大图全屏**

```css
body {
    background-color: #333;
    background-image: url("bg.jpg");
    background-repeat: no-repeat;
    background-position: center center;
    background-size: cover;
    background-attachment: fixed;
}
```

图片放到 `assets/bg.jpg`。

## 内容区半透明（配合背景图）

```css
.container {
    background: rgba(255, 255, 255, 0.92);
}
```

## 配色方案

**经典蓝（默认）**

```css
a { color: #0000cc; }
a:hover { color: #cc0000; }
```

**复古绿**

```css
a { color: #006400; }
a:hover { color: #8b0000; }
```

**温暖棕**

```css
a { color: #8b4513; }
a:hover { color: #cd853f; }
```

**深夜模式**

```css
body {
    background: #1a1a1a;
    color: #d0d0d0;
}
.container {
    background: #2a2a2a;
    border: 1px solid #555;
}
.header h1 a { color: #e0e0e0; }
.post-meta { color: #888; }
.sidebar { border-left-color: #555; }
a { color: #7aa6da; }
a:hover { color: #ff6b6b; }
```

## 字体调整

**现代字体**

```css
body {
    font-family: "Microsoft YaHei", "PingFang SC", "Helvetica Neue", Arial, sans-serif;
}
```

**复古等宽**

```css
body {
    font-family: "Courier New", "SimSun", "宋体", monospace;
}
```

**字号调大**

```css
body {
    font-size: 15px;
    line-height: 1.8;
}
```

## 布局微调

**内容区加宽**

```css
.container {
    max-width: 900px;
}
```

**去掉边框（极简）**

```css
.container {
    border: none;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
```

## 装饰元素

**标题加横线**

```css
.header h1 {
    border-bottom: 3px double #999;
    padding-bottom: 8px;
}
```

**文章列表加小图标**

```css
.post-item h2::before {
    content: "▸ ";
    color: #999;
}
```

**评论区加引号**

```css
.comment-content::before {
    content: '"';
    color: #ccc;
    font-size: 24px;
}
```

## 响应式适配

```css
@media (max-width: 600px) {
    body {
        padding: 10px;
        font-size: 15px;
    }
    .main, .sidebar {
        float: none;
        width: 100%;
        border-left: none;
        padding-left: 0;
    }
}
```

## 推荐组合

```css
body {
    font-family: "Microsoft YaHei", "PingFang SC", sans-serif;
    font-size: 14px;
    line-height: 1.7;
    color: #333;
    background: #e8e8e8 url("bg.jpg") no-repeat center center fixed;
    background-size: cover;
    margin: 0;
    padding: 30px;
}
.container {
    max-width: 860px;
    margin: 0 auto;
    border: 1px solid #bbb;
    padding: 20px;
    background: rgba(255, 255, 255, 0.94);
}
a { color: #2e5c8a; }
a:hover { color: #d43f3a; }
```
