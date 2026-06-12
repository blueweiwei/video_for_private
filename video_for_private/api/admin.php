<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

$pdo = getDbConnection();
$data = json_decode(file_get_contents('php://input'), true);

// 除了登录和检查权限，其他操作都需要登录
if (!isset($data['action']) || ($data['action'] !== 'login' && $data['action'] !== 'check')) {
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

if (isset($data['action'])) {
    switch ($data['action']) {
        case 'login':
            login($pdo, $data);
            break;
        case 'logout':
            logout();
            break;
        case 'check':
            checkAuth();
            break;
        case 'create':
            createVideo($pdo, $data);
            break;
        case 'update':
            updateVideo($pdo, $data);
            break;
        case 'delete':
            deleteVideo($pdo, $data);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Action parameter required']);
}

function login($pdo, $data) {
    if (!isset($data['username'], $data['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Username and password required']);
        return;
    }
    
    $sql = "SELECT id, username, password FROM admins WHERE username = :username";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':username', $data['username']);
    $stmt->execute();
    
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // 如果数据库中没有管理员，创建默认管理员
        if ($data['username'] === 'admin' && $data['password'] === 'password') {
            $hashed = password_hash('password', PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO admins (username, password) VALUES (:username, :password)");
            $insert->bindValue(':username', 'admin');
            $insert->bindValue(':password', $hashed);
            $insert->execute();
            $_SESSION['admin_id'] = '1';
            $_SESSION['admin_username'] = 'admin';
            echo json_encode(['success' => true]);
            return;
        }
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        return;
    }
    
    if (password_verify($data['password'], $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        echo json_encode(['success' => true]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
}

function logout() {
    session_destroy();
    echo json_encode(['success' => true]);
}

function checkAuth() {
    if (isset($_SESSION['admin_id'])) {
        echo json_encode(['authenticated' => true, 'username' => $_SESSION['admin_username']]);
    } else {
        echo json_encode(['authenticated' => false]);
    }
}

function createVideo($pdo, $data) {
    if (!isset($data['title'], $data['url'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Title and URL required']);
        return;
    }
    
    $objectId = uniqid() . bin2hex(random_bytes(8));
    $createdAt = date('Y-m-d H:i:s');
    $updatedAt = $createdAt;
    
    $sql = "INSERT INTO videos (id, title, description, url, thumbnail, channel, duration, views, created_at, updated_at) 
            VALUES (:id, :title, :description, :url, :thumbnail, :channel, :duration, :views, :created_at, :updated_at)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $objectId);
    $stmt->bindValue(':title', $data['title']);
    $stmt->bindValue(':description', $data['desc'] ?? '');
    $stmt->bindValue(':url', $data['url']);
    $stmt->bindValue(':thumbnail', $data['img'] ?? '');
    $stmt->bindValue(':channel', $data['channel'] ?? 'Blueweiwei');
    $stmt->bindValue(':duration', $data['duration'] ?? '0:00');
    $stmt->bindValue(':views', $data['views'] ?? 0);
    $stmt->bindValue(':created_at', $createdAt);
    $stmt->bindValue(':updated_at', $updatedAt);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'objectId' => $objectId]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create video']);
    }
}

function updateVideo($pdo, $data) {
    if (!isset($data['objectId'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Object ID required']);
        return;
    }
    
    $sql = "UPDATE videos SET 
            title = :title,
            description = :description,
            url = :url,
            thumbnail = :thumbnail,
            updated_at = :updated_at
            WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $data['objectId']);
    $stmt->bindValue(':title', $data['title']);
    $stmt->bindValue(':description', $data['desc'] ?? '');
    $stmt->bindValue(':url', $data['url']);
    $stmt->bindValue(':thumbnail', $data['img'] ?? '');
    $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'));
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update video']);
    }
}

function deleteVideo($pdo, $data) {
    if (!isset($data['objectId'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Object ID required']);
        return;
    }
    
    $sql = "DELETE FROM videos WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $data['objectId']);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete video']);
    }
}
?>
