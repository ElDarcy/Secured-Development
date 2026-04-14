<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$host = '127.0.0.1';
$dbname = 'laundry_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$token = str_replace('Bearer ', '', $authHeader);

if (empty($token)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

function verifyToken($token) {
    try {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        $payload = json_decode(base64_decode($parts[1]), true);
        return isset($payload['role']) && $payload['role'] === 'admin';
    } catch (Exception $e) {
        return false;
    }
}

if (!verifyToken($token)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action === 'get_users') {
    $search = $input['search'] ?? '';
    $sql = "SELECT id, first_name as firstName, last_name as lastName, email, contact, address, role, 
                   COALESCE(login_attempts, 0) as login_attempts,
                   CASE 
                       WHEN lockout_time IS NOT NULL AND lockout_time > NOW() THEN 'locked' 
                       ELSE 'active' 
                   END as status,
                   created_at 
            FROM users 
            WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate stats
    $total_users = count($users);
    $active_users = count(array_filter($users, fn($u) => $u['status'] === 'active'));
    $admin_count = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
    $recent_registrations = count(array_filter($users, fn($u) => 
        strtotime($u['created_at']) > strtotime('-7 days')
    ));

    echo json_encode([
        'success' => true,
        'users' => $users,
        'stats' => [
            'total_users' => $total_users,
            'active_users' => $active_users,
            'admin_count' => $admin_count,
            'recent_registrations' => $recent_registrations
        ]
    ]);
    
} elseif ($action === 'delete_user') {
    $userId = $input['userId'] ?? 0;
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        // Delete JWT tokens first
        $pdo->prepare("DELETE FROM jwt_tokens WHERE user_id = ?")->execute([$userId]);
        
        // Delete user
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $success = $stmt->execute([$userId]);
        
        if ($success) {
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>