# Video For Private - PHP MySQL 重构版

个人视频分享平台 - 使用 PHP + MySQL 重构版本

## 技术栈

- **前端**: HTML5 + CSS3 + jQuery + Vue.js + Ant Design Vue
- **后端**: PHP 7.4+
- **数据库**: MySQL 5.7+
- **视频存储**: 外部 URL（支持 CDN）

## 目录结构

```
video_for_private/
├── api/                      # PHP 后端接口
│   ├── config.php           # 数据库配置
│   ├── videos.php           # 视频 CRUD 接口
│   └── admin.php            # 管理员认证接口
├── born/                     # 视频播放页面
│   └── index.html           # 播放页
├── js/                       # JavaScript 文件
│   └── config.js            # API 配置
├── css/                      # 样式文件
├── images/                   # 图片资源
├── admin.html                # 管理后台
├── index.html                # 首页
├── videoList.html            # 视频列表页
├── login.html                # 登录页
├── database.sql              # 数据库初始化脚本
├── migrate.php               # 数据迁移脚本
└── README.md                 # 本文档
```

## 部署步骤

### 1. 环境要求

- PHP >= 7.4
- MySQL >= 5.7
- Web 服务器（Apache/Nginx）
- 以下 PHP 扩展：pdo, pdo_mysql, curl, json

### 2. 数据库配置

```bash
# 创建数据库并导入表结构
mysql -u root -p < database.sql
```

### 3. 配置数据库连接

编辑 `api/config.php`，修改以下配置：

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'video_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

### 4. 设置 Web 服务器

#### Apache 配置

确保启用 mod_rewrite，创建或编辑 `.htaccess`：

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ $1 [L]
```

#### Nginx 配置

```nginx
server {
    listen 80;
    server_name your_domain.com;
    root /path/to/video_for_private;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # 允许跨域访问 API
    location /api/ {
        add_header Access-Control-Allow-Origin *;
        add_header Access-Control-Allow-Methods 'GET, POST, PUT, DELETE, OPTIONS';
        add_header Access-Control-Allow-Headers 'Content-Type, Authorization';
        
        if ($request_method = 'OPTIONS') {
            return 204;
        }
    }
}
```

### 5. 从 LeanCloud 迁移数据（可选）

如果之前使用 LeanCloud，可以迁移数据：

```bash
# 编辑 migrate.php 配置 LeanCloud 凭据
# 然后执行：
php migrate.php
```

### 6. 访问系统

- **首页**: http://your_domain.com/
- **视频列表**: http://your_domain.com/videoList.html
- **管理后台**: http://your_domain.com/admin.html
- **登录页面**: http://your_domain.com/login.html

### 7. 默认管理员账号

- **用户名**: admin
- **密码**: password

**重要**: 首次登录后请立即修改密码！

## 管理后台使用

### 登录

访问 `login.html` 输入管理员账号密码。

### 添加视频

1. 点击"新标签"按钮
2. 填写视频信息：
   - 视频标题（必填）
   - 视频描述
   - 视频 URL（必填，支持 mp4/webm 格式）
   - 封面图片 URL
3. 点击"提交"

### 编辑视频

1. 在列表中找到要编辑的视频
2. 点击"修改"按钮
3. 修改信息后点击"更新"

### 删除视频

1. 在列表中找到要删除的视频
2. 点击"删除"按钮
3. 确认删除

## API 接口文档

### 视频接口 `/api/videos.php`

#### 获取视频列表
```
GET /api/videos.php?order=-createdAt&limit=10
```

#### 获取单个视频
```
GET /api/videos.php/:id
```

#### 创建视频
```
POST /api/videos.php
Content-Type: application/json

{
  "title": "视频标题",
  "desc": "视频描述",
  "url": "https://example.com/video.mp4",
  "img": "https://example.com/cover.jpg"
}
```

#### 更新视频
```
PUT /api/videos.php/:id
Content-Type: application/json

{
  "title": "新标题",
  "desc": "新描述"
}
```

#### 删除视频
```
DELETE /api/videos.php/:id
```

### 管理员接口 `/api/admin.php`

#### 登录
```
POST /api/admin.php
Content-Type: application/json

{
  "action": "login",
  "username": "admin",
  "password": "password"
}
```

#### 检查登录状态
```
POST /api/admin.php
Content-Type: application/json

{
  "action": "check"
}
```

#### 退出登录
```
POST /api/admin.php
Content-Type: application/json

{
  "action": "logout"
}
```

## 安全建议

1. **修改默认密码**: 首次登录后立即修改 admin 账号密码
2. **使用 HTTPS**: 生产环境务必使用 HTTPS
3. **数据库权限**: 使用最小权限原则创建数据库用户
4. **定期备份**: 定期备份数据库
5. **文件权限**: 设置合适的文件权限，api 目录应禁止直接访问 PHP 源文件

### 修改管理员密码

```sql
UPDATE admins SET password = PASSWORD('your_new_password') WHERE username = 'admin';
```

或使用 PHP 生成 bcrypt 哈希：

```php
<?php
echo password_hash('your_new_password', PASSWORD_DEFAULT);
?>
```

然后用生成的哈希值更新数据库：

```sql
UPDATE admins SET password = '生成的哈希值' WHERE username = 'admin';
```

## 常见问题

### 1. CORS 错误

确保 Web 服务器配置了正确的 CORS 头，参考上方 Nginx 配置。

### 2. 视频无法播放

- 检查视频 URL 是否可访问
- 确保视频格式为浏览器支持的格式（mp4/webm）
- 检查浏览器控制台错误

### 3. 数据库连接失败

- 检查 `api/config.php` 配置是否正确
- 确认 MySQL 服务已启动
- 检查数据库用户权限

### 4. 管理后台无法访问

- 检查是否已登录（session 是否有效）
- 检查浏览器 Cookie 设置
- 清除缓存后重试

## 开发说明

### 添加新字段

1. 在数据库中 ALTER TABLE 添加字段
2. 在 `api/videos.php` 的相应函数中添加字段处理
3. 在前端表单中添加对应输入框

### 扩展功能建议

- [ ] 视频分类/标签
- [ ] 搜索功能
- [ ] 视频统计（播放量、点赞等）
- [ ] 用户评论系统
- [ ] 视频上传功能（本地存储）
- [ ] 批量导入/导出
- [ ] 视频转码

## 许可证

MIT License

## 更新日志

### v2.0.0 (PHP MySQL 重构版)
- 从 LeanCloud 迁移到 MySQL
- 使用 PHP 实现后端 API
- 添加管理员登录认证
- 优化前端代码
- 改进错误处理

### v1.0.0 (LeanCloud 版)
- 初始版本
- 使用 LeanCloud 作为后端
