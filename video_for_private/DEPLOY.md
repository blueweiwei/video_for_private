# 快速部署指南

## 前提条件

确保服务器已安装：
- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx

## 快速部署（5 分钟）

### 步骤 1: 上传文件

将整个 `video_for_private` 目录上传到 Web 服务器根目录

### 步骤 2: 配置数据库

```bash
# 登录 MySQL
mysql -u root -p

# 执行 SQL（在 MySQL 命令行中）
source /path/to/video_for_private/database.sql;
exit;
```

或使用一条命令：
```bash
mysql -u root -p < /path/to/video_for_private/database.sql
```

### 步骤 3: 修改数据库配置

编辑 `api/config.php` 第 14-17 行：

```php
define('DB_HOST', 'localhost');      // 数据库主机
define('DB_NAME', 'video_db');       // 数据库名称
define('DB_USER', 'root');           // 数据库用户名
define('DB_PASS', 'your_password');  // 数据库密码
```

### 步骤 4: 测试访问

打开浏览器访问：
- 首页：http://your_server_ip/
- 测试页：http://your_server_ip/test.html
- 管理后台：http://your_server_ip/login.html

### 步骤 5: 登录管理后台

- 用户名：admin
- 密码：password

**重要：首次登录后立即修改密码！**

## 常见问题排查

### 1. API 返回 500 错误

检查 PHP 错误日志：
```bash
tail -f /var/log/apache2/error.log
# 或
tail -f /var/log/nginx/error.log
```

常见原因：
- 数据库配置错误
- PHP 扩展缺失（pdo_mysql）
- 文件权限问题

### 2. CORS 错误

检查 `.htaccess` 是否存在且已启用 mod_headers

### 3. 视频无法加载

- 确认视频 URL 可在浏览器直接访问
- 检查浏览器控制台网络请求

## 安全加固（生产环境必备）

### 1. 修改管理员密码

访问 test.html 使用以下 SQL 生成新密码：

```sql
-- 方法 1: 使用 SQL（不推荐，安全性低）
UPDATE admins SET password = PASSWORD('新密码') WHERE username = 'admin';

-- 方法 2: 使用 PHP 生成 bcrypt 哈希（推荐）
<?php echo password_hash('新密码', PASSWORD_DEFAULT); ?>
-- 将输出的哈希值复制到数据库：
UPDATE admins SET password = '生成的哈希值' WHERE username = 'admin';
```

### 2. 配置 HTTPS

Let's Encrypt 免费证书：
```bash
sudo certbot --apache
# 或
sudo certbot --nginx
```

### 3. 限制 API 访问

在 `.htaccess` 中添加 IP 限制：
```apache
<FilesMatch "\.(php)$">
    Order Deny,Allow
    Deny from all
</FilesMatch>
```

### 4. 数据库用户权限

创建专用数据库用户：
```sql
CREATE USER 'video_user'@'localhost' IDENTIFIED BY '强密码';
GRANT SELECT, INSERT, UPDATE, DELETE ON video_db.* TO 'video_user'@'localhost';
FLUSH PRIVILEGES;
```

然后更新 `api/config.php` 使用新用户。

## 性能优化

### 1. 启用 OPcache

在 `php.ini` 中：
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
```

### 2. 配置浏览器缓存

在 `.htaccess` 中添加：
```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
</IfModule>
```

### 3. 压缩静态资源

```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css application/javascript application/json
</IfModule>
```

## 备份策略

### 数据库备份

```bash
# 创建备份脚本
cat > /usr/local/bin/backup_video_db.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/backup/video_db"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR
mysqldump -u root -p'密码' video_db > $BACKUP_DIR/backup_$DATE.sql
# 保留最近 7 天的备份
find $BACKUP_DIR -name "backup_*.sql" -mtime +7 -delete
EOF

chmod +x /usr/local/bin/backup_video_db.sh

# 添加到 crontab（每天凌晨 2 点备份）
crontab -e
# 添加：0 2 * * * /usr/local/bin/backup_video_db.sh
```

### 文件备份

```bash
# 备份整个项目
tar -czf video_for_private_backup_$(date +%Y%m%d).tar.gz /path/to/video_for_private
```

## 监控和日志

### 1. 查看 API 访问日志

```bash
# Apache
tail -f /var/log/apache2/access.log | grep videos.php

# Nginx
tail -f /var/log/nginx/access.log | grep videos.php
```

### 2. 监控数据库连接

在 `api/config.php` 中添加日志：
```php
error_log("Database connection attempt at " . date('Y-m-d H:i:s'));
```

## 升级指南

### 从 LeanCloud 版本升级

1. 备份现有数据
2. 按照上述步骤部署新版本
3. 运行 `php migrate.php` 迁移数据
4. 测试所有功能
5. 更新 DNS 或切换服务器

## 技术支持

遇到问题请检查：
1. README.md - 完整文档
2. test.html - API 测试工具
3. 服务器日志文件

## 检查清单

部署完成后请确认：

- [ ] 首页可以正常访问
- [ ] 视频列表可以加载
- [ ] 视频可以播放
- [ ] 管理后台可以登录
- [ ] 可以添加/编辑/删除视频
- [ ] 已修改默认管理员密码
- [ ] 已配置 HTTPS（生产环境）
- [ ] 已设置数据库备份
- [ ] 已限制数据库用户权限
