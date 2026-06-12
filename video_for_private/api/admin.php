<?php
require_once 'config.php';
session_start();

$pdo = getDbConnection();
$data = json_decode(file_get_contents('php://input'), true);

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
    
    if ($admin && password_verify($data['password'], $admin['password'])) {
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
?>
