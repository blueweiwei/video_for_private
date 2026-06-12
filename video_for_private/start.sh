#!/bin/bash

# Video For Private - 快速启动脚本（用于本地测试）

echo "======================================"
echo "Video For Private - 快速启动脚本"
echo "======================================"

# 检查 MySQL 是否运行
if ! command -v mysql &> /dev/null; then
    echo "错误：MySQL 未安装或未在 PATH 中"
    exit 1
fi

# 获取数据库配置
read -p "MySQL 用户名 (默认 root): " DB_USER
DB_USER=${DB_USER:-root}

read -sp "MySQL 密码： " DB_PASS
echo ""

read -p "数据库名称 (默认 video_db): " DB_NAME
DB_NAME=${DB_NAME:-video_db}

# 创建数据库
echo "正在创建数据库 $DB_NAME ..."
mysql -u"$DB_USER" -p"$DB_PASS" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if [ $? -eq 0 ]; then
    echo "✓ 数据库创建成功"
else
    echo "✗ 数据库创建失败"
    exit 1
fi

# 导入表结构
echo "正在导入表结构..."
mysql -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" < database.sql

if [ $? -eq 0 ]; then
    echo "✓ 表结构导入成功"
else
    echo "✗ 表结构导入失败"
    exit 1
fi

# 更新配置文件
echo "正在更新数据库配置..."
cat > api/config.php << EOF
<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (\$_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', '$DB_NAME');
define('DB_USER', '$DB_USER');
define('DB_PASS', '$DB_PASS');
define('DB_CHARSET', 'utf8mb4');

// 创建数据库连接
function getDbConnection() {
    try {
        \$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        \$options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO(\$dsn, DB_USER, DB_PASS, \$options);
    } catch (PDOException \$e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . \$e->getMessage()]);
        exit();
    }
}
?>
EOF

echo "✓ 配置文件更新成功"

# 使用 PHP 内置服务器启动
echo ""
echo "======================================"
echo "启动 PHP 开发服务器..."
echo "======================================"
echo ""
echo "访问以下页面："
echo "  首页：http://localhost:8000/"
echo "  测试页：http://localhost:8000/test.html"
echo "  登录页：http://localhost:8000/login.html"
echo "  管理后台：http://localhost:8000/admin.html"
echo ""
echo "默认管理员账号:"
echo "  用户名：admin"
echo "  密码：password"
echo ""
echo "按 Ctrl+C 停止服务器"
echo "======================================"
echo ""

php -S localhost:8000
