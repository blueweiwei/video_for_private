<?php
/**
 * 数据迁移脚本 - 从 LeanCloud 迁移到 MySQL
 * 使用方法：php migrate.php
 */

require_once 'api/config.php';

$leancloudAppId = "wmdSidA8Q99kx0i9rO2yk1qy-gzGzoHsz";
$leancloudAppKey = "fgiyvxFkBIHuXk7r4AylwUti";
$leancloudUrl = "https://wmdsida8.lc-cn-n1-shared.com/1.1/classes/videolist?limit=1000";

echo "开始从 LeanCloud 迁移数据...\n";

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
    echo "从 LeanCloud 获取数据失败，HTTP 状态码：{$httpCode}\n";
    exit(1);
}

$data = json_decode($response, true);

if (!isset($data['results'])) {
    echo "数据格式错误：" . json_encode($data) . "\n";
    exit(1);
}

$pdo = getDbConnection();
$count = 0;
$successCount = 0;

foreach ($data['results'] as $video) {
    $count++;
    
    try {
        $sql = "INSERT INTO videos (title, description, url, thumbnail, created_at) 
                VALUES (:title, :description, :url, :thumbnail, :created_at)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':title', $video['title']);
        $stmt->bindValue(':description', $video['desc'] ?? '');
        $stmt->bindValue(':url', $video['url']);
        $stmt->bindValue(':thumbnail', $video['img'] ?? '');
        $stmt->bindValue(':created_at', $video['createdAt']);
        
        $stmt->execute();
        $successCount++;
        echo "[$successCount] 已迁移：" . $video['title'] . "\n";
    } catch (PDOException $e) {
        echo "迁移失败：" . $video['title'] . " - " . $e->getMessage() . "\n";
    }
}

echo "\n迁移完成！\n";
echo "成功：{$successCount} / {$count}\n";
?>
