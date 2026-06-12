<?php
/**
 * 数据迁移脚本 - 从 LeanCloud 迁移到 MySQL
 * 使用方法：php migrate_from_leancloud.php
 */

// LeanCloud 配置
$leancloudAppId = "wmdSidA8Q99kx0i9rO2yk1qy-gzGzoHsz";
$leancloudAppKey = "fgiyvxFkBIHuXk7r4AylwUti";
$leancloudUrl = "https://wmdsida8.lc-cn-n1-shared.com/1.1/classes/videolist?order=-createdAt&limit=100";

// MySQL 配置
define('DB_HOST', 'mysql6.sqlpub.com');
define('DB_PORT', '3311');
define('DB_NAME', 'blueweiwei');
define('DB_USER', 'blueweiwei');
define('DB_PASS', 'Xbsjqw359caVP3oC');
define('DB_CHARSET', 'utf8mb4');

echo "======================================\n";
echo "开始从 LeanCloud 迁移数据到 MySQL...\n";
echo "======================================\n\n";

// 1. 从 LeanCloud 获取数据
echo "步骤 1: 正在从 LeanCloud 获取数据...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $leancloudUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-LC-Id: ' . $leancloudAppId,
    'X-LC-key: ' . $leancloudAppKey,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo "❌ 从 LeanCloud 获取数据失败，HTTP 状态码：{$httpCode}\n";
    exit(1);
}

$data = json_decode($response, true);

if (!isset($data['results'])) {
    echo "❌ 数据格式错误：" . json_encode($data) . "\n";
    exit(1);
}

$totalCount = count($data['results']);
echo "✅ 成功获取 {$totalCount} 条视频数据\n\n";

// 2. 连接 MySQL 数据库
echo "步骤 2: 正在连接 MySQL 数据库...\n";
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    echo "✅ 数据库连接成功\n\n";
} catch (PDOException $e) {
    echo "❌ 数据库连接失败：" . $e->getMessage() . "\n";
    exit(1);
}

// 3. 迁移数据
echo "步骤 3: 正在迁移数据到 MySQL...\n\n";
$successCount = 0;
$skipCount = 0;
$errorCount = 0;

foreach ($data['results'] as $index => $video) {
    $num = $index + 1;
    
    try {
        // 检查是否已存在（根据 objectId）
        $checkSql = "SELECT COUNT(*) as count FROM videos WHERE id = :id";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->bindValue(':id', $video['objectId']);
        $checkStmt->execute();
        $result = $checkStmt->fetch();
        
        if ($result['count'] > 0) {
            echo "[{$num}/{$totalCount}] ⏭️  跳过已存在：{$video['title']}\n";
            $skipCount++;
            continue;
        }
        
        // 转换日期格式 (ISO 8601 -> MySQL TIMESTAMP)
        $createdAt = date('Y-m-d H:i:s', strtotime($video['createdAt']));
        $updatedAt = date('Y-m-d H:i:s', strtotime($video['updatedAt']));
        
        // 插入数据
        $sql = "INSERT INTO videos 
                (id, title, description, url, thumbnail, channel, duration, created_at, updated_at) 
                VALUES 
                (:id, :title, :description, :url, :thumbnail, :channel, :duration, :created_at, :updated_at)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $video['objectId']);
        $stmt->bindValue(':title', $video['title']);
        $stmt->bindValue(':description', $video['desc'] ?? '');
        $stmt->bindValue(':url', $video['url']);
        $stmt->bindValue(':thumbnail', $video['img'] ?? '');
        $stmt->bindValue(':channel', 'Blueweiwei');
        $stmt->bindValue(':duration', $video['lentime'] ?? '0:00');
        $stmt->bindValue(':created_at', $createdAt);
        $stmt->bindValue(':updated_at', $updatedAt);
        
        $stmt->execute();
        
        echo "[{$num}/{$totalCount}] ✅ 已迁移：{$video['title']}\n";
        $successCount++;
        
    } catch (PDOException $e) {
        echo "[{$num}/{$totalCount}] ❌ 迁移失败：{$video['title']} - " . $e->getMessage() . "\n";
        $errorCount++;
    }
}

// 4. 统计结果
echo "\n======================================\n";
echo "迁移完成！\n";
echo "======================================\n";
echo "总记录数：{$totalCount}\n";
echo "✅ 成功：{$successCount}\n";
echo "⏭️  跳过：{$skipCount}\n";
echo "❌ 失败：{$errorCount}\n";
echo "======================================\n\n";

// 5. 验证结果
echo "步骤 4: 验证数据库中的数据...\n";
try {
    $verifySql = "SELECT COUNT(*) as count, MIN(created_at) as earliest, MAX(created_at) as latest FROM videos";
    $verifyStmt = $pdo->query($verifySql);
    $result = $verifyStmt->fetch();
    
    echo "数据库中现有视频总数：{$result['count']}\n";
    echo "最早的视频：{$result['earliest']}\n";
    echo "最新的视频：{$result['latest']}\n";
} catch (PDOException $e) {
    echo "验证失败：" . $e->getMessage() . "\n";
}

echo "\n✅ 迁移完成！\n";
?>
