<?php
require_once 'config.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));
$videoId = isset($segments[2]) ? intval($segments[2]) : null;

// 除 GET 请求外都需要认证
if ($method !== 'GET' && !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

switch ($method) {
    case 'GET':
        if ($videoId) {
            getVideo($pdo, $videoId);
        } else {
            getVideoList($pdo);
        }
        break;
    
    case 'POST':
        createVideo($pdo);
        break;
    
    case 'PUT':
        if ($videoId) {
            updateVideo($pdo, $videoId);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Video ID required']);
        }
        break;
    
    case 'DELETE':
        if ($videoId) {
            deleteVideo($pdo, $videoId);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Video ID required']);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}

// 获取视频列表
function getVideoList($pdo) {
    $order = isset($_GET['order']) ? $_GET['order'] : '-createdAt';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    $skip = isset($_GET['skip']) ? intval($_GET['skip']) : 0;
    
    $sortField = 'created_at';
    $sortOrder = 'DESC';
    
    if ($order === 'createdAt') {
        $sortOrder = 'ASC';
    }
    
    $sql = "SELECT id, title, `description` AS `desc`, url, thumbnail AS img, channel, duration, views, created_at, updated_at 
            FROM videos 
            ORDER BY {$sortField} {$sortOrder} 
            LIMIT :limit OFFSET :skip";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':skip', $skip, PDO::PARAM_INT);
    $stmt->execute();
    
    $videos = $stmt->fetchAll();
    
    foreach ($videos as &$video) {
        $video['objectId'] = $video['id'];
        $video['createdAt'] = date('Y-m-d H:i:s', strtotime($video['created_at']));
        unset($video['id'], $video['created_at'], $video['updated_at']);
    }
    
    echo json_encode([
        'results' => $videos,
        'count' => count($videos)
    ]);
}

// 获取单个视频
function getVideo($pdo, $id) {
    $sql = "SELECT id, title, `description` AS `desc`, url, thumbnail AS img, channel, duration, views, created_at 
            FROM videos WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    $video = $stmt->fetch();
    
    if (!$video) {
        http_response_code(404);
        echo json_encode(['error' => 'Video not found']);
        return;
    }
    
    $video['objectId'] = $video['id'];
    $video['createdAt'] = date('Y-m-d H:i:s', strtotime($video['created_at']));
    unset($video['id'], $video['created_at']);
    
    echo json_encode($video);
}

// 创建视频
function createVideo($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['title'], $data['url'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Title and URL are required']);
        return;
    }
    
    $sql = "INSERT INTO videos (title, description, url, thumbnail, channel, duration) 
            VALUES (:title, :description, :url, :thumbnail, :channel, :duration)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':title', $data['title']);
    $stmt->bindValue(':description', $data['desc'] ?? '');
    $stmt->bindValue(':url', $data['url']);
    $stmt->bindValue(':thumbnail', $data['img'] ?? '');
    $stmt->bindValue(':channel', $data['channel'] ?? '');
    $stmt->bindValue(':duration', $data['duration'] ?? '');
    
    $stmt->execute();
    
    $newId = $pdo->lastInsertId();
    
    http_response_code(201);
    echo json_encode([
        'objectId' => $newId,
        'createdAt' => date('Y-m-d H:i:s')
    ]);
}

// 更新视频
function updateVideo($pdo, $id) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $fields = [];
    $values = [];
    
    if (isset($data['title'])) {
        $fields[] = 'title = :title';
        $values[':title'] = $data['title'];
    }
    if (isset($data['desc'])) {
        $fields[] = 'description = :description';
        $values[':description'] = $data['desc'];
    }
    if (isset($data['url'])) {
        $fields[] = 'url = :url';
        $values[':url'] = $data['url'];
    }
    if (isset($data['img'])) {
        $fields[] = 'thumbnail = :thumbnail';
        $values[':thumbnail'] = $data['img'];
    }
    if (isset($data['channel'])) {
        $fields[] = 'channel = :channel';
        $values[':channel'] = $data['channel'];
    }
    
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'No fields to update']);
        return;
    }
    
    $values[':id'] = $id;
    $sql = "UPDATE videos SET " . implode(', ', $fields) . " WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    foreach ($values as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    
    echo json_encode(['success' => true]);
}

// 删除视频
function deleteVideo($pdo, $id) {
    $sql = "DELETE FROM videos WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
}
?>
